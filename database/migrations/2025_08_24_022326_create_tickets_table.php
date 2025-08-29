<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

//
// 6) tickets
//
return new class extends Migration {
    public function up(): void {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->uuid('uuid')->unique();                 // id público del ticket
            $table->string('qr_token_hash', 64)->unique();  // hash del token QR
            $table->string('estado')->index();              // emitido/usado/cancelado/...
            $table->dateTimeTz('used_at')->nullable();
            $table->json('metadata')->nullable();           // nombre asistente, asiento, etc.
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index(['order_item_id', 'estado']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('tickets');
    }
};
