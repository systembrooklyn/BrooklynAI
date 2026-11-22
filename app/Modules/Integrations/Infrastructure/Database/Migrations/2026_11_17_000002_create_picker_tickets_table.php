<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('picker_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('ticket_hash', 64);
            $table->string('file_id', 191);
            $table->string('name', 255)->nullable();
            $table->string('mime_type', 191)->nullable();
            $table->text('web_view_link')->nullable();
            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->unique('ticket_hash', 'picker_tickets_ticket_hash_unique');
            $table->index('user_id', 'picker_tickets_user_id_index');
            $table->index('expires_at', 'picker_tickets_expires_at_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('picker_tickets');
    }
};
