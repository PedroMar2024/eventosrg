<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

//
// 10) otp_codes
//
return new class extends Migration {
    public function up(): void {
        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->string('target');                       // email o teléfono destino
            $table->string('code_hash', 64);
            $table->dateTimeTz('expires_at');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->dateTimeTz('consumed_at')->nullable();
            $table->string('created_ip', 45)->nullable();
            $table->timestampsTz();

            $table->index(['target', 'expires_at']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('otp_codes');
    }
};
