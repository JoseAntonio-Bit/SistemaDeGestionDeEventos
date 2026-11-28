<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('eventos', function (Blueprint $table) {
            // null = lugar externo (se usa el texto de la columna "lugar" y no se valida disponibilidad)
            $table->foreignId('salon_id')->nullable()->after('cliente_id')->constrained('salones')->restrictOnDelete();
            $table->index(['salon_id', 'fecha_inicio']);
        });

        // La hora de fin ahora es obligatoria en la aplicación: los eventos viejos sin fin reciben 5 horas.
        DB::table('eventos')->whereNull('fecha_fin')->orderBy('id')->each(function ($evento) {
            DB::table('eventos')->where('id', $evento->id)->update([
                'fecha_fin' => Carbon::parse($evento->fecha_inicio)->addHours(5)->toDateTimeString(),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('eventos', function (Blueprint $table) {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign(['salon_id']);
            }
            $table->dropIndex(['salon_id', 'fecha_inicio']);
            $table->dropColumn('salon_id');
        });
    }
};
