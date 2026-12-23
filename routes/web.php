<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\HomeController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\HaciendaController;
use App\Http\Controllers\LluviaController;
use App\Http\Controllers\EstablecimientoController;

use App\Http\Controllers\MargenBrutoController;
use App\Http\Controllers\CosechaController;
use App\Http\Controllers\RindeController;
Use App\Http\Controllers\EstadosController;
use App\Http\Controllers\FlujoFondoController;
use App\Http\Controllers\TaguayController;
use App\Http\Controllers\ContratoController;
use App\Http\Controllers\OrganizacionController;
use App\Http\Controllers\Abm\TipoProductoController;
use App\Http\Controllers\Abm\UnidadController;
use App\Http\Controllers\Abm\ProductoController;
use App\Http\Controllers\Abm\CondicionPagoController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\Abm\CreditoCalificacionController;
use App\Http\Controllers\LoteController;
use App\Http\Controllers\EstadoCultivoController;
use App\Http\Controllers\LoteEstadoController;
use App\Http\Controllers\InvoiceImportController;
use App\Http\Controllers\WhatsAppWebhookController;

//Referencias
use App\Http\Controllers\MonedaController;
use App\Http\Controllers\CultivoController;
use App\Http\Controllers\CampaniaController;
use App\Http\Controllers\Abm\FinancieraController;


Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('home')
        : redirect()->route('login');
});

Auth::routes();

Route::get('/home', [HomeController::class, 'index'])->name('home');

// Webhook de WhatsApp: lo llama Meta, por eso no lleva login.
// La seguridad la dan el verify token (GET) y la firma X-Hub-Signature-256 (POST).
// Excluido del CSRF en bootstrap/app.php. Ver docs/whatsapp/tutorial-whatsapp.md
Route::get('/webhook/whatsapp', [WhatsAppWebhookController::class, 'verificar'])->name('whatsapp.verificar');
Route::post('/webhook/whatsapp', [WhatsAppWebhookController::class, 'recibir'])->name('whatsapp.recibir');

// Política de privacidad pública (la exige Meta para publicar la app de WhatsApp)
Route::view('/politica-de-privacidad', 'legal.politica-privacidad')->name('politica-privacidad');

// Públicas o generales (si querés que requieran login, movelas al group auth)
Route::get('/getJsonData', [TaguayController::class, 'getJsonData'])->name('getJsonData');

Route::middleware(['auth'])->group(function () {

    // Reportes del Home: cada uno protegido por su permiso de reporte (ver App\Support\Permisos)
    Route::get('/margen-bruto', [MargenBrutoController::class, 'index'])->name('margen-bruto')
        ->middleware('permission:reporte_agricola');
    Route::get('/cosecha', [CosechaController::class, 'index'])->name('cosecha')
        ->middleware('permission:reporte_agricola');
    Route::get('/flujo-fondo', [FlujoFondoController::class, 'index'])->name('flujo-fondo')
        ->middleware('permission:reporte_flujo_fondo');
    Route::get('/estados', [EstadosController::class, 'index'])->name('estados');

    // ABM Usuarios (solo admin)
    Route::resource('users', UserController::class)->middleware('role:admin');
    Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])
        ->name('users.resetPassword')
        ->middleware('role:admin');

        Route::middleware(['auth','role:admin'])->group(function () {
    Route::resource('establecimientos', EstablecimientoController::class)
        ->except(['show']);
});

    // Recursos por permisos (si querés que haciendas/lluvias dependan de permisos)
    Route::resource('haciendas', HaciendaController::class)->middleware('permission:ver_ganadero');
    Route::resource('lluvias', LluviaController::class)->middleware('permission:ver_agricola');

    Route::post('/lluvias/{lluvia}/resend-mail', [LluviaController::class, 'resendMail'])
        ->name('lluvias.resendMail')
        ->middleware('permission:ver_agricola');

    // Dashboards simples
    Route::get('/agricola', fn() => view('agricola.index'))
        ->name('agricola.index')
        ->middleware('permission:ver_agricola');

    // Reporte de Ganadería (tarjeta del Home): Power BI "Resultado Ganadero"
    Route::view('/ganadero', 'components.ganaderia')
        ->name('ganadero.index')
        ->middleware('permission:reporte_ganadero');

    Route::get('/comercial', fn() => view('comercial.index'))
        ->name('comercial.index')
        ->middleware('permission:ver_comercial');
});

Route::middleware(['auth','role:admin'])->group(function () {
    Route::get('/monedas', [MonedaController::class, 'index'])->name('monedas.index');
    Route::post('/monedas', [MonedaController::class, 'store'])->name('monedas.store');
    Route::put('/monedas/{moneda}', [MonedaController::class, 'update'])->name('monedas.update');
    Route::delete('/monedas/{moneda}', [MonedaController::class, 'destroy'])->name('monedas.destroy');
});

Route::middleware(['auth','role:admin'])->group(function () {
    Route::get('/cultivos', [CultivoController::class, 'index'])->name('cultivos.index');
    Route::post('/cultivos', [CultivoController::class, 'store'])->name('cultivos.store');
    Route::put('/cultivos/{cultivo}', [CultivoController::class, 'update'])->name('cultivos.update');
    Route::delete('/cultivos/{cultivo}', [CultivoController::class, 'destroy'])->name('cultivos.destroy');
});

Route::middleware(['auth','role:admin'])->group(function () {
    Route::get('/campanias', [CampaniaController::class, 'index'])->name('campanias.index');
    Route::post('/campanias', [CampaniaController::class, 'store'])->name('campanias.store');
    Route::put('/campanias/{campania}', [CampaniaController::class, 'update'])->name('campanias.update');
    Route::delete('/campanias/{campania}', [CampaniaController::class, 'destroy'])->name('campanias.destroy');
});

// Comerciales: rol Comercial (o admin)
Route::middleware(['auth','permission:ver_comercial'])->group(function () {
    Route::resource('contratos', ContratoController::class);

    // ✅ export respetando filtros
    Route::get('contratos/export/excel', [ContratoController::class, 'exportExcel'])->name('contratos.export.excel');
    Route::get('contratos/export/pdf',   [ContratoController::class, 'exportPdf'])->name('contratos.export.pdf');

    Route::get('/contratos/{contrato}/pdf', [ContratoController::class, 'exportShowPdf'])
  ->name('contratos.show_pdf');
});

Route::middleware(['auth','role:admin'])->group(function () {
    Route::resource('organizaciones', OrganizacionController::class)
        ->parameters(['organizaciones' => 'organizacion']);
});

Route::middleware(['auth','role:admin'])->group(function () {
    Route::resource('tipo-productos', TipoProductoController::class)
        ->only(['index','store','update','destroy']);
});

Route::middleware(['auth','role:admin'])->group(function () {
    Route::resource('unidades', UnidadController::class)
        ->only(['index','store','update','destroy']);
});

Route::middleware(['auth','role:admin'])->group(function () {
    Route::resource('productos', ProductoController::class);
    Route::resource('financieras', FinancieraController::class)->except(['create','edit','show']);
});

Route::middleware(['auth','role:admin'])->group(function () {
    Route::resource('condicion-pagos', CondicionPagoController::class)
        ->only(['index','store','update','destroy']);
});

// Comerciales: rol Comercial (o admin). Los export antes estaban sin login.
Route::middleware(['auth','permission:ver_comercial'])->group(function () {
    Route::get('/compras/export/excel', [CompraController::class, 'exportExcel'])->name('compras.export.excel');
    Route::get('/compras/export/pdf',   [CompraController::class, 'exportPdf'])->name('compras.export.pdf');
    Route::get('/compras/{compra}/pdf', [CompraController::class, 'exportShowPdf'])
        ->name('compras.show_pdf');

    Route::resource('compras', CompraController::class);
    Route::resource('creditos-calificaciones', CreditoCalificacionController::class);
});

Route::middleware(['auth','role:admin'])->group(function () {
    Route::resource('lotes', LoteController::class);
});

// Avance de Campo (listado y carga): rol Agrícola (o admin).
// Un no-admin solo ve/edita sus propios registros (ver LoteEstadoController).
Route::middleware(['auth','permission:ver_agricola'])->group(function () {
    Route::get('lote-estados/carga-rapida', [LoteEstadoController::class, 'quickCreate'])
        ->name('lote-estados.quick-create');

    Route::post('lote-estados/carga-rapida', [LoteEstadoController::class, 'quickStore'])
        ->name('lote-estados.quick-store');

    Route::resource('lote-estados', LoteEstadoController::class);
});

Route::middleware(['auth','role:admin'])->group(function () {
    Route::resource('estados-cultivo', EstadoCultivoController::class)
        ->only(['index', 'store', 'update', 'destroy']);
});

Route::middleware(['auth','role:admin'])->group(function () {
    Route::resource('rindes', RindeController::class);
});

// Importación de facturas: solo admin (antes estaba sin login)
Route::middleware(['auth','role:admin'])->group(function () {
    Route::get('/invoices/import', [InvoiceImportController::class, 'index'])->name('invoices.import');
    Route::post('/invoices/upload', [InvoiceImportController::class, 'upload'])->name('invoices.upload');
    Route::post('/invoices/process', [InvoiceImportController::class, 'process'])->name('invoices.process');
    Route::get('/invoices/download', [InvoiceImportController::class, 'download'])->name('invoices.download');
});

/*
|--------------------------------------------------------------------------
| Ganadería: tropas, movimientos y stock de hacienda
|--------------------------------------------------------------------------
| Ver docs/Ganaderia/propuesta-tecnica-etapa-1.md
| - Operación (rol Ganadero o admin): permiso ver_ganadero.
| - Catálogos y eliminar movimientos: solo admin.
*/
Route::middleware(['auth', 'permission:ver_ganadero'])->prefix('ganaderia')->name('ganaderia.')->group(function () {
    Route::get('stock', [\App\Http\Controllers\Ganaderia\StockController::class, 'index'])->name('stock');
    Route::get('stock/exportar', [\App\Http\Controllers\Ganaderia\StockController::class, 'exportar'])->name('stock.exportar');

    Route::get('tropas', [\App\Http\Controllers\Ganaderia\TropaController::class, 'index'])->name('tropas.index');
    Route::get('tropas/{tropa}', [\App\Http\Controllers\Ganaderia\TropaController::class, 'show'])->name('tropas.show');
    Route::put('tropas/{tropa}', [\App\Http\Controllers\Ganaderia\TropaController::class, 'update'])->name('tropas.update');

    Route::get('movimientos', [\App\Http\Controllers\Ganaderia\MovimientoController::class, 'index'])->name('movimientos.index');
    Route::get('movimientos/cargar', [\App\Http\Controllers\Ganaderia\MovimientoController::class, 'create'])->name('movimientos.create');
    Route::post('movimientos', [\App\Http\Controllers\Ganaderia\MovimientoController::class, 'store'])->name('movimientos.store');
    Route::delete('movimientos/{movimiento}', [\App\Http\Controllers\Ganaderia\MovimientoController::class, 'destroy'])
        ->name('movimientos.destroy')->middleware('role:admin');
    // Detalle de un movimiento (todos) y corrección (solo el administrador)
    Route::get('movimientos/{movimiento}', [\App\Http\Controllers\Ganaderia\MovimientoController::class, 'show'])
        ->whereNumber('movimiento')->name('movimientos.show');
    Route::get('movimientos/{movimiento}/editar', [\App\Http\Controllers\Ganaderia\MovimientoController::class, 'edit'])
        ->whereNumber('movimiento')->name('movimientos.edit')->middleware('role:admin');
    Route::put('movimientos/{movimiento}', [\App\Http\Controllers\Ganaderia\MovimientoController::class, 'update'])
        ->whereNumber('movimiento')->name('movimientos.update')->middleware('role:admin');

    // Etapa 2: pesadas y GMD (la pesada se carga desde "Cargar movimiento"; el administrador la corrige)
    Route::get('pesadas', [\App\Http\Controllers\Ganaderia\PesadaController::class, 'index'])->name('pesadas.index');
    Route::get('pesadas/exportar', [\App\Http\Controllers\Ganaderia\PesadaController::class, 'exportar'])->name('pesadas.exportar');
    Route::get('pesadas/{pesada}/editar', [\App\Http\Controllers\Ganaderia\PesadaController::class, 'edit'])
        ->name('pesadas.edit')->middleware('role:admin');
    Route::put('pesadas/{pesada}', [\App\Http\Controllers\Ganaderia\PesadaController::class, 'update'])
        ->name('pesadas.update')->middleware('role:admin');

    // Etapa 3: sanidad y alertas (el tratamiento se carga desde "Cargar movimiento")
    Route::get('sanidad', [\App\Http\Controllers\Ganaderia\SanidadController::class, 'index'])->name('sanidad.index');
    Route::get('sanidad/exportar', [\App\Http\Controllers\Ganaderia\SanidadController::class, 'exportar'])->name('sanidad.exportar');
    Route::get('alertas', [\App\Http\Controllers\Ganaderia\SanidadController::class, 'alertas'])->name('alertas');
    Route::patch('tratamientos/{tratamiento}/descartar-proxima', [\App\Http\Controllers\Ganaderia\SanidadController::class, 'descartarProxima'])->name('tratamientos.descartar');
    Route::delete('tratamientos/{tratamiento}', [\App\Http\Controllers\Ganaderia\SanidadController::class, 'destroy'])
        ->name('tratamientos.destroy')->middleware('role:admin');
    Route::get('tratamientos/{tratamiento}', [\App\Http\Controllers\Ganaderia\SanidadController::class, 'show'])
        ->whereNumber('tratamiento')->name('tratamientos.show');
    Route::get('tratamientos/{tratamiento}/editar', [\App\Http\Controllers\Ganaderia\SanidadController::class, 'edit'])
        ->name('tratamientos.edit')->middleware('role:admin');
    Route::put('tratamientos/{tratamiento}', [\App\Http\Controllers\Ganaderia\SanidadController::class, 'update'])
        ->name('tratamientos.update')->middleware('role:admin');

    // Etapa 4: alimentación y costos (la entrega de alimento se carga desde "Cargar movimiento")
    Route::get('alimentacion', [\App\Http\Controllers\Ganaderia\AlimentacionController::class, 'index'])->name('alimentacion.index');
    Route::get('alimentacion/exportar', [\App\Http\Controllers\Ganaderia\AlimentacionController::class, 'exportar'])->name('alimentacion.exportar');
    Route::delete('alimentacion/{alimentacion}', [\App\Http\Controllers\Ganaderia\AlimentacionController::class, 'destroy'])
        ->name('alimentacion.destroy')->middleware('role:admin');
    Route::get('alimentacion/{alimentacion}', [\App\Http\Controllers\Ganaderia\AlimentacionController::class, 'show'])
        ->whereNumber('alimentacion')->name('alimentacion.show');
    Route::get('alimentacion/{alimentacion}/editar', [\App\Http\Controllers\Ganaderia\AlimentacionController::class, 'edit'])
        ->name('alimentacion.edit')->middleware('role:admin');
    Route::put('alimentacion/{alimentacion}', [\App\Http\Controllers\Ganaderia\AlimentacionController::class, 'update'])
        ->name('alimentacion.update')->middleware('role:admin');
    Route::get('costos', [\App\Http\Controllers\Ganaderia\CostoController::class, 'index'])->name('costos.index');
    Route::get('costos/exportar', [\App\Http\Controllers\Ganaderia\CostoController::class, 'exportar'])->name('costos.exportar');

    // Informe de recría (se calcula con los cambios de categoría; no tiene datos propios)
    Route::get('recria', [\App\Http\Controllers\Ganaderia\RecriaController::class, 'index'])->name('recria.index');
    Route::get('recria/exportar', [\App\Http\Controllers\Ganaderia\RecriaController::class, 'exportar'])->name('recria.exportar');
    Route::patch('movimientos/{movimiento}/precio', [\App\Http\Controllers\Ganaderia\MovimientoController::class, 'precio'])
        ->name('movimientos.precio')->middleware('role:admin');

    Route::get('organizaciones/buscar', [\App\Http\Controllers\Ganaderia\MovimientoController::class, 'buscarOrganizaciones'])->name('organizaciones.buscar');
});

// Tablero de Dirección de Ganadería: con el permiso del reporte (no hace falta ver_ganadero).
// Por ahora se entra solo desde el menú Ganadería; la tarjeta del Home sigue abriendo el Power BI.
Route::middleware(['auth', 'permission:reporte_ganadero'])->prefix('ganaderia')->name('ganaderia.')->controller(\App\Http\Controllers\Ganaderia\TableroController::class)->group(function () {
    Route::get('tablero', 'index')->name('tablero');
    Route::get('tablero/exportar', 'exportar')->name('tablero.exportar');
});

Route::middleware(['auth', 'role:admin'])->prefix('ganaderia')->name('ganaderia.')->group(function () {
    Route::resource('categorias', \App\Http\Controllers\Abm\CategoriaController::class)
        ->only(['index', 'store', 'update', 'destroy'])->parameters(['categorias' => 'categoria']);

    Route::resource('depositos', \App\Http\Controllers\Abm\DepositoController::class)
        ->only(['index', 'store', 'update', 'destroy'])->parameters(['depositos' => 'deposito']);

    Route::resource('causas-mortandad', \App\Http\Controllers\Abm\CausaMortandadController::class)
        ->only(['index', 'store', 'update', 'destroy'])->parameters(['causas-mortandad' => 'causa']);

    Route::resource('productos-sanitarios', \App\Http\Controllers\Abm\ProductoSanitarioController::class)
        ->only(['index', 'store', 'update', 'destroy'])->parameters(['productos-sanitarios' => 'producto']);

    Route::resource('alimentos', \App\Http\Controllers\Abm\AlimentoController::class)
        ->only(['index', 'store', 'update', 'destroy'])->parameters(['alimentos' => 'alimento']);
});
