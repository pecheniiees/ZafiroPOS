<?php

namespace App\Console\Commands;

use App\Models\ApiKey;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('gateway:key:revoke {key}')]
#[Description('Revoke an API key')]
class RevokeApiKey extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $key = ApiKey::query()->findOrFail($this->argument('key'));
        $key->update(['status' => 'revoked', 'revoked_at' => now()]);
        $this->info("Key {$key->id} revoked.");

        return self::SUCCESS;
    }
}
