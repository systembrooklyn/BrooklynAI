<?php

namespace App\Modules\Integrations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Connections\Core\Repositories\ConnectionRepository;
use App\Modules\Integrations\Application\Actions\ConsumePickerSessionAction;
use App\Modules\Integrations\Application\Actions\CreateMobileReturnAction;
use App\Modules\Integrations\Application\Actions\CreatePickerTicketAction;
use App\Modules\Integrations\Application\DTOs\CreateMobileReturnResult;
use App\Modules\Integrations\Core\Entities\PickerSession;
use App\Modules\Integrations\Core\Exceptions\PickerException;
use App\Modules\Integrations\Core\ValueObjects\PickerResourceType;
use App\Modules\Integrations\Infrastructure\Google\Drive\GoogleDriveClient;
use DateTimeImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class PickerMobileCallbackController extends Controller
{
    private const DRIVE_FILE_SCOPE = 'https://www.googleapis.com/auth/drive.file';

    public function __invoke(
        Request $request,
        ConsumePickerSessionAction $consumeSession,
        CreateMobileReturnAction $createReturn,
        CreatePickerTicketAction $createTicket,
        GoogleCredentialsResolver $credentials,
        GoogleDriveClient $drive,
        ConnectionRepository $connections,
    ): RedirectResponse|Response {
        $now = new DateTimeImmutable;
        $state = (string) $request->query('state', '');
        $code = (string) $request->query('code', '');
        $pickedRaw = (string) $request->query('picked_file_ids', '');

        // 1. Consume state — MOBILE platform is required here.
        try {
            if ($state === '') {
                throw PickerException::sessionNotFound();
            }
            $session = $consumeSession->execute($state, PickerSession::PLATFORM_MOBILE, $now);
        } catch (PickerException) {
            return response()->view('integrations::picker.error', [], 410)
                ->header('Cache-Control', 'no-store')
                ->header('Referrer-Policy', 'no-referrer');
        }

        // 2. Exchange OAuth code (Transient)
        if ($code === '') {
            return $this->redirectToReturn(
                $this->failureReturn($session->userId, 'picker_cancelled', $now, $createReturn),
            );
        }

        try {
            $tokenResponse = Http::timeout(5)->connectTimeout(3)->asForm()->post('https://oauth2.googleapis.com/token', [
                'client_id' => (string) config('services.google.picker_mobile_client_id'),
                'client_secret' => (string) config('services.google.picker_mobile_client_secret'),
                'code' => $code,
                'grant_type' => 'authorization_code',
                'redirect_uri' => url('/api/picker/mobile/callback'),
            ]);

            if (! $tokenResponse->successful() || empty($tokenResponse->json('access_token'))) {
                throw new \RuntimeException('OAuth token exchange rejected by Google or missing access_token.');
            }
        } catch (Throwable) {
            // Token is discarded immediately. Never persisted or exposed.
            return $this->redirectToReturn(
                $this->failureReturn($session->userId, 'oauth_exchange_failed', $now, $createReturn),
            );
        }

        // 3. Verify picked file
        $picked = array_values(array_filter(array_map('trim', explode(',', $pickedRaw))));
        if ($picked === []) {
            return $this->redirectToReturn(
                $this->failureReturn($session->userId, 'picker_cancelled', $now, $createReturn),
            );
        }

        $fileId = $picked[0];

        try {
            // Verify with the Drive connection's token, NOT the legacy
            // user (login) token: resolve($userId, null) reads the
            // Socialite login token, which has no Drive scope at all,
            // so files.get always 403'd as file_not_accessible even
            // though the Picker itself (drive.file token) could see
            // the file. Same fix as the web complete() endpoint: the
            // connection token carries drive.file, and picking the
            // file in the Picker grants this client access to it.
            $creds = $credentials->resolve($session->userId, $this->driveConnectionId($connections, $session->userId));
            $file = $drive->getFile($creds, $fileId, ['id', 'name', 'mimeType', 'webViewLink']);

            if (empty($file['id'])) {
                throw new \RuntimeException('Malformed Drive response: missing id.');
            }
        } catch (Throwable) {
            return $this->redirectToReturn(
                $this->failureReturn($session->userId, 'file_not_accessible', $now, $createReturn),
            );
        }

        // 3b. Same server-side resource-type check as the web flow:
        // the verified MIME type must match the session's resource type.
        // No ticket is created on mismatch.
        $mimeType = isset($file['mime_type']) ? (string) $file['mime_type'] : null;
        if (! PickerResourceType::matches($session->resourceType, $mimeType)) {
            return $this->redirectToReturn(
                $this->failureReturn($session->userId, 'wrong_resource_type', $now, $createReturn),
            );
        }

        // 4. Atomic creation of ticket + return record
        try {
            $result = DB::transaction(function () use ($session, $file, $mimeType, $now, $createTicket, $createReturn) {
                $ticket = $createTicket->execute(
                    userId: $session->userId,
                    fileId: (string) $file['id'],
                    name: isset($file['name']) ? (string) $file['name'] : null,
                    mimeType: $mimeType,
                    webViewLink: isset($file['web_view_link']) ? (string) $file['web_view_link'] : null,
                    now: $now,
                    resourceType: $session->resourceType,
                );

                return $createReturn->forSuccess(
                    userId: $session->userId,
                    pickerTicketId: (int) $ticket->ticket->id,
                    rawTicket: $ticket->rawTicket,
                    now: $now,
                );
            });
        } catch (Throwable) {
            return $this->redirectToReturn(
                $this->failureReturn($session->userId, 'internal_error', $now, $createReturn),
            );
        }

        return $this->redirectToReturn($result);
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

    private function failureReturn(
        int $userId,
        string $errorCode,
        DateTimeImmutable $now,
        CreateMobileReturnAction $createReturn,
    ): CreateMobileReturnResult {
        return $createReturn->forFailure($userId, $errorCode, $now);
    }

    private function redirectToReturn(CreateMobileReturnResult $result): RedirectResponse
    {
        $response = redirect()->away(
            url('/picker/mobile/return?rt=' . rawurlencode($result->rawReturnToken)),
            302,
        );

        $response->headers->set(
            'Cache-Control',
            'no-store, no-cache, must-revalidate, max-age=0'
        );
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }
}
