<?php

namespace App\Modules\Integrations\Infrastructure\Google;

use App\Modules\Integrations\Core\Contracts\IntegrationProvider;
use App\Modules\Integrations\Core\Entities\ActionDefinition;
use App\Modules\Integrations\Core\Entities\AuthDefinition;
use App\Modules\Integrations\Core\Entities\IntegrationDefinition;
use App\Modules\Integrations\Core\Entities\TriggerDefinition;
use App\Modules\Integrations\Core\ValueObjects\FieldDefinition;
use App\Modules\Integrations\Core\ValueObjects\IntegrationKey;
use App\Modules\Integrations\Core\ValueObjects\ProviderKey;
use App\Modules\Integrations\Core\ValueObjects\ScopeIdentifier;
use App\Modules\Integrations\Core\ValueObjects\TriggerStrategy;

final class GoogleSheetsIntegration implements IntegrationProvider
{
    private const NS = 'integrations::catalog.google_sheets';
    private const SCOPE = 'https://www.googleapis.com/auth/drive.file';

    public function definition(): IntegrationDefinition
    {
        $scope = ScopeIdentifier::fromString(self::SCOPE);

        return new IntegrationDefinition(
            key: IntegrationKey::fromString('google.sheets'),
            providerKey: ProviderKey::fromString('google'),
            name: 'Google Sheets',
            description: 'Manage spreadsheets and data in Google Sheets.',
            category: 'productivity',
            auth: new AuthDefinition(type: 'oauth2', providerKey: ProviderKey::fromString('google')),
            nameKey: self::NS . '.name',
            descriptionKey: self::NS . '.description',
            actions: $this->getActions($scope),
            triggers: $this->getTriggers($scope),
        );
    }

    private function getActions(ScopeIdentifier $scope): array
    {
        return [
            new ActionDefinition(
                key: 'create_spreadsheet',
                label: 'Create Spreadsheet',
                description: 'Create a new spreadsheet.',
                labelKey: self::NS . '.actions.create_spreadsheet.label',
                descriptionKey: self::NS . '.actions.create_spreadsheet.description',
                requiredScopes: [$scope],
                capability: 'sheets',
                fields: [
                    new FieldDefinition(key: 'title', label: 'Title', type: 'string', required: true),
                ],
            ),
            new ActionDefinition(
                key: 'get_spreadsheet_details',
                label: 'Get Spreadsheet Details',
                description: 'Retrieve metadata and sheets of a spreadsheet.',
                labelKey: self::NS . '.actions.get_spreadsheet_details.label',
                descriptionKey: self::NS . '.actions.get_spreadsheet_details.description',
                requiredScopes: [$scope],
                capability: 'sheets',
                fields: [
                    new FieldDefinition(key: 'spreadsheet_id', label: 'Spreadsheet ID', type: 'string', required: true, pickerResourceType: 'spreadsheet'),
                ],
            ),
            new ActionDefinition(
                key: 'list_spreadsheet_tabs',
                label: 'List Spreadsheet Tabs',
                description: 'List all tabs in a spreadsheet.',
                labelKey: self::NS . '.actions.list_spreadsheet_tabs.label',
                descriptionKey: self::NS . '.actions.list_spreadsheet_tabs.description',
                requiredScopes: [$scope],
                capability: 'sheets',
                fields: [
                    new FieldDefinition(key: 'spreadsheet_id', label: 'Spreadsheet ID', type: 'string', required: true, pickerResourceType: 'spreadsheet'),
                ],
            ),
            new ActionDefinition(
                key: 'create_sheet',
                label: 'Create Sheet',
                description: 'Add a new tab to a spreadsheet.',
                labelKey: self::NS . '.actions.create_sheet.label',
                descriptionKey: self::NS . '.actions.create_sheet.description',
                requiredScopes: [$scope],
                capability: 'sheets',
                fields: [
                    new FieldDefinition(key: 'spreadsheet_id', label: 'Spreadsheet ID', type: 'string', required: true, pickerResourceType: 'spreadsheet'),
                    new FieldDefinition(key: 'title', label: 'Sheet Title', type: 'string', required: true),
                ],
            ),
            new ActionDefinition(
                key: 'rename_sheet',
                label: 'Rename Sheet',
                description: 'Rename an existing tab.',
                labelKey: self::NS . '.actions.rename_sheet.label',
                descriptionKey: self::NS . '.actions.rename_sheet.description',
                requiredScopes: [$scope],
                capability: 'sheets',
                fields: [
                    new FieldDefinition(key: 'spreadsheet_id', label: 'Spreadsheet ID', type: 'string', required: true, pickerResourceType: 'spreadsheet'),
                    new FieldDefinition(key: 'sheet_id', label: 'Sheet ID', type: 'integer', required: true),
                    new FieldDefinition(key: 'new_title', label: 'New Title', type: 'string', required: true),
                ],
            ),
            new ActionDefinition(
                key: 'delete_sheet',
                label: 'Delete Sheet',
                description: 'Delete a tab from a spreadsheet.',
                labelKey: self::NS . '.actions.delete_sheet.label',
                descriptionKey: self::NS . '.actions.delete_sheet.description',
                requiredScopes: [$scope],
                capability: 'sheets',
                fields: [
                    new FieldDefinition(key: 'spreadsheet_id', label: 'Spreadsheet ID', type: 'string', required: true, pickerResourceType: 'spreadsheet'),
                    new FieldDefinition(key: 'sheet_id', label: 'Sheet ID', type: 'integer', required: true),
                ],
            ),
            new ActionDefinition(
                key: 'read_rows',
                label: 'Read Rows',
                description: 'Read rows from a specific range (e.g., Sheet1!A1:C10).',
                labelKey: self::NS . '.actions.read_rows.label',
                descriptionKey: self::NS . '.actions.read_rows.description',
                requiredScopes: [$scope],
                capability: 'sheets',
                fields: [
                    new FieldDefinition(key: 'spreadsheet_id', label: 'Spreadsheet ID', type: 'string', required: true, pickerResourceType: 'spreadsheet'),
                    new FieldDefinition(key: 'range', label: 'Range (A1 Notation)', type: 'string', required: true),
                ],
            ),
            new ActionDefinition(
                key: 'get_row_details',
                label: 'Get Row Details',
                description: 'Read a single row by index.',
                labelKey: self::NS . '.actions.get_row_details.label',
                descriptionKey: self::NS . '.actions.get_row_details.description',
                requiredScopes: [$scope],
                capability: 'sheets',
                fields: [
                    new FieldDefinition(key: 'spreadsheet_id', label: 'Spreadsheet ID', type: 'string', required: true, pickerResourceType: 'spreadsheet'),
                    new FieldDefinition(key: 'sheet_name', label: 'Sheet Name', type: 'string', required: true),
                    new FieldDefinition(key: 'row_index', label: 'Row Index (1-based)', type: 'integer', required: true),
                ],
            ),
            new ActionDefinition(
                key: 'get_rows_from_range',
                label: 'Get Rows From Range',
                description: 'Batch read multiple ranges.',
                labelKey: self::NS . '.actions.get_rows_from_range.label',
                descriptionKey: self::NS . '.actions.get_rows_from_range.description',
                requiredScopes: [$scope],
                capability: 'sheets',
                fields: [
                    new FieldDefinition(key: 'spreadsheet_id', label: 'Spreadsheet ID', type: 'string', required: true, pickerResourceType: 'spreadsheet'),
                    new FieldDefinition(key: 'ranges', label: 'Ranges (JSON Array of A1 notation)', type: 'string', required: true),
                ],
            ),
            new ActionDefinition(
                key: 'lookup_spreadsheet_rows',
                label: 'Lookup Spreadsheet Rows',
                description: 'Filter rows by column match.',
                labelKey: self::NS . '.actions.lookup_spreadsheet_rows.label',
                descriptionKey: self::NS . '.actions.lookup_spreadsheet_rows.description',
                requiredScopes: [$scope],
                capability: 'sheets',
                fields: [
                    new FieldDefinition(key: 'spreadsheet_id', label: 'Spreadsheet ID', type: 'string', required: true, pickerResourceType: 'spreadsheet'),
                    new FieldDefinition(key: 'range', label: 'Range (A1 Notation)', type: 'string', required: true),
                    new FieldDefinition(key: 'column_index', label: 'Column Index (0-based)', type: 'integer', required: true),
                    new FieldDefinition(key: 'value', label: 'Value to match', type: 'string', required: true),
                ],
            ),
            new ActionDefinition(
                key: 'add_new_row',
                label: 'Add New Row',
                description: 'Append a single row to a sheet.',
                labelKey: self::NS . '.actions.add_new_row.label',
                descriptionKey: self::NS . '.actions.add_new_row.description',
                requiredScopes: [$scope],
                capability: 'sheets',
                fields: [
                    new FieldDefinition(key: 'spreadsheet_id', label: 'Spreadsheet ID', type: 'string', required: true, pickerResourceType: 'spreadsheet'),
                    new FieldDefinition(key: 'range', label: 'Range (e.g., Sheet1!A1)', type: 'string', required: true),
                    new FieldDefinition(key: 'values', label: 'Values (JSON Array)', type: 'string', required: true),
                ],
            ),
            new ActionDefinition(
                key: 'add_multiple_rows',
                label: 'Add Multiple Rows',
                description: 'Append multiple rows to a sheet.',
                labelKey: self::NS . '.actions.add_multiple_rows.label',
                descriptionKey: self::NS . '.actions.add_multiple_rows.description',
                requiredScopes: [$scope],
                capability: 'sheets',
                fields: [
                    new FieldDefinition(key: 'spreadsheet_id', label: 'Spreadsheet ID', type: 'string', required: true, pickerResourceType: 'spreadsheet'),
                    new FieldDefinition(key: 'range', label: 'Range (e.g., Sheet1!A1)', type: 'string', required: true),
                    new FieldDefinition(key: 'values', label: 'Values (JSON Array of Arrays)', type: 'string', required: true),
                ],
            ),
            new ActionDefinition(
                key: 'update_spreadsheet_row',
                label: 'Update Spreadsheet Row',
                description: 'Update values in a specific range.',
                labelKey: self::NS . '.actions.update_spreadsheet_row.label',
                descriptionKey: self::NS . '.actions.update_spreadsheet_row.description',
                requiredScopes: [$scope],
                capability: 'sheets',
                fields: [
                    new FieldDefinition(key: 'spreadsheet_id', label: 'Spreadsheet ID', type: 'string', required: true, pickerResourceType: 'spreadsheet'),
                    new FieldDefinition(key: 'range', label: 'Range (A1 Notation)', type: 'string', required: true),
                    new FieldDefinition(key: 'values', label: 'Values (JSON Array)', type: 'string', required: true),
                ],
            ),
            new ActionDefinition(
                key: 'update_multiple_rows',
                label: 'Update Multiple Rows',
                description: 'Batch update values in multiple ranges.',
                labelKey: self::NS . '.actions.update_multiple_rows.label',
                descriptionKey: self::NS . '.actions.update_multiple_rows.description',
                requiredScopes: [$scope],
                capability: 'sheets',
                fields: [
                    new FieldDefinition(key: 'spreadsheet_id', label: 'Spreadsheet ID', type: 'string', required: true, pickerResourceType: 'spreadsheet'),
                    new FieldDefinition(key: 'data', label: 'Data (JSON Array of {range, values})', type: 'string', required: true),
                ],
            ),
            new ActionDefinition(
                key: 'batch_update_cell_values',
                label: 'Batch Update Cell Values',
                description: 'Batch update cells using the batchUpdate endpoint.',
                labelKey: self::NS . '.actions.batch_update_cell_values.label',
                descriptionKey: self::NS . '.actions.batch_update_cell_values.description',
                requiredScopes: [$scope],
                capability: 'sheets',
                fields: [
                    new FieldDefinition(key: 'spreadsheet_id', label: 'Spreadsheet ID', type: 'string', required: true, pickerResourceType: 'spreadsheet'),
                    new FieldDefinition(key: 'requests', label: 'Requests (JSON Array)', type: 'string', required: true),
                ],
            ),
            new ActionDefinition(
                key: 'clear_spreadsheet_row',
                label: 'Clear Spreadsheet Row',
                description: 'Clear values in a range.',
                labelKey: self::NS . '.actions.clear_spreadsheet_row.label',
                descriptionKey: self::NS . '.actions.clear_spreadsheet_row.description',
                requiredScopes: [$scope],
                capability: 'sheets',
                fields: [
                    new FieldDefinition(key: 'spreadsheet_id', label: 'Spreadsheet ID', type: 'string', required: true, pickerResourceType: 'spreadsheet'),
                    new FieldDefinition(key: 'range', label: 'Range (A1 Notation)', type: 'string', required: true),
                ],
            ),
            new ActionDefinition(
                key: 'delete_rows',
                label: 'Delete Rows',
                description: 'Delete rows by dimension index.',
                labelKey: self::NS . '.actions.delete_rows.label',
                descriptionKey: self::NS . '.actions.delete_rows.description',
                requiredScopes: [$scope],
                capability: 'sheets',
                fields: [
                    new FieldDefinition(key: 'spreadsheet_id', label: 'Spreadsheet ID', type: 'string', required: true, pickerResourceType: 'spreadsheet'),
                    new FieldDefinition(key: 'sheet_id', label: 'Sheet ID', type: 'integer', required: true),
                    new FieldDefinition(key: 'start_index', label: 'Start Index (0-based)', type: 'integer', required: true),
                    new FieldDefinition(key: 'end_index', label: 'End Index (0-based, exclusive)', type: 'integer', required: true),
                ],
            ),
            new ActionDefinition(
                key: 'add_conditional_formatting_rule',
                label: 'Add Conditional Formatting Rule',
                description: 'Add a conditional formatting rule.',
                labelKey: self::NS . '.actions.add_conditional_formatting_rule.label',
                descriptionKey: self::NS . '.actions.add_conditional_formatting_rule.description',
                requiredScopes: [$scope],
                capability: 'sheets',
                fields: [
                    new FieldDefinition(key: 'spreadsheet_id', label: 'Spreadsheet ID', type: 'string', required: true, pickerResourceType: 'spreadsheet'),
                    new FieldDefinition(key: 'rule', label: 'Rule (JSON Object)', type: 'string', required: true),
                ],
            ),
            new ActionDefinition(
                key: 'format_spreadsheet_row',
                label: 'Format Spreadsheet Row',
                description: 'Format a row using repeatCell.',
                labelKey: self::NS . '.actions.format_spreadsheet_row.label',
                descriptionKey: self::NS . '.actions.format_spreadsheet_row.description',
                requiredScopes: [$scope],
                capability: 'sheets',
                fields: [
                    new FieldDefinition(key: 'spreadsheet_id', label: 'Spreadsheet ID', type: 'string', required: true, pickerResourceType: 'spreadsheet'),
                    new FieldDefinition(key: 'sheet_id', label: 'Sheet ID', type: 'integer', required: true),
                    new FieldDefinition(key: 'start_row', label: 'Start Row (0-based)', type: 'integer', required: true),
                    new FieldDefinition(key: 'end_row', label: 'End Row (0-based, exclusive)', type: 'integer', required: true),
                    new FieldDefinition(key: 'format', label: 'Format (JSON Object)', type: 'string', required: true),
                ],
            ),
            new ActionDefinition(
                key: 'copy_sheet_to_spreadsheet',
                label: 'Copy Sheet To Spreadsheet',
                description: 'Copy a tab to another spreadsheet.',
                labelKey: self::NS . '.actions.copy_sheet_to_spreadsheet.label',
                descriptionKey: self::NS . '.actions.copy_sheet_to_spreadsheet.description',
                requiredScopes: [$scope],
                capability: 'sheets',
                fields: [
                    new FieldDefinition(key: 'source_spreadsheet_id', label: 'Source Spreadsheet ID', type: 'string', required: true),
                    new FieldDefinition(key: 'sheet_id', label: 'Sheet ID', type: 'integer', required: true),
                    new FieldDefinition(key: 'destination_spreadsheet_id', label: 'Destination Spreadsheet ID', type: 'string', required: true),
                ],
            ),
            new ActionDefinition(
                key: 'create_spreadsheet_from_template',
                label: 'Create Spreadsheet From Template',
                description: 'Create a new spreadsheet by copying an existing one.',
                labelKey: self::NS . '.actions.create_spreadsheet_from_template.label',
                descriptionKey: self::NS . '.actions.create_spreadsheet_from_template.description',
                requiredScopes: [$scope],
                capability: 'sheets',
                fields: [
                    new FieldDefinition(key: 'template_spreadsheet_id', label: 'Template Spreadsheet ID', type: 'string', required: true),
                    new FieldDefinition(key: 'new_title', label: 'New Title', type: 'string', required: true),
                ],
            ),
        ];
    }

    private function getTriggers(ScopeIdentifier $scope): array
    {
        return [
            new TriggerDefinition(
                key: 'spreadsheet_changed',
                label: 'Spreadsheet Changed',
                description: 'Trigger when the spreadsheet is modified.',
                labelKey: self::NS . '.triggers.spreadsheet_changed.label',
                descriptionKey: self::NS . '.triggers.spreadsheet_changed.description',
                strategy: TriggerStrategy::Poll,
                requiredScopes: [$scope],
                capability: 'sheets',
                fields: [
                    new FieldDefinition(key: 'spreadsheet_id', label: 'Spreadsheet ID', type: 'string', required: true, pickerResourceType: 'spreadsheet'),
                ],
            ),
            new TriggerDefinition(
                key: 'new_row_detected',
                label: 'New Row Detected',
                description: 'Trigger when a new row is added.',
                labelKey: self::NS . '.triggers.new_row_detected.label',
                descriptionKey: self::NS . '.triggers.new_row_detected.description',
                strategy: TriggerStrategy::Poll,
                requiredScopes: [$scope],
                capability: 'sheets',
                fields: [
                    new FieldDefinition(key: 'spreadsheet_id', label: 'Spreadsheet ID', type: 'string', required: true, pickerResourceType: 'spreadsheet'),
                    new FieldDefinition(key: 'sheet_name', label: 'Sheet Name', type: 'string', required: true),
                    new FieldDefinition(key: 'unique_column_index', label: 'Unique Column Index (0-based)', type: 'integer', required: true, default: 0),
                ],
            ),
            new TriggerDefinition(
                key: 'row_updated',
                label: 'Row Updated',
                description: 'Trigger when an existing row is modified.',
                labelKey: self::NS . '.triggers.row_updated.label',
                descriptionKey: self::NS . '.triggers.row_updated.description',
                strategy: TriggerStrategy::Poll,
                requiredScopes: [$scope],
                capability: 'sheets',
                fields: [
                    new FieldDefinition(key: 'spreadsheet_id', label: 'Spreadsheet ID', type: 'string', required: true, pickerResourceType: 'spreadsheet'),
                    new FieldDefinition(key: 'sheet_name', label: 'Sheet Name', type: 'string', required: true),
                    new FieldDefinition(key: 'unique_column_index', label: 'Unique Column Index (0-based)', type: 'integer', required: true, default: 0),
                ],
            ),
        ];
    }
}
