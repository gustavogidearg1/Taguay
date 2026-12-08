<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ganadería, Etapa 2: pesadas y GMD.
 *
 * - pesadas: cada pesada real de una tropa (por muestra). Guarda cuántas cabezas se pesaron,
 *   los kilos de balanza, el desbaste y el promedio neto por cabeza.
 *
 * Cada pesada está unida a un renglón del libro (hacienda_movimientos): si ese renglón se
 * elimina, la pesada se borra con él. La GMD no se guarda: se calcula comparando pesadas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesadas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tropa_id')->constrained('tropas')->cascadeOnDelete();
            $table->foreignId('movimiento_id')->nullable()->constrained('hacienda_movimientos')->cascadeOnDelete();
            $table->date('fecha');                       // día en que se pesó
            $table->string('tipo', 20)->default('control');   // control | carga (pesada al salir)
            $table->unsignedInteger('cabezas_pesadas');  // tamaño de la muestra
            $table->decimal('kilos_balanza', 14, 2);     // lo que marcó la balanza
            $table->decimal('desbaste_pct', 5, 2)->nullable();   // % que se descuenta (opcional)
            $table->decimal('kilos_netos', 14, 2);       // balanza menos desbaste
            $table->decimal('peso_promedio', 10, 2);     // kilos netos ÷ cabezas pesadas
            $table->unsignedInteger('cabezas_tropa');    // cabezas que tenía la tropa ese día
            $table->text('observacion')->nullable();

            // Trazabilidad
            $table->string('origen_carga', 20)->default('campo');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tropa_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesadas');
    }
};
