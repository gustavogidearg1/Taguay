<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ganadería, Etapa 4: alimentación y costos.
 *
 * - alimentos: catálogo de lo que comen las tropas (maíz, silo, rollos, balanceado...) con su
 *   precio vigente, que el administrador actualiza.
 * - alimentaciones: cada entrega de alimento a una tropa. Guarda el precio usado ese día, así un
 *   cambio de precio posterior no modifica lo ya cargado. No cambia el stock.
 * - hacienda_movimientos: precio por kilo e importe, para la compra (ingreso) y la venta (salida).
 *
 * El costo de cada tropa no se guarda: se calcula al consultarlo (ver CostoService).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alimentos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120)->unique();
            $table->string('tipo', 30)->default('otro');         // grano | silo | rollo | balanceado | ...
            $table->string('unidad', 20)->default('kg');          // kg | tn | rollo | fardo | bolsa
            $table->decimal('kg_por_unidad', 10, 2)->nullable();  // para pasar rollos o bolsas a kilos
            $table->decimal('precio', 14, 2)->nullable();         // precio vigente por unidad
            $table->date('precio_fecha')->nullable();             // desde cuándo rige ese precio
            $table->string('observacion', 255)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('alimentaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tropa_id')->constrained('tropas')->cascadeOnDelete();
            $table->date('fecha');
            $table->foreignId('alimento_id')->constrained('alimentos');
            $table->decimal('cantidad', 12, 2);                   // en la unidad del alimento
            $table->string('unidad', 20);
            $table->decimal('kilos', 14, 2)->nullable();          // la cantidad pasada a kilos (si se puede)
            $table->unsignedInteger('cabezas_tropa');             // cabezas que tenía la tropa ese día
            $table->decimal('precio_unitario', 14, 2)->nullable();
            $table->decimal('importe', 16, 2)->nullable();
            $table->text('observacion')->nullable();
            $table->string('origen_carga', 20)->default('campo');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tropa_id', 'fecha']);
            $table->index('fecha');
        });

        Schema::table('hacienda_movimientos', function (Blueprint $table) {
            $table->decimal('precio_kg', 12, 2)->nullable()->after('kilos');
            $table->decimal('importe', 16, 2)->nullable()->after('precio_kg');
        });
    }

    public function down(): void
    {
        Schema::table('hacienda_movimientos', function (Blueprint $table) {
            $table->dropColumn(['precio_kg', 'importe']);
        });
        Schema::dropIfExists('alimentaciones');
        Schema::dropIfExists('alimentos');
    }
};
