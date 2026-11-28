<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salones', function (Blueprint $table) {
            $table->id();
            $table->string('nombre')->unique();
            $table->unsignedInteger('capacidad')->nullable();
            $table->string('direccion')->nullable();
            $table->text('descripcion')->nullable();
            $table->unsignedSmallInteger('margen_minutos')->default(0);   // montaje/desmontaje entre eventos
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salones');
    }
};
