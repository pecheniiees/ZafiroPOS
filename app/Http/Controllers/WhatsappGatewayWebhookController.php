<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\WhatsappConversation;
use App\Models\WhatsappMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class WhatsappGatewayWebhookController extends Controller
{
    public function __invoke(Request $request, Organization $organization): JsonResponse
    {
        $settings = $organization->whatsappSetting;
        abort_unless($settings?->enabled && filled($settings->gateway_webhook_secret), 404);
        $timestamp = (string) $request->header('X-Atlas-Timestamp');
        abort_unless(ctype_digit($timestamp) && abs(now()->timestamp - (int) $timestamp) <= 300, 401);
        $expected = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $settings->gateway_webhook_secret);
        abort_unless(hash_equals($expected, (string) $request->header('X-Atlas-Signature-256')), 401);

        $eventId = (string) $request->header('X-Atlas-Event-Id');
        abort_unless($eventId !== '', 422);
        $event = (string) $request->input('event');
        $data = (array) $request->input('data', []);

        DB::transaction(function () use ($organization, $eventId, $event, $data): void {
            $inserted = DB::table('whatsapp_gateway_events')->insertOrIgnore([
                'organization_id' => $organization->id, 'event_id' => $eventId,
                'event' => $event, 'received_at' => now(),
            ]);
            if ($inserted === 0) {
                return;
            }
            if ($event === 'message.received') {
                $this->received($organization, $data);
            }
            if (str_starts_with($event, 'message.') && $event !== 'message.received') {
                $this->status($data);
            }
        });

        return response()->json(['received' => true]);
    }

    private function received(Organization $organization, array $data): void
    {
        $phone = preg_replace('/\D+/', '', (string) ($data['phone'] ?? ''));
        $providerId = (string) ($data['message_id'] ?? '');
        if ($phone === '' || $providerId === '') {
            return;
        }
        $sentAt = Carbon::createFromTimestamp((int) ($data['timestamp'] ?? now()->timestamp));
        $customerName = trim((string) ($data['customer_name'] ?? ''));
        $conversation = WhatsappConversation::query()
            ->where('organization_id', $organization->id)->where('wa_id', $phone)->first();
        if (! $conversation && $customerName !== '' && ($data['is_lid'] ?? false) === true) {
            $sameName = WhatsappConversation::query()
                ->where('organization_id', $organization->id)->where('customer_name', $customerName)
                ->limit(2)->get();
            $conversation = $sameName->count() === 1 ? $sameName->first() : null;
        }
        $conversation ??= WhatsappConversation::query()->create([
            'organization_id' => $organization->id, 'wa_id' => $phone,
            'customer_name' => $customerName !== '' ? $customerName : null,
        ]);
        if (($data['direction'] ?? 'incoming') === 'incoming' && $conversation->wa_id !== $phone) {
            $conversation->update(['wa_id' => $phone]);
        }
        WhatsappMessage::query()->firstOrCreate(['whatsapp_message_id' => $providerId], [
            'whatsapp_conversation_id' => $conversation->id,
            'direction' => ($data['direction'] ?? 'incoming') === 'outgoing' ? 'outgoing' : 'incoming',
            'status' => ($data['direction'] ?? 'incoming') === 'outgoing' ? 'sent' : 'received',
            'type' => $data['type'] ?? 'unknown', 'body' => $data['text'] ?? '['.($data['type'] ?? 'message').']',
            'payload' => $data, 'sent_at' => $sentAt,
        ]);
        $conversation->update([
            'customer_name' => $conversation->customer_name ?: ($customerName !== '' ? $customerName : null),
            'last_message_at' => $sentAt,
        ]);
    }

    private function status(array $data): void
    {
        $message = WhatsappMessage::query()->where('client_message_id', $data['message_id'] ?? null)
            ->orWhere('whatsapp_message_id', $data['provider_message_id'] ?? null)->first();
        if (! $message) {
            return;
        }
        $message->update([
            'whatsapp_message_id' => $data['provider_message_id'] ?: $message->whatsapp_message_id,
            'status' => $data['status'] ?? $message->status,
            'error_code' => $data['error_code'] ?? null,
            'error_message' => $data['error_message'] ?? null,
        ]);
    }
}
