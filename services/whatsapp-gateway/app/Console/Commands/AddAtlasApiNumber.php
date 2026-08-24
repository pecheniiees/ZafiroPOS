<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Services\Whatsapp\AtlasApi;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('gateway:number:add-atlas-api {client} {name} {phone} {instance}')]
#[Description('Add a wa.atlas-ai.kz WhatsApp Web instance')]
class AddAtlasApiNumber extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(AtlasApi $atlasApi)
    {
        $client = Client::query()->findOrFail($this->argument('client'));
        $apiToken = $this->secret('apiTokenInstance');
        $webhookToken = $this->secret('Webhook authorization token');
        if (! $apiToken || ! $webhookToken) {
            $this->error('Both tokens are required.');

            return self::FAILURE;
        }

        $number = $client->whatsappNumbers()->create([
            'name' => $this->argument('name'),
            'provider' => 'atlas_api',
            'provider_instance_id' => $this->argument('instance'),
            'provider_api_token' => $apiToken,
            'provider_webhook_token' => $webhookToken,
            'phone_number' => preg_replace('/\D+/', '', $this->argument('phone')),
            'status' => 'active',
        ]);
        $response = $atlasApi->state($number);
        $this->info("Number created: {$number->id}");
        $this->line('Webhook URL: '.route('webhooks.atlas-api', $number));
        $this->line('Provider state: '.($response->json('stateInstance') ?: 'HTTP '.$response->status()));

        return $response->successful() ? self::SUCCESS : self::FAILURE;
    }
}
