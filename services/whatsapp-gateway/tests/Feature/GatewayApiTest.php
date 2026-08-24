<?php

namespace Tests\Feature;

use App\Jobs\DeliverClientWebhook;
use App\Jobs\SendWhatsappMessage;
use App\Models\Client;
use App\Models\IncomingMessage;
use App\Models\Message;
use App\Services\ClientWebhookPublisher;
use App\Services\Whatsapp\AtlasApi;
use App\Services\Whatsapp\MetaCloudApi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class GatewayApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_requires_a_valid_key(): void
    {
        $this->getJson('/api/v1/messages')->assertUnauthorized();
        $this->withToken('atlas_invalid')->getJson('/api/v1/messages')->assertUnauthorized();
    }

    public function test_message_is_accepted_once_for_an_idempotency_key(): void
    {
        Queue::fake();
        [$client, $key] = $this->clientWithNumber();
        $payload = ['phone' => '77770380019', 'type' => 'text', 'text' => ['body' => 'Ваш заказ готов']];

        $first = $this->withToken($key)->withHeader('Idempotency-Key', 'order-123')->postJson('/api/v1/messages', $payload)->assertAccepted();
        $second = $this->withToken($key)->withHeader('Idempotency-Key', 'order-123')->postJson('/api/v1/messages', $payload)->assertOk();

        $this->assertSame($first->json('message_id'), $second->json('message_id'));
        $this->assertDatabaseCount('messages', 1);
        Queue::assertPushed(SendWhatsappMessage::class, 1);
    }

    public function test_template_message_is_validated_and_queued(): void
    {
        Queue::fake();
        [, $key] = $this->clientWithNumber();
        $this->withToken($key)->postJson('/api/v1/messages/template', [
            'phone' => '77770380019', 'template' => 'order_ready', 'language' => 'ru', 'parameters' => ['12345'],
        ])->assertAccepted()->assertJsonPath('status', 'pending');
        Queue::assertPushed(SendWhatsappMessage::class);
    }

    public function test_signed_meta_webhook_is_idempotent(): void
    {
        Queue::fake();
        [$client] = $this->clientWithNumber(webhook: true);
        $payload = ['entry' => [['changes' => [['value' => [
            'metadata' => ['phone_number_id' => 'pn-1'],
            'messages' => [['id' => 'wamid.incoming', 'from' => '77770380019', 'timestamp' => '1700000000', 'type' => 'text', 'text' => ['body' => 'Здравствуйте']]],
        ]]]]]];
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $signature = 'sha256='.hash_hmac('sha256', $json, 'app-secret');

        $this->call('POST', '/webhooks/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => $signature], $json)->assertOk();
        $this->call('POST', '/webhooks/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => $signature], $json)->assertOk();

        $this->assertSame(1, IncomingMessage::query()->count());
        Queue::assertPushed(DeliverClientWebhook::class, 1);
    }

    public function test_status_webhook_updates_message(): void
    {
        Queue::fake();
        [$client] = $this->clientWithNumber();
        $number = $client->whatsappNumbers()->first();
        $message = Message::query()->create([
            'client_id' => $client->id, 'whatsapp_number_id' => $number->id, 'client_message_id' => fake()->uuid(),
            'provider_message_id' => 'wamid.outgoing', 'phone' => '77770380019', 'type' => 'text', 'status' => 'accepted', 'content' => ['text' => ['body' => 'test']],
        ]);
        $payload = ['entry' => [['changes' => [['value' => ['metadata' => ['phone_number_id' => 'pn-1'], 'statuses' => [['id' => 'wamid.outgoing', 'status' => 'delivered', 'timestamp' => '1700000000']]]]]]]];
        $json = json_encode($payload);
        $signature = 'sha256='.hash_hmac('sha256', $json, 'app-secret');
        $this->call('POST', '/webhooks/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => $signature], $json)->assertOk();

        $this->assertSame('delivered', $message->fresh()->status);
        $this->assertDatabaseHas('message_statuses', ['message_id' => $message->id, 'status' => 'delivered']);
    }

    public function test_job_sends_to_meta_and_stores_provider_id(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['contacts' => [['wa_id' => '77770380019']], 'messages' => [['id' => 'wamid.accepted']]], 200)]);
        [$client] = $this->clientWithNumber();
        $number = $client->whatsappNumbers()->first();
        $message = Message::query()->create(['client_id' => $client->id, 'whatsapp_number_id' => $number->id, 'client_message_id' => fake()->uuid(), 'phone' => '77770380019', 'type' => 'text', 'status' => 'pending', 'content' => ['phone' => '77770380019', 'type' => 'text', 'text' => ['body' => 'Готово']]]);

        (new SendWhatsappMessage($message->id))->handle(app(MetaCloudApi::class), app(AtlasApi::class), app(ClientWebhookPublisher::class));

        $this->assertSame('accepted', $message->fresh()->status);
        $this->assertSame('wamid.accepted', $message->fresh()->provider_message_id);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization') && $request['messaging_product'] === 'whatsapp');
    }

    public function test_permanent_meta_error_marks_message_failed(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['code' => 131030, 'message' => 'Recipient not allowed']], 400)]);
        [$client] = $this->clientWithNumber();
        $number = $client->whatsappNumbers()->first();
        $message = Message::query()->create(['client_id' => $client->id, 'whatsapp_number_id' => $number->id, 'client_message_id' => fake()->uuid(), 'phone' => '77770380019', 'type' => 'text', 'status' => 'pending', 'content' => ['phone' => '77770380019', 'type' => 'text', 'text' => ['body' => 'Готово']]]);

        (new SendWhatsappMessage($message->id))->handle(app(MetaCloudApi::class), app(AtlasApi::class), app(ClientWebhookPublisher::class));

        $this->assertSame('failed', $message->fresh()->status);
        $this->assertSame('131030', $message->fresh()->error_code);
    }

    public function test_atlas_api_provider_sends_text_message(): void
    {
        Http::fake(['wa.atlas-ai.kz/*' => Http::response(['idMessage' => 'atlas-message-id'], 200)]);
        $client = Client::query()->create(['name' => 'AtlasPOS', 'slug' => 'atlas-provider', 'status' => 'active']);
        $number = $client->whatsappNumbers()->create([
            'name' => 'QR number', 'provider' => 'atlas_api', 'provider_instance_id' => '1101000001',
            'provider_api_token' => 'instance-token', 'provider_webhook_token' => 'webhook-token',
            'phone_number' => '77000000000', 'status' => 'active',
        ]);
        $message = Message::query()->create(['client_id' => $client->id, 'whatsapp_number_id' => $number->id, 'client_message_id' => fake()->uuid(), 'phone' => '77770380019', 'type' => 'text', 'status' => 'pending', 'content' => ['phone' => '77770380019', 'type' => 'text', 'text' => ['body' => 'Готово']]]);

        (new SendWhatsappMessage($message->id))->handle(app(MetaCloudApi::class), app(AtlasApi::class), app(ClientWebhookPublisher::class));

        $this->assertSame('accepted', $message->fresh()->status);
        $this->assertSame('atlas-message-id', $message->fresh()->provider_message_id);
        Http::assertSent(fn ($request) => str_contains($request->url(), '/waInstance1101000001/sendMessage/instance-token') && $request['chatId'] === '77770380019@c.us');
    }

    public function test_green_api_provider_uses_the_instance_api_url(): void
    {
        Http::fake(['https://api.green-api.com/*' => Http::response(['idMessage' => 'green-message-id'], 200)]);
        $client = Client::query()->create(['name' => 'Green client', 'slug' => 'green-provider', 'status' => 'active']);
        $number = $client->whatsappNumbers()->create([
            'name' => 'Green API', 'provider' => 'green_api', 'provider_api_url' => 'https://api.green-api.com',
            'provider_instance_id' => '1234567890', 'provider_api_token' => 'green-token',
            'provider_webhook_token' => 'webhook-token', 'phone_number' => '77000000000', 'status' => 'active',
        ]);
        $message = Message::query()->create(['client_id' => $client->id, 'whatsapp_number_id' => $number->id, 'client_message_id' => fake()->uuid(), 'phone' => '77770380019', 'type' => 'text', 'status' => 'pending', 'content' => ['text' => ['body' => 'Green test']]]);

        (new SendWhatsappMessage($message->id))->handle(app(MetaCloudApi::class), app(AtlasApi::class), app(ClientWebhookPublisher::class));

        $this->assertSame('green-message-id', $message->fresh()->provider_message_id);
        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://api.green-api.com/waInstance1234567890/sendMessage/green-token'));
    }

    public function test_atlas_api_incoming_webhook_is_authenticated_and_normalized(): void
    {
        Queue::fake();
        $client = Client::query()->create(['name' => 'AtlasPOS', 'slug' => 'atlas-webhook', 'status' => 'active']);
        $client->webhookEndpoint()->create(['url' => 'https://atlas.test/api/webhooks/whatsapp/1', 'secret' => 'client-secret', 'active' => true]);
        $number = $client->whatsappNumbers()->create([
            'name' => 'QR number', 'provider' => 'atlas_api', 'provider_instance_id' => '1101000001',
            'provider_api_token' => 'instance-token', 'provider_webhook_token' => 'webhook-token',
            'phone_number' => '77000000000', 'status' => 'active',
        ]);
        $payload = [
            'typeWebhook' => 'incomingMessageReceived', 'idMessage' => 'incoming-atlas-id', 'timestamp' => 1700000000,
            'senderData' => ['sender' => '77770380019@c.us', 'senderName' => 'Клиент'],
            'messageData' => ['typeMessage' => 'textMessage', 'textMessageData' => ['textMessage' => 'Здравствуйте']],
        ];

        $this->withHeader('Authorization', 'webhook-token')->postJson(route('webhooks.atlas-api', $number), $payload)->assertOk();
        $this->assertDatabaseHas('incoming_messages', ['provider_message_id' => 'incoming-atlas-id', 'phone' => '77770380019', 'type' => 'text']);
        Queue::assertPushed(DeliverClientWebhook::class);
        $this->withHeader('Authorization', 'wrong-token')->postJson(route('webhooks.atlas-api', $number), $payload)->assertUnauthorized();
    }

    public function test_atlas_api_outgoing_message_is_forwarded_to_client_inbox(): void
    {
        Queue::fake();
        $client = Client::query()->create(['name' => 'AtlasPOS', 'slug' => 'atlas-outgoing', 'status' => 'active']);
        $client->webhookEndpoint()->create(['url' => 'http://127.0.0.1:8000/api/webhooks/whatsapp/1', 'secret' => 'client-secret', 'active' => true]);
        $number = $client->whatsappNumbers()->create([
            'name' => 'QR number', 'provider' => 'atlas_api', 'provider_instance_id' => '1101000001',
            'provider_api_token' => 'instance-token', 'provider_webhook_token' => 'webhook-token',
            'phone_number' => '77000000000', 'status' => 'active',
        ]);

        $this->withHeader('Authorization', 'webhook-token')->postJson(route('webhooks.atlas-api', $number), [
            'typeWebhook' => 'outgoingMessageReceived', 'idMessage' => 'outgoing-atlas-id', 'timestamp' => 1700000000,
            'senderData' => ['chatId' => '77770380019@c.us', 'chatName' => 'Клиент'],
            'messageData' => ['typeMessage' => 'textMessage', 'textMessageData' => ['textMessage' => 'Проверка']],
        ])->assertOk();

        $this->assertDatabaseHas('incoming_messages', ['provider_message_id' => 'outgoing-atlas-id', 'phone' => '77770380019']);
        Queue::assertPushed(DeliverClientWebhook::class);
    }

    public function test_all_documented_atlas_api_methods_are_available_through_the_gateway(): void
    {
        Http::fake(['wa.atlas-ai.kz/*' => Http::response(['ok' => true], 200)]);
        [, $key] = $this->clientWithAtlasNumber();

        $this->withToken($key)->getJson('/api/v1/atlas-api/getStateInstance')
            ->assertOk()->assertJson(['ok' => true]);
        $this->withToken($key)->postJson('/api/v1/atlas-api/sendLocation', [
            'chatId' => '77770380019@c.us', 'latitude' => 49.8, 'longitude' => 73.1,
        ])->assertOk();
        $this->withToken($key)->deleteJson('/api/v1/atlas-api/deleteNotification/1234')
            ->assertOk();

        Http::assertSent(fn ($request) => str_contains($request->url(), '/getStateInstance/instance-token'));
        Http::assertSent(fn ($request) => str_contains($request->url(), '/sendLocation/instance-token') && $request['latitude'] === 49.8);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/deleteNotification/instance-token/1234'));
    }

    public function test_atlas_api_proxy_rejects_unknown_methods_and_wrong_verbs(): void
    {
        [, $key] = $this->clientWithAtlasNumber();

        $this->withToken($key)->getJson('/api/v1/atlas-api/notARealMethod')->assertNotFound();
        $this->withToken($key)->getJson('/api/v1/atlas-api/sendMessage')->assertStatus(405);
        $this->withToken($key)->deleteJson('/api/v1/atlas-api/deleteNotification')->assertUnprocessable();
    }

    private function clientWithNumber(bool $webhook = false): array
    {
        $client = Client::query()->create(['name' => 'AtlasPOS', 'slug' => fake()->unique()->slug(), 'status' => 'active']);
        $plain = 'atlas_'.str_repeat('x', 48);
        $client->apiKeys()->create(['name' => 'Test', 'prefix' => substr($plain, 0, 16), 'key_hash' => hash('sha256', $plain), 'status' => 'active']);
        $client->whatsappNumbers()->create(['name' => 'Main', 'phone_number' => '77000000000', 'phone_number_id' => 'pn-1', 'waba_id' => 'waba-1', 'meta_access_token' => 'meta-token', 'app_secret' => 'app-secret', 'verify_token' => 'verify-token-value', 'status' => 'active']);
        if ($webhook) {
            $client->webhookEndpoint()->create(['url' => 'https://atlas.test/api/webhooks/whatsapp', 'secret' => 'webhook-secret', 'active' => true]);
        }

        return [$client, $plain];
    }

    private function clientWithAtlasNumber(): array
    {
        $client = Client::query()->create(['name' => 'AtlasPOS', 'slug' => fake()->unique()->slug(), 'status' => 'active']);
        $plain = 'atlas_'.str_repeat('a', 48);
        $client->apiKeys()->create(['name' => 'Test', 'prefix' => substr($plain, 0, 16), 'key_hash' => hash('sha256', $plain), 'status' => 'active']);
        $client->whatsappNumbers()->create([
            'name' => 'QR number', 'provider' => 'atlas_api', 'provider_instance_id' => '1101000001',
            'provider_api_token' => 'instance-token', 'provider_webhook_token' => 'webhook-token',
            'phone_number' => '77000000000', 'status' => 'active',
        ]);

        return [$client, $plain];
    }
}
