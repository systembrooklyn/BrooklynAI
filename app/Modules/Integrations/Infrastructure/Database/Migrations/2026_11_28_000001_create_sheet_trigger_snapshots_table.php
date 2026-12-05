<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sheet_trigger_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_trigger_id')->constrained('workflow_triggers')->cascadeOnDelete();
            $table->string('spreadsheet_id', 191);
            $table->string('sheet_name', 191);
            $table->integer('row_index');
            $table->string('row_hash', 64);
            $table->timestamps();

            $table->unique(['workflow_trigger_id', 'spreadsheet_id', 'sheet_name', 'row_index'], 'sheet_snapshot_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sheet_trigger_snapshots');
    }
};
