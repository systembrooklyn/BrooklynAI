<?php

namespace App\Modules\Integrations\Infrastructure\Eloquent;

use Illuminate\Database\Eloquent\Model;

/**
 * NEW FILE — Google Sheets trigger checkpoint.
 *
 * GoogleSheetsPollStrategy imported this class and called
 * ::where()->pluck() / ::create() on it, but the class did not
 * exist in the working copy — new_row_detected / row_updated (and
 * the baseline snapshot) fatalled on every poll tick.
 *
 * Table: sheet_trigger_snapshots (migration
 * 2026_11_28_000001_create_sheet_trigger_snapshots_table.php).
 * One row per (workflow_trigger_id, spreadsheet_id, sheet_name,
 * row_index), where row_index is the crc32 key of the row's unique
 * column (see GoogleSheetsPollStrategy) and row_hash is the
 * sha256 of the row values. A row is "new" when its key is absent
 * from the previous snapshot, "updated" when its hash differs.
 */
final class SheetTriggerSnapshotModel extends Model
{
    protected $table = 'sheet_trigger_snapshots';

    protected $fillable = [
        'workflow_trigger_id',
        'spreadsheet_id',
        'sheet_name',
        'row_index',
        'row_hash',
    ];

    protected $casts = [
        'workflow_trigger_id' => 'integer',
        'row_index' => 'integer',
    ];
}
