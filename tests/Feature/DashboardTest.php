<?php

it('redirects guests from the dashboard to login', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

it('shows the dashboard to verified users', function () {
    $this->actingAs(orgUser());

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Dashboard')
        ->assertSee('Credits used');
});

it('lets a user reach the api keys and billing pages', function () {
    $this->actingAs(orgUser());

    $this->get(route('api-keys'))->assertOk()->assertSee('API keys');
    $this->get(route('billing'))->assertOk()->assertSee('Demo mode');
});
