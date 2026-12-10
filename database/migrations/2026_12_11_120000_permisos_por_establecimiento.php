<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Permisos por establecimiento (Ganadería).
 *
 * Un usuario con establecimientos asignados solo ve y carga la hacienda de esos campos.
 * Sin ninguno asignado no tiene restricción (ve todos).
 *
 * Por esa regla, el establecimiento NO se borra en cascada: si fuera el único de un usuario,
 * al borrarlo pasaría a ver todo. Hay que quitárselo primero a los usuarios.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('establecimiento_user', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('establecimiento_id')->constrained('establecimientos')->restrictOnDelete();
            $table->primary(['user_id', 'establecimiento_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('establecimiento_user');
    }
};
