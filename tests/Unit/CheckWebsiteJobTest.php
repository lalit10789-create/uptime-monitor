<?php

namespace Tests\Unit;

use App\Jobs\CheckWebsiteJob;
use App\Mail\WebsiteDownMail;
use App\Models\Client;
use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CheckWebsiteJobTest extends TestCase
{
    use RefreshDatabase;

    /**
     * When the website returns HTTP 200, it should be marked as UP
     * and no email should be sent.
     */
    public function test_marks_website_as_up_when_response_is_successful(): void
    {
        Http::fake(['*' => Http::response('OK', 200)]);
        Mail::fake();

        $client  = Client::factory()->create();
        $website = Website::factory()->for($client)->create(['is_up' => true]);

        (new CheckWebsiteJob($website))->handle();

        $this->assertTrue($website->fresh()->is_up);
        $this->assertNotNull($website->fresh()->last_checked_at);
        Mail::assertNothingSent();
    }

    /**
     * When the website returns an HTTP error (5xx), it should be marked
     * as DOWN and an alert email sent to the client.
     */
    public function test_marks_website_as_down_and_sends_email_on_http_error(): void
    {
        Http::fake(['*' => Http::response('Server Error', 500)]);
        Mail::fake();

        $client  = Client::factory()->create(['email' => 'test@example.com']);
        $website = Website::factory()->for($client)->create(['is_up' => true]);

        (new CheckWebsiteJob($website))->handle();

        $this->assertFalse($website->fresh()->is_up);
        $this->assertNotNull($website->fresh()->last_error);

        Mail::assertSent(WebsiteDownMail::class, function ($mail) use ($client) {
            return $mail->hasTo($client->email);
        });
    }

    /**
     * When a website that is already DOWN stays DOWN, no additional email
     * should be sent (prevents repeated alerts every 15 minutes).
     */
    public function test_does_not_send_email_when_site_stays_down(): void
    {
        Http::fake(['*' => Http::response('Bad Gateway', 502)]);
        Mail::fake();

        $client  = Client::factory()->create();
        $website = Website::factory()->for($client)->create(['is_up' => false]);

        (new CheckWebsiteJob($website))->handle();

        Mail::assertNothingSent();
    }

    /**
     * When a connection exception is thrown (timeout, DNS failure, etc.),
     * the site should be marked DOWN and the error message stored.
     */
    public function test_marks_website_as_down_on_connection_exception(): void
    {
        Http::fake(['*' => function () {
            throw new \Illuminate\Http\Client\ConnectionException('Connection timed out');
        }]);
        Mail::fake();

        $client  = Client::factory()->create();
        $website = Website::factory()->for($client)->create(['is_up' => true]);

        (new CheckWebsiteJob($website))->handle();

        $this->assertFalse($website->fresh()->is_up);
        $this->assertStringContainsString('Connection', $website->fresh()->last_error);
        Mail::assertSent(WebsiteDownMail::class);
    }

    /**
     * When a DOWN site comes back UP, it should be updated accordingly
     * and no email should be sent (no "back online" alert in MVP).
     */
    public function test_marks_website_as_up_again_when_recovered(): void
    {
        Http::fake(['*' => Http::response('OK', 200)]);
        Mail::fake();

        $client  = Client::factory()->create();
        $website = Website::factory()->for($client)->create([
            'is_up'      => false,
            'last_error' => 'Was down',
        ]);

        (new CheckWebsiteJob($website))->handle();

        $this->assertTrue($website->fresh()->is_up);
        $this->assertNull($website->fresh()->last_error);
        Mail::assertNothingSent();
    }
}
