<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Corrección de tratamientos, entregas de alimento y pesadas (solo el administrador).
 *
 * Se guarda quién hizo la última corrección y cuándo, aparte de quién lo cargó (user_id),
 * para que se sepa siempre quién informó el dato y quién lo cambió después.
 */
return new class extends Migration
{
    private array $tablas = ['tratamientos', 'alimentaciones', 'pesadas'];

    public function up(): void
    {
        foreach ($this->tablas as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->foreignId('editado_por')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
                $table->timestamp('editado_at')->nullable()->after('editado_por');
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tablas as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->dropConstrainedForeignId('editado_por');
                $table->dropColumn('editado_at');
            });
        }
    }
};
