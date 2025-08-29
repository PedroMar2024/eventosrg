<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

//
// 5) order_items
//
return new class extends Migration {
    public function up(): void {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('ticket_type_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedInteger('cantidad');
            $table->decimal('precio_unit', 12, 2);
            $table->decimal('subtotal', 12, 2);
            $table->json('metadata')->nullable(); // nombres asistentes si nominal, etc.
            $table->timestampsTz();

            $table->index(['order_id', 'ticket_type_id']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('order_items');
    }
};
