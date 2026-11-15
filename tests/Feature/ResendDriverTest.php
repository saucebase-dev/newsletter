<?php

namespace Modules\Newsletter\Tests\Feature;

use InvalidArgumentException;
use Modules\Newsletter\Drivers\ResendDriver;
use Resend\Client;
use Resend\Contracts\Transporter;
use Resend\Exceptions\ErrorException;
use Resend\ValueObjects\ApiKey;
use Resend\ValueObjects\Transporter\BaseUri;
use Resend\ValueObjects\Transporter\Headers;
use Resend\ValueObjects\Transporter\Payload;
use Spatie\Newsletter\Support\Lists;
use Tests\TestCase;

class ResendDriverTest extends TestCase
{
    private const SEGMENT = 'seg_1';

    /** @var list<string> "METHOD path body" of every request sent */
    private array $sent = [];

    /** @var list<string> request targets, query string included */
    private array $targets = [];

    /** @var array<string, array|ErrorException|\Closure> "METHOD path" => response */
    private array $routes = [];

    private function driver(string $segment = self::SEGMENT): ResendDriver
    {
        $transporter = new class($this->sent, $this->routes, $this->targets) implements Transporter
        {
            public function __construct(private array &$sent, private array &$routes, private array &$targets) {}

            public function request(Payload $payload): array
            {
                $request = $payload->toRequest(BaseUri::from('api.resend.com'), Headers::withAuthorization(ApiKey::from('re_test')));
                // Decoded, so a route reads as the address; an unencoded `#` cuts the path short and misses.
                $key = $request->getMethod().' '.rawurldecode($request->getUri()->getPath());
                $this->targets[] = rawurldecode($request->getRequestTarget());
                $body = (string) $request->getBody();
                $this->sent[] = trim($key.' '.(in_array($body, ['[]', '{}'], true) ? '' : $body));

                $response = $this->routes[$key] ?? throw new \LogicException("Unexpected request: {$key}");
                $response = $response instanceof \Closure ? $response() : $response;

                return $response instanceof ErrorException ? throw $response : $response;
            }
        };

        $lists = Lists::createFromConfig([
            'default_list_name' => 'subscribers',
            'lists' => ['subscribers' => ['id' => $segment]],
        ]);

        return new ResendDriver(new Client($transporter), $lists);
    }

    private function contact(bool $unsubscribed = false): array
    {
        return ['object' => 'contact', 'id' => 'c_1', 'email' => 'ada@example.com', 'first_name' => 'Ada', 'unsubscribed' => $unsubscribed];
    }

    private function segments(string ...$ids): array
    {
        return ['object' => 'list', 'data' => array_map(fn ($id) => ['object' => 'segment', 'id' => $id], $ids)];
    }

    private function notFound(): ErrorException
    {
        return new ErrorException(['statusCode' => 404, 'name' => 'not_found', 'message' => 'Contact not found']);
    }

    public function test_subscribe_or_update_creates_a_new_contact_and_adds_it_to_the_segment(): void
    {
        $lookups = [$this->notFound(), $this->contact()];
        $this->routes = [
            // Unknown on the first lookup, stored on the re-read after writing.
            'GET /contacts/ada@example.com' => function () use (&$lookups) {
                return array_shift($lookups);
            },
            'POST /contacts' => ['object' => 'contact', 'id' => 'c_1'],
            'POST /contacts/c_1/segments/seg_1' => ['id' => 'seg_1'],
        ];

        $result = $this->driver()->subscribeOrUpdate('ada@example.com', ['first_name' => 'Ada']);

        $this->assertSame('c_1', $result['id']);
        $this->assertContains('POST /contacts {"first_name":"Ada","unsubscribed":false,"email":"ada@example.com"}', $this->sent);
        $this->assertContains('POST /contacts/c_1/segments/seg_1', $this->sent);
    }

    public function test_subscribe_or_update_updates_an_existing_contact_and_skips_a_segment_it_is_in(): void
    {
        $this->routes = [
            'GET /contacts/ada@example.com' => $this->contact(unsubscribed: true),
            'PATCH /contacts/ada@example.com' => ['object' => 'contact', 'id' => 'c_1'],
            'GET /contacts/c_1/segments' => $this->segments('seg_1'),
        ];

        $result = $this->driver()->subscribeOrUpdate('ada@example.com', ['first_name' => 'Ada']);

        $this->assertSame('ada@example.com', $result['email']);
        $this->assertContains('PATCH /contacts/ada@example.com {"first_name":"Ada","unsubscribed":false}', $this->sent);
        $this->assertNotContains('POST /contacts/c_1/segments/seg_1', $this->sent);
    }

    public function test_subscribe_only_creates(): void
    {
        $this->routes = [
            'POST /contacts' => ['object' => 'contact', 'id' => 'c_1'],
            'POST /contacts/c_1/segments/seg_1' => ['id' => 'seg_1'],
            'GET /contacts/ada@example.com' => $this->contact(),
        ];

        $this->assertSame('c_1', $this->driver()->subscribe('ada@example.com')['id']);
        $this->assertSame('POST /contacts {"email":"ada@example.com","unsubscribed":false}', $this->sent[0]);
    }

    /** Same as the Brevo driver: leave the list, keep the contact. */
    public function test_unsubscribe_removes_the_contact_from_the_segment_only(): void
    {
        $this->routes = [
            'DELETE /contacts/ada@example.com/segments/seg_1' => ['id' => 'seg_1', 'deleted' => true],
            'GET /contacts/ada@example.com' => $this->contact(),
        ];

        $this->assertSame('c_1', $this->driver()->unsubscribe('ada@example.com')['id']);
        $this->assertSame(['DELETE /contacts/ada@example.com/segments/seg_1', 'GET /contacts/ada@example.com'], $this->sent);
    }

    public function test_delete_removes_the_contact(): void
    {
        $this->routes = ['DELETE /contacts/ada@example.com' => ['object' => 'contact', 'id' => 'c_1', 'deleted' => true]];

        $this->assertTrue($this->driver()->delete('ada@example.com'));
    }

    public function test_membership_and_subscription(): void
    {
        $this->routes = [
            'GET /contacts/ada@example.com' => $this->contact(),
            'GET /contacts/c_1/segments' => $this->segments('seg_other', 'seg_1'),
        ];
        $driver = $this->driver();

        $this->assertTrue($driver->hasMember('ada@example.com'));
        $this->assertTrue($driver->isSubscribed('ada@example.com'));

        $this->routes['GET /contacts/c_1/segments'] = $this->segments('seg_other');
        $this->assertFalse($driver->getMember('ada@example.com'));
        $this->assertFalse($driver->isSubscribed('ada@example.com'));
    }

    public function test_an_unsubscribed_contact_in_the_segment_is_not_subscribed(): void
    {
        $this->routes = [
            'GET /contacts/ada@example.com' => $this->contact(unsubscribed: true),
            'GET /contacts/c_1/segments' => $this->segments('seg_1'),
        ];

        $this->assertTrue($this->driver()->hasMember('ada@example.com'));
        $this->assertFalse($this->driver()->isSubscribed('ada@example.com'));
    }

    /** `#` and `?` are valid in an email's local part; unencoded they cut the URL short. */
    public function test_emails_are_encoded_in_request_paths(): void
    {
        $this->routes = [
            'DELETE /contacts/ada#tag?x@example.com' => ['object' => 'contact', 'id' => 'c_1', 'deleted' => true],
            'DELETE /contacts/ada#tag?x@example.com/segments/seg_1' => ['id' => 'seg_1', 'deleted' => true],
            'GET /contacts/ada#tag?x@example.com' => $this->contact(),
        ];
        $driver = $this->driver();

        $this->assertTrue($driver->delete('ada#tag?x@example.com'));
        $this->assertNotFalse($driver->unsubscribe('ada#tag?x@example.com'));
    }

    public function test_membership_follows_segment_pages(): void
    {
        $pages = [
            [...$this->segments('seg_other'), 'has_more' => true],
            [...$this->segments('seg_1'), 'has_more' => false],
        ];
        $this->routes = [
            'GET /contacts/ada@example.com' => $this->contact(),
            'GET /contacts/c_1/segments' => function () use (&$pages) {
                return array_shift($pages);
            },
        ];

        $this->assertTrue($this->driver()->hasMember('ada@example.com'));
        $this->assertSame('/contacts/c_1/segments?limit=100&after=seg_other', end($this->targets));
    }

    public function test_an_unknown_contact_is_not_a_member(): void
    {
        $this->routes = ['GET /contacts/ada@example.com' => $this->notFound()];
        $driver = $this->driver();

        $this->assertFalse($driver->getMember('ada@example.com'));
        $this->assertTrue($driver->lastActionSucceeded(), 'a 404 is an answer, not an error');
    }

    public function test_api_errors_return_false_and_keep_the_message(): void
    {
        $this->routes = ['DELETE /contacts/ada@example.com' => new ErrorException(['statusCode' => 500, 'name' => 'internal_server_error', 'message' => 'boom'])];
        $driver = $this->driver();

        $this->assertFalse($driver->delete('ada@example.com'));
        $this->assertSame('boom', $driver->getLastError());
    }

    public function test_a_missing_segment_id_is_a_config_error(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->driver(segment: '')->subscribe('ada@example.com');
    }
}
