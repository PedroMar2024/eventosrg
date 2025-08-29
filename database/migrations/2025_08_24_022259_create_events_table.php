<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

//
// 2) events
//
return new class extends Migration {
    public function up(): void {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organizer_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->string('nombre');
            $table->string('slug')->unique();
            $table->dateTimeTz('fecha_inicio');
            $table->dateTimeTz('fecha_fin');
            $table->string('venue')->nullable();        // lugar
            $table->string('estado')->index();          // borrador/publicado/agotado/finalizado/cancelado
            $table->unsignedInteger('aforo')->nullable();
            $table->json('metadata')->nullable();       // imágenes, policies, etc.
            $table->timestampsTz();
            $table->softDeletesTz();
        });
    }
    public function down(): void {
        Schema::dropIfExists('events');
    }
};
