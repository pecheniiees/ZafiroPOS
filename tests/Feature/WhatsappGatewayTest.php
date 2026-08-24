<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\OrganizationWhatsappSetting;
use App\Models\User;
use App\Models\WhatsappConversation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsappGatewayTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_gateway_event_is_stored_once(): void
    {
        $organization = Organization::factory()->create();
        $this->settings($organization);
        $payload = ['event' => 'message.received', 'data' => ['phone' => '77770380019', 'message_id' => 'wamid.incoming', 'type' => 'text', 'text' => 'Здравствуйте', 'timestamp' => now()->timestamp]];
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $timestamp = (string) now()->timestamp;
        $signature = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$json, 'gateway-webhook-secret-which-is-long');
        $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_X_ATLAS_EVENT_ID' => fake()->uuid(), 'HTTP_X_ATLAS_TIMESTAMP' => $timestamp, 'HTTP_X_ATLAS_SIGNATURE_256' => $signature];

        $this->call('POST', route('webhooks.whatsapp.gateway', $organization), [], [], [], $server, $json)->assertOk();
        $this->call('POST', route('webhooks.whatsapp.gateway', $organization), [], [], [], $server, $json)->assertOk();

        $this->assertDatabaseCount('whatsapp_messages', 1);
        $this->assertDatabaseCount('whatsapp_gateway_events', 1);
        $this->assertDatabaseHas('whatsapp_messages', ['whatsapp_message_id' => 'wamid.incoming', 'body' => 'Здравствуйте']);
    }

    public function test_invalid_gateway_signature_is_rejected(): void
    {
        $organization = Organization::factory()->create();
        $this->settings($organization);
        $this->withHeaders(['X-Atlas-Event-Id' => fake()->uuid(), 'X-Atlas-Timestamp' => (string) now()->timestamp, 'X-Atlas-Signature-256' => 'sha256=invalid'])
            ->postJson(route('webhooks.whatsapp.gateway', $organization), ['event' => 'message.received', 'data' => []])->assertUnauthorized();
    }

    public function test_operator_can_send_text_through_gateway(): void
    {
        Http::fake(['http://127.0.0.1:8100/*' => Http::response(['success' => true, 'message_id' => fake()->uuid(), 'status' => 'pending'], 202)]);
        $organization = Organization::factory()->create();
        $this->settings($organization);
        $user = User::factory()->create(['organization_id' => $organization->id]);
        $conversation = WhatsappConversation::query()->create(['organization_id' => $organization->id, 'wa_id' => '77770380019']);

        $this->actingAs($user)->post(route('whatsapp.messages.send', $conversation), ['message' => 'Ваш заказ готов'])->assertRedirect();

        $this->assertDatabaseHas('whatsapp_messages', ['whatsapp_conversation_id' => $conversation->id, 'direction' => 'outgoing', 'body' => 'Ваш заказ готов', 'status' => 'pending']);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer atlas_test_key') && $request['type'] === 'text');
    }

    private function settings(Organization $organization): OrganizationWhatsappSetting
    {
        return OrganizationWhatsappSetting::query()->create([
            'organization_id' => $organization->id, 'verify_token' => 'legacy-token-value',
            'gateway_api_key' => 'atlas_test_key', 'gateway_webhook_secret' => 'gateway-webhook-secret-which-is-long', 'enabled' => true,
        ]);
    }
}
