<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('websites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('url');
            $table->boolean('is_up')->default(true);
            $table->timestamp('last_checked_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();

            // Prevent duplicate URLs per client
            $table->unique(['client_id', 'url']);

            // Index for monitoring queries (fetching all sites to check)
            $table->index('last_checked_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('websites');
    }
};
