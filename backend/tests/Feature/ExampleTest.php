<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Smoke test verifying the Laravel API healthcheck endpoint responds successfully.
 */
class ExampleTest extends TestCase
{
    /**
     * This backend uses API-only routing (`bootstrap/app.php`) with `/up`
     * configured as the healthcheck endpoint instead of a web `/` view.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/up');

        $response->assertStatus(200);
    }
}
