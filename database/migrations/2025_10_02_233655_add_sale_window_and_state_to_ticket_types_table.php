<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ticket_types', function (Blueprint $table) {
            $table->timestampTz('venta_desde')->nullable()->after('visible');
            $table->timestampTz('venta_hasta')->nullable()->after('venta_desde');
            $table->boolean('estado')->default(true)->after('venta_hasta');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('ticket_types', 'venta_desde')) {
            Schema::table('ticket_types', fn (Blueprint $t) => $t->dropColumn('venta_desde'));
        }
        if (Schema::hasColumn('ticket_types', 'venta_hasta')) {
            Schema::table('ticket_types', fn (Blueprint $t) => $t->dropColumn('venta_hasta'));
        }
        if (Schema::hasColumn('ticket_types', 'estado')) {
            Schema::table('ticket_types', fn (Blueprint $t) => $t->dropColumn('estado'));
        }
    }
};