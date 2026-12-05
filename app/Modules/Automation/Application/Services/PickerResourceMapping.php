<?php

namespace App\Modules\Automation\Application\Services;

use App\Modules\Automation\Core\Entities\WorkflowStep;
use App\Modules\Automation\Core\Entities\WorkflowTrigger;
use App\Modules\Integrations\Core\ValueObjects\PickerResourceType;

/**
 * Which Picker resource a workflow node takes, and which config key the
 * stable Google resource ID is persisted under.
 *
 * The config keys are exactly the ones the runtime already reads — no
 * new config schema is introduced:
 *   - Drive triggers read config['folder_id']
 *     (GoogleDriveChangePollStrategy).
 *   - Drive actions that consume an existing file read config['file_id'];
 *     create_folder reads config['folder_id'] (the parent folder).
 *   - Sheets actions/triggers read config['spreadsheet_id'].
 *   - Forms actions/triggers read config['form_id'].
 *
 * The mapping is per action, not per integration: actions that do not
 * consume an existing Google resource return null, so attach refuses
 * them instead of persisting an ID the runtime would ignore —
 * create_file / upload_file / list_accessible_files /
 * search_accessible_files (Drive), and create_spreadsheet /
 * copy_sheet_to_spreadsheet / create_spreadsheet_from_template
 * (Sheets, which use source/destination/template IDs instead of a
 * single spreadsheet_id). This matches the `picker` metadata in the
 * catalog exactly: a field is picker-configured if and only if attach
 * accepts it.
 *
 * Nodes of any other integration (Gmail, Calendar, Docs, Analytics)
 * return null: they do not take a Picker resource.
 *
 * @return array{config_key: string, resource_type: string}|null
 */
final class PickerResourceMapping
{
    /**
     * @return array{config_key: string, resource_type: string}|null
     */
    public function forTrigger(WorkflowTrigger $trigger): ?array
    {
        return match ($trigger->integrationKey) {
            'google.drive' => [
                'config_key' => 'folder_id',
                'resource_type' => PickerResourceType::FOLDER,
            ],
            'google.sheets' => [
                'config_key' => 'spreadsheet_id',
                'resource_type' => PickerResourceType::SPREADSHEET,
            ],
            'google.forms' => [
                'config_key' => 'form_id',
                'resource_type' => PickerResourceType::FORM,
            ],
            default => null,
        };
    }

    /**
     * @return array{config_key: string, resource_type: string}|null
     */
    public function forStep(WorkflowStep $step): ?array
    {
        return match ($step->integrationKey) {
            'google.drive' => match ($step->actionKey) {
                'create_folder' => [
                    'config_key' => 'folder_id',
                    'resource_type' => PickerResourceType::FOLDER,
                ],
                // These actions take no existing Drive file: create_file
                // and upload_file create one, list/search only filter by
                // folder. Attach refuses them (null) instead of writing
                // a file_id the runtime would ignore.
                'create_file', 'upload_file', 'list_accessible_files', 'search_accessible_files' => null,
                default => [
                    'config_key' => 'file_id',
                    'resource_type' => PickerResourceType::DRIVE_FILE,
                ],
            },
            'google.sheets' => match ($step->actionKey) {
                // No single spreadsheet_id: create_spreadsheet makes a
                // new one, copy uses source/destination IDs, and
                // create_spreadsheet_from_template uses a template ID.
                'create_spreadsheet', 'copy_sheet_to_spreadsheet', 'create_spreadsheet_from_template' => null,
                default => [
                    'config_key' => 'spreadsheet_id',
                    'resource_type' => PickerResourceType::SPREADSHEET,
                ],
            },
            'google.forms' => [
                'config_key' => 'form_id',
                'resource_type' => PickerResourceType::FORM,
            ],
            default => null,
        };
    }
}
