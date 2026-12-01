<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // null = invitación pendiente: la persona aún no ha creado su contraseña y no puede entrar.
            $table->timestamp('activado_at')->nullable();
        });

        // Las cuentas que ya existían tienen contraseña real: se consideran activadas.
        DB::table('users')->update(['activado_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('activado_at');
        });
    }
};
