<?php

namespace App\Services\Whatsapp;

use App\Models\Message;
use App\Models\WhatsappNumber;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AtlasApi
{
    /**
     * Call any supported Green API compatible method exposed by ATLAS-API.
     */
    public function call(
        WhatsappNumber $number,
        string $method,
        string $httpMethod = 'GET',
        array $payload = [],
        ?string $path = null,
        array $files = [],
    ): Response {
        $url = $this->methodUrl($number, $method, $path);
        $request = Http::acceptJson()->timeout(60);

        foreach ($files as $name => $file) {
            $request = $request->attach($name, fopen($file->getRealPath(), 'r'), $file->getClientOriginalName());
        }

        return match (strtoupper($httpMethod)) {
            'POST' => $files === []
                ? $request->asJson()->post($url, $payload)
                : $request->post($url, $payload),
            'DELETE' => $request->delete($url, $payload),
            default => $request->get($url, $payload),
        };
    }

    public function send(Message $message, WhatsappNumber $number): Response
    {
        $base = $this->baseUrl($number);
        $method = $message->type === 'text' ? 'sendMessage' : 'sendFileByUrl';
        $url = $base.'/waInstance'.$number->provider_instance_id.'/'.$method.'/'.$number->provider_api_token;

        return Http::acceptJson()->asJson()->timeout(30)->post($url, $this->payload($message));
    }

    public function state(WhatsappNumber $number): Response
    {
        return $this->call($number, 'getStateInstance');
    }

    private function methodUrl(WhatsappNumber $number, string $method, ?string $path = null): string
    {
        $url = $this->baseUrl($number)
            .'/waInstance'.$number->provider_instance_id.'/'.$method.'/'.$number->provider_api_token;

        return $path === null || $path === '' ? $url : $url.'/'.rawurlencode($path);
    }

    private function baseUrl(WhatsappNumber $number): string
    {
        return rtrim((string) ($number->provider_api_url ?: config('whatsapp.atlas_api_url')), '/');
    }

    private function payload(Message $message): array
    {
        $chatId = preg_replace('/\D+/', '', $message->phone).'@c.us';
        if ($message->type === 'text') {
            return ['chatId' => $chatId, 'message' => data_get($message->content, 'text.body')];
        }
        if ($message->type === 'template') {
            throw new RuntimeException('Templates are not supported by Atlas API provider.');
        }

        $media = (array) data_get($message->content, $message->type, []);
        $path = parse_url((string) ($media['link'] ?? ''), PHP_URL_PATH);

        return [
            'chatId' => $chatId,
            'urlFile' => $media['link'] ?? null,
            'fileName' => $media['filename'] ?? basename((string) $path) ?: $message->type,
            'caption' => $media['caption'] ?? null,
        ];
    }
}
