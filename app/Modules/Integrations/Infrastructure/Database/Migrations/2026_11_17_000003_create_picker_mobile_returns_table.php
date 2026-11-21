<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('picker_mobile_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('token_hash', 64);
            $table->string('status', 16);
            $table->foreignId('picker_ticket_id')
                ->nullable()
                ->constrained('picker_tickets')
                ->nullOnDelete();
            // Encrypted at the model layer. Populated only when status='success'.
            // Stores the raw picker ticket so the return page can embed it in the
            // deep link. Never exposed in any URL. See deviation note in Step 1.
            // text() because the 'encrypted' cast output may exceed 128 characters.
            $table->text('raw_ticket')->nullable();
            $table->string('error_code', 64)->nullable();
            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->unique('token_hash', 'picker_mobile_returns_token_hash_unique');
            $table->index('expires_at', 'picker_mobile_returns_expires_at_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('picker_mobile_returns');
    }
};
