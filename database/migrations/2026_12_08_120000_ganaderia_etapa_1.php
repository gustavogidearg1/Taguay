<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ganadería - Etapa 1: tropas, movimientos de hacienda y stock.
 * Ver docs/Ganaderia/propuesta-tecnica-etapa-1.md
 *
 * - categorias / establecimientos: se amplían (código Finnegans, grupo, orden, activo).
 * - depositos: potreros/lotes ganaderos, permanentes (no atados a una campaña).
 * - causas_mortandad: catálogo para analizar muertes.
 * - tropas: grupo de animales que se maneja junto.
 * - hacienda_movimientos: "libro" de movimientos con signo. El stock se calcula sumándolos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categorias', function (Blueprint $table) {
            $table->string('codigo', 30)->nullable()->after('nombre');   // código de producto en Finnegans
            $table->string('grupo', 60)->nullable()->after('codigo');     // Terneros/as, Novillos, Vacas...
            $table->unsignedSmallInteger('orden')->default(0)->after('grupo');
            $table->boolean('activo')->default(true)->after('orden');
        });

        Schema::table('establecimientos', function (Blueprint $table) {
            $table->string('codfinneg', 30)->nullable()->after('ubicacion');   // LUGARID de Finnegans
        });

        Schema::create('depositos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('establecimiento_id')->constrained('establecimientos');
            $table->string('nombre', 100);
            $table->decimal('superficie_ha', 10, 2)->nullable();
            $table->string('codfinneg', 30)->nullable();   // DEPOSITOID de Finnegans
            $table->boolean('activo')->default(true);
            $table->string('observacion', 255)->nullable();
            $table->timestamps();

            $table->unique(['establecimiento_id', 'nombre']);
        });

        Schema::create('causas_mortandad', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100)->unique();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('tropas', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique();          // T-0001 (automático)
            $table->string('nombre', 100)->nullable();       // opcional, para reconocerla
            $table->foreignId('categoria_id')->constrained('categorias');
            $table->string('tenencia', 20)->default('propia');   // propia | terceros (hotelería)
            $table->foreignId('propietario_id')->nullable()->constrained('organizaciones')->nullOnDelete();
            $table->foreignId('establecimiento_id')->constrained('establecimientos');   // ubicación actual
            $table->foreignId('deposito_id')->constrained('depositos');                 // ubicación actual
            $table->date('fecha_alta');
            $table->string('origen', 30);                    // apertura | compra | hoteleria | nacimiento | division
            $table->string('estado', 20)->default('activa'); // activa | cerrada (0 cabezas)
            $table->string('partida_finnegans', 60)->nullable();
            $table->text('observacion')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['estado', 'establecimiento_id', 'deposito_id']);
        });

        Schema::create('hacienda_movimientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tropa_id')->constrained('tropas')->cascadeOnDelete();
            $table->string('tipo', 30);        // apertura | ingreso | mortandad | salida | ajuste | traslado | division | cambio_categoria
            $table->string('subtipo', 40)->nullable();   // origen del ingreso / tipo de salida
            $table->date('fecha');             // fecha del hecho (la de carga es created_at)
            $table->integer('cabezas');        // con signo: + entra, - sale
            $table->decimal('kilos', 14, 2)->default(0);   // con signo, igual que las cabezas
            $table->foreignId('categoria_id')->constrained('categorias');   // categoría al momento del movimiento
            $table->foreignId('establecimiento_id')->constrained('establecimientos');
            $table->foreignId('deposito_id')->constrained('depositos');

            // Movimientos de dos renglones (traslado, división, cambio de categoría): comparten "grupo"
            $table->uuid('grupo')->nullable()->index();
            $table->foreignId('tropa_relacionada_id')->nullable()->constrained('tropas')->nullOnDelete();

            // Datos según el tipo
            $table->foreignId('vendedor_id')->nullable()->constrained('organizaciones')->nullOnDelete();
            $table->foreignId('consignatario_id')->nullable()->constrained('organizaciones')->nullOnDelete();
            $table->foreignId('cliente_id')->nullable()->constrained('organizaciones')->nullOnDelete();
            $table->string('transportista', 100)->nullable();
            $table->string('patente', 50)->nullable();
            $table->string('destino', 200)->nullable();
            $table->string('documento_tipo', 40)->nullable();     // Remito, DTE, Guía, Factura...
            $table->string('documento_numero', 60)->nullable();
            $table->foreignId('causa_mortandad_id')->nullable()->constrained('causas_mortandad')->nullOnDelete();
            $table->text('observacion')->nullable();

            // Trazabilidad
            $table->string('origen_carga', 20)->default('campo');   // campo | administracion | importacion
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();      // quién cargó
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();   // quién modificó
            $table->timestamps();   // created_at = fecha/hora de carga

            $table->index(['fecha', 'establecimiento_id', 'deposito_id']);
            $table->index(['tropa_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hacienda_movimientos');
        Schema::dropIfExists('tropas');
        Schema::dropIfExists('causas_mortandad');
        Schema::dropIfExists('depositos');

        Schema::table('establecimientos', function (Blueprint $table) {
            $table->dropColumn('codfinneg');
        });

        Schema::table('categorias', function (Blueprint $table) {
            $table->dropColumn(['codigo', 'grupo', 'orden', 'activo']);
        });
    }
};
