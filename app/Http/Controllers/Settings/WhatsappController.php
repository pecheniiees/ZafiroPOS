<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\OrganizationWhatsappSetting;
use App\Services\WhatsappGatewayClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class WhatsappController extends Controller
{
    public function edit(Request $request): Response
    {
        $organization = $this->organization($request);
        $setting = OrganizationWhatsappSetting::query()->firstOrCreate(
            ['organization_id' => $organization->id],
            ['verify_token' => Str::random(40), 'gateway_webhook_secret' => Str::random(64), 'enabled' => true],
        );

        $atlasNumber = ['configured' => false];
        if (filled($setting->gateway_api_key)) {
            try {
                $response = (new WhatsappGatewayClient($setting))->atlasNumber();
                $atlasNumber = $response->successful()
                    ? $response->json()
                    : ['configured' => false, 'error' => $response->json('message') ?: 'Gateway недоступен'];
            } catch (\Throwable $exception) {
                $atlasNumber = ['configured' => false, 'error' => $exception->getMessage()];
            }
        }

        return Inertia::render('settings/whatsapp', [
            'settings' => [
                'gateway_url' => config('services.whatsapp_gateway.url'),
                'has_gateway_api_key' => filled($setting->gateway_api_key),
                'gateway_webhook_secret' => $setting->gateway_webhook_secret,
                'enabled' => $setting?->enabled ?? true,
                'webhook_url' => route('webhooks.whatsapp.gateway', $organization),
            ],
            'atlasNumber' => $atlasNumber,
            'gatewayPublicUrl' => config('services.whatsapp_gateway.public_url'),
        ]);
    }

    public function connect(Request $request): RedirectResponse
    {
        $organization = $this->organization($request);
        $setting = $organization->whatsappSetting;
        abort_unless($setting?->enabled && filled($setting->gateway_api_key), 422, 'Сначала сохраните API Key Gateway.');

        $validated = $request->validate([
            'provider' => ['required', 'in:atlas_api,green_api'],
            'api_url' => ['required', 'url:https', 'max:2048'],
            'instance_id' => ['required', 'string', 'max:100'],
            'api_token' => ['nullable', 'string', 'max:500'],
            'phone' => ['required', 'regex:/^\d{7,20}$/'],
            'public_url' => ['required', 'url:https', 'max:2048'],
        ]);
        $response = (new WhatsappGatewayClient($setting))->connectAtlasNumber($validated);
        if (! $response->successful()) {
            return back()->withErrors(['atlas_connection' => $response->json('provider_message') ?: $response->json('message') ?: 'Не удалось подключить инстанс.']);
        }

        return back()->with('success', 'Инстанс WhatsApp подключён. Состояние: '.($response->json('state') ?: 'неизвестно'));
    }

    public function update(Request $request): RedirectResponse
    {
        $organization = $this->organization($request);
        $existing = $organization->whatsappSetting;

        $validated = $request->validate([
            'gateway_api_key' => [$existing && filled($existing->gateway_api_key) ? 'nullable' : 'required', 'nullable', 'string', 'starts_with:atlas_', 'max:255'],
            'gateway_webhook_secret' => ['required', 'string', 'min:32', 'max:255'],
            'enabled' => ['required', 'boolean'],
        ]);

        $values = collect($validated)->except('gateway_api_key')->all();
        if (filled($validated['gateway_api_key'] ?? null)) {
            $values['gateway_api_key'] = $validated['gateway_api_key'];
        }

        OrganizationWhatsappSetting::query()->updateOrCreate(
            ['organization_id' => $organization->id],
            $values,
        );

        return to_route('settings.whatsapp.edit')->with('success', 'Настройки WhatsApp Gateway сохранены.');
    }
}
