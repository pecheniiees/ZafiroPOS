<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\WhatsappNumber;
use App\Services\Whatsapp\AtlasApi;
use Illuminate\Http\Client\Response as ProviderResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AtlasApiController extends Controller
{
    /** @var array<string, string> */
    private const METHODS = [
        'qr' => 'GET', 'getAuthorizationCode' => 'POST', 'getSettings' => 'GET', 'setSettings' => 'POST',
        'getStateInstance' => 'GET', 'getStatusInstance' => 'GET', 'reboot' => 'GET', 'logout' => 'GET',
        'getWaSettings' => 'GET', 'setProfilePicture' => 'POST', 'setProfileName' => 'POST',
        'setProfileStatus' => 'POST', 'getDeviceInfo' => 'GET', 'sendMessage' => 'POST',
        'sendFileByUrl' => 'POST', 'sendFileByUpload' => 'POST', 'uploadFile' => 'POST',
        'sendLocation' => 'POST', 'sendContact' => 'POST', 'sendPoll' => 'POST', 'forwardMessages' => 'POST',
        'sendReaction' => 'POST', 'receiveNotification' => 'GET', 'deleteNotification' => 'DELETE',
        'downloadFile' => 'POST', 'getChatHistory' => 'POST', 'getMessage' => 'POST',
        'lastIncomingMessages' => 'GET', 'lastOutgoingMessages' => 'GET', 'showMessagesQueue' => 'GET',
        'clearMessagesQueue' => 'GET', 'createGroup' => 'POST', 'getGroupData' => 'POST',
        'updateGroupName' => 'POST', 'addGroupParticipant' => 'POST', 'removeGroupParticipant' => 'POST',
        'setGroupAdmin' => 'POST', 'removeAdmin' => 'POST', 'setGroupPicture' => 'POST', 'leaveGroup' => 'POST',
        'sendTextStatus' => 'POST', 'sendMediaStatus' => 'POST', 'sendVotingStatus' => 'POST',
        'getIncomingStatuses' => 'GET', 'getOutgoingStatuses' => 'GET', 'getStatusStatistic' => 'GET',
        'deleteStatus' => 'POST', 'readChat' => 'POST', 'getContacts' => 'GET', 'getContactInfo' => 'POST',
        'getAvatar' => 'POST', 'checkWhatsapp' => 'POST', 'getChats' => 'GET', 'deleteMessage' => 'POST',
        'editMessage' => 'POST', 'archiveChat' => 'POST', 'unarchiveChat' => 'POST',
        'setDisappearingChat' => 'POST',
    ];

    public function __invoke(Request $request, string $method, AtlasApi $atlasApi, ?string $path = null): JsonResponse
    {
        $expectedVerb = self::METHODS[$method] ?? null;
        if (! $expectedVerb) {
            abort(404, 'Unknown ATLAS-API method.');
        }
        if ($request->method() !== $expectedVerb) {
            abort(405, "{$method} requires {$expectedVerb}.");
        }
        if ($method === 'deleteNotification' && blank($path)) {
            throw ValidationException::withMessages(['receiptId' => 'receiptId path parameter is required.']);
        }

        /** @var Client $client */
        $client = $request->attributes->get('client');
        $number = WhatsappNumber::query()
            ->where('client_id', $client->id)
            ->where('provider', 'atlas_api')
            ->where('status', 'active')
            ->when($request->integer('whatsapp_number_id'), fn ($query, $id) => $query->whereKey($id))
            ->firstOrFail();

        $payload = $request->except(['whatsapp_number_id']);
        $files = $request->allFiles();
        foreach (array_keys($files) as $key) {
            unset($payload[$key]);
        }

        $response = $atlasApi->call($number, $method, $expectedVerb, $payload, $path, $files);

        return response()->json($response->json() ?? ['body' => $response->body()], $response->status());
    }

    public static function methods(): array
    {
        return self::METHODS;
    }
}
