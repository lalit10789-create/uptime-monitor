<?php

use App\Http\Controllers\ClientController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| The SPA is served from the root. Vue Router handles all client-side
| navigation. API endpoints return JSON for the Vue frontend to consume.
|
*/

// SPA entry point — Vue.js takes over from here
Route::get('/', function () {
    return view('app');
});

// API routes — prefixed for clarity but kept in web.php since
// there is no authentication requirement for this internal tool
Route::prefix('api')->group(function () {
    Route::get('/clients', [ClientController::class, 'index']);
    Route::get('/clients/{client}/websites', [ClientController::class, 'websites']);
});
