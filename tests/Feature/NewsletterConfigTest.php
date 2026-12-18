<?php

namespace Modules\Newsletter\Tests\Feature;

use InvalidArgumentException;
use Modules\Newsletter\Drivers\ResendDriver;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Newsletter\Drivers\BrevoDriver;
use Spatie\Newsletter\Drivers\MailChimpDriver;
use Spatie\Newsletter\Drivers\MailcoachDriver;
use Spatie\Newsletter\Drivers\MailerLiteDriver;
use Spatie\Newsletter\Drivers\NullDriver;
use Tests\TestCase;

class NewsletterConfigTest extends TestCase
{
    /** @var array<string, string|null> */
    private array $original = [];

    protected function tearDown(): void
    {
        foreach ($this->original as $key => $value) {
            $this->setEnv($key, $value);
        }

        parent::tearDown();
    }

    private function setEnv(string $key, ?string $value): void
    {
        $this->original[$key] ??= $_ENV[$key] ?? null;

        if ($value === null) {
            unset($_ENV[$key], $_SERVER[$key]);
            putenv($key);
        } else {
            $_ENV[$key] = $_SERVER[$key] = $value;
            putenv("{$key}={$value}");
        }
    }

    /** @param array<string, string|null> $env */
    private function load(array $env): array
    {
        foreach ($env as $key => $value) {
            $this->setEnv($key, $value);
        }

        return require module_path('Newsletter', 'config/config.php');
    }

    /**
     * @return array<string, array{0: string, 1: class-string}>
     */
    public static function driverProvider(): array
    {
        return [
            'brevo' => ['brevo', BrevoDriver::class],
            'resend' => ['resend', ResendDriver::class],
            'mailchimp' => ['mailchimp', MailChimpDriver::class],
            'mailerlite' => ['mailerlite', MailerLiteDriver::class],
            'mailcoach' => ['mailcoach', MailcoachDriver::class],
            'none' => ['none', NullDriver::class],
        ];
    }

    /** @param class-string $class */
    #[DataProvider('driverProvider')]
    public function test_a_driver_name_resolves_to_its_class(string $name, string $class): void
    {
        $config = $this->load([
            'NEWSLETTER_DRIVER' => $name,
            'NEWSLETTER_API_KEY' => 'k',
            'NEWSLETTER_ENDPOINT' => 'e',
            'NEWSLETTER_LIST_ID' => '7',
        ]);

        $this->assertSame($class, $config['driver']);
        $this->assertSame(['api_key' => 'k', 'endpoint' => 'e'], $config['driver_arguments']);
        $this->assertSame('7', $config['lists']['subscribers']['id']);
    }

    /**
     * No provider is guessed: a guessed one gets another provider's key and fails
     * every signup. Unset boots on the null driver, and `default` says it isn't set up.
     *
     * @return array<string, array{0: string|null}>
     */
    public static function unsetProvider(): array
    {
        return ['unset' => [null], 'empty' => ['']];
    }

    #[DataProvider('unsetProvider')]
    public function test_no_driver_is_the_default(?string $value): void
    {
        $config = $this->load(['NEWSLETTER_DRIVER' => $value]);

        $this->assertNull($config['default']);
        $this->assertSame(NullDriver::class, $config['driver']);
    }

    /** Spatie-style: a class works too, so a custom driver can be picked. */
    public function test_a_driver_class_is_accepted(): void
    {
        $this->assertSame(ResendDriver::class, $this->load(['NEWSLETTER_DRIVER' => ResendDriver::class])['driver']);
    }

    public function test_a_class_that_is_not_a_driver_fails_loudly(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->load(['NEWSLETTER_DRIVER' => \stdClass::class]);
    }

    public function test_an_unknown_name_fails_loudly(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('NEWSLETTER_DRIVER');

        $this->load(['NEWSLETTER_DRIVER' => 'sendgrid']);
    }
}
