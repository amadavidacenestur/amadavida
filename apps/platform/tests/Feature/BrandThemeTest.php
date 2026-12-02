<?php

use App\Models\User;

test('the platform renders the light brand even with an old dark appearance cookie', function () {
    $this->withUnencryptedCookie('appearance', 'dark')
        ->get(route('login'))
        ->assertOk()
        ->assertSee('<meta name="color-scheme" content="light">', false)
        ->assertSee('brand/logo.webp')
        ->assertDontSee('prefers-color-scheme');
});

test('the theme selector is removed from account settings', function () {
    $this->actingAs(User::factory()->create())
        ->get('/settings/appearance')
        ->assertNotFound();
});
