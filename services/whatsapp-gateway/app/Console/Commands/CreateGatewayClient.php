<?php

namespace App\Console\Commands;

use App\Models\Client;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('gateway:client:create {name} {--slug=} {--webhook-url=} {--webhook-secret=}')]
#[Description('Create an API client and optional signed webhook endpoint')]
class CreateGatewayClient extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $client = Client::query()->create(['name' => $this->argument('name'), 'slug' => $this->option('slug') ?: Str::slug($this->argument('name')).'-'.Str::lower(Str::random(6)), 'status' => 'active']);
        if ($this->option('webhook-url')) {
            $client->webhookEndpoint()->create(['url' => $this->option('webhook-url'), 'secret' => $this->option('webhook-secret') ?: Str::random(64), 'active' => true]);
        }
        $this->info("Client created: {$client->id} ({$client->slug})");

        return self::SUCCESS;
    }
}
