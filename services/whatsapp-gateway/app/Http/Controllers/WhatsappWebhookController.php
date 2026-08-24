<?php

namespace App\Http\Controllers;

use App\Models\IncomingMessage;
use App\Models\Message;
use App\Models\WhatsappNumber;
use App\Services\ClientWebhookPublisher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class WhatsappWebhookController extends Controller
{
    public function verify(Request $request): Response
    {
        $token = (string) $request->query('hub_verify_token');
        $valid = $request->query('hub_mode') === 'subscribe'
            && WhatsappNumber::query()->where('status', 'active')->get()->contains(
                fn (WhatsappNumber $number) => hash_equals($number->verify_token, $token),
            );
        abort_unless($valid, 403);

        return response((string) $request->query('hub_challenge'), 200)->header('Content-Type', 'text/plain');
    }

    public function receive(Request $request, ClientWebhookPublisher $publisher): JsonResponse
    {
        foreach ($request->input('entry', []) as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                $value = $change['value'] ?? [];
                $number = WhatsappNumber::query()->with('client')
                    ->where('phone_number_id', (string) data_get($value, 'metadata.phone_number_id'))
                    ->where('status', 'active')->first();
                if (! $number) {
                    continue;
                }
                $this->verifySignature($request, $number);
                $this->incoming($value['messages'] ?? [], $number, $publisher);
                $this->statuses($value['statuses'] ?? [], $publisher);
            }
        }

        return response()->json(['received' => true]);
    }

    private function incoming(array $items, WhatsappNumber $number, ClientWebhookPublisher $publisher): void
    {
        foreach ($items as $item) {
            $providerId = (string) ($item['id'] ?? '');
            $phone = (string) ($item['from'] ?? '');
            if ($providerId === '' || $phone === '') {
                continue;
            }
            $type = (string) ($item['type'] ?? 'unknown');
            $receivedAt = Carbon::createFromTimestamp((int) ($item['timestamp'] ?? now()->timestamp));
            $incoming = IncomingMessage::query()->firstOrCreate(
                ['provider_message_id' => $providerId],
                ['client_id' => $number->client_id, 'whatsapp_number_id' => $number->id, 'phone' => $phone, 'type' => $type, 'content' => $item, 'received_at' => $receivedAt],
            );
            if (! $incoming->wasRecentlyCreated) {
                continue;
            }
            $publisher->publish($number->client, 'message.received', [
                'phone' => $phone, 'message_id' => $providerId, 'type' => $type,
                'text' => $type === 'text' ? data_get($item, 'text.body') : null,
                'content' => $item[$type] ?? null, 'timestamp' => $receivedAt->timestamp,
            ]);
        }
    }

    private function statuses(array $items, ClientWebhookPublisher $publisher): void
    {
        foreach ($items as $item) {
            $message = Message::query()->with('client')->where('provider_message_id', (string) ($item['id'] ?? ''))->first();
            $status = (string) ($item['status'] ?? '');
            if (! $message || ! in_array($status, ['sent', 'delivered', 'read', 'failed'], true)) {
                continue;
            }
            $occurredAt = Carbon::createFromTimestamp((int) ($item['timestamp'] ?? now()->timestamp));
            $error = $item['errors'][0] ?? [];
            $history = $message->statuses()->firstOrCreate(
                ['status' => $status, 'occurred_at' => $occurredAt],
                ['error_code' => isset($error['code']) ? (string) $error['code'] : null, 'error_message' => $error['title'] ?? $error['message'] ?? null, 'metadata' => ['conversation' => $item['conversation'] ?? null, 'pricing' => $item['pricing'] ?? null]],
            );
            if (! $history->wasRecentlyCreated) {
                continue;
            }

            $rank = ['pending' => 0, 'accepted' => 1, 'sent' => 2, 'delivered' => 3, 'read' => 4, 'failed' => 5];
            if ($status === 'failed' || ($rank[$status] ?? 0) >= ($rank[$message->status] ?? 0)) {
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
                    $updates += ['failed_at' => $occurredAt, 'error_code' => isset($error['code']) ? (string) $error['code'] : null, 'error_message' => $error['title'] ?? $error['message'] ?? 'Meta delivery failed'];
                }
                $message->update($updates);
            }
            $publisher->publish($message->client, 'message.'.$status, ['message_id' => $message->client_message_id, 'provider_message_id' => $message->provider_message_id, 'phone' => $message->phone, 'status' => $status, 'timestamp' => $occurredAt->timestamp]);
        }
    }

    private function verifySignature(Request $request, WhatsappNumber $number): void
    {
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $number->app_secret);
        abort_unless(hash_equals($expected, (string) $request->header('X-Hub-Signature-256')), 401);
    }
}
