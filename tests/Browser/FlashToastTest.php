<?php

use App\Models\User;

it('shows the toast the server flashes after a save', function () {
    $this->actingAs(User::factory()->create());

    visit('/settings/profile')
        ->fill('name', 'Taylor Otwell')
        ->click('Save')
        ->assertSee('Profile updated.')
        ->assertNoJavaScriptErrors();
});

it('draws the toast in dark mode when the app is set to dark', function () {
    $this->actingAs(User::factory()->create());

    visit('/settings/appearance')
        ->click('Dark')
        ->navigate('/settings/profile')
        ->fill('name', 'Taylor Otwell')
        ->click('Save')
        ->assertSee('Profile updated.')
        ->assertPresent('[data-sonner-toaster][data-sonner-theme="dark"]');
});
