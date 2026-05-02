<?php

namespace Tests\Feature;

use App\Jobs\CheckWebsiteJob;
use App\Models\Client;
use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CheckAllWebsitesCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_dispatches_a_job_for_every_website(): void
    {
        Queue::fake();

        Client::factory()->has(Website::factory()->count(3))->create();
        Client::factory()->has(Website::factory()->count(2))->create();

        $this->artisan('monitor:check-all')->assertSuccessful();

        Queue::assertPushed(CheckWebsiteJob::class, 5);
    }

    public function test_jobs_are_dispatched_to_monitoring_queue(): void
    {
        Queue::fake();

        Client::factory()->has(Website::factory()->count(1))->create();

        $this->artisan('monitor:check-all');

        Queue::assertPushedOn('monitoring', CheckWebsiteJob::class);
    }

    public function test_command_outputs_dispatch_count(): void
    {
        Queue::fake();

        Client::factory()->has(Website::factory()->count(4))->create();

        $this->artisan('monitor:check-all')
            ->expectsOutput('Dispatched 4 website check jobs.')
            ->assertSuccessful();
    }

    public function test_command_succeeds_with_no_websites(): void
    {
        Queue::fake();

        $this->artisan('monitor:check-all')
            ->expectsOutput('Dispatched 0 website check jobs.')
            ->assertSuccessful();

        Queue::assertNothingPushed();
    }
}
