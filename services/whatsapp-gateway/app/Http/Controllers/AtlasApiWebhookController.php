<?php

namespace App\Http\Controllers;

use App\Models\IncomingMessage;
use App\Models\Message;
use App\Models\WhatsappNumber;
use App\Services\ClientWebhookPublisher;
use App\Services\Whatsapp\AtlasApi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AtlasApiWebhookController extends Controller
{
    public function __invoke(Request $request, WhatsappNumber $whatsappNumber, ClientWebhookPublisher $publisher, AtlasApi $atlasApi): JsonResponse
    {
        abort_unless(in_array($whatsappNumber->provider, ['atlas_api', 'green_api'], true) && $whatsappNumber->status === 'active', 404);
        $provided = (string) ($request->header('Authorization') ?: $request->header('X-Webhook-Token'));
        $provided = str_starts_with($provided, 'Bearer ') ? substr($provided, 7) : $provided;
        abort_unless(hash_equals((string) $whatsappNumber->provider_webhook_token, $provided), 401);

        $payload = $request->all();
        $type = (string) ($payload['typeWebhook'] ?? '');
        if ($type === 'incomingMessageReceived') {
            $this->chatMessage($payload, $whatsappNumber, $publisher, $atlasApi, 'incoming');
        } elseif ($type === 'outgoingMessageReceived') {
            $this->chatMessage($payload, $whatsappNumber, $publisher, $atlasApi, 'outgoing');
        } elseif ($type === 'outgoingMessageStatus') {
            $this->status($payload, $publisher);
        }

        return response()->json(['received' => true]);
    }

    private function chatMessage(array $payload, WhatsappNumber $number, ClientWebhookPublisher $publisher, AtlasApi $atlasApi, string $direction): void
    {
        $providerId = (string) ($payload['idMessage'] ?? '');
        $chat = $direction === 'outgoing'
            ? (string) data_get($payload, 'senderData.chatId', '')
            : (string) data_get($payload, 'senderData.sender', '');
        $phone = preg_replace('/\D+/', '', explode('@', $chat)[0]);
        if ($providerId === '' || $phone === '') {
            return;
        }

        $messageData = (array) ($payload['messageData'] ?? []);
        $type = $this->incomingType($messageData);
        $customerName = data_get($payload, 'senderData.chatName') ?: data_get($payload, 'senderData.senderName');
        if ($direction === 'outgoing' && (str_ends_with($chat, '@lid') || str_ends_with($chat, '@g.us'))) {
            $contact = $atlasApi->call($number, 'getContactInfo', 'POST', ['chatId' => $chat]);
            $customerName = $contact->successful()
                ? ($contact->json('contactName') ?: $contact->json('name') ?: $customerName)
                : $customerName;
        }
        $receivedAt = Carbon::createFromTimestamp((int) ($payload['timestamp'] ?? now()->timestamp));
        $incoming = IncomingMessage::query()->firstOrCreate(
            ['provider_message_id' => $providerId],
            ['client_id' => $number->client_id, 'whatsapp_number_id' => $number->id, 'phone' => $phone, 'type' => $type, 'content' => $payload, 'received_at' => $receivedAt],
        );
        if (! $incoming->wasRecentlyCreated) {
            return;
        }

        $publisher->publish($number->client, 'message.received', [
            'phone' => $phone,
            'message_id' => $providerId,
            'type' => $type,
            'text' => $this->text($messageData),
            'direction' => $direction,
            'chat_id' => $chat,
            'is_lid' => str_ends_with($chat, '@lid'),
            'is_group' => str_ends_with($chat, '@g.us'),
            'content' => $messageData,
            'timestamp' => $receivedAt->timestamp,
            'customer_name' => $customerName,
        ]);
    }

    private function status(array $payload, ClientWebhookPublisher $publisher): void
    {
        $message = Message::query()->with('client')->where('provider_message_id', (string) ($payload['idMessage'] ?? ''))->first();
        if (! $message) {
            return;
        }
        $status = match ((string) ($payload['status'] ?? '')) {
            'sent' => 'sent',
            'delivered' => 'delivered',
            'read' => 'read',
            'failed', 'noAccount', 'notInGroup' => 'failed',
            default => null,
        };
        if (! $status) {
            return;
        }
        $occurredAt = Carbon::createFromTimestamp((int) ($payload['timestamp'] ?? now()->timestamp));
        $history = $message->statuses()->firstOrCreate(
            ['status' => $status, 'occurred_at' => $occurredAt],
            ['error_message' => $status === 'failed' ? (string) ($payload['status'] ?? 'Provider delivery failed') : null, 'metadata' => $payload],
        );
        if (! $history->wasRecentlyCreated) {
            return;
        }
        $updates = ['status' => $status];
        if ($status === 'sent') {
            $updates['sent_at'] = $occurredAt;
        }
        if ($status === 'delivered') {
            $updates['delivered_at'] = $occurredAt;
        }
        if ($status === 'read') {
            $updates['read_at'] = $occurredAt;
        }
        if ($status === 'failed') {
            $updates += ['failed_at' => $occurredAt, 'error_message' => (string) ($payload['status'] ?? 'Provider delivery failed')];
        }
        $message->update($updates);
        $publisher->publish($message->client, 'message.'.$status, ['message_id' => $message->client_message_id, 'provider_message_id' => $message->provider_message_id, 'phone' => $message->phone, 'status' => $status, 'timestamp' => $occurredAt->timestamp]);
    }

    private function incomingType(array $data): string
    {
        $providerType = (string) ($data['typeMessage'] ?? '');

        return match (true) {
            str_contains(strtolower($providerType), 'image') => 'image',
            str_contains(strtolower($providerType), 'video') => 'video',
            str_contains(strtolower($providerType), 'audio') => 'audio',
            str_contains(strtolower($providerType), 'document'), str_contains(strtolower($providerType), 'file') => 'document',
            str_contains(strtolower($providerType), 'sticker') => 'sticker',
            str_contains(strtolower($providerType), 'location') => 'location',
            str_contains(strtolower($providerType), 'contact') => 'contact',
            str_contains(strtolower($providerType), 'poll') => 'poll',
            default => 'text',
        };
    }

    private function text(array $data): ?string
    {
        return data_get($data, 'textMessageData.textMessage')
            ?? data_get($data, 'extendedTextMessageData.text')
            ?? data_get($data, 'fileMessageData.caption')
            ?? data_get($data, 'locationMessageData.nameLocation')
            ?? data_get($data, 'locationMessageData.address')
            ?? data_get($data, 'contactMessageData.displayName')
            ?? data_get($data, 'pollMessageData.name');
    }
}
