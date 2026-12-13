<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QaVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_application_health_endpoint_returns_ok_status(): void
    {
        $response = $this->get('/health');
        $response->assertStatus(200);
    }

    public function test_landing_page_loads_without_server_error(): void
    {
        $response = $this->get('/');
        $this->assertLessThan(500, $response->status());
    }
}
