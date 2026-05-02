<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Website;
use Illuminate\Database\Seeder;

/**
 * Seeds the database with sample clients and their monitored websites.
 *
 * Per the spec: "Client information will be manually entered into the
 * database during deployment." This seeder represents that process,
 * providing a realistic starting dataset.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $clients = [
            [
                'email'    => 'alice@acmecorp.com',
                'websites' => [
                    'https://acmecorp.com',
                    'https://shop.acmecorp.com',
                    'https://blog.acmecorp.com',
                ],
            ],
            [
                'email'    => 'bob@techstartup.io',
                'websites' => [
                    'https://techstartup.io',
                    'https://api.techstartup.io',
                    'https://docs.techstartup.io',
                    'https://status.techstartup.io',
                ],
            ],
            [
                'email'    => 'carol@designagency.co',
                'websites' => [
                    'https://designagency.co',
                    'https://portfolio.designagency.co',
                ],
            ],
            [
                'email'    => 'dave@ecommerce-giant.com',
                'websites' => [
                    'https://ecommerce-giant.com',
                    'https://checkout.ecommerce-giant.com',
                    'https://cdn.ecommerce-giant.com',
                    'https://admin.ecommerce-giant.com',
                    'https://api.ecommerce-giant.com',
                ],
            ],
        ];

        foreach ($clients as $clientData) {
            $client = Client::create(['email' => $clientData['email']]);

            foreach ($clientData['websites'] as $url) {
                Website::create([
                    'client_id' => $client->id,
                    'url'       => $url,
                ]);
            }
        }
    }
}
