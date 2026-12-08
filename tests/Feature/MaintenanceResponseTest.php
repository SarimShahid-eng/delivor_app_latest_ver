<?php

/*
| GRK AFRIDI — 2026-12-07 — Rule 1: during maintenance the mobile API must
| answer exactly like the old Laravel 6 app:
|   JSON request      -> HTTP 404 {"error":""}   (old Handler::render, empty message)
|   non-JSON /api/*   -> HTTP 503, old "Service Unavailable" page
| Maintenance is switched on with the same payload legacy_migrate.php writes.
*/

namespace Tests\Feature;

use Tests\TestCase;

class MaintenanceResponseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->maintenanceMode()->activate(['except' => [], 'redirect' => null, 'retry' => null, 'refresh' => null, 'secret' => 'bypass-secret-123', 'status' => 503, 'template' => null]);
    }

    protected function tearDown(): void
    {
        $this->app->maintenanceMode()->deactivate();
        parent::tearDown();
    }

    public function test_api_json_request_gets_the_old_answer(): void
    {
        $this->postJson('/api/user/login', ['user_name' => 'x', 'password' => 'y'])
            ->assertStatus(404)
            ->assertExactJson(['error' => '']);
    }

    public function test_api_basic_auth_route_gets_the_old_answer(): void
    {
        $this->withHeaders(['Authorization' => 'Basic ' . base64_encode('admin:admin')])
            ->getJson('/api/user/get_policies')
            ->assertStatus(404)
            ->assertExactJson(['error' => '']);
    }

    public function test_api_non_json_request_gets_the_old_503_page(): void
    {
        $r = $this->post('/api/user/login', ['user_name' => 'x', 'password' => 'y']);
        $r->assertStatus(503);
        $this->assertStringContainsString('<title>Service Unavailable</title>', $r->getContent());
    }

    public function test_bypass_secret_opens_the_site(): void
    {
        $this->get('/bypass-secret-123')->assertRedirect('/')->assertCookie('laravel_maintenance');
    }
}
