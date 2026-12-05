<?php

namespace App\Modules\Execution\Application\TestPayload;

use App\Modules\Automation\Core\Entities\WorkflowTrigger;
use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Execution\Application\Contracts\TestPayloadProvider;
use App\Modules\Execution\Application\DTOs\TestPayload;
use App\Modules\Execution\Application\Services\SheetsTriggerPayloadBuilder;
use App\Modules\Execution\Core\Exceptions\TestDataUnavailableException;
use App\Modules\Execution\Core\Exceptions\TestRunNotPossibleException;
use App\Modules\Integrations\Infrastructure\Google\Sheets\GoogleSheetsClient;

/**
 * Latest spreadsheet state as a test payload: spreadsheet_changed
 * gets its production payload; row triggers get the sheet's last
 * data row. Read-only: snapshots are never read or written.
 */
final class SheetsLatestTestPayloadProvider implements TestPayloadProvider
{
    public function __construct(
        private readonly GoogleCredentialsResolver $credentials,
        private readonly GoogleSheetsClient $sheetsClient,
        private readonly SheetsTriggerPayloadBuilder $builder,
    ) {}

    public function supports(WorkflowTrigger $trigger): bool
    {
        return $trigger->integrationKey === 'google.sheets'
            && in_array($trigger->triggerKey, ['spreadsheet_changed', 'new_row_detected', 'row_updated'], true);
    }

    public function latest(int $userId, WorkflowTrigger $trigger): TestPayload
    {
        $spreadsheetId = $trigger->config['spreadsheet_id'] ?? null;

        if (! is_string($spreadsheetId) || trim($spreadsheetId) === '') {
            throw TestRunNotPossibleException::triggerIncomplete('spreadsheet');
        }

        $spreadsheetId = trim($spreadsheetId);

        if ($trigger->triggerKey === 'spreadsheet_changed') {
            return new TestPayload(
                payload: $this->builder->changed($spreadsheetId),
                source: 'latest',
                sourceDetail: 'Current spreadsheet (spreadsheet_changed carries only the spreadsheet id)',
            );
        }

        $credentials = $this->credentials->resolve($userId, $trigger->connectionId);

        $sheetName = $trigger->config['sheet_name'] ?? 'Sheet1';
        $uniqueColumnIndex = (int) ($trigger->config['unique_column_index'] ?? 0);
        $values = $this->sheetsClient->getValues($credentials, $spreadsheetId, "{$sheetName}!A:Z");

        if ($values === []) {
            throw TestDataUnavailableException::noData(
                $trigger->integrationKey,
                $trigger->triggerKey,
                'This sheet is empty. Add a data row, or run the test with sample data.',
            );
        }

        $headers = array_shift($values);

        if ($values === []) {
            throw TestDataUnavailableException::noData(
                $trigger->integrationKey,
                $trigger->triggerKey,
                'This sheet has a header row but no data rows yet. Add a row, or run the test with sample data.',
            );
        }

        $lastRow = $values[array_key_last($values)];

        return new TestPayload(
            payload: $this->builder->row($spreadsheetId, is_array($headers) ? $headers : [], is_array($lastRow) ? $lastRow : [], $uniqueColumnIndex),
            source: 'latest',
            sourceDetail: 'Last data row of '.$sheetName,
        );
    }
}
