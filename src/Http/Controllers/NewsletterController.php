<?php

namespace Modules\Newsletter\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Newsletter\Http\Requests\SubscribeRequest;
use Modules\Newsletter\Notifications\NewsletterConfirmation;
use Modules\Newsletter\Support\SubscriberName;
use Spatie\Newsletter\Facades\Newsletter;
use Throwable;

class NewsletterController
{
    public function store(SubscribeRequest $request): RedirectResponse
    {
        $this->sendConfirmation($request->validated('email'), $request->validated('name'));

        return back();
    }

    /**
     * Renders whatever the last action flashed. A direct hit or a refresh has
     * no payload, so it bounces home instead of showing a stale state.
     */
    public function status(Request $request): RedirectResponse|Response
    {
        $status = $request->session()->get('newsletter_status');

        if (! is_array($status)) {
            return redirect('/');
        }

        return Inertia::render('Newsletter::Status', $status);
    }

    /**
     * No `signed` middleware: it 403s tampered and expired links alike, and an
     * expired link should offer a resend instead of a dead end.
     */
    public function confirm(Request $request): RedirectResponse|Response
    {
        abort_unless(URL::hasCorrectSignature($request), 403);

        $usedKey = 'newsletter-confirm-used:'.$request->query('signature');
        $ttl = now()->addMinutes(config('newsletter.confirmation_expiry_minutes'));

        // `add` claims the link in one step: of two clicks at once, only one gets through.
        if (! $request->hasValidSignature() || ! Cache::add($usedKey, true, $ttl)) {
            // Rendered, not flashed, so a refresh keeps the resend button.
            return Inertia::render('Newsletter::Status', [
                'state' => 'expired',
                'resendUrl' => $request->fullUrl(),
            ]);
        }

        [$email, $typedName] = $this->signedSubscriber($request);
        $attributes = ['OPT_IN' => true];

        if ($name = SubscriberName::for($email, $typedName)) {
            [$attributes['FIRSTNAME'], $attributes['LASTNAME']] = $name;
        }

        try {
            $result = Newsletter::subscribeOrUpdate($email, $attributes);
        } catch (Throwable $e) {
            Cache::forget($usedKey);

            throw $e;
        }

        // A provider hiccup must not burn the link: let the same link try again.
        if ($result === false) {
            Cache::forget($usedKey);
        }

        return $this->toStatus($result === false ? 'failed' : 'confirmed', $email);
    }

    /**
     * Checks the signature but not its expiry: resending is exactly what an
     * expired link needs.
     */
    public function resend(Request $request): RedirectResponse
    {
        abort_unless(URL::hasCorrectSignature($request), 403);

        [$email, $name] = $this->signedSubscriber($request);

        $this->sendConfirmation($email, $name);

        return $this->toStatus('pending', $email);
    }

    /**
     * Post/Redirect/Get with a flashed payload: a refresh can't resend the
     * email and the address stays out of browser history.
     */
    private function toStatus(string $state, string $email): RedirectResponse
    {
        return redirect()->route('newsletter.status')
            ->with('newsletter_status', ['state' => $state, 'email' => $email]);
    }

    /**
     * From the query string only: the signature covers it, and `input()` would let a
     * request body put another address on the link.
     *
     * @return array{0: string, 1: string|null}
     */
    private function signedSubscriber(Request $request): array
    {
        $name = (string) $request->query('name', '');

        return [(string) $request->query('email', ''), $name === '' ? null : $name];
    }

    private function sendConfirmation(string $email, ?string $name): void
    {
        Notification::route('mail', $email)->notify(new NewsletterConfirmation($email, $name));
    }
}
