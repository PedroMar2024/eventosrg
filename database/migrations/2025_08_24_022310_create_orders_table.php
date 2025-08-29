<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

//
// 4) orders
//
return new class extends Migration {
    public function up(): void {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();                 // identificador público
            $table->foreignId('organizer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('event_id')->nullable()->constrained()->nullOnDelete();

            $table->string('email')->index();
            $table->string('phone')->nullable();
            $table->decimal('total', 12, 2)->default(0);
            $table->string('estado')->index();              // iniciado/pago_pendiente/pagado/expirado/...
            $table->dateTimeTz('expires_at')->nullable();   // TTL de reserva
            $table->string('payment_provider')->nullable(); // 'mercadopago'
            $table->string('payment_ref')->nullable();      // id de pago externo
            $table->json('metadata')->nullable();           // carrito, ip, ua, etc.
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index(['event_id', 'estado']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('orders');
    }
};
