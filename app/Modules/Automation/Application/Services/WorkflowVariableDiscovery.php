<?php

namespace App\Modules\Automation\Application\Services;

use App\Modules\Automation\Core\Entities\WorkflowStep;
use App\Modules\Automation\Core\Entities\WorkflowTrigger;
use App\Modules\Automation\Core\Exceptions\WorkflowNotFoundException;
use App\Modules\Automation\Core\Repositories\WorkflowRepository;

/**
 * Discovers the template variables a workflow step can reference.
 *
 * This is a read-only projection of what the template resolver can
 * actually resolve at runtime — it introduces no new resolver and no
 * new execution behaviour. The resolver's roots are `trigger` and
 * `steps.<position>.output` (see RegexTemplateResolver / TemplateRef);
 * every path listed here is a path that resolves against a real trigger
 * payload or a real step output.
 *
 * Shapes are declared only where they were verified against the poll
 * strategy (trigger payloads) or the handler's literal return value
 * (step outputs). Actions without a verified shape expose only their
 * `steps.N.output` object root, with a note saying so — the frontend
 * must not invent field paths for them.
 *
 * Every variable carries `availability`: `guaranteed` (present and
 * non-null in every payload / on every successful step) or `optional`
 * (present, but null when the source does not provide it — Forms
 * email/name/phone are the main case). Optional values are NOT
 * advertised as guaranteed outputs: the editor must show them as
 * "may be empty" and the template resolver turns a null into an
 * empty string rather than failing.
 *
 * Step positions are 1-based: the first step is position 1, matching
 * `steps.1.output`.
 */
final class WorkflowVariableDiscovery
{
    /**
     * Verified trigger payload shapes, keyed "<integration>.<trigger>".
     *
     * @var array<string, array<int, array{key: string, label: string, type: string, description: string}>>
     */
    private const TRIGGER_OUTPUTS = [
        'google.drive.file_created' => self::DRIVE_CHANGE_FIELDS,
        'google.drive.file_updated' => self::DRIVE_CHANGE_FIELDS,
        'google.drive.new_or_updated_file_in_folder' => self::DRIVE_CHANGE_FIELDS,
        'google.sheets.spreadsheet_changed' => self::SHEETS_CHANGED_FIELDS,
        'google.sheets.new_row_detected' => self::SHEETS_ROW_FIELDS,
        'google.sheets.row_updated' => self::SHEETS_ROW_FIELDS,
        'google.forms.new_form_response' => self::FORMS_RESPONSE_FIELDS,
    ];

    /** @var array<int, array{key: string, label: string, type: string, description: string, availability: string}> */
    private const DRIVE_CHANGE_FIELDS = [
        ['key' => 'file_id', 'label' => 'File ID', 'type' => 'string', 'description' => 'Drive ID of the changed file.', 'availability' => 'guaranteed'],
        ['key' => 'file_name', 'label' => 'File name', 'type' => 'string', 'description' => 'Name of the changed file; null when Drive does not return it.', 'availability' => 'optional'],
        ['key' => 'mime_type', 'label' => 'MIME type', 'type' => 'string', 'description' => 'MIME type of the changed file; null when Drive does not return it.', 'availability' => 'optional'],
        ['key' => 'change_type', 'label' => 'Change type', 'type' => 'string', 'description' => 'file_created or file_updated (legacy trigger: file).', 'availability' => 'guaranteed'],
        ['key' => 'created_time', 'label' => 'Created time', 'type' => 'string', 'description' => 'RFC 3339 timestamp when the file was created; null when Drive does not return it.', 'availability' => 'optional'],
        ['key' => 'modified_time', 'label' => 'Modified time', 'type' => 'string', 'description' => 'RFC 3339 timestamp when the file was last modified; null when Drive does not return it.', 'availability' => 'optional'],
        ['key' => 'removed', 'label' => 'Removed', 'type' => 'boolean', 'description' => 'Always false: removed changes are ignored by every Drive trigger.', 'availability' => 'guaranteed'],
        ['key' => 'parents', 'label' => 'Parent folder IDs', 'type' => 'array<string>', 'description' => 'IDs of the folders containing the file (empty array when none).', 'availability' => 'guaranteed'],
    ];

    /**
     * The spreadsheet_changed payload carries only the spreadsheet ID
     * (SheetsTriggerPayloadBuilder::changed): it has no row_key/row
     * keys at all, so advertising them would promise variables whose
     * templates throw at execution instead of resolving empty.
     *
     * @var array<int, array{key: string, label: string, type: string, description: string, availability: string}>
     */
    private const SHEETS_CHANGED_FIELDS = [
        ['key' => 'spreadsheet_id', 'label' => 'Spreadsheet ID', 'type' => 'string', 'description' => 'ID of the watched spreadsheet.', 'availability' => 'guaranteed'],
    ];

    /** @var array<int, array{key: string, label: string, type: string, description: string, availability: string}> */
    private const SHEETS_ROW_FIELDS = [
        ['key' => 'spreadsheet_id', 'label' => 'Spreadsheet ID', 'type' => 'string', 'description' => 'ID of the watched spreadsheet.', 'availability' => 'guaranteed'],
        ['key' => 'row_key', 'label' => 'Row key', 'type' => 'integer', 'description' => 'Stable key of the changed row (checksum of the unique-column value); null when the row has no unique-column value.', 'availability' => 'optional'],
        ['key' => 'row', 'label' => 'Row', 'type' => 'object', 'description' => 'The row as an object keyed by the sheet header names.', 'availability' => 'guaranteed'],
    ];

    /**
     * Availability semantics (see the class docblock): `guaranteed`
     * means the key is present and non-null in every payload;
     * `optional` means the key is present but its value is null when
     * the form does not provide it. The identity fields
     * (`response_id`, `form_id` and their `output.*` mirrors) and
     * `answers` / `output.answers` are guaranteed: every response
     * carries its IDs and its answer map (possibly empty). Email is
     * optional twice over — it is null when
     * email collection is disabled AND no email question matched — and
     * name/phone exist only when the form asks for them. A null value
     * resolves to an empty string in templates, it never errors.
     *
     * @var array<int, array{key: string, label: string, type: string, description: string, availability: string}>
     */
    private const FORMS_RESPONSE_FIELDS = [
        ['key' => 'response_id', 'label' => 'Response ID', 'type' => 'string', 'description' => 'Google Forms response ID of the submitted response.', 'availability' => 'guaranteed'],
        ['key' => 'form_id', 'label' => 'Form ID', 'type' => 'string', 'description' => 'ID of the form that received the response.', 'availability' => 'guaranteed'],
        ['key' => 'create_time', 'label' => 'Created time', 'type' => 'string', 'description' => 'RFC 3339 time the response was created; null when Google does not return it.', 'availability' => 'optional'],
        ['key' => 'last_submitted_time', 'label' => 'Last submitted time', 'type' => 'string', 'description' => 'RFC 3339 time the response was last submitted; null when Google does not return it.', 'availability' => 'optional'],
        ['key' => 'respondent_email', 'label' => 'Respondent email', 'type' => 'string', 'description' => 'Email of the respondent. Null when the form does not collect email and no email question matched.', 'availability' => 'optional'],
        ['key' => 'answers', 'label' => 'Answers', 'type' => 'object', 'description' => 'Answers keyed by question ID (empty object when the response has none).', 'availability' => 'guaranteed'],
        ['key' => 'output.response_id', 'label' => 'Response ID (normalized)', 'type' => 'string', 'description' => 'Response ID under the normalized output wrapper (same value as trigger.response_id).', 'availability' => 'guaranteed'],
        ['key' => 'output.form_id', 'label' => 'Form ID (normalized)', 'type' => 'string', 'description' => 'Form ID under the normalized output wrapper (same value as trigger.form_id).', 'availability' => 'guaranteed'],
        ['key' => 'output.respondent_email', 'label' => 'Respondent email (normalized)', 'type' => 'string', 'description' => 'Respondent email under the normalized output wrapper (same value as trigger.respondent_email). Null when the form does not collect email and no email question matched.', 'availability' => 'optional'],
        ['key' => 'output.email', 'label' => 'Email (normalized)', 'type' => 'string', 'description' => 'Respondent email under the normalized output wrapper (respondent email first, else the answer to an email question). Null when neither exists.', 'availability' => 'optional'],
        ['key' => 'output.name', 'label' => 'Name (normalized)', 'type' => 'string', 'description' => 'Respondent name matched from a name/full-name question. Null when the form has no such question.', 'availability' => 'optional'],
        ['key' => 'output.phone', 'label' => 'Phone (normalized)', 'type' => 'string', 'description' => 'Respondent phone matched from a phone/phone-number/mobile/tel/telephone question. Null when the form has no such question.', 'availability' => 'optional'],
        ['key' => 'output.answers', 'label' => 'Answers (normalized)', 'type' => 'object', 'description' => 'Answers keyed by question ID and by question title (empty object when the response has none).', 'availability' => 'guaranteed'],
    ];

    /**
     * Verified step output shapes, keyed "<integration>.<action>".
     * Only handlers with a literal return value are listed here.
     *
     * @var array<string, array<int, array{key: string, label: string, type: string, description: string}>>
     */
    private const STEP_OUTPUTS = [
        'google.gmail.send_email' => [
            ['key' => 'sent', 'label' => 'Sent', 'type' => 'boolean', 'description' => 'True when Gmail accepted the message.', 'availability' => 'guaranteed'],
            ['key' => 'message_id', 'label' => 'Message ID', 'type' => 'string', 'description' => 'Gmail message ID of the sent email; null when Gmail did not return one.', 'availability' => 'optional'],
        ],
        'google.drive.delete_file' => [
            ['key' => 'deleted', 'label' => 'Deleted', 'type' => 'boolean', 'description' => 'Always true when the step succeeds.', 'availability' => 'guaranteed'],
            ['key' => 'file_id', 'label' => 'File ID', 'type' => 'string', 'description' => 'ID of the deleted file.', 'availability' => 'guaranteed'],
        ],
        'google.drive.download_file' => [
            ['key' => 'file_id', 'label' => 'File ID', 'type' => 'string', 'description' => 'ID of the downloaded file.', 'availability' => 'guaranteed'],
            ['key' => 'storage_path', 'label' => 'Storage path', 'type' => 'string', 'description' => 'BrooklynAI internal storage path of the downloaded file.', 'availability' => 'guaranteed'],
            ['key' => 'size', 'label' => 'Size (bytes)', 'type' => 'integer', 'description' => 'Downloaded file size in bytes.', 'availability' => 'guaranteed'],
        ],
        'google.drive.export_workspace_file' => [
            ['key' => 'file_id', 'label' => 'File ID', 'type' => 'string', 'description' => 'ID of the exported file.', 'availability' => 'guaranteed'],
            ['key' => 'storage_path', 'label' => 'Storage path', 'type' => 'string', 'description' => 'BrooklynAI internal storage path of the export.', 'availability' => 'guaranteed'],
            ['key' => 'mime_type', 'label' => 'MIME type', 'type' => 'string', 'description' => 'MIME type of the exported file.', 'availability' => 'guaranteed'],
            ['key' => 'size', 'label' => 'Size (bytes)', 'type' => 'integer', 'description' => 'Exported file size in bytes.', 'availability' => 'guaranteed'],
        ],
        'google.drive.upload_file' => [
            ['key' => 'file_id', 'label' => 'File ID', 'type' => 'string', 'description' => 'Drive ID of the uploaded file.', 'availability' => 'guaranteed'],
            ['key' => 'web_view_link', 'label' => 'Web view link', 'type' => 'string', 'description' => 'Link to open the uploaded file in Drive.', 'availability' => 'guaranteed'],
            ['key' => 'filename', 'label' => 'Filename', 'type' => 'string', 'description' => 'Name of the uploaded file.', 'availability' => 'guaranteed'],
            ['key' => 'size', 'label' => 'Size (bytes)', 'type' => 'integer', 'description' => 'Uploaded file size in bytes.', 'availability' => 'guaranteed'],
        ],
        'google.sheets.create_spreadsheet' => [
            ['key' => 'spreadsheet_id', 'label' => 'Spreadsheet ID', 'type' => 'string', 'description' => 'ID of the created spreadsheet.', 'availability' => 'guaranteed'],
            ['key' => 'spreadsheet_url', 'label' => 'Spreadsheet URL', 'type' => 'string', 'description' => 'Link to open the created spreadsheet.', 'availability' => 'guaranteed'],
            ['key' => 'title', 'label' => 'Title', 'type' => 'string', 'description' => 'Title of the created spreadsheet.', 'availability' => 'guaranteed'],
        ],
        'google.sheets.create_spreadsheet_from_template' => [
            ['key' => 'spreadsheet_id', 'label' => 'Spreadsheet ID', 'type' => 'string', 'description' => 'ID of the copied spreadsheet.', 'availability' => 'guaranteed'],
            ['key' => 'spreadsheet_url', 'label' => 'Spreadsheet URL', 'type' => 'string', 'description' => 'Link to open the copied spreadsheet.', 'availability' => 'guaranteed'],
            ['key' => 'title', 'label' => 'Title', 'type' => 'string', 'description' => 'Title of the copied spreadsheet.', 'availability' => 'guaranteed'],
        ],
        'google.sheets.get_row_details' => [
            ['key' => 'row', 'label' => 'Row', 'type' => 'array', 'description' => 'Cell values of the requested row.', 'availability' => 'guaranteed'],
        ],
        'google.sheets.get_rows_from_range' => [
            ['key' => 'data', 'label' => 'Data', 'type' => 'array', 'description' => 'Rows returned for the requested ranges.', 'availability' => 'guaranteed'],
        ],
        'google.sheets.list_spreadsheet_tabs' => [
            ['key' => 'sheets', 'label' => 'Sheets', 'type' => 'array', 'description' => 'Tabs of the spreadsheet (id, title, index).', 'availability' => 'guaranteed'],
        ],
        'google.sheets.lookup_spreadsheet_rows' => [
            ['key' => 'rows', 'label' => 'Rows', 'type' => 'array', 'description' => 'Rows matching the lookup value.', 'availability' => 'guaranteed'],
        ],
        'google.sheets.read_rows' => [
            ['key' => 'rows', 'label' => 'Rows', 'type' => 'array', 'description' => 'Rows read from the range.', 'availability' => 'guaranteed'],
        ],
    ];

    public function __construct(
        private readonly WorkflowRepository $workflows,
    ) {}

    /**
     * @return array{workflow_id: int, for_step: int|null, variables: array<int, array<string, mixed>>}
     *
     * @throws WorkflowNotFoundException
     */
    public function discover(int $userId, int $workflowId, ?int $forStep = null): array
    {
        $workflow = $this->workflows->findForUser($userId, $workflowId);

        if ($workflow === null) {
            throw WorkflowNotFoundException::forUser($userId, $workflowId);
        }

        $variables = [];
        $trigger = $this->workflows->findTriggerForWorkflow($workflowId);

        if ($trigger !== null) {
            $variables = array_merge($variables, $this->triggerVariables($trigger));
        }

        foreach ($this->workflows->listStepsForWorkflow($workflowId) as $step) {
            if ($forStep !== null && $step->position >= $forStep) {
                continue;
            }

            $variables = array_merge($variables, $this->stepVariables($step));
        }

        return [
            'workflow_id' => $workflowId,
            'for_step' => $forStep,
            'variables' => $variables,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function triggerVariables(WorkflowTrigger $trigger): array
    {
        $source = [
            'type' => 'trigger',
            'integration_key' => $trigger->integrationKey,
            'trigger_key' => $trigger->triggerKey,
        ];

        $variables = [[
            'path' => 'trigger',
            'label' => 'Trigger payload',
            'type' => 'object',
            'source' => $source,
            'description' => 'The whole trigger payload as one object.',
            'availability' => 'guaranteed',
        ]];

        foreach (self::TRIGGER_OUTPUTS[$trigger->integrationKey.'.'.$trigger->triggerKey] ?? [] as $field) {
            $variables[] = [
                'path' => 'trigger.'.$field['key'],
                'label' => $field['label'],
                'type' => $field['type'],
                'source' => $source,
                'description' => $field['description'],
                // 'guaranteed' = present and non-null in every payload.
                // 'optional' = present, but null when the source does not
                // provide it (Forms email/name/phone, Drive file_name).
                // The resolver never errors on an optional value: null
                // resolves to an empty string in templates.
                'availability' => $field['availability'] ?? 'guaranteed',
            ];
        }

        return $variables;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function stepVariables(WorkflowStep $step): array
    {
        $source = [
            'type' => 'step',
            'position' => $step->position,
            'integration_key' => $step->integrationKey,
            'action_key' => $step->actionKey,
        ];

        $root = 'steps.'.$step->position.'.output';

        $variables = [[
            'path' => $root,
            'label' => 'Step '.$step->position.' output',
            'type' => 'object',
            'source' => $source,
            'description' => 'The whole output of step '.$step->position.' as one object.',
            'availability' => 'guaranteed',
        ]];

        $fields = self::STEP_OUTPUTS[$step->integrationKey.'.'.$step->actionKey] ?? null;

        if ($fields === null) {
            $variables[0]['description'] = 'The whole output of step '.$step->position.' as one object. '
                .'No field-level output shape is declared for this action, so only the object itself is listed.';
        }

        foreach ($fields ?? [] as $field) {
            $variables[] = [
                'path' => $root.'.'.$field['key'],
                'label' => $field['label'],
                'type' => $field['type'],
                'source' => $source,
                'description' => $field['description'],
                'availability' => $field['availability'] ?? 'guaranteed',
            ];
        }

        return $variables;
    }
}
