<?php

namespace App\Console\Commands;

use App\Models\WhatsappNumber;
use App\Services\Whatsapp\MetaCloudApi;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('gateway:number:test {number}')]
#[Description('Test an official WhatsApp number against Meta Graph API')]
class TestWhatsappNumber extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(MetaCloudApi $meta)
    {
        $number = WhatsappNumber::query()->findOrFail($this->argument('number'));
        $response = $meta->test($number);
        if ($response->failed()) {
            $this->error('Meta connection failed: HTTP '.$response->status());

            return self::FAILURE;
        }
        $this->info('Connected: '.($response->json('display_phone_number') ?: $number->phone_number));

        return self::SUCCESS;
    }
}
