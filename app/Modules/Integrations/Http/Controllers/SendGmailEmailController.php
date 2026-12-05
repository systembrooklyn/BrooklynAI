<?php

namespace App\Modules\Integrations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Connections\Core\Exceptions\ConnectionNotFoundException;
use App\Modules\Integrations\Application\Actions\SendGmailEmailAction;
use App\Modules\Integrations\Application\DTOs\SendGmailEmailInput;
use App\Modules\Integrations\Http\Requests\SendGmailEmailRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class SendGmailEmailController extends Controller
{
    public function __invoke(
        SendGmailEmailRequest $request,
        SendGmailEmailAction $action,
    ): JsonResponse {
        $user = $request->user();

        try {
            $action->execute(new SendGmailEmailInput(
                userId: (int) $user->id,
                fromEmail: (string) $user->email,
                to: (string) $request->input('to'),
                subject: (string) $request->input('subject'),
                htmlBody: (string) $request->input('body'),
                connectionId: $request->filled('connection_id')
                    ? (int) $request->input('connection_id')
                    : null,
                cc: $this->parseAddressList($request->input('cc')),
                bcc: $this->parseAddressList($request->input('bcc')),
                isHtml: $request->boolean('is_html', true),
            ));

            return response()->json(['message' => 'Email sent successfully!']);
        } catch (ConnectionNotFoundException $e) {
            return response()->json([
                'error' => 'Connection not found',
            ], 404);
        } catch (\Exception $e) {
            Log::error('GmailService Error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'user_id' => $user?->id,
                'email' => $user?->email,
            ]);

            // Generic message only: never return exception details,
            // file paths, or line numbers to the client.
            return response()->json([
                'error' => 'Email send failed',
            ], 500);
        }
    }

    /**
     * @return array<int, string>
     */
    private function parseAddressList(mixed $value): array
    {
        if (! is_string($value) || trim($value) === '') {
            return [];
        }

        $addresses = [];

        foreach (explode(',', $value) as $part) {
            $address = trim($part);

            if ($address !== '') {
                $addresses[] = $address;
            }
        }

        return array_values(array_unique($addresses));
    }
}
