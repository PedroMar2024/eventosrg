<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

//
// 8) access_logs
//
return new class extends Migration {
    public function up(): void {
        Schema::create('access_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('gate_id')->nullable()->constrained('users')->nullOnDelete(); // staff que escaneó
            $table->dateTimeTz('scanned_at');
            $table->string('resultado');                    // valid / duplicated / invalid
            $table->string('device')->nullable();           // dispositivo/puesto
            $table->string('ip', 45)->nullable();
            $table->timestampsTz();

            $table->index(['ticket_id', 'scanned_at']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('access_logs');
    }
};
