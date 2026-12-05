<?php

namespace App\Modules\Integrations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Connections\Core\Repositories\ConnectionRepository;
use App\Modules\Integrations\Application\Actions\ConsumePickerSessionAction;
use App\Modules\Integrations\Application\Actions\CreatePickerSessionAction;
use App\Modules\Integrations\Application\Actions\CreatePickerTicketAction;
use App\Modules\Integrations\Application\Actions\RedeemPickerTicketAction;
use App\Modules\Integrations\Core\Entities\PickerSession;
use App\Modules\Integrations\Core\Exceptions\PickerException;
use App\Modules\Integrations\Core\ValueObjects\PickerResourceType;
use App\Modules\Integrations\Http\Requests\CompletePickerRequest;
use App\Modules\Integrations\Http\Requests\RedeemPickerTicketRequest;
use App\Modules\Integrations\Infrastructure\Google\Drive\GoogleDriveClient;
use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

final class PickerApiController extends Controller
{
    private const DRIVE_FILE_SCOPE = 'https://www.googleapis.com/auth/drive.file';

    public function start(
        Request $request,
        CreatePickerSessionAction $action,
        ConnectionRepository $connections,
    ): JsonResponse {
        $userId = (int) $request->user()->id;
        $platform = $this->resolvePlatform($request);
        $resourceType = $request->input('resource_type', PickerResourceType::DEFAULT);
        if (! is_string($resourceType) || ! PickerResourceType::isValid($resourceType)) {
            return response()->json(['error' => 'picker_invalid_resource_type'], 422);
        }

        $hasDrive = false;
        foreach ($connections->listForUser($userId) as $connection) {
            if ($connection->provider === 'google' && $connection->hasScope(self::DRIVE_FILE_SCOPE)) {
                $hasDrive = true;
                break;
            }
        }

        if (! $hasDrive) {
            return response()->json([
                'error' => 'drive_connection_required',
                'start_url' => '/api/connections/google/start?capability=drive',
            ], 409);
        }

        try {
            $result = $action->execute($userId, $platform, new DateTimeImmutable, $resourceType);
        } catch (Throwable) {
            return response()->json(['error' => 'picker_start_failed'], 500);
        }

        return response()->json([
            'picker_url' => $result->pickerUrl,
            'resource_type' => $result->resourceType,
            'expires_at' => $result->expiresAt->format(DATE_ATOM),
        ]);
    }

    public function complete(
        CompletePickerRequest $request,
        ConsumePickerSessionAction $consumeSession,
        CreatePickerTicketAction $createTicket,
        GoogleCredentialsResolver $credentials,
        GoogleDriveClient $drive,
        ConnectionRepository $connections,
    ): JsonResponse {
        $now = new DateTimeImmutable;

        try {
            // The hosted page serves both the website (web) and the
            // SPA test console (spa); complete() is same-origin for
            // both, so either hosted platform may consume here.
            // Mobile sessions still cannot complete through this
            // endpoint.
            $session = $consumeSession->execute(
                (string) $request->input('state'),
                [PickerSession::PLATFORM_WEB, PickerSession::PLATFORM_SPA],
                $now,
            );
        } catch (PickerException $e) {
            return response()->json(['status' => 'failed', 'error' => $e->errorCode()], 410);
        }

        $error = $request->input('error');
        if (is_string($error) && $error !== '') {
            return response()->json(['status' => 'failed', 'error' => $error]);
        }

        $fileId = (string) $request->input('file_id');

        try {
            // Verify with the Drive connection's token, NOT the legacy
            // user (login) token: resolve($userId, null) reads the
            // Socialite login token, which has no Drive scope at all,
            // so files.get always 403'd as file_not_accessible even
            // though the Picker itself (drive.file token) could see
            // the file. The connection token carries drive.file, and
            // picking the file in the Picker grants this client
            // access to it.
            $creds = $credentials->resolve($session->userId, $this->driveConnectionId($connections, $session->userId));
            $file = $drive->getFile($creds, $fileId, ['id', 'name', 'mimeType', 'webViewLink']);

            if (empty($file['id'])) {
                throw new \RuntimeException('Malformed Drive response: missing id.');
            }
        } catch (Throwable) {
            return response()->json(['status' => 'failed', 'error' => 'file_not_accessible']);
        }

        $mimeType = isset($file['mime_type']) ? (string) $file['mime_type'] : null;

        // Server-side resource-type check, after Drive verification.
        // A spreadsheet/form/folder session must not accept any other
        // file, even if the Picker UI was bypassed. No ticket is created.
        if (! PickerResourceType::matches($session->resourceType, $mimeType)) {
            return response()->json(['status' => 'failed', 'error' => 'wrong_resource_type']);
        }

        try {
            $ticket = $createTicket->execute(
                userId: $session->userId,
                fileId: (string) $file['id'],
                name: isset($file['name']) ? (string) $file['name'] : null,
                mimeType: $mimeType,
                webViewLink: isset($file['web_view_link']) ? (string) $file['web_view_link'] : null,
                now: $now,
                resourceType: $session->resourceType,
            );
        } catch (PickerException $e) {
            return response()->json(['status' => 'failed', 'error' => $e->errorCode()], 422);
        }

        return response()->json([
            'status' => 'ok',
            'ticket' => $ticket->rawTicket,
            'resource_type' => $ticket->ticket->resourceType,
            'file' => [
                'file_id' => $ticket->ticket->fileId,
                'name' => $ticket->ticket->name,
                'mime_type' => $ticket->ticket->mimeType,
                'resource_type' => $ticket->ticket->resourceType,
                'web_view_link' => $ticket->ticket->webViewLink,
            ],
            'expires_at' => $ticket->ticket->expiresAt->format(DATE_ATOM),
        ]);
    }

    public function redeem(
        RedeemPickerTicketRequest $request,
        RedeemPickerTicketAction $action,
    ): JsonResponse {
        $userId = (int) $request->user()->id;
        $rawTicket = (string) $request->input('ticket');

        try {
            $ticket = $action->execute($userId, $rawTicket, new DateTimeImmutable);
        } catch (PickerException $e) {
            $code = $e->errorCode();
            $status = match ($code) {
                'picker_ticket_not_found', 'picker_ticket_not_owned' => 404,
                'picker_ticket_consumed', 'picker_ticket_expired' => 410,
                default => 422,
            };

            return response()->json(['error' => $code], $status);
        }

        return response()->json([
            'status' => 'ok',
            'resource_type' => $ticket->resourceType,
            'file' => [
                'file_id' => $ticket->fileId,
                'name' => $ticket->name,
                'mime_type' => $ticket->mimeType,
                'resource_type' => $ticket->resourceType,
                'web_view_link' => $ticket->webViewLink,
            ],
        ]);
    }

    private function resolvePlatform(Request $request): string
    {
        $value = $request->header('X-Client-Platform');
        if (is_string($value)) {
            $normalized = strtolower(trim($value));

            if ($normalized === PickerSession::PLATFORM_MOBILE) {
                return PickerSession::PLATFORM_MOBILE;
            }

            if ($normalized === PickerSession::PLATFORM_SPA) {
                return PickerSession::PLATFORM_SPA;
            }
        }

        return PickerSession::PLATFORM_WEB;
    }

    /**
     * Id of the user's first Google connection holding drive.file,
     * or null to fall back to the legacy user token.
     */
    private function driveConnectionId(ConnectionRepository $connections, int $userId): ?int
    {
        foreach ($connections->listForUser($userId) as $connection) {
            if ($connection->provider === 'google' && $connection->hasScope(self::DRIVE_FILE_SCOPE)) {
                return $connection->id;
            }
        }

        return null;
    }
}
