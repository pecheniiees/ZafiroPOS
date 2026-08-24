<?php

namespace App\Http\Controllers;

use App\Models\WhatsappConversation;
use App\Models\WhatsappMessage;
use App\Services\WhatsappGatewayClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class WhatsappInboxController extends Controller
{
    public function index(Request $request): Response
    {
        $organizationId = $this->organizationId($request);
        $selectedId = $request->integer('conversation');

        $conversations = WhatsappConversation::query()
            ->where('organization_id', $organizationId)
            ->with(['messages' => fn ($query) => $query->latest('sent_at')->limit(1)])
            ->latest('last_message_at')
            ->get();

        $selected = WhatsappConversation::query()
            ->where('organization_id', $organizationId)
            ->with('messages')
            ->find($selectedId ?: $conversations->first()?->id);

        return Inertia::render('whatsapp/index', [
            'configured' => $request->user()?->organization?->whatsappSetting?->enabled === true
                && filled($request->user()?->organization?->whatsappSetting?->gateway_api_key),
            'conversations' => $conversations->map(fn (WhatsappConversation $conversation): array => [
                'id' => $conversation->id,
                'wa_id' => $conversation->wa_id,
                'customer_name' => $conversation->customer_name,
                'last_message_at' => $conversation->last_message_at?->format('d.m.Y H:i'),
                'preview' => $conversation->messages->first()?->body,
            ]),
            'selected' => $selected ? [
                'id' => $selected->id,
                'wa_id' => $selected->wa_id,
                'customer_name' => $selected->customer_name,
                'messages' => $selected->messages->map(fn ($message): array => [
                    'id' => $message->id,
                    'type' => $message->type,
                    'direction' => $message->direction,
                    'status' => $message->status,
                    'body' => $message->body,
                    'media_url' => data_get($message->payload, 'content.fileMessageData.downloadUrl'),
                    'file_name' => data_get($message->payload, 'content.fileMessageData.fileName'),
                    'mime_type' => data_get($message->payload, 'content.fileMessageData.mimeType'),
                    'sent_at' => $message->sent_at?->format('d.m.Y H:i'),
                ]),
            ] : null,
        ]);
    }

    public function send(Request $request, WhatsappConversation $conversation): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        abort_unless($conversation->organization_id === $organizationId, 404);
        $validated = $request->validate(['message' => ['required', 'string', 'max:4096']]);
        $settings = $request->user()?->organization?->whatsappSetting;
        abort_unless($settings?->enabled && filled($settings->gateway_api_key), 422, 'WhatsApp Gateway не настроен.');

        $response = (new WhatsappGatewayClient($settings))->sendText($conversation->wa_id, $validated['message']);
        abort_unless($response->successful(), $response->status(), $response->json('message') ?: 'Gateway request failed.');
        $clientMessageId = (string) $response->json('message_id');
        WhatsappMessage::query()->create([
            'whatsapp_conversation_id' => $conversation->id,
            'whatsapp_message_id' => 'client:'.($clientMessageId ?: Str::uuid()),
            'client_message_id' => $clientMessageId ?: null,
            'direction' => 'outgoing', 'status' => $response->json('status') ?: 'pending',
            'type' => 'text', 'body' => $validated['message'], 'sent_at' => now(),
        ]);
        $conversation->update(['last_message_at' => now()]);

        return to_route('whatsapp.index', ['conversation' => $conversation->id]);
    }
}
