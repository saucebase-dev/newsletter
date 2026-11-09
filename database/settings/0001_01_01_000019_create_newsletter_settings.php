<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('newsletter.double_opt_in', true);
        $this->migrator->add('newsletter.skip_for_verified_users', true);
    }
};
