<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ganadería, Etapa 3: sanidad y alertas.
 *
 * - productos_sanitarios: catálogo de vacunas, antiparasitarios, antibióticos... (con ABM).
 *   Es propio de Ganadería: la tabla "productos" es de insumos agrícolas.
 * - tratamientos: cada evento sanitario aplicado a una tropa (toda o una parte).
 *   No cambia el stock, por eso no va en hacienda_movimientos.
 *
 * Las alertas no se guardan: se calculan al consultarlas (ver SanidadService).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productos_sanitarios', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120)->unique();          // nombre comercial
            $table->string('principio_activo', 150)->nullable();
            $table->string('tipo', 30)->default('otro');      // vacuna | antiparasitario | antibiotico | ...
            $table->string('unidad', 20)->default('ml');       // unidad de la dosis: ml, g, dosis...
            $table->decimal('dosis_sugerida', 10, 2)->nullable();   // por cabeza
            $table->unsignedSmallInteger('dias_carencia')->default(0);   // días de retiro antes de faena
            $table->string('observacion', 255)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('tratamientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tropa_id')->constrained('tropas')->cascadeOnDelete();
            $table->date('fecha');
            $table->string('tipo', 30);                        // vacunacion | desparasitacion | curativo | ...
            $table->foreignId('producto_sanitario_id')->nullable()->constrained('productos_sanitarios');
            $table->unsignedInteger('cabezas');                // animales tratados
            $table->unsignedInteger('cabezas_tropa');          // cabezas que tenía la tropa ese día
            $table->decimal('dosis', 10, 2)->nullable();       // por cabeza
            $table->string('unidad', 20)->nullable();
            $table->decimal('cantidad_total', 12, 2)->nullable();
            $table->string('via', 30)->nullable();             // subcutánea, intramuscular, oral...
            $table->string('motivo', 200)->nullable();         // diagnóstico (sobre todo en curativos)
            $table->string('responsable', 100)->nullable();    // quién aplicó
            $table->foreignId('veterinario_id')->nullable()->constrained('organizaciones')->nullOnDelete();
            $table->string('lote_medicamento', 60)->nullable();
            $table->date('vencimiento_medicamento')->nullable();
            $table->unsignedSmallInteger('dias_carencia')->default(0);
            $table->date('carencia_hasta')->nullable();        // fecha + días de carencia
            $table->decimal('costo', 14, 2)->nullable();       // costo total del tratamiento ($)

            // Próxima aplicación o control (alimenta las alertas)
            $table->date('proxima_fecha')->nullable();
            $table->string('proxima_descripcion', 150)->nullable();
            $table->string('proxima_estado', 20)->nullable();  // pendiente | cumplida | descartada
            $table->foreignId('proxima_resuelta_por')->nullable()->constrained('tratamientos')->nullOnDelete();

            $table->text('observacion')->nullable();

            // Trazabilidad
            $table->string('origen_carga', 20)->default('campo');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tropa_id', 'fecha']);
            $table->index(['proxima_estado', 'proxima_fecha']);
            $table->index('carencia_hasta');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tratamientos');
        Schema::dropIfExists('productos_sanitarios');
    }
};
