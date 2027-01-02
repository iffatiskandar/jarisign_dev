<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Tests\TestCase;

class HomeTest extends TestCase
{
    public function test_home_renders_the_layout_shell(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSeeText('JariSign');
        $response->assertSeeText('Learning Malaysian Sign Language, made accessible.');
        $response->assertSee('data-theme-toggle', false);
        $response->assertSeeInOrder([
            'data-theme-toggle',
            'href="'.route('library.index').'"',
            'href="'.route('register').'"',
            'href="'.route('login').'"',
        ], false);
        $response->assertSee('href="#main"', false);
        $response->assertSee('<h1', false);
        $response->assertSee('aria-hidden="true"', false);
    }

    public function test_theme_is_resolved_before_paint(): void
    {
        $response = $this->get('/');

        $response->assertSee("stored === 'dark'", false);
        $response->assertSee("localStorage.getItem('theme')", false);
    }

    public function test_production_urls_are_forced_to_https(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        (new AppServiceProvider($this->app))->boot();

        $this->assertStringStartsWith('https://', route('library.index'));
    }

    public function test_forwarded_https_scheme_produces_https_asset_urls(): void
    {
        $response = $this->withHeader('X-Forwarded-Proto', 'https')->get('/');

        $response->assertOk();
        $response->assertSee('https://localhost:8000/build/', false);
        $response->assertDontSee('http://localhost:8000/build/', false);
    }
}
