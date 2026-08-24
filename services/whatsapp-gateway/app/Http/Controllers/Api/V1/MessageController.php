<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Jobs\SendWhatsappMessage;
use App\Models\Client;
use App\Models\Message;
use App\Models\WhatsappNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MessageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['nullable', 'string', 'max:30'],
            'status' => ['nullable', Rule::in(['pending', 'accepted', 'sent', 'delivered', 'read', 'failed'])],
            'type' => ['nullable', Rule::in(['text', 'template', 'image', 'document', 'audio', 'video'])],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $messages = Message::query()->where('client_id', $this->client($request)->id)
            ->when($validated['phone'] ?? null, fn (Builder $q, $value) => $q->where('phone', $value))
            ->when($validated['status'] ?? null, fn (Builder $q, $value) => $q->where('status', $value))
            ->when($validated['type'] ?? null, fn (Builder $q, $value) => $q->where('type', $value))
            ->when($validated['from'] ?? null, fn (Builder $q, $value) => $q->where('created_at', '>=', $value))
            ->when($validated['to'] ?? null, fn (Builder $q, $value) => $q->where('created_at', '<=', $value))
            ->latest()->paginate($validated['per_page'] ?? 25);

        return response()->json($messages);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $message = Message::query()->with('statuses')
            ->where('client_id', $this->client($request)->id)
            ->where(fn (Builder $q) => $q->where('client_message_id', $id)->orWhere('provider_message_id', $id))
            ->firstOrFail();

        return response()->json($message);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'regex:/^\d{7,20}$/'],
            'type' => ['required', Rule::in(['text', 'image', 'document', 'audio', 'video'])],
            'text.body' => ['required_if:type,text', 'string', 'max:4096'],
            'image.link' => ['required_if:type,image', 'url:https', 'max:2048'],
            'image.caption' => ['nullable', 'string', 'max:1024'],
            'document.link' => ['required_if:type,document', 'url:https', 'max:2048'],
            'document.caption' => ['nullable', 'string', 'max:1024'],
            'document.filename' => ['nullable', 'string', 'max:255'],
            'audio.link' => ['required_if:type,audio', 'url:https', 'max:2048'],
            'video.link' => ['required_if:type,video', 'url:https', 'max:2048'],
            'video.caption' => ['nullable', 'string', 'max:1024'],
            'whatsapp_number_id' => ['nullable', 'integer'],
        ]);

        return $this->accept($request, $validated);
    }

    public function template(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'regex:/^\d{7,20}$/'],
            'template' => ['required', 'string', 'max:512'],
            'language' => ['required', 'string', 'max:20'],
            'parameters' => ['nullable', 'array', 'max:20'],
            'parameters.*' => ['string', 'max:1024'],
            'whatsapp_number_id' => ['nullable', 'integer'],
        ]);
        $validated['type'] = 'template';

        return $this->accept($request, $validated);
    }

    private function accept(Request $request, array $content): JsonResponse
    {
        $client = $this->client($request);
        $idempotencyKey = $request->header('Idempotency-Key');
        if ($idempotencyKey && strlen($idempotencyKey) > 255) {
            return response()->json(['message' => 'Idempotency-Key is too long.'], 422);
        }

        if ($idempotencyKey) {
            $existing = Message::query()->where('client_id', $client->id)->where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return response()->json($this->acceptedPayload($existing));
            }
        }

        $number = WhatsappNumber::query()->where('client_id', $client->id)->where('status', 'active')
            ->when($content['whatsapp_number_id'] ?? null, fn (Builder $q, $id) => $q->whereKey($id))
            ->firstOrFail();

        unset($content['whatsapp_number_id']);
        $message = Message::query()->create([
            'client_id' => $client->id,
            'whatsapp_number_id' => $number->id,
            'client_message_id' => (string) Str::uuid(),
            'idempotency_key' => $idempotencyKey,
            'phone' => $content['phone'],
            'type' => $content['type'],
            'status' => 'pending',
            'content' => $content,
        ]);
        $message->statuses()->create(['status' => 'pending', 'occurred_at' => now()]);
        SendWhatsappMessage::dispatch($message->id)->afterCommit();

        return response()->json($this->acceptedPayload($message), 202);
    }

    private function acceptedPayload(Message $message): array
    {
        return ['success' => true, 'message_id' => $message->client_message_id, 'provider_message_id' => $message->provider_message_id, 'status' => $message->status];
    }

    private function client(Request $request): Client
    {
        return $request->attributes->get('client');
    }
}
