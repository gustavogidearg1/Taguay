<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title')</title>

    {{-- Font Awesome --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
        integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />

    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Nunito" rel="stylesheet">

    {{-- Favicon, manifest y botón de instalación de "App Taguay" --}}
    @include('layouts.pwa-taguay')

    {{-- Bootstrap CSS compilado con los colores de marca (ver CLAUDE.md) --}}
    @vite(['resources/sass/app.scss'])
    {{-- Bootstrap Icons --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        .bg-custom-green {
            background-color: #fafafa !important;
        }

        body {
            background-color: #f4f6f3;
        }

        :root {
            --mint: #dff3e3;
            --mint-2: #cfead6;
            --line: #e5e7eb;
            --ink: #1f2937;
        }

        .card.mat-card {
            border: 0;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, .08);
        }

        .mat-header {
            display: flex;
            align-items: center;
            gap: .75rem;
        }

        .mat-title {
            margin: 0;
            font-weight: 800;
            font-size: 1.08rem;
            color: var(--ink);
        }

        .btn-mat {
            border-radius: 10px;
            padding: .45rem .75rem;
        }

        .header-mint {
            background: linear-gradient(180deg, var(--mint), #ffffff);
            border-bottom: 1px solid var(--line);
        }

        .section-title {
            font-weight: 700;
            color: var(--ink);
            letter-spacing: .2px;
        }

        .divider {
            height: 1px;
            background: var(--line);
            margin: 1rem 0;
        }

        .kv {
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: .75rem .9rem;
            background: #fff;
            height: 100%;
        }

        .kv .k {
            font-size: .78rem;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: .4px;
        }

        .kv .v {
            font-weight: 600;
            color: var(--ink);
            word-break: break-word;
        }

        .badge-soft {
            background: var(--mint);
            color: #14532d;
            border: 1px solid var(--mint-2);
            font-weight: 700;
        }

        .page-wrap {
            width: 100%;
            max-width: 1400px;
            margin-left: auto;
            margin-right: auto;
            padding-left: .75rem;
            padding-right: .75rem;
        }

        @media (min-width: 992px) {
            .page-wrap {
                padding-left: 1rem;
                padding-right: 1rem;
            }
        }

        /* Dropdown ABM: que el accordion se vea prolijo */
        .dropdown-menu .accordion-button {
            border-radius: 10px;
        }

        .dropdown-menu .accordion-item {
            border: 0;
        }

        .dropdown-menu .accordion-button:not(.collapsed) {
            background: #f8fafc;
            color: var(--ink);
            box-shadow: none;
        }
    </style>

    @stack('styles')
</head>

<body>
    <div id="app">

        <nav class="navbar navbar-expand-md navbar-light shadow-sm bg-custom-green">
            <div class="container-fluid px-3">

                {{-- Logo --}}
                <a class="navbar-brand d-flex align-items-center" href="{{ url('/') }}">
                    <img src="{{ asset('storage/images/logo-taguay.png') }}" alt="Logo" height="40">
                </a>

                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain"
                    aria-controls="navbarMain" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="navbarMain">

                    {{-- Left --}}
                    <ul class="navbar-nav me-auto">
    @auth

        @can('ver_agricola')
            <li class="nav-item">
                <a class="nav-link d-flex align-items-center fw-semibold"
                    href="{{ route('lote-estados.quick-create') }}"
                    style="background:#dff3e3; border-radius:10px; padding:6px 12px;">
                    <i class="fa-solid fa-mobile-screen-button me-2"></i>
                    Cargar Avance
                </a>
            </li>
        @endcan

        {{-- Ganadería --}}
        @can('ver_ganadero')
            @php
                // Alertas sanitarias que requieren atención (se calculan, no se guardan)
                $alertasGanaderia = rescue(fn () => app(\App\Services\Ganaderia\SanidadService::class)->contador(auth()->user()->establecimientosGanaderia()), 0, false);
            @endphp
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                    Ganaderia
                    @if ($alertasGanaderia > 0)
                        <span class="badge rounded-pill bg-danger" title="Alertas sanitarias">{{ $alertasGanaderia }}</span>
                    @endif
                </a>
                <ul class="dropdown-menu">
                    <li>
                        <a class="dropdown-item fw-semibold" href="{{ route('ganaderia.movimientos.create') }}">
                            <i class="fa-solid fa-plus me-2 text-success"></i> Cargar movimiento
                        </a>
                    </li>
                    @can('reporte_ganadero')
                        <li>
                            <a class="dropdown-item" href="{{ route('ganaderia.tablero') }}">
                                <i class="fa-solid fa-chart-column me-2"></i> Tablero de hacienda
                            </a>
                        </li>
                    @endcan
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item" href="{{ route('ganaderia.stock') }}">
                            <i class="fa-solid fa-cow me-2"></i> Stock de hacienda
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('ganaderia.tropas.index') }}">
                            <i class="fa-solid fa-layer-group me-2"></i> Tropas
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('ganaderia.pesadas.index') }}">
                            <i class="fa-solid fa-weight-scale me-2"></i> Pesadas y GMD
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('ganaderia.sanidad.index') }}">
                            <i class="fa-solid fa-syringe me-2"></i> Sanidad
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item d-flex align-items-center" href="{{ route('ganaderia.alertas') }}">
                            <i class="fa-solid fa-bell me-2"></i> Alertas sanitarias
                            @if ($alertasGanaderia > 0)
                                <span class="badge rounded-pill bg-danger ms-auto">{{ $alertasGanaderia }}</span>
                            @endif
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('ganaderia.alimentacion.index') }}">
                            <i class="fa-solid fa-wheat-awn me-2"></i> Alimentación
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('ganaderia.recria.index') }}">
                            <i class="fa-solid fa-seedling me-2"></i> Recría
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('ganaderia.costos.index') }}">
                            <i class="fa-solid fa-coins me-2"></i> Costos
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('ganaderia.movimientos.index') }}">
                            <i class="fa-solid fa-list-check me-2"></i> Movimientos
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        {{-- Registros anteriores al módulo de tropas (solo consulta) --}}
                        <a class="dropdown-item text-muted" href="{{ route('haciendas.index') }}">
                            <i class="fa-solid fa-warehouse me-2"></i> Haciendas (historial)
                        </a>
                    </li>
                </ul>
            </li>
        @endcan

                            @can('ver_agricola')
                                <li class="nav-item dropdown">
                                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                        Agricola
                                    </a>
                                    <ul class="dropdown-menu">
                                        <li>
                                            <a class="dropdown-item" href="{{ route('lluvias.index') }}">
                                                <i class="fa-solid fa-cloud-rain me-2"></i> Lluvias
                                            </a>

                                            <a class="dropdown-item" href="{{ route('lote-estados.index') }}">
                                                <i class="fa-solid fa-list-check me-2"></i> Avance de Campo
                                            </a>

                                            {{-- Lotes, Estados de Cultivo y Rindes se movieron a ABM -> Agrícola (solo admin) --}}

                                        </li>
                                    </ul>
                                </li>
                            @endcan

                            @can('ver_comercial')
                                <li class="nav-item dropdown">
                                    <a class="nav-link dropdown-toggle" href="#" role="button"
                                        data-bs-toggle="dropdown">
                                        Comerciales
                                    </a>
                                    <ul class="dropdown-menu">
                                        <li>
                                            <a class="dropdown-item" href="{{ route('contratos.index') }}">
                                                <i class="fa-solid fa-file-contract me-2"></i> Contratos
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="{{ route('compras.index') }}">
                                                <i class="fa-solid fa-cart-shopping me-2"></i> Compras
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="{{ route('creditos-calificaciones.index') }}">
                                                <i class="fa-solid fa-chart-line me-2"></i> Calificación Créditos
                                            </a>
                                        </li>
                                    </ul>
                                </li>
                            @endcan



                            {{-- ✅ ABM (Admin) con accordion y sin autocierre al click adentro --}}
                            @role('admin')
                                <li class="nav-item dropdown" id="abmDropdown" data-bs-auto-close="false">
                                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                        ABM
                                    </a>

                                    <div class="dropdown-menu p-2" style="min-width: 340px;">
                                        <div class="accordion accordion-flush" id="abmAccordion">

                                            {{-- AGRÍCOLA --}}
                                            <div class="accordion-item">
                                                <h2 class="accordion-header" id="abmAgricolaHead">
                                                    <button class="accordion-button collapsed py-2" type="button"
                                                        data-bs-toggle="collapse" data-bs-target="#abmAgricola"
                                                        aria-expanded="false" aria-controls="abmAgricola">
                                                        <i class="fa-solid fa-seedling me-2"></i> Agrícola
                                                    </button>
                                                </h2>
                                                <div id="abmAgricola" class="accordion-collapse collapse"
                                                    aria-labelledby="abmAgricolaHead" data-bs-parent="#abmAccordion">
                                                    <div class="accordion-body py-2 px-0">
                                                        <a class="dropdown-item"
                                                            href="{{ route('establecimientos.index') }}">
                                                            <i class="fa-solid fa-building me-2"></i> Establecimiento
                                                        </a>
                                                        <a class="dropdown-item" href="{{ route('cultivos.index') }}">
                                                            <i class="fa-solid fa-seedling me-2"></i> Cultivo
                                                        </a>
                                                        <a class="dropdown-item" href="{{ route('campanias.index') }}">
                                                            <i class="fa-solid fa-calendar-days me-2"></i> Campañas
                                                        </a>
                                                        <a class="dropdown-item" href="{{ route('lotes.index') }}">
                                                            <i class="fa-solid fa-draw-polygon me-2"></i> Lotes
                                                        </a>
                                                        <a class="dropdown-item" href="{{ route('estados-cultivo.index') }}">
                                                            <i class="fa-solid fa-seedling me-2"></i> Estados de Cultivo
                                                        </a>
                                                        <a class="dropdown-item" href="{{ route('rindes.index') }}">
                                                            <i class="fa-solid fa-chart-column me-2"></i> Rindes
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- GANADERÍA --}}
                                            <div class="accordion-item">
                                                <h2 class="accordion-header" id="abmGanaderiaHead">
                                                    <button class="accordion-button collapsed py-2" type="button"
                                                        data-bs-toggle="collapse" data-bs-target="#abmGanaderia"
                                                        aria-expanded="false" aria-controls="abmGanaderia">
                                                        <i class="fa-solid fa-cow me-2"></i> Ganadería
                                                    </button>
                                                </h2>
                                                <div id="abmGanaderia" class="accordion-collapse collapse"
                                                    aria-labelledby="abmGanaderiaHead" data-bs-parent="#abmAccordion">
                                                    <div class="accordion-body py-2 px-0">
                                                        <a class="dropdown-item" href="{{ route('ganaderia.categorias.index') }}">
                                                            <i class="fa-solid fa-tags me-2"></i> Categorías de hacienda
                                                        </a>
                                                        <a class="dropdown-item" href="{{ route('ganaderia.depositos.index') }}">
                                                            <i class="fa-solid fa-warehouse me-2"></i> Depósitos
                                                        </a>
                                                        <a class="dropdown-item" href="{{ route('ganaderia.causas-mortandad.index') }}">
                                                            <i class="fa-solid fa-skull me-2"></i> Causas de mortandad
                                                        </a>
                                                        <a class="dropdown-item" href="{{ route('ganaderia.productos-sanitarios.index') }}">
                                                            <i class="fa-solid fa-syringe me-2"></i> Productos sanitarios
                                                        </a>
                                                        <a class="dropdown-item" href="{{ route('ganaderia.alimentos.index') }}">
                                                            <i class="fa-solid fa-wheat-awn me-2"></i> Alimentos
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- COMERCIALES --}}
                                            <div class="accordion-item">
                                                <h2 class="accordion-header" id="abmComercialHead">
                                                    <button class="accordion-button collapsed py-2" type="button"
                                                        data-bs-toggle="collapse" data-bs-target="#abmComercial"
                                                        aria-expanded="false" aria-controls="abmComercial">
                                                        <i class="fa-solid fa-handshake me-2"></i> Comerciales
                                                    </button>
                                                </h2>
                                                <div id="abmComercial" class="accordion-collapse collapse"
                                                    aria-labelledby="abmComercialHead" data-bs-parent="#abmAccordion">
                                                    <div class="accordion-body py-2 px-0">
                                                        <a class="dropdown-item" href="{{ route('monedas.index') }}">
                                                            <i class="fa-solid fa-coins me-2"></i> Moneda
                                                        </a>
                                                        <a class="dropdown-item" href="{{ route('organizaciones.index') }}">
                                                            <i class="fa-solid fa-sitemap me-2"></i> Organizaciones
                                                        </a>
                                                        <a class="dropdown-item" href="{{ route('tipo-productos.index') }}">
                                                            <i class="fa-solid fa-tags me-2"></i> Tipos
                                                        </a>
                                                        <a class="dropdown-item" href="{{ route('unidades.index') }}">
                                                            <i class="fa-solid fa-ruler-combined me-2"></i> Unidades
                                                        </a>
                                                        <a class="dropdown-item" href="{{ route('productos.index') }}">
                                                            <i class="fa-solid fa-boxes-stacked me-2"></i> Producto
                                                        </a>
                                                        <a class="dropdown-item" href="{{ route('condicion-pagos.index') }}">
                                                            <i class="fa-solid fa-file-invoice-dollar me-2"></i> Cond. Pago
                                                        </a>

                                                        <a class="dropdown-item" href="{{ route('financieras.index') }}">
                                                            <i class="fa-solid fa-building-columns me-2"></i> Financieras
                                                        </a>

                                                                    <a class="dropdown-item" href="{{ route('invoices.import') }}">
                <i class="fa-solid fa-file-invoice me-2"></i>Importar Facturas IA
            </a>


                                                    </div>
                                                </div>
                                            </div>

                                            {{-- ADMIN --}}
                                            <div class="accordion-item">
                                                <h2 class="accordion-header" id="abmAdminHead">
                                                    <button class="accordion-button collapsed py-2" type="button"
                                                        data-bs-toggle="collapse" data-bs-target="#abmAdmin"
                                                        aria-expanded="false" aria-controls="abmAdmin">
                                                        <i class="fa-solid fa-user-shield me-2"></i> Admin
                                                    </button>
                                                </h2>
                                                <div id="abmAdmin" class="accordion-collapse collapse"
                                                    aria-labelledby="abmAdminHead" data-bs-parent="#abmAccordion">
                                                    <div class="accordion-body py-2 px-0">
                                                        <a class="dropdown-item" href="{{ route('users.index') }}">
                                                            <i class="fa-solid fa-users me-2"></i> Usuarios
                                                        </a>





                                                    </div>
                                                </div>





                                            </div>

                                        </div>
                                    </div>
                                </li>
                            @endrole

                        @endauth
                    </ul>



                    {{-- Right --}}
                    <ul class="navbar-nav ms-auto">
                        @guest
                            @if (Route::has('login') && !request()->is('login'))
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('login') }}">{{ __('Login') }}</a>
                                </li>
                            @endif

                            <li class="nav-item">
                                <a class="nav-link" href="mailto:lcingolani@taguay.com.ar">Solicitar Registro</a>
                            </li>
                        @else
                            <li class="nav-item dropdown">
                                <a id="navbarDropdown" class="nav-link dropdown-toggle" href="#" role="button"
                                    data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    {{ Auth::user()->name }}
                                </a>

                                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                    <li>
                                        <a class="dropdown-item" href="{{ route('logout') }}"
                                            onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                            <i class="bi bi-box-arrow-right me-2"></i>{{ __('Cerrar sesion') }}
                                        </a>

                                        <form id="logout-form" action="{{ route('logout') }}" method="POST"
                                            class="d-none">
                                            @csrf
                                        </form>
                                    </li>
                                </ul>
                            </li>
                        @endguest
                    </ul>

                </div>
            </div>
        </nav>

        <main class="py-4">
            <div class="container-fluid px-2 px-md-3">
                @yield('content')
            </div>
        </main>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    {{-- ✅ Evita cierres raros si haces click dentro del accordion --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const ddEl = document.getElementById('abmDropdown');
            if (!ddEl) return;

            // Evita que clicks dentro del menú cierren el dropdown
            const menu = ddEl.querySelector('.dropdown-menu');
            if (menu) {
                menu.addEventListener('click', (e) => {
                    e.stopPropagation();
                });
            }

            // En algunos casos Bootstrap intenta cerrar igual; lo bloqueamos si el click fue dentro del menú
            ddEl.addEventListener('hide.bs.dropdown', (event) => {
                const ae = document.activeElement;
                if (menu && menu.contains(ae)) {
                    event.preventDefault();
                }
            });
        });
    </script>


    @stack('scripts')
</body>

</html>
