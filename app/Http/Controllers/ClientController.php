<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\JsonResponse;

class ClientController extends Controller
{
    /**
     * Return all clients (id + email) for the dropdown.
     *
     * At hundreds of clients this remains fast because we only
     * select the two columns we actually need.
     */
    public function index(): JsonResponse
    {
        $clients = Client::orderBy('email')
            ->select(['id', 'email'])
            ->get();

        return response()->json($clients);
    }

    /**
     * Return a single client's websites.
     *
     * The route model binding resolves :client automatically.
     */
    public function websites(Client $client): JsonResponse
    {
        $websites = $client->websites()
            ->select(['id', 'url', 'is_up', 'last_checked_at'])
            ->orderBy('url')
            ->get();

        return response()->json($websites);
    }
}
