<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

//
// 3) ticket_types
//
return new class extends Migration {
    public function up(): void {
        Schema::create('ticket_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('nombre');
            $table->decimal('precio', 12, 2);
            $table->unsignedInteger('cupo');               // stock total para este tipo
            $table->unsignedInteger('max_por_pedido')->default(10);
            $table->boolean('visible')->default(true);
            $table->json('rules')->nullable();             // tramos, condiciones
            $table->timestampsTz();
        });
    }
    public function down(): void {
        Schema::dropIfExists('ticket_types');
    }
};
