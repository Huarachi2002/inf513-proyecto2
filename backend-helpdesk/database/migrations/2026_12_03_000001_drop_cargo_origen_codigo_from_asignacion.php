<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Quita `asignacion.cargo_origen_codigo`: solo interesa el cargo DESTINO de cada asignación.
 */
class DropCargoOrigenCodigoFromAsignacion extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('asignacion', 'cargo_origen_codigo')) {
            return;
        }

        Schema::table('asignacion', function (Blueprint $table) {
            $table->dropForeign(['cargo_origen_codigo']);
            $table->dropColumn('cargo_origen_codigo');
        });
    }

    public function down()
    {
        if (Schema::hasColumn('asignacion', 'cargo_origen_codigo')) {
            return;
        }

        Schema::table('asignacion', function (Blueprint $table) {
            $table->string('cargo_origen_codigo', 30)->nullable();
            $table->foreign('cargo_origen_codigo')
                ->references('codigo')->on('cargos')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }
}
