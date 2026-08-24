<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\WhatsappNumber;
use App\Services\Whatsapp\AtlasApi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AtlasNumberController extends Controller
{
    public function show(Request $request, AtlasApi $api): JsonResponse
    {
        $number = $this->number($request);
        if (! $number) {
            return response()->json(['configured' => false]);
        }

        $state = $api->state($number);

        return response()->json([
            'configured' => true,
            'id' => $number->id,
            'provider' => $number->provider,
            'api_url' => $number->provider_api_url ?: config('whatsapp.atlas_api_url'),
            'instance_id' => $number->provider_instance_id,
            'phone' => $number->phone_number,
            'has_token' => filled($number->provider_api_token),
            'webhook_path' => route('webhooks.atlas-api', $number, false),
            'state' => $state->json('stateInstance'),
            'provider_http_status' => $state->status(),
            'provider_message' => $state->json('message'),
        ]);
    }

    public function update(Request $request, AtlasApi $api): JsonResponse
    {
        $validated = $request->validate([
            'provider' => ['required', 'in:atlas_api,green_api'],
            'api_url' => ['required', 'url:https', 'max:2048'],
            'instance_id' => ['required', 'string', 'max:100'],
            'api_token' => ['nullable', 'string', 'max:500'],
            'phone' => ['required', 'regex:/^\d{7,20}$/'],
            'public_url' => ['required', 'url:https', 'max:2048'],
        ]);
        $number = $this->number($request);
        if (! $number && blank($validated['api_token'] ?? null)) {
            return response()->json(['message' => 'apiTokenInstance обязателен при первом подключении.'], 422);
        }

        /** @var Client $client */
        $client = $request->attributes->get('client');
        $values = [
            'client_id' => $client->id,
            'name' => $validated['provider'] === 'green_api' ? 'Green API WhatsApp' : 'ATLAS-API WhatsApp',
            'provider' => $validated['provider'],
            'provider_api_url' => rtrim($validated['api_url'], '/'),
            'provider_instance_id' => $validated['instance_id'],
            'provider_webhook_token' => $number?->provider_webhook_token ?: Str::random(64),
            'phone_number' => $validated['phone'],
            'status' => 'active',
        ];
        if (filled($validated['api_token'] ?? null)) {
            $values['provider_api_token'] = $validated['api_token'];
        }
        $number = $number
            ? tap($number)->update($values)
            : $client->whatsappNumbers()->create($values);

        $webhookUrl = rtrim($validated['public_url'], '/').route('webhooks.atlas-api', $number, false);
        $settings = $api->call($number, 'setSettings', 'POST', [
            'webhookUrl' => $webhookUrl,
            'webhookUrlToken' => $number->provider_webhook_token,
            'incomingWebhook' => 'yes',
            'outgoingWebhook' => 'yes',
            'outgoingAPIMessageWebhook' => 'yes',
            'outgoingMessageWebhook' => 'yes',
            'stateWebhook' => 'yes',
        ]);
        $state = $api->state($number);

        return response()->json([
            'configured' => true,
            'provider' => $number->provider,
            'api_url' => $number->provider_api_url,
            'instance_id' => $number->provider_instance_id,
            'phone' => $number->phone_number,
            'webhook_url' => $webhookUrl,
            'state' => $state->json('stateInstance'),
            'provider_http_status' => $state->status(),
            'provider_message' => $state->json('message') ?: $settings->json('message'),
        ], $settings->successful() && $state->successful() ? 200 : 422);
    }

    private function number(Request $request): ?WhatsappNumber
    {
        /** @var Client $client */
        $client = $request->attributes->get('client');

        return WhatsappNumber::query()->where('client_id', $client->id)
            ->whereIn('provider', ['atlas_api', 'green_api'])->first();
    }
}
