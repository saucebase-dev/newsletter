<?php

namespace Modules\Newsletter\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Newsletter\Filament\Pages\NewsletterSettings as SettingsPage;
use Modules\Newsletter\Settings\NewsletterSettings;
use Tests\TestCase;

class NewsletterSettingsTest extends TestCase
{
    use RefreshDatabase;

    /** Between API tokens (90) and Coming Soon (100). */
    public function test_its_place_in_settings(): void
    {
        $this->assertSame(95, (new \ReflectionProperty(SettingsPage::class, 'navigationSort'))->getValue());
    }

    /** Safe defaults: double opt-in on. */
    public function test_defaults(): void
    {
        $settings = app(NewsletterSettings::class);

        $this->assertTrue($settings->double_opt_in);
        $this->assertTrue($settings->skip_for_verified_users);
    }

    public function test_settings_managers_can_save(): void
    {
        $user = $this->createUser();
        $user->givePermissionTo(['access admin panel', 'manage settings']);
        $this->actingAs($user);
        $this->get(SettingsPage::getUrl())->assertOk();

        Livewire::test(SettingsPage::class)
            ->fillForm(['skip_for_verified_users' => false])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertFalse((new NewsletterSettings)->skip_for_verified_users);

        Livewire::test(SettingsPage::class)->fillForm(['double_opt_in' => false])->call('save')->assertHasNoFormErrors();
        $this->assertFalse((new NewsletterSettings)->double_opt_in);
    }

    /** The skip only means something while double opt-in is on. */
    public function test_the_verified_skip_hides_without_double_opt_in(): void
    {
        $user = $this->createUser();
        $user->givePermissionTo(['access admin panel', 'manage settings']);
        $this->actingAs($user);

        Livewire::test(SettingsPage::class)
            ->assertFormFieldVisible('skip_for_verified_users')
            ->fillForm(['double_opt_in' => false])
            ->assertFormFieldHidden('skip_for_verified_users');
    }

    public function test_panel_access_alone_does_not_allow_managing_it(): void
    {
        $user = $this->createUser();
        $user->givePermissionTo('access admin panel');

        $this->actingAs($user)->get(SettingsPage::getUrl())->assertForbidden();
    }
}
