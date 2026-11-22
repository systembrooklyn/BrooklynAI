<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('picker_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('nonce_hash', 64);
            $table->string('platform', 16);
            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->unique('nonce_hash', 'picker_sessions_nonce_hash_unique');
            $table->index('expires_at', 'picker_sessions_expires_at_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('picker_sessions');
    }
};
