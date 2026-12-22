<?php

namespace Modules\Newsletter\Tests\Feature;

use Mockery;
use Resend\Client;
use Resend\Contracts\Transporter;
use Resend\ValueObjects\ApiKey;
use Resend\ValueObjects\Transporter\BaseUri;
use Resend\ValueObjects\Transporter\Headers;
use Resend\ValueObjects\Transporter\Payload;
use Spatie\Newsletter\Drivers\ResendDriver;
use Spatie\Newsletter\Support\Lists;
use Tests\TestCase;

class ResendAddressTest extends TestCase
{
    /**
     * resend-php 1.22 encodes addresses itself, and so does Spatie's driver: encoded twice,
     * Resend finds no contact and every signup fails. Covers the versions composer.json allows.
     */
    public function test_an_address_is_encoded_once_in_the_request_path(): void
    {
        $paths = [];
        $connection = Mockery::mock(Transporter::class);
        $connection->shouldReceive('request')->andReturnUsing(function (Payload $payload) use (&$paths): array {
            $paths[] = $payload->toRequest(BaseUri::from('api.resend.com'), Headers::withAuthorization(ApiKey::from('re_test')))->getUri()->getPath();

            return count($paths) === 1 ? ['object' => 'contact', 'id' => 'c_1'] : ['object' => 'list', 'data' => []];
        });

        $lists = Lists::createFromConfig(['default_list_name' => 'subscribers', 'lists' => ['subscribers' => ['id' => 'seg_1']]]);
        (new ResendDriver(['client' => new Client($connection)], $lists))->hasMember('ada+news@example.com');

        $this->assertSame('/contacts/ada%2Bnews%40example.com', $paths[0]);
    }
}
