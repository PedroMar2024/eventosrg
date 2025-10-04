<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->text('descripcion')->nullable()->after('nombre');
            $table->string('flyer_path')->nullable()->after('descripcion');
            $table->unsignedInteger('restriccion_edad_min')->default(0)->after('flyer_path');
            $table->boolean('estado_venta')->default(true)->after('restriccion_edad_min');
            $table->string('timezone', 64)->nullable()->after('estado_venta');
            $table->string('direccion')->nullable()->after('venue');
            $table->string('ciudad')->nullable()->after('direccion');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('events', 'descripcion')) {
            Schema::table('events', fn (Blueprint $t) => $t->dropColumn('descripcion'));
        }
        if (Schema::hasColumn('events', 'flyer_path')) {
            Schema::table('events', fn (Blueprint $t) => $t->dropColumn('flyer_path'));
        }
        if (Schema::hasColumn('events', 'restriccion_edad_min')) {
            Schema::table('events', fn (Blueprint $t) => $t->dropColumn('restriccion_edad_min'));
        }
        if (Schema::hasColumn('events', 'estado_venta')) {
            Schema::table('events', fn (Blueprint $t) => $t->dropColumn('estado_venta'));
        }
        if (Schema::hasColumn('events', 'timezone')) {
            Schema::table('events', fn (Blueprint $t) => $t->dropColumn('timezone'));
        }
        if (Schema::hasColumn('events', 'direccion')) {
            Schema::table('events', fn (Blueprint $t) => $t->dropColumn('direccion'));
        }
        if (Schema::hasColumn('events', 'ciudad')) {
            Schema::table('events', fn (Blueprint $t) => $t->dropColumn('ciudad'));
        }
    }
};