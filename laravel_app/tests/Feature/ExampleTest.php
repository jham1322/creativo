<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_introductory_offer_uses_one_fixed_deadline_everywhere(): void
    {
        $deadline = config('marketing.introductory_offer_ends_at');
        $response = $this->get('/');

        $response->assertOk();
        $expectedCount = Carbon::parse($deadline)->isFuture() ? 2 : 0;

        $this->assertSame(
            $expectedCount,
            substr_count($response->getContent(), 'data-countdown-deadline="'.$deadline.'"'),
        );
    }
}
