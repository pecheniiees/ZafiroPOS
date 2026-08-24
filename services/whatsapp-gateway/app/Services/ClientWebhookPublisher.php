<?php

namespace App\Services;

use App\Jobs\DeliverClientWebhook;
use App\Models\Client;
use Illuminate\Support\Str;

class ClientWebhookPublisher
{
    public function publish(Client $client, string $event, array $data): void
    {
        $endpoint = $client->webhookEndpoint()->where('active', true)->first();
        if (! $endpoint) {
            return;
        }

        $delivery = $endpoint->deliveries()->create([
            'event_id' => (string) Str::uuid(),
            'event' => $event,
            'payload' => ['event' => $event, 'data' => $data],
            'status' => 'pending',
        ]);
        DeliverClientWebhook::dispatch($delivery->id);
    }
}
