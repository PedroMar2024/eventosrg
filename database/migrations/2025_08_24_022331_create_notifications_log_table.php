<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

//
// 7) notifications_log
//
return new class extends Migration {
    public function up(): void {
        Schema::create('notifications_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('ticket_id')->nullable()->constrained('tickets')->nullOnDelete();
            $table->string('canal');                        // email / whatsapp / sms
            $table->string('status');                       // sent/delivered/failed
            $table->unsignedSmallInteger('intento')->default(1);
            $table->text('error')->nullable();              // último error si falló
            $table->json('payload')->nullable();            // destino, template, message_id
            $table->timestampsTz();

            $table->index(['order_id', 'ticket_id', 'canal']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('notifications_log');
    }
};
