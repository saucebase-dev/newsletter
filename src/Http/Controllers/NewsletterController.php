<?php

namespace Modules\Newsletter\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Newsletter\Drivers\ResendDriver;
use Modules\Newsletter\Http\Requests\SubscribeRequest;
use Modules\Newsletter\Notifications\NewsletterConfirmation;
use Modules\Newsletter\Settings\NewsletterSettings;
use Modules\Newsletter\Support\SubscriberName;
use Spatie\Newsletter\Drivers\MailChimpDriver;
use Spatie\Newsletter\Drivers\MailcoachDriver;
use Spatie\Newsletter\Drivers\MailerLiteDriver;
use Spatie\Newsletter\Drivers\NullDriver;
use Spatie\Newsletter\Facades\Newsletter;
use Throwable;

class NewsletterController
{
    public function store(SubscribeRequest $request): RedirectResponse
    {
        $email = $request->validated('email');
        $settings = app(NewsletterSettings::class);
        $user = $request->user();

        if (! $this->ready()) {
            return $this->toStatus('failed', $email);
        }

        if (! $settings->double_opt_in) {
            return $this->toStatus($this->subscribe($email) ? 'confirmed' : 'failed', $email);
        }

        // Their account already proved the address: a confirmation email would add nothing.
        if ($settings->skip_for_verified_users && $user?->hasVerifiedEmail() && strcasecmp($user->email, $email) === 0) {
            return $this->toStatus($this->subscribe($user->email) ? 'confirmed' : 'failed', $user->email);
        }

        $this->sendConfirmation($email);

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

        $email = $this->signedEmail($request);

        try {
            $result = $this->subscribe($email);
        } catch (Throwable $e) {
            Cache::forget($usedKey);

            throw $e;
        }

        // A provider hiccup must not burn the link: let the same link try again.
        if (! $result) {
            Cache::forget($usedKey);
        }

        return $this->toStatus($result ? 'confirmed' : 'failed', $email);
    }

    private function subscribe(string $email): bool
    {
        if (! $this->ready()) {
            return false;
        }

        [$properties, $options] = $this->attributes(SubscriberName::for($email));

        if (Newsletter::subscribeOrUpdate($email, $properties, '', $options) !== false) {
            return true;
        }

        // The visitor only sees "Something went wrong"; without this a wrong key or driver is invisible.
        // A transport error quotes the request URL, so the address is cut out, plain and URL-encoded.
        Log::error('Newsletter signup refused by the provider.', [
            'driver' => config('newsletter.driver'),
            'error' => str_ireplace([$email, rawurlencode($email), urlencode($email)], '[email]', (string) Newsletter::getLastError()),
        ]);

        return false;
    }

    /**
     * No provider chosen: nothing can be stored, and the null driver would
     * report success for a subscriber it dropped.
     */
    private function ready(): bool
    {
        if (filled(config('newsletter.default'))) {
            return true;
        }

        Log::error('Newsletter signup refused: NEWSLETTER_DRIVER is not set.');

        return false;
    }

    /**
     * Each provider's name fields, plus whatever stops it sending an opt-in
     * email of its own: opt-in, double or not, is decided here. MailChimp
     * and Resend drivers mark contacts subscribed themselves.
     *
     * @param  array{0?: string, 1?: string}  $name
     * @return array{0: array<string, mixed>, 1: array<string, mixed>} [properties, options]
     */
    private function attributes(array $name): array
    {
        $driver = config('newsletter.driver');
        $names = fn (string $first, string $last): array => $name ? [$first => $name[0], $last => $name[1]] : [];

        return match (true) {
            is_a($driver, NullDriver::class, true) => [[], []],
            is_a($driver, ResendDriver::class, true) => [$names('first_name', 'last_name'), []],
            is_a($driver, MailChimpDriver::class, true) => [$names('FNAME', 'LNAME'), []],
            // MailerLite nests properties under `fields`; status belongs at the top level.
            is_a($driver, MailerLiteDriver::class, true) => [$names('name', 'last_name'), ['status' => 'active']],
            is_a($driver, MailcoachDriver::class, true) => [[...$names('first_name', 'last_name'), 'skip_confirmation' => true], []],
            default => [$names('FIRSTNAME', 'LASTNAME'), []],
        };
    }

    /**
     * Checks the signature but not its expiry: resending is exactly what an
     * expired link needs.
     */
    public function resend(Request $request): RedirectResponse
    {
        abort_unless(URL::hasCorrectSignature($request), 403);

        $email = $this->signedEmail($request);

        $this->sendConfirmation($email);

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
     */
    private function signedEmail(Request $request): string
    {
        return (string) $request->query('email', '');
    }

    private function sendConfirmation(string $email): void
    {
        Notification::route('mail', $email)->notify(new NewsletterConfirmation($email));
    }
}
