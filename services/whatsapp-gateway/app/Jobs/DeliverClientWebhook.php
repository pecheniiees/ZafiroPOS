<?php

namespace App\Jobs;

use App\Models\WebhookDelivery;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class DeliverClientWebhook implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $timeout = 20;

    public function backoff(): array
    {
        return [10, 30, 120, 300];
    }

    /**
     * Create a new job instance.
     */
    public function __construct(public int $deliveryId)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $delivery = WebhookDelivery::query()->with('endpoint')->findOrFail($this->deliveryId);
        if ($delivery->status === 'delivered' || ! $delivery->endpoint->active) {
            return;
        }

        $body = json_encode($delivery->payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $timestamp = (string) now()->timestamp;
        $signature = hash_hmac('sha256', $timestamp.'.'.$body, $delivery->endpoint->secret);
        $response = Http::withBody($body, 'application/json')->withHeaders([
            'X-Atlas-Event-Id' => $delivery->event_id,
            'X-Atlas-Timestamp' => $timestamp,
            'X-Atlas-Signature-256' => 'sha256='.$signature,
        ])->timeout(15)->post($delivery->endpoint->url);

        $delivery->increment('attempts');
        $delivery->update(['response_status' => $response->status()]);
        if (! $response->successful()) {
            throw new RuntimeException('Client webhook returned HTTP '.$response->status());
        }
        $delivery->update(['status' => 'delivered', 'delivered_at' => now(), 'last_error' => null]);
    }

    public function failed(?\Throwable $exception): void
    {
        WebhookDelivery::query()->whereKey($this->deliveryId)->update(['status' => 'failed', 'last_error' => $exception?->getMessage()]);
    }
}
