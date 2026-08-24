<?php

namespace App\Console\Commands;

use App\Models\Client;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('gateway:key:create {client} {--name=AtlasPOS}')]
#[Description('Create an API key; the plaintext is displayed once')]
class CreateApiKey extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $client = Client::query()->findOrFail($this->argument('client'));
        $plain = 'atlas_'.Str::random(48);
        $key = $client->apiKeys()->create(['name' => $this->option('name'), 'prefix' => substr($plain, 0, 16), 'key_hash' => hash('sha256', $plain), 'status' => 'active']);
        $this->warn('Copy this key now. It will not be shown again:');
        $this->line($plain);
        $this->info("Key ID: {$key->id}");

        return self::SUCCESS;
    }
}
