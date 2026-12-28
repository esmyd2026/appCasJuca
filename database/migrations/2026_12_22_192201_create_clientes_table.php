<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('device_uuid')->nullable();
            $table->string('nombre');
            $table->string('cedula');
            $table->string('ciudad')->nullable();
            $table->string('origen')->nullable();
            $table->timestamp('oracle_synced_at')->nullable();
            $table->text('oracle_sync_error')->nullable();
            $table->timestamps();

            $table->index('oracle_synced_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};
