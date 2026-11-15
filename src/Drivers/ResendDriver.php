<?php

namespace Modules\Newsletter\Drivers;

use Exception;
use InvalidArgumentException;
use Resend;
use Resend\Client;
use Resend\Exceptions\ErrorException;
use Spatie\Newsletter\Drivers\Driver;
use Spatie\Newsletter\Support\Lists;

/**
 * Resend contacts, one Resend segment per newsletter list. Written in the
 * shape of Spatie's own drivers so it can move upstream unchanged.
 *
 * Emails are URL-encoded before going into request paths: the SDK doesn't.
 *
 * Properties are Resend contact fields (`first_name`, `last_name`, `properties`).
 */
class ResendDriver implements Driver
{
    protected string|false $lastError = false;

    public static function make(array $arguments, Lists $lists): self
    {
        return new self(Resend::client($arguments['api_key'] ?? ''), $lists);
    }

    public function __construct(protected Client $resend, protected Lists $lists) {}

    public function getApi(): Client
    {
        return $this->resend;
    }

    public function subscribe(string $email, array $properties = [], string $listName = '', array $options = []): array|false
    {
        return $this->tryRequest(function () use ($email, $properties, $listName, $options) {
            $segmentId = $this->getSegmentId($listName);
            $contact = $this->resend->contacts->create([...$options, ...$properties, 'email' => $email, 'unsubscribed' => false]);
            $this->resend->contacts->segments->add($contact->id, $segmentId);

            return $this->findContact($email);
        });
    }

    public function subscribeOrUpdate(string $email, array $properties = [], string $listName = '', array $options = []): array|false
    {
        return $this->tryRequest(function () use ($email, $properties, $listName, $options) {
            $segmentId = $this->getSegmentId($listName);
            $fields = [...$options, ...$properties, 'unsubscribed' => false];

            if ($existing = $this->findContact($email)) {
                $this->resend->contacts->update(rawurlencode($email), $fields);
                $id = $existing['id'];
                $inSegment = $this->inSegment($id, $segmentId);
            } else {
                $id = $this->resend->contacts->create([...$fields, 'email' => $email])->id;
                $inSegment = false;
            }

            if (! $inSegment) {
                $this->resend->contacts->segments->add($id, $segmentId);
            }

            return $this->findContact($email);
        });
    }

    /** Leaves the segment and keeps the contact, like the Brevo driver. */
    public function unsubscribe(string $email, string $listName = ''): array|false
    {
        return $this->tryRequest(function () use ($email, $listName) {
            $this->resend->contacts->segments->remove(rawurlencode($email), $this->getSegmentId($listName));

            return $this->findContact($email);
        });
    }

    public function delete(string $email, string $listName = ''): bool
    {
        return (bool) $this->tryRequest(function () use ($email) {
            $this->resend->contacts->remove(rawurlencode($email));

            return true;
        });
    }

    public function getMember(string $email, string $listName = ''): array|false
    {
        return $this->tryRequest(function () use ($email, $listName) {
            $segmentId = $this->getSegmentId($listName);
            $contact = $this->findContact($email);

            return $contact && $this->inSegment($contact['id'], $segmentId) ? $contact : false;
        });
    }

    public function hasMember(string $email, string $listName = ''): bool
    {
        return $this->getMember($email, $listName) !== false;
    }

    public function isSubscribed(string $email, string $listName = ''): bool
    {
        $contact = $this->getMember($email, $listName);

        return $contact !== false && ! ($contact['unsubscribed'] ?? false);
    }

    public function getLastError(): string|false
    {
        return $this->lastError;
    }

    public function lastActionSucceeded(): bool
    {
        return $this->lastError === false;
    }

    protected function findContact(string $email): array|false
    {
        try {
            return $this->resend->contacts->get(rawurlencode($email))->toArray();
        } catch (ErrorException $e) {
            if ($e->getErrorCode() === 404) {
                return false;
            }

            throw $e;
        }
    }

    protected function inSegment(string $contactId, string $segmentId): bool
    {
        $options = ['limit' => 100];

        do {
            $page = $this->resend->contacts->segments->list($contactId, $options);

            foreach ($page as $segment) {
                if ($segment->id === $segmentId) {
                    return true;
                }
            }

            $options['after'] = $segment->id ?? null;
        } while (($page['has_more'] ?? false) && $options['after'] !== null);

        return false;
    }

    protected function getSegmentId(string $listName): string
    {
        $list = $this->lists->findByName($listName);
        $id = $list->properties['id'] ?? null;

        if (! is_string($id) || $id === '') {
            throw new InvalidArgumentException("The Resend segment id for `{$list->getName()}` must be a non-empty string.");
        }

        return $id;
    }

    protected function tryRequest(callable $callback): mixed
    {
        try {
            $result = $callback();
            $this->lastError = false;

            return $result;
        } catch (ErrorException $exception) {
            $this->lastError = $exception->getErrorMessage();

            return false;
        } catch (InvalidArgumentException $exception) {
            throw $exception;
        } catch (Exception $exception) {
            $this->lastError = $exception->getMessage();

            return false;
        }
    }
}
