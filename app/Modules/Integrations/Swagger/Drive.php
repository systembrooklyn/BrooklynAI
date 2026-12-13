<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

/**
 * Google Drive integration for BrooklynAI.
 *
 * NOTE: this docblock does NOT render in Swagger UI (the class carries
 * no OA attributes and Drive has no direct HTTP endpoints). The
 * client-facing surface is GET /api/catalog runtime discovery plus
 * the Drive/Forms tag descriptions and fixed rules in OpenApi info.
 * The Drive*Output/File/Permission schemas below document workflow
 * step output shapes for reference; no operation references them.
 *
 * SCOPE: https://www.googleapis.com/auth/drive.file
 *
 * ACCESS LIMITATION:
 *   drive.file grants access ONLY to files created by BrooklynAI or
 *   selected by the user via Google Picker. Actions here do NOT have
 *   access to the user's entire Drive. List Accessible Files and
 *   Search Accessible Files return only the app-visible subset.
 *
 * CATALOG SURFACE:
 *   All 14 Drive actions and 3 Drive triggers are exposed through the
 *   existing GET /api/catalog endpoint (see Catalog.php, operationId
 *   "catalog.show"). This Swagger class documents Drive-specific schemas
 *   and constraints; it does not add any new HTTP route.
 *
 * 14 ACTIONS:
 *   create_file, upload_file, get_file_details, download_file,
 *   update_file_metadata, copy_file, move_file, rename_file,
 *   delete_file, create_folder, list_accessible_files,
 *   search_accessible_files, share_file, export_workspace_file
 *
 * 3 TRIGGERS:
 *   file_created, file_updated,
 *   new_or_updated_file_in_folder (legacy, kept for compatibility)
 *   (No deletion trigger: the Changes API `removed` flag does not
 *   reliably distinguish permanent deletion from loss of access.)
 *
 * TRIGGER STRATEGY:
 *   All 3 triggers use TriggerStrategy::Poll (GoogleDriveChangePollStrategy)
 *   with Drive Changes API v3 and durable page_token persistence in
 *   workflow_triggers.runtime_state JSON. Polling only — not real-time.
 *
 * PICKER FLOW:
 *   Web: Google Picker JS API with drive.file scope. Selected file IDs
 *        are validated server-side via files.get before use.
 *   Mobile/Desktop: OAuth redirect flow with trigger_onepick=true.
 *        Only drive.file scope is permitted in this flow.
 *
 * LIMITATIONS:
 *   - drive.file is per-file, not Drive-wide.
 *   - Removed changes (the Changes API `removed` flag) are ignored by
 *     every trigger; there is no deletion trigger.
 *   - export_workspace_file enforces a 10 MB limit (Drive API limit).
 *   - share_file disallows type:anyone in Phase 3 (product restriction).
 *   - download_file and export_workspace_file write to internal storage;
 *     the storage_path output is not a public URL.
 */
class Drive
{
}
