<?php

namespace Modules\Newsletter\Providers;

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
}
