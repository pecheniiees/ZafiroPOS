<?php

namespace App\Jobs;

use App\Models\Message;
use App\Services\ClientWebhookPublisher;
use App\Services\Whatsapp\AtlasApi;
use App\Services\Whatsapp\MetaCloudApi;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;

class SendWhatsappMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public int $timeout = 30;

    public function backoff(): array
    {
        return [10, 30, 120];
    }

    /**
     * Create a new job instance.
     */
    public function __construct(public int $messageId)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(MetaCloudApi $meta, AtlasApi $atlasApi, ClientWebhookPublisher $publisher): void
    {
        $message = Message::query()->with(['whatsappNumber', 'client'])->findOrFail($this->messageId);
        if ($message->provider_message_id || in_array($message->status, ['sent', 'delivered', 'read'], true)) {
            return;
        }

        $greenCompatible = in_array($message->whatsappNumber->provider, ['atlas_api', 'green_api'], true);
        if ($greenCompatible && $message->type === 'template') {
            $this->markFailed($message, 'unsupported_type', 'Templates are not supported by this provider.', $publisher);

            return;
        }

        $response = $greenCompatible
            ? $atlasApi->send($message, $message->whatsappNumber)
            : $meta->send($message->whatsappNumber, $this->payload($message));
        if ($response->status() === 429 || $response->serverError()) {
            throw new RuntimeException('Temporary Meta API error: '.$response->status());
        }
        if ($response->failed()) {
            $error = $response->json('error') ?: [];
            $this->markFailed($message, (string) ($error['code'] ?? $response->status()), (string) ($error['message'] ?? 'Meta API request failed'), $publisher);

            return;
        }

        $providerMessageId = $greenCompatible
            ? $response->json('idMessage')
            : $response->json('messages.0.id');
        $message->update([
            'provider_message_id' => $providerMessageId,
            'status' => 'accepted',
            'sent_at' => now(),
        ]);
        $message->statuses()->create(['status' => 'accepted', 'metadata' => ['recipient_id' => $response->json('contacts.0.wa_id'), 'provider' => $message->whatsappNumber->provider], 'occurred_at' => now()]);
        $publisher->publish($message->client, 'message.accepted', $this->eventData($message->fresh()));
    }

    public function failed(?\Throwable $exception): void
    {
        $message = Message::query()->with('client')->find($this->messageId);
        if ($message && $message->status === 'pending') {
            $this->markFailed($message, 'gateway_retry_exhausted', $exception?->getMessage() ?: 'Message delivery retries exhausted', app(ClientWebhookPublisher::class));
        }
    }

    private function payload(Message $message): array
    {
        $content = $message->content;
        $payload = ['messaging_product' => 'whatsapp', 'recipient_type' => 'individual', 'to' => $message->phone, 'type' => $message->type];
        if ($message->type === 'template') {
            $payload['template'] = [
                'name' => $content['template'],
                'language' => ['code' => $content['language']],
                'components' => empty($content['parameters']) ? [] : [[
                    'type' => 'body',
                    'parameters' => array_map(fn ($value) => ['type' => 'text', 'text' => $value], $content['parameters']),
                ]],
            ];
        } else {
            $payload[$message->type] = $content[$message->type];
        }

        return $payload;
    }

    private function markFailed(Message $message, string $code, string $error, ClientWebhookPublisher $publisher): void
    {
        $message->update(['status' => 'failed', 'error_code' => $code, 'error_message' => $error, 'failed_at' => now()]);
        $message->statuses()->create(['status' => 'failed', 'error_code' => $code, 'error_message' => $error, 'occurred_at' => now()]);
        $publisher->publish($message->client, 'message.failed', $this->eventData($message));
    }

    private function eventData(Message $message): array
    {
        return ['message_id' => $message->client_message_id, 'provider_message_id' => $message->provider_message_id, 'phone' => $message->phone, 'type' => $message->type, 'status' => $message->status];
    }
}
