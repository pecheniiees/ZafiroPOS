<?php

namespace App\Services\Whatsapp;

use App\Models\WhatsappNumber;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class MetaCloudApi
{
    public function send(WhatsappNumber $number, array $payload): Response
    {
        return $this->client($number)->post($number->phone_number_id.'/messages', $payload);
    }

    public function test(WhatsappNumber $number): Response
    {
        return $this->client($number)->get($number->phone_number_id, ['fields' => 'id,display_phone_number,verified_name']);
    }

    private function client(WhatsappNumber $number): PendingRequest
    {
        return Http::baseUrl(rtrim(config('whatsapp.graph_url'), '/').'/'.config('whatsapp.api_version'))
            ->withToken($number->meta_access_token)
            ->acceptJson()
            ->asJson()
            ->timeout(20);
    }
}
