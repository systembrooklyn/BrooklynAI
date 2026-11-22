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
            $result = $action->execute($userId, $platform, new DateTimeImmutable);
        } catch (Throwable) {
            return response()->json(['error' => 'picker_start_failed'], 500);
        }

        return response()->json([
            'picker_url' => $result->pickerUrl,
            'expires_at' => $result->expiresAt->format(DATE_ATOM),
        ]);
    }

    public function complete(
        CompletePickerRequest $request,
        ConsumePickerSessionAction $consumeSession,
        CreatePickerTicketAction $createTicket,
        GoogleCredentialsResolver $credentials,
        GoogleDriveClient $drive,
    ): JsonResponse {
        $now = new DateTimeImmutable;

        try {
            $session = $consumeSession->execute(
                (string) $request->input('state'),
                PickerSession::PLATFORM_WEB,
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
            $creds = $credentials->resolve($session->userId, null);
            $file = $drive->getFile($creds, $fileId, ['id', 'name', 'mimeType', 'webViewLink']);

            if (empty($file['id'])) {
                throw new \RuntimeException('Malformed Drive response: missing id.');
            }
        } catch (Throwable) {
            return response()->json(['status' => 'failed', 'error' => 'file_not_accessible']);
        }

        try {
            $ticket = $createTicket->execute(
                userId: $session->userId,
                fileId: (string) $file['id'],
                name: isset($file['name']) ? (string) $file['name'] : null,
                mimeType: isset($file['mime_type']) ? (string) $file['mime_type'] : null,
                webViewLink: isset($file['web_view_link']) ? (string) $file['web_view_link'] : null,
                now: $now,
            );
        } catch (PickerException $e) {
            return response()->json(['status' => 'failed', 'error' => $e->errorCode()], 422);
        }

        return response()->json([
            'status' => 'ok',
            'ticket' => $ticket->rawTicket,
            'file' => [
                'file_id' => $ticket->ticket->fileId,
                'name' => $ticket->ticket->name,
                'mime_type' => $ticket->ticket->mimeType,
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
            'file' => [
                'file_id' => $ticket->fileId,
                'name' => $ticket->name,
                'mime_type' => $ticket->mimeType,
                'web_view_link' => $ticket->webViewLink,
            ],
        ]);
    }

    private function resolvePlatform(Request $request): string
    {
        $value = $request->header('X-Client-Platform');
        if (is_string($value) && strtolower(trim($value)) === 'mobile') {
            return 'mobile';
        }

        return 'web';
    }
}
