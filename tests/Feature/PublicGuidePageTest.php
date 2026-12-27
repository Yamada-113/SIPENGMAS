<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicGuidePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_shows_role_guides_without_login_and_has_an_empty_guide_message(): void
    {
        $this->withoutVite();

        $this->get('/')
            ->assertOk()
            ->assertSee('Panduan')
            ->assertSee('Pengusul')
            ->assertSee('Admin')
            ->assertSee('Wakil Dekan')
            ->assertSee('Panduan belum tersedia.')
            ->assertSee('name="viewport"', false)
            ->assertSee('overflow-wrap: anywhere', false);
    }
}
