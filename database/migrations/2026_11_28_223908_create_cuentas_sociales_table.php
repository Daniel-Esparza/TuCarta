<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cuentas_sociales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->string('proveedor', 20);
            $table->string('identificador', 255);
            $table->timestamps();

            $table->unique(['proveedor', 'identificador'], 'uq_cuentas_sociales_proveedor_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cuentas_sociales');
    }
};