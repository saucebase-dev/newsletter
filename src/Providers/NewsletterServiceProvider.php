<?php

namespace Modules\Newsletter\Providers;

use Inertia\Inertia;
use Saucebase\Core\Providers\ModuleServiceProvider;

class NewsletterServiceProvider extends ModuleServiceProvider
{
    protected array $providers = [];

    /**
     * spatie/laravel-newsletter merges its own defaults (Mailcoach driver) into
     * the same "newsletter" key, so a merge would keep its driver. Overwrite it.
     */
    protected function registerConfig(): void
    {
        parent::registerConfig();

        $this->replaceConfig('config/config.php', 'newsletter');
    }

    /** The signup section stays hidden until a provider is chosen. */
    protected function shareInertiaData(): void
    {
        Inertia::share('newsletter.enabled', fn (): bool => filled(config('newsletter.default')));
    }
}
