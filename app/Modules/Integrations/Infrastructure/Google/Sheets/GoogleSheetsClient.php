<?php

namespace App\Modules\Integrations\Infrastructure\Google\Sheets;

use App\Modules\Connections\Core\ValueObjects\ResolvedGoogleCredentials;
use Google\Client as GoogleClient;
use Google\Service\Sheets as GoogleSheetsService;
use Google\Service\Sheets\Spreadsheet;
use Google\Service\Sheets\SpreadsheetProperties;
use Google\Service\Sheets\BatchUpdateSpreadsheetRequest;
use Google\Service\Sheets\CopySheetToAnotherSpreadsheetRequest;
use Google\Service\Sheets\ValueRange;
use Google\Service\Drive as GoogleDriveService;

class GoogleSheetsClient
{
    private const SCOPE = 'https://www.googleapis.com/auth/drive.file';

    public function createSpreadsheet(ResolvedGoogleCredentials $credentials, string $title): array
    {
        $service = $this->createService($credentials);
        // NOTE: Google API models are built with setters, not the
        // array constructor. Google\Model::__construct() declares zero
        // parameters (it reads one array via func_get_args), so passing
        // an array is flagged by IDEs as "too many arguments" even
        // though it works at runtime. Setters keep this IDE-clean.
        $properties = new SpreadsheetProperties();
        $properties->setTitle($title);
        $spreadsheet = new Spreadsheet();
        $spreadsheet->setProperties($properties);
        $created = $service->spreadsheets->create($spreadsheet, ['fields' => 'spreadsheetId,spreadsheetUrl,properties']);

        return [
            'spreadsheet_id' => $created->getSpreadsheetId(),
            'spreadsheet_url' => $created->getSpreadsheetUrl(),
            'title' => $created->getProperties()->getTitle(),
        ];
    }

    public function getSpreadsheet(ResolvedGoogleCredentials $credentials, string $spreadsheetId): array
    {
        $service = $this->createService($credentials);
        $spreadsheet = $service->spreadsheets->get($spreadsheetId, ['fields' => 'spreadsheetId,properties,sheets.properties']);

        $sheets = [];
        foreach ($spreadsheet->getSheets() as $sheet) {
            $props = $sheet->getProperties();
            $sheets[] = [
                'sheet_id' => $props->getSheetId(),
                'title' => $props->getTitle(),
                'index' => $props->getIndex(),
            ];
        }

        return [
            'spreadsheet_id' => $spreadsheet->getSpreadsheetId(),
            'title' => $spreadsheet->getProperties()->getTitle(),
            'sheets' => $sheets,
        ];
    }

    public function getValues(ResolvedGoogleCredentials $credentials, string $spreadsheetId, string $range): array
    {
        $service = $this->createService($credentials);
        $response = $service->spreadsheets_values->get($spreadsheetId, $range);
        return $response->getValues() ?? [];
    }

    public function appendValues(ResolvedGoogleCredentials $credentials, string $spreadsheetId, string $range, array $values): array
    {
        $service = $this->createService($credentials);
        $body = new ValueRange();
        $body->setValues($values);
        $response = $service->spreadsheets_values->append($spreadsheetId, $range, $body, [
            'valueInputOption' => 'USER_ENTERED',
            'insertDataOption' => 'INSERT_ROWS',
        ]);

        return [
            'updated_range' => $response->getUpdates()->getUpdatedRange(),
            'updated_rows' => $response->getUpdates()->getUpdatedRows(),
            'updated_cells' => $response->getUpdates()->getUpdatedCells(),
        ];
    }

    public function batchUpdate(ResolvedGoogleCredentials $credentials, string $spreadsheetId, array $requests): array
    {
        $service = $this->createService($credentials);
        // setRequests() accepts the raw request arrays; the client
        // serialises them via Model::toSimpleObject(). Do not pass them
        // to the array constructor (see the note in createSpreadsheet()).
        $body = new BatchUpdateSpreadsheetRequest();
        $body->setRequests($requests);
        $response = $service->spreadsheets->batchUpdate($spreadsheetId, $body);

        return [
            'spreadsheet_id' => $response->getSpreadsheetId(),
        ];
    }

    public function copySheetTo(ResolvedGoogleCredentials $credentials, string $sourceSpreadsheetId, int $sheetId, string $destinationSpreadsheetId): array
    {
        $service = $this->createService($credentials);
        // REAL BUG (not just an IDE warning): copyTo() type-hints its
        // third argument as CopySheetToAnotherSpreadsheetRequest, so the
        // previous raw array threw a TypeError at runtime. Build the
        // request object and set the destination on it.
        $body = new CopySheetToAnotherSpreadsheetRequest();
        $body->setDestinationSpreadsheetId($destinationSpreadsheetId);
        $response = $service->spreadsheets_sheets->copyTo($sourceSpreadsheetId, $sheetId, $body);

        return [
            'sheet_id' => $response->getSheetId(),
            'title' => $response->getTitle(),
        ];
    }

    public function copyFile(ResolvedGoogleCredentials $credentials, string $fileId, string $newName): array
    {
        $drive = $this->createDriveService($credentials);
        $file = new \Google\Service\Drive\DriveFile();
        $file->setName($newName);
        $copied = $drive->files->copy($fileId, $file, ['fields' => 'id,webViewLink']);

        return [
            'file_id' => $copied->getId(),
            'web_view_link' => $copied->getWebViewLink(),
        ];
    }

    /**
     * Parses an A1 notation range (e.g., "Sheet1!A1:C10" or "'Form Responses 1'!A1:C10")
     * into a Google API GridRange, resolving the sheet name to the actual sheet ID.
     *
     * GridRange uses exclusive end indexes, so A1:C10 produces endRowIndex=10, endColumnIndex=3.
     */
    public function parseA1Range(ResolvedGoogleCredentials $credentials, string $spreadsheetId, string $a1Range): array
    {
        $a1Range = trim($a1Range);
        if ($a1Range === '') {
            throw new \InvalidArgumentException('A1 range is empty.');
        }

        $sheetName = null;
        $rangeStr = $a1Range;

        if (strpos($a1Range, '!') !== false) {
            $parts = explode('!', $a1Range, 2);
            $rawName = trim($parts[0]);
            $rangeStr = trim($parts[1]);

            if ($rawName === '') {
                throw new \InvalidArgumentException('Empty sheet name in A1 range.');
            }

            // Strip surrounding single quotes if the sheet name is quoted.
            if (strlen($rawName) >= 2 && $rawName[0] === "'" && $rawName[strlen($rawName) - 1] === "'") {
                $rawName = substr($rawName, 1, -1);
                // Unescape doubled apostrophes inside the quoted name.
                $rawName = str_replace("''", "'", $rawName);
            }

            if ($rawName === '') {
                throw new \InvalidArgumentException('Empty sheet name in A1 range.');
            }

            $sheetName = $rawName;
        }

        $spreadsheet = $this->getSpreadsheet($credentials, $spreadsheetId);
        $sheetId = null;

        // Select the first matching sheet (or first sheet if no name specified)
        foreach ($spreadsheet['sheets'] as $sheet) {
            if ($sheetName === null || $sheet['title'] === $sheetName) {
                $sheetId = (int) $sheet['sheet_id'];
                break; // Always break on first match
            }
        }

        if ($sheetId === null) {
            if ($sheetName !== null) {
                throw new \RuntimeException("Sheet '{$sheetName}' not found in spreadsheet.");
            }
            throw new \RuntimeException("Spreadsheet has no sheets.");
        }

        if (!preg_match('/^([A-Z]+)(\d+)(?::([A-Z]+)(\d+))?$/i', $rangeStr, $matches)) {
            throw new \InvalidArgumentException("Invalid A1 range format: {$a1Range}");
        }

        $startCol = $this->columnToIndex($matches[1]);
        $startRow = (int) $matches[2] - 1;

        if (isset($matches[3])) {
            // Multi-cell range: A1:C10
            $endCol = $this->columnToIndex($matches[3]) + 1; // Exclusive end
            $endRow = (int) $matches[4]; // Exclusive end (no -1, then +1)
        } else {
            // Single cell: B5
            $endCol = $startCol + 1; // Exclusive end
            $endRow = $startRow + 1; // Exclusive end
        }

        // Validate that end is not before start (after adjusting for exclusive end)
        if ($endCol <= $startCol || $endRow <= $startRow) {
            throw new \InvalidArgumentException("Invalid A1 range (end before start): {$a1Range}");
        }

        return [
            'sheetId' => $sheetId,
            'startRowIndex' => $startRow,
            'endRowIndex' => $endRow,
            'startColumnIndex' => $startCol,
            'endColumnIndex' => $endCol,
        ];
    }

    private function columnToIndex(string $column): int
    {
        $column = strtoupper($column);
        $index = 0;
        for ($i = 0; $i < strlen($column); $i++) {
            $index = $index * 26 + (ord($column[$i]) - ord('A') + 1);
        }
        return $index - 1;
    }

    protected function createService(ResolvedGoogleCredentials $credentials): GoogleSheetsService
    {
        $client = $this->buildClient($credentials);
        return new GoogleSheetsService($client);
    }

    private function createDriveService(ResolvedGoogleCredentials $credentials): GoogleDriveService
    {
        $client = $this->buildClient($credentials);
        return new GoogleDriveService($client);
    }

    private function buildClient(ResolvedGoogleCredentials $credentials): GoogleClient
    {
        $client = new GoogleClient();
        $client->setClientId((string) config('services.google.client_id'));
        $client->setClientSecret((string) config('services.google.client_secret'));
        $client->setAccessType('offline');
        $client->addScope(self::SCOPE);

        $expiresIn = 3600;
        if ($credentials->expiresAt !== null) {
            $expiresIn = max(0, $credentials->expiresAt->getTimestamp() - time());
        }

        $client->setAccessToken([
            'access_token' => $credentials->accessToken,
            'refresh_token' => $credentials->refreshToken,
            'expires_in' => $expiresIn,
        ]);

        return $client;
    }
}

