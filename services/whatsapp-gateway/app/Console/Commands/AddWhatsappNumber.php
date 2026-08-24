<?php

namespace App\Console\Commands;

use App\Models\Client;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('gateway:number:add {client} {name} {phone} {phone_number_id} {waba_id} {--business-id=}')]
#[Description('Add an official WhatsApp Cloud API number')]
class AddWhatsappNumber extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $client = Client::query()->findOrFail($this->argument('client'));
        $token = $this->secret('Permanent Meta access token');
        $appSecret = $this->secret('Meta App Secret');
        $verifyToken = $this->secret('Webhook verify token');
        if (! $token || ! $appSecret || ! $verifyToken) {
            $this->error('All secrets are required.');

            return self::FAILURE;
        }
        $account = $client->whatsappAccounts()->firstOrCreate(
            ['waba_id' => $this->argument('waba_id')],
            ['name' => $this->argument('name').' account', 'business_id' => $this->option('business-id'), 'status' => 'active'],
        );
        $number = $client->whatsappNumbers()->create([
            'whatsapp_account_id' => $account->id,
            'name' => $this->argument('name'), 'phone_number' => $this->argument('phone'),
            'phone_number_id' => $this->argument('phone_number_id'), 'waba_id' => $this->argument('waba_id'),
            'business_id' => $this->option('business-id'), 'meta_access_token' => $token,
            'app_secret' => $appSecret, 'verify_token' => $verifyToken, 'status' => 'active',
        ]);
        $this->info("WhatsApp number created: {$number->id}");

        return self::SUCCESS;
    }
}
