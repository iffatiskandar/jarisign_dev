<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomeTest extends TestCase
{
    public function test_home_renders_the_layout_shell(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSeeText('BIM');
        $response->assertSeeText('Learn Malaysian Sign Language, star by star.');
        $response->assertSee('data-theme-toggle', false);
        $response->assertSee('href="#main"', false);
        $response->assertSee('<h1', false);
        $response->assertSee('aria-hidden="true"', false);
    }

    public function test_theme_is_resolved_before_paint(): void
    {
        $response = $this->get('/');

        $response->assertSee('prefers-color-scheme: light', false);
        $response->assertSee("localStorage.getItem('theme')", false);
    }
}
