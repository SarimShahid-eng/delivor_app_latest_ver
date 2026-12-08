<?php

/*
| GRK AFRIDI — 2026-12-07 — the Laravel scaffold test expected 200 on "/".
| Delivor (old and new) redirects "/" to /admin (which asks guests to log in).
*/

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_home_sends_guests_to_the_login_page(): void
    {
        $this->get('/')->assertStatus(302)->assertRedirect(url('/admin'));
    }
}
