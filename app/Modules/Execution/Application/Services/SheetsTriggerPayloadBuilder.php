<?php

namespace App\Modules\Execution\Application\Services;

/**
 * Builds Google Sheets trigger payloads. Shared by the poll strategy
 * and test-run payload providers so test and production payloads
 * stay identical.
 */
final class SheetsTriggerPayloadBuilder
{
    /**
     * spreadsheet_changed payload.
     *
     * @return array<string, mixed>
     */
    public function changed(string $spreadsheetId): array
    {
        return ['spreadsheet_id' => $spreadsheetId];
    }

    /**
     * new_row_detected / row_updated payload for one data row.
     *
     * @param  array<int, mixed>  $headers
     * @param  array<int, mixed>  $rawRow
     * @return array<string, mixed>
     */
    public function row(string $spreadsheetId, array $headers, array $rawRow, int $uniqueColumnIndex): array
    {
        $associativeRow = [];

        if ($headers !== []) {
            foreach ($rawRow as $colIndex => $colValue) {
                if (isset($headers[$colIndex])) {
                    $associativeRow[$headers[$colIndex]] = $colValue;
                }
            }
        } else {
            $associativeRow = $rawRow;
        }

        $uniqueId = $rawRow[$uniqueColumnIndex] ?? null;

        return [
            'spreadsheet_id' => $spreadsheetId,
            'row_key' => $uniqueId !== null ? abs(crc32((string) $uniqueId)) : null,
            'row' => $associativeRow,
        ];
    }
}
