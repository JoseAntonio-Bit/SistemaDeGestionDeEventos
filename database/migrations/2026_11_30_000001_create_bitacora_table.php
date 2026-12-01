<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bitácora de solo inserción: el sistema nunca edita ni borra sus registros.
        Schema::create('bitacora', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('usuario_nombre')->nullable();      // copia del nombre y rol en ese momento,
            $table->string('usuario_rol', 30)->nullable();     // por si la cuenta cambia o se desactiva después
            $table->string('accion', 60);                      // p. ej. pago.modificado
            $table->string('entidad_tipo', 40)->nullable();    // pago | evento | salon | usuario
            $table->unsignedBigInteger('entidad_id')->nullable();
            $table->string('descripcion', 500);
            $table->json('antes')->nullable();                 // solo los campos que cambiaron
            $table->json('despues')->nullable();
            $table->string('motivo', 500)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index('created_at');
            $table->index('accion');
            $table->index(['entidad_tipo', 'entidad_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bitacora');
    }
};
