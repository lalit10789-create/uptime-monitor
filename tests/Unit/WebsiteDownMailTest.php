<?php

namespace Tests\Unit;

use App\Mail\WebsiteDownMail;
use App\Models\Client;
use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsiteDownMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_mail_has_correct_subject(): void
    {
        $client  = Client::factory()->create();
        $website = Website::factory()->for($client)->create(['url' => 'https://example.com']);

        $mailable = new WebsiteDownMail($website);

        $mailable->assertHasSubject('https://example.com is down!');
    }

    public function test_mail_is_sent_from_do_not_reply_address(): void
    {
        config(['mail.from.address' => 'do-not-reply@example.com']);

        $client  = Client::factory()->create();
        $website = Website::factory()->for($client)->create();

        $mailable = new WebsiteDownMail($website);

        $mailable->assertFrom('do-not-reply@example.com');
    }

    public function test_mail_contains_website_url_in_body(): void
    {
        $client  = Client::factory()->create();
        $website = Website::factory()->for($client)->create(['url' => 'https://mysite.com']);

        $mailable = new WebsiteDownMail($website);

        $mailable->assertSeeInHtml('https://mysite.com is down!');
    }
}
