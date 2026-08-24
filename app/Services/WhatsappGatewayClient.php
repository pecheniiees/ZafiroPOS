<?php

namespace App\Services;

use App\Models\OrganizationWhatsappSetting;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class WhatsappGatewayClient
{
    public function __construct(private OrganizationWhatsappSetting $settings) {}

    public function sendText(string $phone, string $message, ?string $idempotencyKey = null): Response
    {
        return $this->request($idempotencyKey)->post('api/v1/messages', [
            'phone' => preg_replace('/\D+/', '', $phone),
            'type' => 'text',
            'text' => ['body' => $message],
        ]);
    }

    public function sendTemplate(string $phone, string $template, string $language, array $parameters = [], ?string $idempotencyKey = null): Response
    {
        return $this->request($idempotencyKey)->post('api/v1/messages/template', compact('phone', 'template', 'language', 'parameters'));
    }

    public function atlasNumber(): Response
    {
        return $this->request()->get('api/v1/atlas-number');
    }

    public function connectAtlasNumber(array $data): Response
    {
        return $this->request()->put('api/v1/atlas-number', $data);
    }

    private function request(?string $idempotencyKey = null): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('services.whatsapp_gateway.url'), '/'))
            ->withToken($this->settings->gateway_api_key)
            ->withHeaders(['Idempotency-Key' => $idempotencyKey ?: (string) Str::uuid()])
            ->acceptJson()->asJson()->timeout(15);
    }
}
