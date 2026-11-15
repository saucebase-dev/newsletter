<?php

namespace Modules\Newsletter\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Modules\Newsletter\Filament\Pages\NewsletterSettings;
use Saucebase\Core\Filament\ModulePlugin;

class NewsletterPlugin implements Plugin
{
    use ModulePlugin;

    public function getModuleName(): string
    {
        return 'Newsletter';
    }

    public function getId(): string
    {
        return 'newsletter';
    }

    public function boot(Panel $panel): void
    {
        $panel->pages([NewsletterSettings::class]);
    }
}
