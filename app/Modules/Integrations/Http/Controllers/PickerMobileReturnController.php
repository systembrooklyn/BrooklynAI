<?php

namespace App\Modules\Integrations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Integrations\Application\Actions\ConsumeMobileReturnAction;
use App\Modules\Integrations\Core\Entities\PickerMobileReturn;
use App\Modules\Integrations\Core\Exceptions\PickerException;
use DateTimeImmutable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class PickerMobileReturnController extends Controller
{
    public function show(
        Request $request,
        ConsumeMobileReturnAction $consume
    ): Response {
        $rt = (string) $request->query('rt', '');

        $headers = [
            'Cache-Control' => 'no-store',
            'Referrer-Policy' => 'no-referrer',
        ];

        if ($rt === '') {
            return response()->view('integrations::picker.error', [], 410, $headers);
        }

        try {
            /** @var PickerMobileReturn $return */
            $return = $consume->execute($rt, new DateTimeImmutable);
        } catch (PickerException $e) {
            return response()->view('integrations::picker.error', [], 410, $headers);
        }

        if ($return->isSuccess()) {
            $deepLink = 'brooklynai://picker/result?status=success&ticket=' . rawurlencode((string) $return->rawTicket);
        } else {
            $deepLink = 'brooklynai://picker/result?status=failed&error=' . rawurlencode((string) $return->errorCode);
        }

        return response()->view('integrations::picker.deep-link-redirect', [
            'deepLink' => $deepLink,
            'success' => $return->isSuccess(),
            'errorCode' => $return->isSuccess() ? null : (string) $return->errorCode,
        ], 200, $headers);
    }
}
