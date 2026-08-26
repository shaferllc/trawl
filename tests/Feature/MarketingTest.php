<?php

it('renders the marketing home page', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('scrape, enrich')
        ->assertSee('Start for free');
});

it('renders the pricing page with all plans', function () {
    $this->get('/pricing')
        ->assertOk()
        ->assertSee('$149')
        ->assertSee('$949')
        ->assertSee('Most popular');
});

it('renders the docs page', function () {
    $this->get('/docs')
        ->assertOk()
        ->assertSee('API documentation')
        ->assertSee('/v1/scrape');
});
