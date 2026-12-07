<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->app['config']->set('inertia.testing.ensure_pages_exist', false);
    }

    public function test_the_application_returns_a_successful_response(): void
    {
        Storage::fake('public');
        $this->seed();

        $response = $this->get('/');

        $response->assertOk()->assertInertia(fn ($page) => $page
            ->component('Home/Index')
            ->has('categories', 2));
    }
}
