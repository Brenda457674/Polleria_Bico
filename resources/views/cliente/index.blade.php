<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('bico.client.page_title') }}</title>
    <x-favicons />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,700;9..144,800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background-color: #faf6f0;
            color: #2b1810;
        }
        .font-display {
            font-family: 'Fraunces', Georgia, serif;
        }
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-up {
            animation: fadeUp 0.28s ease-out both;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col pb-24 lg:pb-0">

    <!-- Barra superior -->

<!-- Barra superior responsive -->
<header class="sticky top-0 z-30 bg-[#3a203b]/95 backdrop-blur-md text-white border-b border-amber-400/25 shadow-lg">
    <div class="max-w-7xl mx-auto px-3 sm:px-6 py-2 flex items-center justify-between gap-2">

        <!-- Logo: no repetir el nombre porque ya está en la imagen -->
        <a href="{{ $mesaBloqueada ? route('cliente.mesa', $mesaBloqueada->codigo_qr) : route('cliente.index') }}"
           class="flex items-center shrink-0 min-w-0">
            <img
                src="{{ asset('images/branding/logo-bico.png') }}"
                alt="{{ __('bico.common.brand') }}"
                class="h-9 sm:h-12 w-auto max-w-[145px] sm:max-w-[190px] object-contain"
            >
        </a>

        <!-- Navegación -->
        <div class="flex items-center justify-end gap-1.5 sm:gap-3 min-w-0">

            <x-language-selector variant="dark" />

            @if($mesaBloqueada)
                <div class="inline-flex items-center gap-1.5 px-2 sm:px-3 py-2 rounded-full bg-emerald-500/20 border border-emerald-400/40 text-emerald-200 text-xs font-semibold whitespace-nowrap">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    {{ __('bico.common.table_n', ['num' => $mesaBloqueada->numero]) }}
                    <span class="hidden sm:inline">· QR</span>
                </div>
            @else
                <a href="#checkout-panel"
                   onclick="abrirCarritoMovil()"
                   class="inline-flex items-center gap-1.5 px-2 sm:px-3 py-2 rounded-full bg-amber-500/15 border border-amber-400/30 text-amber-200 text-xs font-semibold whitespace-nowrap">
                    🪑
                    <span class="hidden sm:inline">{{ __('bico.client.choose_table') }}</span>
                </a>
            @endif

            <a href="#mis-pedidos"
               class="relative inline-flex items-center gap-1.5 px-2 sm:px-3 py-2 rounded-full bg-white/10 hover:bg-white/20 text-white text-xs font-semibold whitespace-nowrap">
                <span>📋</span>
                <span class="hidden sm:inline">{{ __('bico.client.my_orders_nav') }}</span>
                <span id="badge-mis-pedidos"
                      class="inline-flex items-center justify-center min-w-5 h-5 px-1.5 rounded-full bg-amber-400 text-[#24140d] text-xs font-extrabold">
                    {{ count($misPedidos) }}
                </span>
            </a>
        </div>
    </div>
</header>

    <!-- Banner principal identidad oficial Pollería Bico -->
    <section class="relative overflow-hidden bg-gradient-to-br from-[#241226] via-[#3a203b] to-[#632c1b] text-white border-b border-amber-400/20">
        <div class="absolute inset-0 opacity-25 bg-[radial-gradient(circle_at_top_right,#ffb33f,transparent_58%)]"></div>
        <div class="absolute inset-0 opacity-15 bg-[radial-gradient(circle_at_bottom_left,#d66b14,transparent_50%)]"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-5 sm:py-10 relative grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-7 items-center">
            <div class="lg:col-span-7 space-y-3 sm:space-y-4 min-w-0">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-400/15 border border-amber-300/30 text-amber-200 text-xs font-semibold">
                    🔥 {{ __('bico.client.hero_badge') }}
                </div>

                <h1 class="font-display text-2xl sm:text-4xl lg:text-[2.65rem] font-bold text-white leading-tight">
                    {{ __('bico.client.hero_title') }}
                </h1>

                <p class="text-sm sm:text-base text-amber-100/90 max-w-2xl leading-relaxed">
                    @if($mesaBloqueada)
                        {!! __('bico.client.hero_desc_qr', ['num' => $mesaBloqueada->numero, 'code' => e($mesaBloqueada->codigo_qr)]) !!}
                    @else
                        {{ __('bico.client.hero_desc_free') }}
                    @endif
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs pt-1">
                    <div class="bg-white/10 backdrop-blur-sm border border-white/15 rounded-xl px-3.5 py-2.5 flex items-center gap-2.5">
                        <span class="text-lg">1️⃣</span>
                        <div>
                            <div class="font-bold text-amber-300">{{ __('bico.client.step1_title') }}</div>
                            <div class="text-amber-100/75">{{ __('bico.client.step1_desc') }}</div>
                        </div>
                    </div>
                    <div class="bg-white/10 backdrop-blur-sm border border-white/15 rounded-xl px-3.5 py-2.5 flex items-center gap-2.5">
                        <span class="text-lg">2️⃣</span>
                        <div>
                            <div class="font-bold text-amber-300">{{ __('bico.client.step2_title') }}</div>
                            <div class="text-amber-100/75">{{ __('bico.client.step2_desc') }}</div>
                        </div>
                    </div>
                    <div class="bg-white/10 backdrop-blur-sm border border-white/15 rounded-xl px-3.5 py-2.5 flex items-center gap-2.5">
                        <span class="text-lg">🔔</span>
                        <div>
                            <div class="font-bold text-amber-300">{{ __('bico.client.step3_title') }}</div>
                            <div class="text-amber-100/75">{{ __('bico.client.step3_desc') }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Vitrina visual de marca y plato estrella -->
            <div class="lg:col-span-5 flex items-center justify-center lg:justify-end">
                <div class="relative w-full max-w-md rounded-2xl sm:rounded-3xl bg-[#29152b]/85 border border-amber-300/25 p-2.5 sm:p-4 shadow-2xl backdrop-blur-sm">
                    <div class="relative rounded-2xl overflow-hidden aspect-[16/10] bg-[#3a203b]">
                        <img
                            src="{{ asset('images/productos/pollo-entero.jpg') }}"
                            alt="{{ __('bico.common.brand') }}"
                            class="w-full h-full object-cover"
                        >
                        <div class="absolute inset-0 bg-gradient-to-t from-[#241226]/90 via-transparent to-transparent"></div>
                        <div class="absolute bottom-3 left-3 right-3 flex items-end justify-between gap-3">
                            <img
                                src="{{ asset('images/branding/logo-bico.png') }}"
                                alt="{{ __('bico.common.brand') }}"
                                class="h-14 sm:h-16 w-auto object-contain rounded-xl border border-amber-200/35 shadow-lg"
                            >
                            <span class="px-3 py-1.5 rounded-xl bg-amber-400 text-[#24140d] font-extrabold text-xs shadow-md">
                                {{ __('bico.client.tagline') }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Notificaciones servidor / errores -->
    <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 mt-5 space-y-3">
        @if(session('turno'))
            <div id="alerta-turno-servidor" class="animate-fade-up rounded-2xl bg-gradient-to-r from-emerald-600 to-emerald-700 text-white p-5 shadow-lg flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 rounded-2xl bg-white/20 flex items-center justify-center text-3xl shrink-0">🎉</div>
                    <div>
                        <p class="text-emerald-100 text-xs uppercase tracking-wider font-bold">{{ __('bico.client.order_confirmed') }}</p>
                        <h2 class="text-xl sm:text-2xl font-extrabold">
                            {{ __('bico.client.assigned_turn', ['turn' => str_pad((string) session('turno'), 3, '0', STR_PAD_LEFT)]) }}
                        </h2>
                        <p class="text-sm text-emerald-50/90">{{ __('bico.client.order_received_msg') }}</p>
                    </div>
                </div>
                <a href="#mis-pedidos" class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-white text-emerald-800 font-bold text-sm hover:bg-emerald-50 transition shrink-0">
                    {{ __('bico.client.track_order') }}
                </a>
            </div>
        @endif

        @if($errors->any())
            <div class="animate-fade-up rounded-2xl bg-red-50 border border-red-200 text-red-800 px-4 py-3.5 text-sm font-medium flex items-start gap-3">
                <span class="text-lg leading-none">⚠️</span>
                <div>{{ $errors->first() }}</div>
            </div>
        @endif

        <!-- Contenedor para alertas dinámicas (AJAX / Tiempo real) -->
        <div id="toast-dinamico" class="hidden animate-fade-up rounded-2xl p-4 shadow-lg border"></div>
    </div>

    <!-- Contenido principal: Menú + Carrito -->
    <main class="max-w-7xl w-full mx-auto px-4 sm:px-6 py-6 grid grid-cols-1 lg:grid-cols-12 gap-8 flex-1">

        <!-- Columna izquierda: Filtros y Carta -->
        <section class="lg:col-span-8 space-y-6">
            <!-- Barra de búsqueda y categorías -->
            <div class="bg-white rounded-2xl p-4 shadow-sm border border-amber-900/10 space-y-3.5">
                <div class="flex flex-col sm:flex-row gap-3 sm:items-center justify-between">
                    <div>
                        <h2 class="font-display text-xl sm:text-2xl font-bold text-[#2b1810]">{{ __('bico.client.our_menu') }}</h2>
                        <p class="text-xs sm:text-sm text-stone-500">
                            <span id="contador-productos">{{ $productos->count() }}</span> {{ __('bico.client.options_available') }}
                        </p>
                    </div>

                    <div class="relative w-full sm:w-64">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-stone-400 text-sm">🔍</span>
                        <input
                            id="buscador-menu"
                            type="search"
                            placeholder="{{ __('bico.client.search_placeholder') }}"
                            oninput="filtrarMenu()"
                            class="w-full pl-9 pr-3.5 py-2.5 rounded-xl border border-stone-200 bg-stone-50 text-sm focus:outline-none focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition"
                        >
                    </div>
                </div>

                <!-- Pills de categorías -->
                <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1" id="filtros-categoria">
                    <button
                        type="button"
                        data-categoria="todas"
                        onclick="seleccionarCategoria('todas', this)"
                        class="cat-pill shrink-0 px-4 py-2 rounded-full text-xs sm:text-sm font-bold bg-[#382016] text-amber-300 shadow-sm transition cursor-pointer"
                    >
                        🍽️ {{ __('bico.client.all_categories') }}
                    </button>

                    @foreach($categorias as $categoria)
                        <button
                            type="button"
                            data-categoria="{{ $categoria->id }}"
                            onclick="seleccionarCategoria('{{ $categoria->id }}', this)"
                            class="cat-pill shrink-0 px-4 py-2 rounded-full text-xs sm:text-sm font-semibold bg-amber-50 text-[#5a3727] hover:bg-amber-100 border border-amber-200/70 transition cursor-pointer"
                        >
                            {{ \App\Support\LocaleManager::catalogCategoria($categoria->nombre) }}
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Grid de productos -->
            <div id="grid-productos" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
                @foreach($productos as $producto)
                    @php
                        $nombreTraducido = \App\Support\LocaleManager::catalogProducto($producto->nombre);
                        $descTraducida = \App\Support\LocaleManager::catalogDescripcion($producto->nombre, $producto->descripcion);
                        $catTraducida = $producto->categoria ? \App\Support\LocaleManager::catalogCategoria($producto->categoria->nombre) : null;
                    @endphp
                    <article
                        class="producto-card group bg-white rounded-2xl overflow-hidden shadow-sm hover:shadow-xl border border-amber-900/10 transition-all duration-300 flex flex-col"
                        data-id="{{ $producto->id }}"
                        data-categoria="{{ $producto->categoria_id ?? 'sin-categoria' }}"
                        data-nombre="{{ mb_strtolower($producto->nombre . ' ' . $nombreTraducido . ' ' . ($producto->descripcion ?? '') . ' ' . $descTraducida) }}"
                    >
                        <div class="relative aspect-[4/3] overflow-hidden bg-amber-100">
                            <img
                                src="{{ $producto->imagen_url }}"
                                alt="{{ $nombreTraducido }}"
                                loading="lazy"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                            >
                            <div class="absolute inset-0 bg-gradient-to-t from-black/55 via-transparent to-transparent"></div>

                            @if($catTraducida)
                                <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full bg-black/60 backdrop-blur-sm text-amber-200 text-[11px] font-semibold">
                                    {{ $catTraducida }}
                                </span>
                            @endif

                            <span class="absolute bottom-3 right-3 px-3 py-1 rounded-xl bg-white/95 text-[#2b1810] font-extrabold text-sm shadow">
                                S/ {{ number_format((float) $producto->precio, 2) }}
                            </span>
                        </div>

                        <div class="p-4 flex flex-col flex-1 justify-between gap-4">
                            <div>
                                <h3 class="font-bold text-lg text-[#2b1810] leading-snug">
                                    {{ $nombreTraducido }}
                                </h3>
                                <p class="mt-1 text-sm text-stone-500 line-clamp-2">
                                    {{ $descTraducida }}
                                </p>
                            </div>

                            <div class="pt-1" data-card-control="{{ $producto->id }}">
                                <button
                                    type="button"
                                    onclick="agregarProducto({{ $producto->id }})"
                                    class="w-full py-2.5 px-4 rounded-xl bg-[#d66b14] hover:bg-[#b8560b] active:scale-[0.99] text-white font-bold text-sm shadow-sm transition cursor-pointer flex items-center justify-center gap-2"
                                >
                                    <span>{{ __('bico.client.add_to_order') }}</span>
                                </button>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div id="estado-sin-resultados" class="hidden bg-white rounded-2xl p-10 text-center border border-amber-900/10">
                <p class="text-3xl mb-2">🍽️</p>
                <h3 class="font-bold text-lg text-[#2b1810]">{{ __('bico.client.no_results_title') }}</h3>
                <p class="text-sm text-stone-500 mt-1">{{ __('bico.client.no_results_desc') }}</p>
            </div>
        </section>

        <!-- Columna derecha: Carrito (Desktop sticky / Móvil drawer) -->
        <aside id="checkout-backdrop" onclick="cerrarCarritoMovil()" class="hidden fixed inset-0 bg-black/50 backdrop-blur-xs z-40 lg:hidden"></aside>

        <aside id="checkout-panel" class="fixed inset-x-0 bottom-0 z-50 translate-y-full transition-transform duration-300 lg:static lg:translate-y-0 lg:col-span-4 lg:z-auto">
            <div class="bg-white rounded-t-3xl lg:rounded-2xl shadow-2xl lg:shadow-md border border-amber-900/10 lg:sticky lg:top-20 max-h-[92dvh] lg:max-h-[calc(100vh-6.5rem)] flex flex-col overflow-hidden">

                <!-- Cabecera carrito -->
                <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl bg-amber-100 text-orange-700 flex items-center justify-center text-lg">🛒</span>
                        <div>
                            <h2 class="font-bold text-lg text-[#2b1810] leading-tight">{{ __('bico.client.your_order') }}</h2>
                            <p class="text-xs text-stone-500" id="resumen-cantidad-header">{{ __('bico.client.empty_cart_count') }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            id="btn-vaciar-carrito"
                            onclick="vaciarCarrito()"
                            class="hidden text-xs font-semibold text-red-600 hover:text-red-700 px-2 py-1 rounded-lg hover:bg-red-50 transition cursor-pointer"
                        >
                            {{ __('bico.client.empty_btn') }}
                        </button>
                        <button
                            type="button"
                            onclick="cerrarCarritoMovil()"
                            class="lg:hidden w-8 h-8 rounded-full bg-stone-100 text-stone-600 font-bold flex items-center justify-center"
                            aria-label="{{ __('bico.common.close') }}"
                        >
                            ✕
                        </button>
                    </div>
                </div>

                <!-- Lista de ítems -->
                <div id="lista-carrito" class="p-3 sm:p-5 overflow-y-auto flex-1 space-y-3 min-h-[100px] min-w-0">
                    <div class="text-center py-8 text-stone-400">
                        <div class="text-4xl mb-2">🍗</div>
                        <p class="text-sm font-medium text-stone-500">{{ __('bico.client.empty_cart_title') }}</p>
                        <p class="text-xs text-stone-400 mt-1">{{ __('bico.client.empty_cart_desc') }}</p>
                    </div>
                </div>

                <!-- Totales y Formulario de Confirmación -->
                <form
                    id="form-pedido"
                    action="{{ route('pedidos.store') }}"
                    method="POST"
                    onsubmit="return enviarPedido(event)"
                    class="p-5 bg-stone-50/80 border-t border-stone-200/80 rounded-b-2xl space-y-3.5"
                >
                    @csrf
                    <input type="hidden" name="idioma" value="{{ app()->getLocale() }}">
                    <input type="hidden" name="carrito" id="input-carrito">
                    <input type="hidden" name="idempotency_key" id="input-idempotency-key">

                    <!-- Identificación de mesa -->
                    @if($mesaBloqueada)
                        <input type="hidden" name="mesa_id" id="input-mesa-id" value="{{ $mesaBloqueada->id }}">
                        <div class="flex items-center justify-between px-3.5 py-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm">
                            <div class="flex items-center gap-2 font-semibold">
                                <span>🪑</span>
                                <span>{{ __('bico.common.table_n', ['num' => $mesaBloqueada->numero]) }}</span>
                            </div>
                            <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-emerald-200/70 text-emerald-800">
                                QR {{ $mesaBloqueada->codigo_qr }}
                            </span>
                        </div>
                    @else
                        <div>
                            <label for="select-mesa" class="block text-xs font-bold uppercase tracking-wider text-stone-600 mb-1">
                                {{ __('bico.client.table_label') }}
                            </label>
                            <select
                                name="mesa_id"
                                id="select-mesa"
                                required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 bg-white text-sm font-medium focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                            >
                                <option value="">{{ __('bico.client.table_placeholder') }}</option>
                                @foreach($mesas as $mesa)
                                    <option value="{{ $mesa->id }}" @selected(old('mesa_id') == $mesa->id)>
                                        {{ __('bico.common.table_n', ['num' => $mesa->numero]) }} ({{ $mesa->codigo_qr }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <!-- Nombre opcional -->
                    <div>
                        <label for="nombre_cliente" class="block text-xs font-bold uppercase tracking-wider text-stone-600 mb-1">
                            {{ __('bico.client.customer_name_label') }}
                        </label>
                        <input
                            type="text"
                            name="nombre_cliente"
                            id="nombre_cliente"
                            maxlength="80"
                            value="{{ old('nombre_cliente') }}"
                            placeholder="{{ __('bico.client.customer_name_placeholder') }}"
                            class="w-full px-3.5 py-2 rounded-xl border border-stone-300 bg-white text-sm focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                        >
                    </div>

                    <!-- Resumen de total -->
                    <div class="pt-1 flex items-center justify-between border-t border-stone-200">
                        <span class="text-sm font-semibold text-stone-600">{{ __('bico.client.total_to_pay') }}</span>
                        <span id="total-carrito" class="text-2xl font-extrabold text-[#d66b14]">S/ 0.00</span>
                    </div>

                    <button
                        type="submit"
                        id="btn-confirmar-pedido"
                        class="w-full py-3.5 px-5 rounded-xl bg-gradient-to-r from-[#d66b14] to-[#b85408] hover:from-[#bf5c0d] hover:to-[#9c4404] disabled:opacity-50 disabled:cursor-not-allowed text-white font-extrabold text-sm sm:text-base shadow-md transition cursor-pointer flex items-center justify-center gap-2"
                    >
                        <span>{{ __('bico.client.confirm_order') }}</span>
                        <span>→</span>
                    </button>
                </form>
            </div>
        </aside>
    </main>

    <!-- Sección de seguimiento en tiempo real de los pedidos propios del cliente -->
    <section id="mis-pedidos" class="max-w-7xl w-full mx-auto px-4 sm:px-6 pb-12">
        <div class="bg-white rounded-3xl p-5 sm:p-7 shadow-sm border border-amber-900/10">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
                <div>
                    <h2 class="font-display text-xl sm:text-2xl font-bold text-[#2b1810] flex items-center gap-2">
                        <span>📋 {{ __('bico.client.my_orders_title') }}</span>
                    </h2>
                    <p class="text-xs sm:text-sm text-stone-500 mt-0.5">
                        {{ __('bico.client.my_orders_desc') }}
                    </p>
                </div>

                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-stone-100 text-xs font-semibold text-stone-600 self-start sm:self-auto">
                    <span id="indicador-ws-dot" class="w-2.5 h-2.5 rounded-full bg-amber-400"></span>
                    <span id="indicador-ws-texto">{{ __('bico.client.ws_connecting') }}</span>
                </div>
            </div>

            <div id="contenedor-mis-pedidos" class="grid grid-cols-1 lg:grid-cols-2 gap-3 sm:gap-4"></div>
        </div>
    </section>

    <!-- Barra flotante móvil del carrito -->
    <div id="barra-movil-carrito" class="lg:hidden fixed bottom-0 inset-x-0 z-30 p-3 bg-gradient-to-t from-[#faf6f0] via-[#faf6f0] to-transparent pointer-events-none">
        <button
            type="button"
            onclick="abrirCarritoMovil()"
            class="pointer-events-auto w-full py-3.5 px-4 rounded-2xl bg-[#24140d] text-white shadow-xl border border-amber-400/30 flex items-center justify-between gap-3"
        >
            <div class="flex items-center gap-3">
                <span id="movil-badge-cantidad" class="px-2.5 py-1 rounded-xl bg-amber-400 text-[#24140d] font-extrabold text-xs">
                    0
                </span>
                <span class="font-bold text-sm">{{ __('bico.client.view_my_order') }}</span>
            </div>
            <span id="movil-total" class="font-extrabold text-amber-300 text-base">S/ 0.00</span>
        </button>
    </div>

    <!-- Modal de confirmación de turno -->
    <div id="modal-turno" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-xs items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-7 text-center shadow-2xl animate-fade-up">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-3xl mb-4">
                🎉
            </div>
            <p class="text-xs font-bold uppercase tracking-widest text-emerald-700">{{ __('bico.client.modal_received') }}</p>
            <h3 class="font-display text-2xl font-bold text-[#2b1810] mt-1">{{ __('bico.client.modal_turn_title') }}</h3>
            <div id="modal-turno-numero" class="my-4 py-4 rounded-2xl bg-[#24140d] text-amber-300 font-display text-5xl font-extrabold tracking-wider">
                #001
            </div>
            <p id="modal-turno-detalle" class="text-sm text-stone-600 mb-5">
                {{ __('bico.client.modal_turn_desc') }}
            </p>
            <div class="flex gap-3">
                <button
                    type="button"
                    onclick="cerrarModalTurno()"
                    class="flex-1 py-3 rounded-xl bg-[#d66b14] hover:bg-[#b8560b] text-white font-bold text-sm transition cursor-pointer"
                >
                    {{ __('bico.client.track_my_order') }}
                </button>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-[#3a203b] text-amber-100/85 py-6 px-4 text-center text-xs sm:text-sm border-t border-amber-400/20">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <img
                    src="{{ asset('images/branding/logo-bico.png') }}"
                    alt="{{ __('bico.common.brand') }}"
                    class="h-8 w-auto object-contain rounded-md border border-amber-300/20"
                >
                <p>{{ __('bico.client.footer_copy', ['year' => date('Y')]) }}</p>
            </div>
            <div class="flex items-center gap-4">

            </div>
        </div>
    </footer>

    @php
        $productosJson = $productos->map(fn ($p) => [
            'id' => (int) $p->id,
            'nombre' => \App\Support\LocaleManager::catalogProducto($p->nombre),
            'precio' => (float) $p->precio,
            'imagen_url' => $p->imagen_url,
            'categoria' => $p->categoria ? \App\Support\LocaleManager::catalogCategoria($p->categoria->nombre) : '',
        ])->keyBy('id');

        $i18nClient = [
            'add_to_order' => __('bico.client.add_to_order'),
            'in_order' => __('bico.client.in_order'),
            'empty_cart_title' => __('bico.client.empty_cart_title'),
            'empty_cart_desc' => __('bico.client.empty_cart_desc'),
            'each' => __('bico.client.each'),
            'one_selected' => __('bico.client.one_selected'),
            'many_selected' => __('bico.client.many_selected'),
            'add_before_confirm' => __('bico.client.add_before_confirm'),
            'select_table_alert' => __('bico.client.select_table_alert'),
            'sending_order' => __('bico.client.sending_order'),
            'confirm_order' => __('bico.client.confirm_order'),
            'order_error_generic' => __('bico.client.order_error_generic'),
            'order_error_network' => __('bico.client.order_error_network'),
            'table_n' => __('bico.common.table_n', ['num' => '__NUM__']),
            'turn_n' => __('bico.common.turn_n', ['num' => '__TURN__']),
            'modal_turn_detail' => __('bico.client.modal_turn_detail'),
            'status_pendiente' => __('bico.statuses.pendiente'),
            'status_preparando' => __('bico.statuses.preparando'),
            'status_listo' => __('bico.client.status_ready_badge'),
            'status_entregado' => __('bico.statuses.entregado'),
            'status_cancelado' => __('bico.statuses.cancelado'),
            'no_orders_yet' => __('bico.client.no_orders_yet'),
            'registered_at' => __('bico.client.registered_at'),
            'order_cancelled_msg' => __('bico.client.order_cancelled_msg'),
            'step_pending' => __('bico.client.step_pending'),
            'step_kitchen' => __('bico.client.step_kitchen'),
            'step_ready' => __('bico.client.step_ready'),
            'step_delivered' => __('bico.client.step_delivered'),
            'total' => __('bico.client.total'),
            'ws_polling' => __('bico.client.ws_polling'),
            'ws_connected' => __('bico.client.ws_connected'),
            'ws_reconnecting' => __('bico.client.ws_reconnecting'),
            'toast_ready' => __('bico.client.toast_ready'),
        ];
    @endphp

    <script>
        const PRODUCTOS_CATALOGO = @json($productosJson);
        const RUTA_MIS_PEDIDOS = @json(route('cliente.mis_pedidos'));
        const MESA_CONTEXTO = @json($mesaBloqueada ? 'qr_' . $mesaBloqueada->codigo_qr : 'libre');
        const STORAGE_KEY_CARRITO = 'bico_carrito_' + MESA_CONTEXTO;
        const I18N_CLIENT = @json($i18nClient);

        let carrito = [];
        let misPedidos = @json($misPedidos);
        let categoriaActiva = 'todas';
        let enviandoPedido = false;

        function generarUuid() {
            if (window.crypto && typeof window.crypto.randomUUID === 'function') {
                return window.crypto.randomUUID();
            }
            return 'id-' + Date.now() + '-' + Math.random().toString(16).slice(2);
        }

        function renovarIdempotencyKey() {
            const input = document.getElementById('input-idempotency-key');
            if (input) {
                input.value = generarUuid();
            }
        }

        function cargarCarritoGuardado() {
            try {
                const raw = localStorage.getItem(STORAGE_KEY_CARRITO);
                if (!raw) return;
                const parsed = JSON.parse(raw);
                if (!Array.isArray(parsed)) return;

                carrito = parsed
                    .filter(item => PRODUCTOS_CATALOGO[item.id] && Number(item.cantidad) > 0)
                    .map(item => ({
                        id: Number(item.id),
                        cantidad: Math.min(50, Math.max(1, parseInt(item.cantidad, 10))),
                    }));
            } catch (e) {
                carrito = [];
            }
        }

        function guardarCarrito() {
            try {
                localStorage.setItem(STORAGE_KEY_CARRITO, JSON.stringify(carrito));
            } catch (e) {
                // Ignorar si storage está deshabilitado
            }
        }

        function seleccionarCategoria(categoriaId, boton) {
            categoriaActiva = String(categoriaId);

            document.querySelectorAll('.cat-pill').forEach(pill => {
                pill.className = 'cat-pill shrink-0 px-4 py-2 rounded-full text-xs sm:text-sm font-semibold bg-amber-50 text-[#5a3727] hover:bg-amber-100 border border-amber-200/70 transition cursor-pointer';
            });

            if (boton) {
                boton.className = 'cat-pill shrink-0 px-4 py-2 rounded-full text-xs sm:text-sm font-bold bg-[#382016] text-amber-300 shadow-sm transition cursor-pointer';
            }

            filtrarMenu();
        }

        function filtrarMenu() {
            const texto = (document.getElementById('buscador-menu')?.value || '').trim().toLowerCase();
            const cards = document.querySelectorAll('.producto-card');
            let visibles = 0;

            cards.forEach(card => {
                const cat = card.dataset.categoria;
                const nombre = card.dataset.nombre || '';
                const coincideCategoria = categoriaActiva === 'todas' || cat === categoriaActiva;
                const coincideTexto = texto === '' || nombre.includes(texto);

                if (coincideCategoria && coincideTexto) {
                    card.classList.remove('hidden');
                    visibles++;
                } else {
                    card.classList.add('hidden');
                }
            });

            document.getElementById('contador-productos').textContent = String(visibles);
            document.getElementById('estado-sin-resultados').classList.toggle('hidden', visibles > 0);
        }

        function agregarProducto(id) {
            const producto = PRODUCTOS_CATALOGO[id];
            if (!producto) return;

            const existente = carrito.find(item => item.id === id);
            if (existente) {
                if (existente.cantidad < 50) existente.cantidad++;
            } else {
                carrito.push({ id: id, cantidad: 1 });
            }

            guardarCarrito();
            renderizarCarrito();
        }

        function cambiarCantidad(id, delta) {
            const existente = carrito.find(item => item.id === id);
            if (!existente) return;

            existente.cantidad = Math.min(50, existente.cantidad + delta);
            if (existente.cantidad <= 0) {
                carrito = carrito.filter(item => item.id !== id);
            }

            guardarCarrito();
            renderizarCarrito();
        }

        function vaciarCarrito() {
            carrito = [];
            guardarCarrito();
            renderizarCarrito();
        }

        function renderizarControlesTarjetas() {
            document.querySelectorAll('[data-card-control]').forEach(container => {
                const id = Number(container.dataset.cardControl);
                const item = carrito.find(p => p.id === id);

                container.innerHTML = '';

                if (!item) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'w-full py-2.5 px-4 rounded-xl bg-[#d66b14] hover:bg-[#b8560b] active:scale-[0.99] text-white font-bold text-sm shadow-sm transition cursor-pointer flex items-center justify-center gap-2';
                    btn.textContent = I18N_CLIENT.add_to_order;
                    btn.onclick = () => agregarProducto(id);
                    container.appendChild(btn);
                    return;
                }

                const wrap = document.createElement('div');
                wrap.className = 'flex items-center justify-between rounded-xl bg-amber-50 border border-orange-300 p-1';

                const btnMenos = document.createElement('button');
                btnMenos.type = 'button';
                btnMenos.className = 'w-9 h-9 rounded-lg bg-white text-[#2b1810] font-extrabold shadow-xs hover:bg-orange-100 transition cursor-pointer';
                btnMenos.textContent = item.cantidad === 1 ? '🗑' : '−';
                btnMenos.onclick = () => cambiarCantidad(id, -1);

                const qtyText = document.createElement('span');
                qtyText.className = 'text-sm font-extrabold text-[#2b1810] px-2';
                qtyText.textContent = I18N_CLIENT.in_order.replace(':qty', item.cantidad);

                const btnMas = document.createElement('button');
                btnMas.type = 'button';
                btnMas.className = 'w-9 h-9 rounded-lg bg-[#d66b14] text-white font-extrabold shadow-xs hover:bg-[#b8560b] transition cursor-pointer';
                btnMas.textContent = '+';
                btnMas.onclick = () => cambiarCantidad(id, 1);

                wrap.append(btnMenos, qtyText, btnMas);
                container.appendChild(wrap);
            });
        }

        function renderizarCarrito() {
            const lista = document.getElementById('lista-carrito');
            const totalEl = document.getElementById('total-carrito');
            const headerResumen = document.getElementById('resumen-cantidad-header');
            const btnVaciar = document.getElementById('btn-vaciar-carrito');
            const movilBadge = document.getElementById('movil-badge-cantidad');
            const movilTotal = document.getElementById('movil-total');
            const inputCarrito = document.getElementById('input-carrito');
            const btnConfirmar = document.getElementById('btn-confirmar-pedido');

            lista.innerHTML = '';

            let total = 0;
            let unidades = 0;

            if (carrito.length === 0) {
                lista.innerHTML = `
                    <div class="text-center py-8 text-stone-400">
                        <div class="text-4xl mb-2">🍗</div>
                        <p class="text-sm font-medium text-stone-500">${I18N_CLIENT.empty_cart_title}</p>
                        <p class="text-xs text-stone-400 mt-1">${I18N_CLIENT.empty_cart_desc}</p>
                    </div>
                `;
            } else {
                carrito.forEach(item => {
                    const producto = PRODUCTOS_CATALOGO[item.id];
                    if (!producto) return;

                    const subtotal = producto.precio * item.cantidad;
                    total += subtotal;
                    unidades += item.cantidad;

                    const fila = document.createElement('div');
                    fila.className = 'flex items-center gap-3 p-2.5 rounded-xl bg-stone-50 border border-stone-200/70';

                    const img = document.createElement('img');
                    img.src = producto.imagen_url;
                    img.alt = producto.nombre;
                    img.className = 'w-12 h-12 rounded-lg object-cover shrink-0';

                    const info = document.createElement('div');
                    info.className = 'flex-1 min-w-0';

                    const titulo = document.createElement('div');
                    titulo.className = 'text-sm font-bold text-[#2b1810] truncate';
                    titulo.textContent = producto.nombre;

                    const precioUnit = document.createElement('div');
                    precioUnit.className = 'text-xs text-stone-500';
                    precioUnit.textContent = 'S/ ' + producto.precio.toFixed(2) + ' ' + I18N_CLIENT.each;

                    info.append(titulo, precioUnit);

                    const controles = document.createElement('div');
                    controles.className = 'flex items-center gap-1.5 shrink-0';

                    const menos = document.createElement('button');
                    menos.type = 'button';
                    menos.className = 'w-7 h-7 rounded-lg bg-white border border-stone-300 text-xs font-bold hover:bg-stone-100 cursor-pointer';
                    menos.textContent = '−';
                    menos.onclick = () => cambiarCantidad(item.id, -1);

                    const cant = document.createElement('span');
                    cant.className = 'w-5 text-center text-xs font-extrabold';
                    cant.textContent = String(item.cantidad);

                    const mas = document.createElement('button');
                    mas.type = 'button';
                    mas.className = 'w-7 h-7 rounded-lg bg-[#d66b14] text-white text-xs font-bold hover:bg-[#b8560b] cursor-pointer';
                    mas.textContent = '+';
                    mas.onclick = () => cambiarCantidad(item.id, 1);

                    const sub = document.createElement('div');
                    sub.className = 'w-16 text-right text-sm font-extrabold text-[#2b1810] shrink-0';
                    sub.textContent = 'S/ ' + subtotal.toFixed(2);

                    controles.append(menos, cant, mas);
                    fila.append(img, info, controles, sub);
                    lista.appendChild(fila);
                });
            }

            const totalStr = 'S/ ' + total.toFixed(2);
            totalEl.textContent = totalStr;
            headerResumen.textContent = unidades === 1
                ? I18N_CLIENT.one_selected
                : I18N_CLIENT.many_selected.replace(':qty', unidades);
            movilBadge.textContent = String(unidades);
            movilTotal.textContent = totalStr;
            btnVaciar.classList.toggle('hidden', carrito.length === 0);
            btnConfirmar.disabled = carrito.length === 0 || enviandoPedido;

            inputCarrito.value = JSON.stringify(carrito.map(i => ({ id: i.id, cantidad: i.cantidad })));
            renderizarControlesTarjetas();
        }

        function abrirCarritoMovil() {
            const panel = document.getElementById('checkout-panel');
            const backdrop = document.getElementById('checkout-backdrop');
            panel.classList.remove('translate-y-full');
            backdrop.classList.remove('hidden');
        }

        function cerrarCarritoMovil() {
            const panel = document.getElementById('checkout-panel');
            const backdrop = document.getElementById('checkout-backdrop');
            panel.classList.add('translate-y-full');
            backdrop.classList.add('hidden');
        }

        function mostrarToast(mensaje, tipo = 'info') {
            const toast = document.getElementById('toast-dinamico');
            if (!toast) return;

            const estilos = {
                success: 'bg-emerald-50 border-emerald-300 text-emerald-900',
                error: 'bg-red-50 border-red-300 text-red-900',
                info: 'bg-amber-50 border-amber-300 text-amber-900',
            };

            toast.className = 'animate-fade-up rounded-2xl p-4 shadow-md border text-sm font-semibold ' + (estilos[tipo] || estilos.info);
            toast.textContent = mensaje;
            toast.classList.remove('hidden');

            setTimeout(() => {
                toast.classList.add('hidden');
            }, 6000);
        }

        async function enviarPedido(event) {
            event.preventDefault();

            if (enviandoPedido) return false;
            if (carrito.length === 0) {
                mostrarToast(I18N_CLIENT.add_before_confirm, 'error');
                return false;
            }

            const selectMesa = document.getElementById('select-mesa');
            if (selectMesa && !selectMesa.value) {
                mostrarToast(I18N_CLIENT.select_table_alert, 'error');
                selectMesa.focus();
                return false;
            }

            const form = document.getElementById('form-pedido');
            const btn = document.getElementById('btn-confirmar-pedido');

            enviandoPedido = true;
            btn.disabled = true;
            btn.innerHTML = `<span>${I18N_CLIENT.sending_order}</span>`;

            try {
                const formData = new FormData(form);

                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: formData,
                });

                const data = await response.json();

                if (!response.ok) {
                    const primerError = data.errors
                        ? Object.values(data.errors).flat()[0]
                        : (data.message || I18N_CLIENT.order_error_generic);
                    mostrarToast(primerError, 'error');
                    return false;
                }

                // Pedido confirmado con éxito
                carrito = [];
                guardarCarrito();
                renovarIdempotencyKey();
                cerrarCarritoMovil();

                if (data.pedido) {
                    const existe = misPedidos.some(p => p.id === data.pedido.id);
                    if (!existe) {
                        misPedidos.unshift(data.pedido);
                    }
                    renderizarMisPedidos();
                } else {
                    await refrescarMisPedidos();
                }

                abrirModalTurno(data.turno, data.pedido?.mesa_numero);
                renderizarCarrito();
            } catch (error) {
                mostrarToast(I18N_CLIENT.order_error_network, 'error');
            } finally {
                enviandoPedido = false;
                btn.disabled = carrito.length === 0;
                btn.innerHTML = `<span>${I18N_CLIENT.confirm_order}</span><span>→</span>`;
            }

            return false;
        }

        function abrirModalTurno(turno, mesaNumero) {
            const modal = document.getElementById('modal-turno');
            const numEl = document.getElementById('modal-turno-numero');
            const detEl = document.getElementById('modal-turno-detalle');

            numEl.textContent = '#' + String(turno).padStart(3, '0');
            detEl.textContent = (mesaNumero ? I18N_CLIENT.table_n.replace('__NUM__', mesaNumero) + ' · ' : '') +
                I18N_CLIENT.modal_turn_detail;

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function cerrarModalTurno() {
            const modal = document.getElementById('modal-turno');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.getElementById('mis-pedidos')?.scrollIntoView({ behavior: 'smooth' });
        }

        function infoEstado(estado) {
            const mapa = {
                pendiente: { label: I18N_CLIENT.status_pendiente, badge: 'bg-amber-100 text-amber-800 border-amber-200', paso: 1 },
                preparando: { label: I18N_CLIENT.status_preparando, badge: 'bg-orange-100 text-orange-800 border-orange-200', paso: 2 },
                listo: { label: I18N_CLIENT.status_listo, badge: 'bg-emerald-100 text-emerald-800 border-emerald-300', paso: 3 },
                entregado: { label: I18N_CLIENT.status_entregado, badge: 'bg-stone-200 text-stone-700 border-stone-300', paso: 4 },
                cancelado: { label: I18N_CLIENT.status_cancelado, badge: 'bg-red-100 text-red-700 border-red-200', paso: 0 },
            };
            return mapa[estado] || mapa.pendiente;
        }

        function renderizarMisPedidos() {
            const contenedor = document.getElementById('contenedor-mis-pedidos');
            const badge = document.getElementById('badge-mis-pedidos');

            badge.textContent = String(misPedidos.length);
            contenedor.innerHTML = '';

            if (misPedidos.length === 0) {
                contenedor.innerHTML = `
                    <div class="md:col-span-2 text-center py-8 rounded-2xl bg-stone-50 border border-dashed border-stone-300 text-stone-500 text-sm">
                        ${I18N_CLIENT.no_orders_yet}
                    </div>
                `;
                return;
            }

            misPedidos.forEach(pedido => {
                const estado = infoEstado(pedido.estado);
                const turno = String(pedido.numero_turno).padStart(3, '0');

                const card = document.createElement('article');
                card.className = 'rounded-2xl border border-stone-200 bg-stone-50/70 p-3 sm:p-5 space-y-3 min-w-0 overflow-hidden transition-all';


                const top = document.createElement('div');
                top.className = 'flex items-start justify-between gap-3';

                const left = document.createElement('div');
                left.innerHTML = `
                    <div class="flex items-center gap-2">
                        <span class="font-display text-2xl font-extrabold text-[#2b1810]">${I18N_CLIENT.turn_n.replace('__TURN__', turno)}</span>
                        ${pedido.mesa_numero ? `<span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-white border border-stone-200 text-stone-700">${I18N_CLIENT.table_n.replace('__NUM__', pedido.mesa_numero)}</span>` : ''}
                    </div>
                    <p class="text-xs text-stone-500 mt-0.5">${I18N_CLIENT.registered_at.replace(':time', pedido.created_at_human || '--:--')}</p>
                `;

                const badgeEstado = document.createElement('span');
                badgeEstado.className = 'px-3 py-1 rounded-full text-xs font-bold border ' + estado.badge;
                badgeEstado.textContent = estado.label;

                top.append(left, badgeEstado);

                // Barra de progreso de 4 pasos (si no está cancelado)
                const progreso = document.createElement('div');
                if (pedido.estado === 'cancelado') {
                    progreso.className = 'text-xs font-semibold text-red-700 bg-red-50 rounded-xl px-3 py-2 border border-red-200';
                    progreso.textContent = I18N_CLIENT.order_cancelled_msg;
                } else {
                    const pasos = [I18N_CLIENT.step_pending, I18N_CLIENT.step_kitchen, I18N_CLIENT.step_ready, I18N_CLIENT.step_delivered];
                    progreso.className = 'grid grid-cols-2 sm:grid-cols-4 gap-2 pt-1';
                    pasos.forEach((nombrePaso, idx) => {
                        const activo = (idx + 1) <= estado.paso;
                        const pasoEl = document.createElement('div');
                        pasoEl.className = 'text-center';
                        pasoEl.innerHTML = `
                            <div class="h-1.5 rounded-full ${activo ? (estado.paso === 3 && idx === 2 ? 'bg-emerald-500 animate-pulse' : 'bg-[#d66b14]') : 'bg-stone-200'}"></div>
                            <span class="block mt-1 text-[11px] font-semibold ${activo ? 'text-[#2b1810]' : 'text-stone-400'}">${nombrePaso}</span>
                        `;
                        progreso.appendChild(pasoEl);
                    });
                }

                // Detalle de productos
                const listaDetalles = document.createElement('ul');
                listaDetalles.className = 'text-xs sm:text-sm text-stone-700 space-y-1 border-t border-stone-200/80 pt-2.5';
                (pedido.detalles || []).forEach(d => {
                    const li = document.createElement('li');
                    li.className = 'flex justify-between gap-2';

                    const desc = document.createElement('span');
                    desc.textContent = d.cantidad + 'x ' + d.nombre_producto;

                    const sub = document.createElement('span');
                    sub.className = 'font-semibold text-stone-800';
                    sub.textContent = 'S/ ' + Number(d.subtotal).toFixed(2);

                    li.append(desc, sub);
                    listaDetalles.appendChild(li);
                });

                const footer = document.createElement('div');
                footer.className = 'flex items-center justify-between border-t border-stone-200/80 pt-2.5 text-sm font-extrabold text-[#2b1810]';
                footer.innerHTML = `<span>${I18N_CLIENT.total}</span><span class="text-[#d66b14]">S/ ${Number(pedido.total).toFixed(2)}</span>`;

                card.append(top, progreso, listaDetalles, footer);
                contenedor.appendChild(card);
            });
        }

        async function refrescarMisPedidos() {
            try {
                const res = await fetch(RUTA_MIS_PEDIDOS, {
                    headers: { 'Accept': 'application/json' },
                });
                if (!res.ok) return;
                const data = await res.json();
                if (Array.isArray(data.pedidos)) {
                    misPedidos = data.pedidos;
                    renderizarMisPedidos();
                }
            } catch (e) {
                // Silencioso en fallo temporal de red
            }
        }

        function conectarTiempoReal() {
            const dot = document.getElementById('indicador-ws-dot');
            const texto = document.getElementById('indicador-ws-texto');

            if (!window.Echo) {
                dot.className = 'w-2.5 h-2.5 rounded-full bg-stone-400';
                texto.textContent = I18N_CLIENT.ws_polling;
                setInterval(refrescarMisPedidos, 15000);
                return;
            }

            const pusher = window.Echo.connector?.pusher;
            if (pusher?.connection) {
                pusher.connection.bind('connected', () => {
                    dot.className = 'w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse';
                    texto.textContent = I18N_CLIENT.ws_connected;
                });
                pusher.connection.bind('unavailable', () => {
                    dot.className = 'w-2.5 h-2.5 rounded-full bg-amber-400';
                    texto.textContent = I18N_CLIENT.ws_reconnecting;
                });
            }

            window.Echo.channel('pedidos')
                .listen('.pedido.actualizado', (evento) => {
                    const idx = misPedidos.findIndex(p => Number(p.id) === Number(evento.pedido_id));
                    if (idx === -1) return;

                    misPedidos[idx].estado = evento.estado;
                    renderizarMisPedidos();

                    if (evento.estado === 'listo') {
                        const turnoStr = String(evento.numero_turno).padStart(3, '0');
                        mostrarToast(I18N_CLIENT.toast_ready.replace(':turn', turnoStr), 'success');
                    }
                })
                .listen('.pedido.listo', (evento) => {
                    const idx = misPedidos.findIndex(p => Number(p.id) === Number(evento.pedido_id));
                    if (idx === -1) return;

                    if (misPedidos[idx].estado !== 'listo') {
                        misPedidos[idx].estado = 'listo';
                        renderizarMisPedidos();
                    }
                });
        }

        document.addEventListener('DOMContentLoaded', () => {
            renovarIdempotencyKey();
            cargarCarritoGuardado();
            renderizarCarrito();
            renderizarMisPedidos();
            conectarTiempoReal();
        });
    </script>
</body>
</html>
