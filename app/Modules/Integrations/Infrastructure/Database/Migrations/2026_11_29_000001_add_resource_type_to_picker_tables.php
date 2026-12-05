<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add a nullable resource_type to picker_sessions and picker_tickets.
     *
     * 'drive_file' is the default (any MIME type) and preserves the
     * pre-existing behaviour. Other values ('spreadsheet', 'form',
     * 'folder') restrict the session/ticket to one Drive MIME type
     * (see PickerResourceType). The column is nullable with a
     * 'drive_file' default so pre-existing rows read back as the
     * default; the repositories also coerce null/empty to the default.
     * Guarded by Schema::hasColumn so the migration is safe to run
     * against a database that already has the column.
     */
    public function up(): void
    {
        if (Schema::hasTable('picker_sessions') && ! Schema::hasColumn('picker_sessions', 'resource_type')) {
            Schema::table('picker_sessions', function (Blueprint $table) {
                $table->string('resource_type', 32)->nullable()->default('drive_file')->after('platform');
            });
        }

        if (Schema::hasTable('picker_tickets') && ! Schema::hasColumn('picker_tickets', 'resource_type')) {
            Schema::table('picker_tickets', function (Blueprint $table) {
                $table->string('resource_type', 32)->nullable()->default('drive_file')->after('mime_type');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('picker_sessions') && Schema::hasColumn('picker_sessions', 'resource_type')) {
            Schema::table('picker_sessions', function (Blueprint $table) {
                $table->dropColumn('resource_type');
            });
        }

        if (Schema::hasTable('picker_tickets') && Schema::hasColumn('picker_tickets', 'resource_type')) {
            Schema::table('picker_tickets', function (Blueprint $table) {
                $table->dropColumn('resource_type');
            });
        }
    }
};
