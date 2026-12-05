<?php

namespace App\Modules\Integrations\Application\Services;

use InvalidArgumentException;

/**
 * Backend-owned capability catalog.
 *
 * Maps a capability key to the OAuth scopes requested at connection
 * time, when a user authorizes an external account for that
 * capability (see StartGoogleConnectionAction).
 *
 * Also used to validate that a capability referenced by a workflow
 * definition is one the backend currently supports
 * (see WorkflowCapabilityValidator::validate()).
 *
 * It is intentionally NOT the source of truth for the scopes required
 * by a specific workflow step. That responsibility belongs to the
 * corresponding ActionDefinition::requiredScopes or
 * TriggerDefinition::requiredScopes. Keeping those separate means a
 * specific action (e.g. Gmail send_email) is required only to possess
 * its own scope (gmail.send) rather than every scope other Gmail
 * definitions may need.
 *
 * Phase 1 — Gmail is limited to the send-only release. Only gmail.send
 * is requested. All other Gmail scopes are preserved in comments below
 * and can be restored by uncommenting when the corresponding Gmail
 * actions and triggers are re-enabled in GmailIntegration.php.
 */
final class CapabilityScopeMap
{
    /**
     * @var array<string, array<int, string>>
     */
    private const CAPABILITIES = [
        /*
         * Phase 1 — Gmail send-only.
         *
         * Only gmail.send is requested in the current release. The full
         * previous scope list (gmail.readonly, gmail.compose, gmail.modify,
         * gmail.labels) is preserved below for future reactivation of the
         * disabled Gmail actions and triggers.
         */
        'gmail' => [
            'https://www.googleapis.com/auth/gmail.send',
        ],
        /*
         * Phase 1: previous Gmail scope list, kept for reactivation.
         * Restore the additional Gmail scopes below ONLY after uncommenting the
         * corresponding ActionDefinition / TriggerDefinition entries in
         * GmailIntegration.php and the matching HandlerRegistry mappings
         * and GmailPollStrategy registration.
         *
         * 'gmail' => [
         *     'https://www.googleapis.com/auth/gmail.readonly',
         *     'https://www.googleapis.com/auth/gmail.send',
         *     'https://www.googleapis.com/auth/gmail.compose',
         *     'https://www.googleapis.com/auth/gmail.modify',
         *     'https://www.googleapis.com/auth/gmail.labels',
         * ],
         */

        'drive' => [
            'https://www.googleapis.com/auth/drive.file',
        ],

        /*
         * Sheets — drive.file only, no spreadsheets scope.
         *
         * Google's Sheets API scopes page lists drive.file as a
         * valid, non-sensitive scope for the Sheets API, and
         * recommends it for per-file access. The workflow handlers
         * (GoogleSheetsClient) already use only drive.file, and a
         * Picker-selected spreadsheet is a file the user opened with
         * this app, so drive.file authorises it. Adding the
         * Sensitive `spreadsheets` / `spreadsheets.readonly` scopes
         * would widen access to every spreadsheet the user can see
         * and is not needed for the workflow path. The direct HTTP
         * Sheets clients that still request spreadsheets scopes are
         * out of the workflow path and are fixed separately to
         * drive.file; do not re-add spreadsheets scopes here without
         * explicit approval.
         *
         * Without this entry, WorkflowCapabilityValidator threw
         * unsupportedCapability for every Sheets workflow and no
         * Sheets workflow could be activated, even though the
         * catalog declares capability 'sheets'.
         */
        'sheets' => [
            'https://www.googleapis.com/auth/drive.file',
        ],

        /*
         * Forms — drive.file only, no forms.* scope.
         *
         * Same precedent as Sheets: a Picker-selected form is a file
         * the user opened with this app, so drive.file is the narrow
         * scope used for the Forms API calls. The forms.* scopes
         * (forms.body, forms.body.readonly, forms.responses.readonly)
         * are Sensitive and were NOT added — the user instructed that
         * no forms.* scope may be added unless an actual API
         * permission failure proves it necessary and they explicitly
         * approve it. GoogleFormsClient re-throws 401/403 with that
         * explanation instead of widening the scope here. Without
         * this entry, WorkflowCapabilityValidator threw
         * unsupportedCapability for every Forms workflow, the same
         * failure Sheets had before its entry was added.
         */
        'forms' => [
            'https://www.googleapis.com/auth/drive.file',
        ],
    ];

    public function has(string $capability): bool
    {
        return array_key_exists($capability, self::CAPABILITIES);
    }

    /**
     * @return array<int, string>
     */
    public function resolve(string $capability): array
    {
        if (! $this->has($capability)) {
            throw new InvalidArgumentException(
                sprintf('Unknown capability "%s".', $capability)
            );
        }

        return self::CAPABILITIES[$capability];
    }

    /**
     * @return array<int, string>
     */
    public function capabilities(): array
    {
        return array_keys(self::CAPABILITIES);
    }

    /**
     * Allowlisted Google API scopes that have no capability entry yet
     * (Calendar/Analytics are catalog-only at this stage). Kept here so
     * the connection flow has one allowlist source: incremental
     * authorization re-requests only allowlisted scopes, and the OAuth
     * callback never saves a granted scope outside this list.
     *
     * @var array<int, string>
     */
    private const EXTRA_ALLOWED_API_SCOPES = [
        'https://www.googleapis.com/auth/calendar.calendarlist.readonly',
        'https://www.googleapis.com/auth/calendar.events',
        'https://www.googleapis.com/auth/analytics.readonly',
    ];

    /**
     * Every Google API scope this backend may request or save:
     * all capability scopes plus the extra allowlisted scopes above.
     *
     * @return array<int, string>
     */
    public function allowedApiScopes(): array
    {
        $scopes = self::EXTRA_ALLOWED_API_SCOPES;

        foreach (self::CAPABILITIES as $requiredScopes) {
            $scopes = array_merge($scopes, $requiredScopes);
        }

        return array_values(array_unique($scopes));
    }

    /**
     * Capabilities a connection's granted scopes authorise, in map order.
     *
     * A capability is listed only when EVERY scope it requires is present
     * in $grantedScopes. Several capabilities can share one scope
     * (drive.file authorises drive, sheets and forms), so a connection
     * normally lists more than one capability. Used by the connection
     * show/reconnect endpoints so the frontend never has to map scopes
     * to capabilities itself.
     *
     * @param  array<int, string>  $grantedScopes
     * @return array<int, string>
     */
    public function capabilitiesForScopes(array $grantedScopes): array
    {
        $capabilities = [];

        foreach (self::CAPABILITIES as $capability => $requiredScopes) {
            if ($requiredScopes === []) {
                continue;
            }

            if (empty(array_diff($requiredScopes, $grantedScopes))) {
                $capabilities[] = $capability;
            }
        }

        return $capabilities;
    }
}
