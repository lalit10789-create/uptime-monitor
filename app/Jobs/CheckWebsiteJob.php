<?php

namespace App\Jobs;

use App\Mail\WebsiteDownMail;
use App\Models\Website;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Checks a single website's availability.
 *
 * Dispatched by the CheckAllWebsitesCommand every 15 minutes.
 * Using individual queued jobs means hundreds of websites are checked
 * concurrently (via Redis queue workers) rather than sequentially,
 * which satisfies the scalability requirement.
 */
class CheckWebsiteJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Retry once if the job itself fails (not the HTTP check).
     */
    public int $tries = 2;

    /**
     * Timeout for the entire job (generous to accommodate slow sites).
     */
    public int $timeout = 30;

    public function __construct(
        public readonly Website $website,
    ) {}

    public function handle(): void
    {
        $timeoutSeconds = (int) config('monitoring.timeout_seconds', 10);

        try {
            $response = Http::timeout($timeoutSeconds)
                ->withOptions(['verify' => true])
                ->get($this->website->url);

            $isUp = $response->successful();
            $error = $isUp ? null : "HTTP {$response->status()} returned from {$this->website->url}";

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            $isUp  = false;
            $error = "Connection failed: {$e->getMessage()}";
        } catch (\Exception $e) {
            $isUp  = false;
            $error = "Unexpected error: {$e->getMessage()}";
        }

        $wasUp = $this->website->is_up;

        // Persist the check result
        $this->website->update([
            'is_up'           => $isUp,
            'last_checked_at' => now(),
            'last_error'      => $error,
        ]);

        // Only alert when the site transitions from UP -> DOWN
        // This prevents repeated emails every 15 minutes while the site stays down
        if (! $isUp && $wasUp) {
            $this->sendDownAlert($error);
        }

        Log::info('Website check completed', [
            'url'    => $this->website->url,
            'is_up'  => $isUp,
            'client' => $this->website->client->email,
        ]);
    }

    private function sendDownAlert(?string $error): void
    {
        try {
            Mail::to($this->website->client->email)
                ->send(new WebsiteDownMail($this->website));

            Log::warning('Down alert sent', [
                'url'    => $this->website->url,
                'client' => $this->website->client->email,
                'error'  => $error,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to send down alert email', [
                'url'    => $this->website->url,
                'client' => $this->website->client->email,
                'error'  => $e->getMessage(),
            ]);
        }
    }
}
