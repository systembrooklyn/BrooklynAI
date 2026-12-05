<?php

use App\Modules\Integrations\Http\Controllers\AddSheetController;
use App\Modules\Integrations\Http\Controllers\AppendRowByHeadersController;
use App\Modules\Integrations\Http\Controllers\AppendSheetDataController;
use App\Modules\Integrations\Http\Controllers\AppendTextController;
use App\Modules\Integrations\Http\Controllers\CatalogController;
use App\Modules\Integrations\Http\Controllers\ClearSheetDataController;
use App\Modules\Integrations\Http\Controllers\CreateCalendarEventController;
use App\Modules\Integrations\Http\Controllers\CreateDocumentController;
use App\Modules\Integrations\Http\Controllers\DeleteCalendarEventController;
use App\Modules\Integrations\Http\Controllers\DeleteDocumentController;
use App\Modules\Integrations\Http\Controllers\DeleteSheetController;
use App\Modules\Integrations\Http\Controllers\DownloadPdfController;
use App\Modules\Integrations\Http\Controllers\GenerateAndEmailPdfController;
use App\Modules\Integrations\Http\Controllers\GenerateFromTemplateController;
use App\Modules\Integrations\Http\Controllers\GetCalendarEventController;
use App\Modules\Integrations\Http\Controllers\GetDocumentController;
use App\Modules\Integrations\Http\Controllers\GetHomeScreenMetricsController;
use App\Modules\Integrations\Http\Controllers\GetRealtimeOverviewController;
use App\Modules\Integrations\Http\Controllers\GetReportController;
use App\Modules\Integrations\Http\Controllers\GetSheetDataController;
use App\Modules\Integrations\Http\Controllers\GetSpreadsheetController;
use App\Modules\Integrations\Http\Controllers\GetTopPagesByViewsController;
use App\Modules\Integrations\Http\Controllers\ListCalendarEventsController;
use App\Modules\Integrations\Http\Controllers\ListDocumentsController;
use App\Modules\Integrations\Http\Controllers\ListGmailLabelsController;
use App\Modules\Integrations\Http\Controllers\ListPropertiesController;
use App\Modules\Integrations\Http\Controllers\ListSpreadsheetsController;
use App\Modules\Automation\Http\Controllers\PickerWorkflowController;
use App\Modules\Integrations\Http\Controllers\PickerApiController;
use App\Modules\Integrations\Http\Controllers\PickerHostedController;
use App\Modules\Integrations\Http\Controllers\PickerMobileCallbackController;
use App\Modules\Integrations\Http\Controllers\PickerMobileReturnController;
use App\Modules\Integrations\Http\Controllers\SendGmailEmailController;
use App\Modules\Integrations\Http\Controllers\UpdateCalendarEventController;
use App\Modules\Integrations\Http\Controllers\UpdateDocumentController;
use App\Modules\Integrations\Http\Controllers\UpdateSheetDataController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('api')->group(function () {
    // Catalog / Discovery
    Route::get('/catalog', CatalogController::class);

    /*
     * Phase 1 — Gmail send-only.
     *
     * Only the send_email HTTP endpoint remains active. The Gmail labels
     * endpoint requires gmail.readonly or gmail.labels (restricted from the
     * current release). Its controller and service remain preserved in the
     * codebase for future reactivation.
     */
    Route::post('/email/send', SendGmailEmailController::class);
    // Phase 1: disabled (requires gmail.readonly / gmail.labels)
    // Route::get('/gmail/labels', ListGmailLabelsController::class);

    // Google Calendar
    Route::post('/calendar/events', CreateCalendarEventController::class);
    Route::get('/calendar/events', ListCalendarEventsController::class);
    Route::get('/calendar/events/{eventId}', GetCalendarEventController::class);
    Route::put('/calendar/events/{eventId}', UpdateCalendarEventController::class);
    Route::delete('/calendar/events/{eventId}', DeleteCalendarEventController::class);

    // Google Sheets
    Route::get('/google-sheets', ListSpreadsheetsController::class);
    Route::get('/google-sheets/{id}', GetSpreadsheetController::class);
    Route::post('/google-sheets/{id}', AddSheetController::class);
    Route::delete('/google-sheets/{id}', DeleteSheetController::class);
    Route::get('/google-sheets/{id}/data', GetSheetDataController::class);
    Route::put('/google-sheets/{id}/data', UpdateSheetDataController::class);
    Route::post('/google-sheets/{id}/data', AppendSheetDataController::class);
    Route::delete('/google-sheets/{id}/data', ClearSheetDataController::class);
    Route::post('/google-sheets/{spreadsheetId}/append-under-header', AppendRowByHeadersController::class);

    // Google Docs
    Route::get('/google/docs', ListDocumentsController::class);
    Route::post('/google/docs', CreateDocumentController::class);
    Route::post('/google/docs/generate', GenerateFromTemplateController::class);
    Route::post('/google/docs/generate-and-email', GenerateAndEmailPdfController::class);
    Route::get('/google/docs/{documentId}/pdf', DownloadPdfController::class);
    Route::get('/google/docs/{documentId}', GetDocumentController::class);
    Route::post('/google/docs/{documentId}', AppendTextController::class);
    Route::put('/google/docs/{documentId}', UpdateDocumentController::class);
    Route::delete('/google/docs/{documentId}', DeleteDocumentController::class);

    // Google Analytics
    Route::get('/google/analytics/properties', ListPropertiesController::class);
    Route::post('/google/analytics/properties/{propertyId}', GetReportController::class);
    Route::get('/google/analytics/properties/{propertyId}/realtime', GetRealtimeOverviewController::class);
    Route::post('/google/analytics/home-metrics/{propertyId}', GetHomeScreenMetricsController::class);
    Route::get('/google/analytics/viewsbypage/{propertyId}', GetTopPagesByViewsController::class);

    // Hosted Picker (Task 2) — Sanctum-protected endpoints.
    Route::post('/picker/start', [PickerApiController::class, 'start'])
        ->middleware('throttle:picker-start');
    Route::post('/picker/redeem', [PickerApiController::class, 'redeem'])
        ->middleware('throttle:picker-redeem');

    // Attach a redeemed Picker selection to a workflow trigger/step:
    // persists the stable Google resource ID in the node's config.
    // Same throttle as picker-start; the controller lives in Automation
    // because it writes workflow config (see PickerWorkflowController).
    Route::post('/picker/attach', [PickerWorkflowController::class, 'attach'])
        ->middleware('throttle:picker-start');
});


// Hosted Picker (Task 2) — non-Sanctum endpoints.
Route::middleware('api')->group(function () {
    // Web Blade page: state nonce in query string.
    Route::get('/picker/hosted', [PickerHostedController::class, 'show'])
        ->middleware('throttle:picker-hosted');

    // Web Picker JS POST: state nonce in body.
    // Origin is validated BEFORE the `picker-complete` throttle so that an
    // invalid-Origin request from a shared IP cannot consume that IP's
    // legitimate quota. See VerifyPickerCompleteOriginAndThrottle for why
    // the two are composed into one middleware.
    Route::middleware(\App\Modules\Integrations\Http\Middleware\VerifyPickerCompleteOriginAndThrottle::class)
        ->post('/api/picker/complete', [PickerApiController::class, 'complete']);

    // Mobile OAuth callback: state nonce in query; issues 302 to return page.
    Route::get('/api/picker/mobile/callback', PickerMobileCallbackController::class)
        ->middleware('throttle:picker-mobile-callback');

    // Mobile return page: return token in query; renders deep-link redirect.
    Route::get('/picker/mobile/return', [PickerMobileReturnController::class, 'show'])
        ->middleware('throttle:picker-mobile-return');
});
