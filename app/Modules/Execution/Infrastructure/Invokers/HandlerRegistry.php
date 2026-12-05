<?php

namespace App\Modules\Execution\Infrastructure\Invokers;

use App\Modules\Execution\Core\Contracts\ActionHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Drive\DriveCopyFileHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Drive\DriveCreateFileHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Drive\DriveCreateFolderHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Drive\DriveDeleteFileHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Drive\DriveDownloadFileHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Drive\DriveExportWorkspaceFileHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Drive\DriveGetFileDetailsHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Drive\DriveListAccessibleFilesHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Drive\DriveMoveFileHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Drive\DriveRenameFileHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Drive\DriveSearchAccessibleFilesHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Drive\DriveShareFileHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Drive\DriveUpdateFileMetadataHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Drive\DriveUploadFileHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Forms\AddQuestionsHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Forms\GetFormDetailsHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Forms\GetResponseDetailsHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Forms\ReadFormResponsesHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Forms\UpdateFormHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\GmailSendEmailHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets\CreateSpreadsheetHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets\GetSpreadsheetDetailsHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets\ListSpreadsheetTabsHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets\CreateSheetHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets\RenameSheetHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets\DeleteSheetHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets\ReadRowsHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets\GetRowDetailsHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets\GetRowsFromRangeHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets\LookupSpreadsheetRowsHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets\AddNewRowHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets\AddMultipleRowsHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets\UpdateSpreadsheetRowHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets\UpdateMultipleRowsHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets\BatchUpdateCellValuesHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets\ClearSpreadsheetRowHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets\DeleteRowsHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets\AddConditionalFormattingRuleHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets\FormatSpreadsheetRowHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets\CopySheetToSpreadsheetHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets\CreateSpreadsheetFromTemplateHandler;

final class HandlerRegistry
{
    private const HANDLERS = [
        'google.gmail.send_email' => GmailSendEmailHandler::class,

        // Drive Actions
        'google.drive.create_file' => DriveCreateFileHandler::class,
        'google.drive.upload_file' => DriveUploadFileHandler::class,
        'google.drive.get_file_details' => DriveGetFileDetailsHandler::class,
        'google.drive.download_file' => DriveDownloadFileHandler::class,
        'google.drive.update_file_metadata' => DriveUpdateFileMetadataHandler::class,
        'google.drive.copy_file' => DriveCopyFileHandler::class,
        'google.drive.move_file' => DriveMoveFileHandler::class,
        'google.drive.rename_file' => DriveRenameFileHandler::class,
        'google.drive.delete_file' => DriveDeleteFileHandler::class,
        'google.drive.create_folder' => DriveCreateFolderHandler::class,
        'google.drive.list_accessible_files' => DriveListAccessibleFilesHandler::class,
        'google.drive.search_accessible_files' => DriveSearchAccessibleFilesHandler::class,
        'google.drive.share_file' => DriveShareFileHandler::class,
        'google.drive.export_workspace_file' => DriveExportWorkspaceFileHandler::class,

        // Sheets Actions
        // Forms Actions
        'google.forms.get_form_details' => GetFormDetailsHandler::class,
        'google.forms.add_questions' => AddQuestionsHandler::class,
        'google.forms.update_form' => UpdateFormHandler::class,
        'google.forms.read_form_responses' => ReadFormResponsesHandler::class,
        'google.forms.get_response_details' => GetResponseDetailsHandler::class,

        // Sheets Actions
        'google.sheets.create_spreadsheet' => CreateSpreadsheetHandler::class,
        'google.sheets.get_spreadsheet_details' => GetSpreadsheetDetailsHandler::class,
        'google.sheets.list_spreadsheet_tabs' => ListSpreadsheetTabsHandler::class,
        'google.sheets.create_sheet' => CreateSheetHandler::class,
        'google.sheets.rename_sheet' => RenameSheetHandler::class,
        'google.sheets.delete_sheet' => DeleteSheetHandler::class,
        'google.sheets.read_rows' => ReadRowsHandler::class,
        'google.sheets.get_row_details' => GetRowDetailsHandler::class,
        'google.sheets.get_rows_from_range' => GetRowsFromRangeHandler::class,
        'google.sheets.lookup_spreadsheet_rows' => LookupSpreadsheetRowsHandler::class,
        'google.sheets.add_new_row' => AddNewRowHandler::class,
        'google.sheets.add_multiple_rows' => AddMultipleRowsHandler::class,
        'google.sheets.update_spreadsheet_row' => UpdateSpreadsheetRowHandler::class,
        'google.sheets.update_multiple_rows' => UpdateMultipleRowsHandler::class,
        'google.sheets.batch_update_cell_values' => BatchUpdateCellValuesHandler::class,
        'google.sheets.clear_spreadsheet_row' => ClearSpreadsheetRowHandler::class,
        'google.sheets.delete_rows' => DeleteRowsHandler::class,
        'google.sheets.add_conditional_formatting_rule' => AddConditionalFormattingRuleHandler::class,
        'google.sheets.format_spreadsheet_row' => FormatSpreadsheetRowHandler::class,
        'google.sheets.copy_sheet_to_spreadsheet' => CopySheetToSpreadsheetHandler::class,
        'google.sheets.create_spreadsheet_from_template' => CreateSpreadsheetFromTemplateHandler::class,
    ];

    public function resolve(string $integrationKey, string $actionKey): ?string
    {
        return self::HANDLERS[$integrationKey.'.'.$actionKey] ?? null;
    }
}
