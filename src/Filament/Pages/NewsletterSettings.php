<?php

namespace Modules\Newsletter\Filament\Pages;

use BackedEnum;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Modules\Newsletter\Settings\NewsletterSettings as Settings;
use Saucebase\Core\Filament\Pages\SettingsPage;

class NewsletterSettings extends SettingsPage
{
    /** Settings' bottom: 90 API tokens, 95 Newsletter, 100 Coming Soon, 110 Admin theme. */
    protected static ?int $navigationSort = 95;

    protected static string $settings = Settings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    public static function getNavigationLabel(): string
    {
        return __('Newsletter');
    }

    public function getTitle(): string
    {
        return __('Newsletter');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Toggle::make('double_opt_in')
                ->label(__('Double opt-in'))
                ->helperText(__('Send a confirmation link before adding a subscriber. Some countries require it.'))
                ->live(),
            Toggle::make('skip_for_verified_users')
                ->label(__('Skip confirmation for verified users'))
                ->helperText(__('A signed-in user with a verified email, subscribing that email, is added straight away.'))
                ->visible(fn (Get $get): bool => (bool) $get('double_opt_in')),
        ]);
    }
}
