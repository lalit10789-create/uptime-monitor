<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientApiTest extends TestCase
{
    use RefreshDatabase;

    // ── GET /api/clients ──────────────────────────────────────────────────

    public function test_returns_all_clients_ordered_by_email(): void
    {
        Client::factory()->create(['email' => 'zebra@example.com']);
        Client::factory()->create(['email' => 'apple@example.com']);
        Client::factory()->create(['email' => 'mango@example.com']);

        $response = $this->getJson('/api/clients');

        $response->assertOk()
            ->assertJsonCount(3)
            ->assertJsonPath('0.email', 'apple@example.com')
            ->assertJsonPath('2.email', 'zebra@example.com');
    }

    public function test_clients_response_only_includes_id_and_email(): void
    {
        Client::factory()->create();

        $response = $this->getJson('/api/clients');

        $response->assertOk()
            ->assertJsonStructure([['id', 'email']]);

        // created_at / updated_at should NOT be exposed in the dropdown payload
        $this->assertArrayNotHasKey('created_at', $response->json(0));
        $this->assertArrayNotHasKey('updated_at', $response->json(0));
    }

    public function test_returns_empty_array_when_no_clients_exist(): void
    {
        $this->getJson('/api/clients')
            ->assertOk()
            ->assertExactJson([]);
    }

    // ── GET /api/clients/{client}/websites ────────────────────────────────

    public function test_returns_websites_for_specific_client(): void
    {
        $client = Client::factory()
            ->has(Website::factory()->count(3))
            ->create();

        $this->getJson("/api/clients/{$client->id}/websites")
            ->assertOk()
            ->assertJsonCount(3);
    }

    public function test_websites_response_structure_is_correct(): void
    {
        $client  = Client::factory()->create();
        $website = Website::factory()->for($client)->create([
            'url'   => 'https://example.com',
            'is_up' => true,
        ]);

        $this->getJson("/api/clients/{$client->id}/websites")
            ->assertOk()
            ->assertJsonStructure([['id', 'url', 'is_up', 'last_checked_at']]);
    }

    public function test_does_not_return_websites_from_other_clients(): void
    {
        $clientA = Client::factory()->has(Website::factory()->count(2))->create();
        $clientB = Client::factory()->has(Website::factory()->count(5))->create();

        $this->getJson("/api/clients/{$clientA->id}/websites")
            ->assertOk()
            ->assertJsonCount(2);
    }

    public function test_returns_404_for_non_existent_client(): void
    {
        $this->getJson('/api/clients/9999/websites')
            ->assertNotFound();
    }

    public function test_websites_are_ordered_alphabetically_by_url(): void
    {
        $client = Client::factory()->create();
        Website::factory()->for($client)->create(['url' => 'https://zebra.com']);
        Website::factory()->for($client)->create(['url' => 'https://apple.com']);

        $response = $this->getJson("/api/clients/{$client->id}/websites");

        $response->assertOk();
        $this->assertEquals('https://apple.com', $response->json('0.url'));
        $this->assertEquals('https://zebra.com', $response->json('1.url'));
    }
}
