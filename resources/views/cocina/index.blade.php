<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('bico.kitchen.title') }}</title>
    <x-favicons />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,700;9..144,800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background-color: #f6f1ea;
            color: #24140d;
        }
        .font-display {
            font-family: 'Fraunces', Georgia, serif;
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(10px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .animate-card {
            animation: slideIn 0.25s ease-out both;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col">

    <!-- Cabecera Cocina -->
    <header class="sticky top-0 z-30 bg-[#3a203b] text-white border-b border-amber-400/25 shadow-lg">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 py-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <img
                    src="{{ asset('images/branding/logo-bico.png') }}"
                    alt="{{ __('bico.common.brand') }}"
                    class="h-10 sm:h-11 w-auto object-contain rounded-lg border border-amber-300/25 shadow-xs shrink-0"
                >
                <div>
                    <h1 class="font-display text-lg sm:text-xl font-bold text-amber-300 leading-none">
                        {{ __('bico.kitchen.header_title') }}
                    </h1>
                    <p class="text-xs text-amber-100/75 mt-0.5">
                        {{ __('bico.kitchen.header_subtitle') }}
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                <x-language-selector variant="dark" />

                <!-- Indicador WebSocket -->
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/10 border border-white/15 text-xs font-semibold">
                    <span id="ws-dot" class="w-2.5 h-2.5 rounded-full bg-amber-400"></span>
                    <span id="ws-texto">{{ __('bico.kitchen.ws_connecting') }}</span>
                </div>

                <!-- Botón alerta sonora de cocina -->
                <button
                    type="button"
                    id="btn-sonido-cocina"
                    onclick="toggleSonidoCocina()"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-amber-500/20 border border-amber-400/40 text-amber-200 hover:bg-amber-500/30 text-xs font-bold transition cursor-pointer"
                >
                    <span id="icono-sonido">🔇</span>
                    <span id="texto-sonido">{{ __('bico.kitchen.enable_bell') }}</span>
                </button>

                @auth
                    <span class="hidden md:inline text-xs text-amber-100/80 px-2">
                        👤 {{ auth()->user()->name }}
                    </span>

                    @if(auth()->user()->esAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="px-3 py-1.5 rounded-xl bg-amber-400 text-[#24140d] hover:bg-amber-300 text-xs font-extrabold transition">
                            {{ __('bico.kitchen.admin_panel') }}
                        </a>
                    @endif

                    <a href="{{ route('llamador.index') }}" target="_blank" class="hidden sm:inline-flex px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-semibold transition">
                        📺 {{ __('bico.kitchen.caller') }}
                    </a>

                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-red-600/90 hover:bg-red-700 text-white text-xs font-bold transition cursor-pointer">
                            {{ __('bico.common.logout') }}
                        </button>
                    </form>
                @endauth
            </div>
        </div>
    </header>

    <!-- Barra de indicadores y filtros -->
    <section class="max-w-[1440px] w-full mx-auto px-4 sm:px-6 pt-5 space-y-4">
        @if(session('mensaje'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3 text-sm font-semibold">
                {{ session('mensaje') }}
            </div>
        @endif

        <div id="cocina-toast" class="hidden rounded-2xl px-4 py-3 text-sm font-bold border shadow-md"></div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <button
                type="button"
                data-filtro="todos"
                onclick="seleccionarFiltro('todos')"
                class="filtro-kpi text-left p-4 rounded-2xl bg-[#24140d] text-white shadow-sm border-2 border-amber-400 transition cursor-pointer"
            >
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-amber-200">{{ __('bico.kitchen.kpi_total') }}</span>
                    <span class="text-lg">📋</span>
                </div>
                <div id="kpi-total" class="font-display text-3xl font-extrabold text-amber-300 mt-1">0</div>
            </button>

            <button
                type="button"
                data-filtro="pendiente"
                onclick="seleccionarFiltro('pendiente')"
                class="filtro-kpi text-left p-4 rounded-2xl bg-white text-[#24140d] shadow-sm border-2 border-transparent hover:border-amber-300 transition cursor-pointer"
            >
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-amber-700">{{ __('bico.kitchen.kpi_pending') }}</span>
                    <span class="text-lg">⏳</span>
                </div>
                <div id="kpi-pendiente" class="font-display text-3xl font-extrabold text-amber-600 mt-1">0</div>
            </button>

            <button
                type="button"
                data-filtro="preparando"
                onclick="seleccionarFiltro('preparando')"
                class="filtro-kpi text-left p-4 rounded-2xl bg-white text-[#24140d] shadow-sm border-2 border-transparent hover:border-orange-300 transition cursor-pointer"
            >
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-orange-700">{{ __('bico.kitchen.kpi_preparing') }}</span>
                    <span class="text-lg">🔥</span>
                </div>
                <div id="kpi-preparando" class="font-display text-3xl font-extrabold text-orange-600 mt-1">0</div>
            </button>

            <button
                type="button"
                data-filtro="listo"
                onclick="seleccionarFiltro('listo')"
                class="filtro-kpi text-left p-4 rounded-2xl bg-white text-[#24140d] shadow-sm border-2 border-transparent hover:border-emerald-300 transition cursor-pointer"
            >
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-700">{{ __('bico.kitchen.kpi_ready') }}</span>
                    <span class="text-lg">🔔</span>
                </div>
                <div id="kpi-listo" class="font-display text-3xl font-extrabold text-emerald-600 mt-1">0</div>
            </button>
        </div>
    </section>

    <!-- Tablero principal -->
    <main class="max-w-[1440px] w-full mx-auto px-4 sm:px-6 py-5 flex-1">
        <!-- Vista de 3 columnas KDS cuando filtro === 'todos' en escritorio, o lista filtrada -->
        <div id="tablero-kds" class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start"></div>
        <div id="tablero-filtrado" class="hidden grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5 items-start"></div>
    </main>

    @php
        $i18nCocina = [
            'enable_bell' => __('bico.kitchen.enable_bell'),
            'bell_active' => __('bico.kitchen.bell_active'),
            'just_arrived' => __('bico.kitchen.just_arrived'),
            'min_ago_one' => __('bico.kitchen.min_ago_one'),
            'min_ago_many' => __('bico.kitchen.min_ago_many'),
            'status_pendiente' => mb_strtoupper(__('bico.statuses.pendiente')),
            'status_preparando' => mb_strtoupper(__('bico.statuses.preparando')),
            'status_listo' => mb_strtoupper(__('bico.statuses.listo')),
            'btn_start_preparing' => __('bico.kitchen.btn_start_preparing'),
            'btn_mark_ready' => __('bico.kitchen.btn_mark_ready'),
            'btn_mark_delivered' => __('bico.kitchen.btn_mark_delivered'),
            'turn_prefix' => __('bico.common.turn_n', ['num' => '__TURN__']),
            'table_prefix' => __('bico.common.table_n', ['num' => '__NUM__']),
            'no_table' => __('bico.common.no_table'),
            'order_total' => __('bico.kitchen.order_total'),
            'updating' => __('bico.kitchen.updating'),
            'short_pending' => __('bico.kitchen.short_pending'),
            'short_preparing' => __('bico.kitchen.short_preparing'),
            'short_ready' => __('bico.kitchen.short_ready'),
            'short_delivered' => __('bico.kitchen.short_delivered'),
            'col_pending' => __('bico.kitchen.col_pending'),
            'col_preparing' => __('bico.kitchen.col_preparing'),
            'col_ready' => __('bico.kitchen.col_ready'),
            'empty_column' => __('bico.kitchen.empty_column'),
            'empty_filtered' => __('bico.kitchen.empty_filtered'),
            'error_update' => __('bico.kitchen.error_update'),
            'toast_marked_ready' => __('bico.kitchen.toast_marked_ready'),
            'toast_marked_delivered' => __('bico.kitchen.toast_marked_delivered'),
            'error_network' => __('bico.kitchen.error_network'),
            'ws_fallback' => __('bico.kitchen.ws_fallback'),
            'ws_connected' => __('bico.kitchen.ws_connected'),
            'ws_reconnecting' => __('bico.kitchen.ws_reconnecting'),
            'toast_new_order' => __('bico.kitchen.toast_new_order'),
        ];
    @endphp
    <script>
        const RUTA_SYNC_PEDIDOS = @json(route('cocina.pedidos'));
        const RUTA_ESTADO_BASE = @json(url('/pedidos'));
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const I18N_COCINA = @json($i18nCocina);

        let pedidos = @json($pedidos);
        let filtroActual = 'todos';
        let enActualizacion = new Set();
        let sonidoActivo = false;
        let audioCtx = null;

        function toggleSonidoCocina() {
            try {
                if (!audioCtx) {
                    audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                }
                if (audioCtx.state === 'suspended') {
                    audioCtx.resume();
                }

                sonidoActivo = !sonidoActivo;
                document.getElementById('icono-sonido').textContent = sonidoActivo ? '🔔' : '🔇';
                document.getElementById('texto-sonido').textContent = sonidoActivo ? I18N_COCINA.bell_active : I18N_COCINA.enable_bell;

                if (sonidoActivo) {
                    sonarTimbreCocina();
                }
            } catch (e) {
                sonidoActivo = false;
            }
        }

        function sonarTimbreCocina() {
            if (!sonidoActivo || !audioCtx) return;
            const osc = audioCtx.createOscillator();
            const gain = audioCtx.createGain();
            osc.connect(gain);
            gain.connect(audioCtx.destination);
            osc.frequency.value = 740;
            gain.gain.value = 0.14;
            osc.start();
            gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.45);
            osc.stop(audioCtx.currentTime + 0.45);
        }

        function mostrarToast(texto, tipo = 'info') {
            const el = document.getElementById('cocina-toast');
            const estilos = {
                nuevo: 'bg-amber-50 border-amber-300 text-amber-950',
                ok: 'bg-emerald-50 border-emerald-300 text-emerald-950',
                error: 'bg-red-50 border-red-300 text-red-950',
                info: 'bg-stone-100 border-stone-300 text-stone-900',
            };
            el.className = 'rounded-2xl px-4 py-3 text-sm font-bold border shadow-sm ' + (estilos[tipo] || estilos.info);
            el.textContent = texto;
            el.classList.remove('hidden');
            clearTimeout(window.__cocinaToastTimer);
            window.__cocinaToastTimer = setTimeout(() => el.classList.add('hidden'), 5000);
        }

        function formatearHoraLocal(pedido) {
            if (pedido.created_at) {
                const fecha = new Date(pedido.created_at);
                if (!Number.isNaN(fecha.getTime())) {
                    return fecha.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                }
            }
            return pedido.created_at_human || '--:--';
        }

        function tiempoTranscurrido(pedido) {
            if (!pedido.created_at) return '';
            const ms = Date.now() - new Date(pedido.created_at).getTime();
            if (Number.isNaN(ms) || ms < 0) return '';
            const mins = Math.floor(ms / 60000);
            if (mins < 1) return I18N_COCINA.just_arrived;
            if (mins === 1) return I18N_COCINA.min_ago_one;
            return I18N_COCINA.min_ago_many.replace(':min', mins);
        }

        function seleccionarFiltro(nuevoFiltro) {
            filtroActual = nuevoFiltro;
            document.querySelectorAll('.filtro-kpi').forEach(btn => {
                const activo = btn.dataset.filtro === filtroActual;
                if (activo) {
                    btn.classList.add('ring-2', 'ring-orange-500');
                } else {
                    btn.classList.remove('ring-2', 'ring-orange-500');
                }
            });
            renderizarTablero();
        }

        function actualizarKpis() {
            const cPendiente = pedidos.filter(p => p.estado === 'pendiente').length;
            const cPreparando = pedidos.filter(p => p.estado === 'preparando').length;
            const cListo = pedidos.filter(p => p.estado === 'listo').length;

            document.getElementById('kpi-total').textContent = String(pedidos.length);
            document.getElementById('kpi-pendiente').textContent = String(cPendiente);
            document.getElementById('kpi-preparando').textContent = String(cPreparando);
            document.getElementById('kpi-listo').textContent = String(cListo);
        }

        function estilosEstado(estado) {
            const mapa = {
                pendiente: {
                    label: I18N_COCINA.status_pendiente,
                    borde: 'border-l-4 border-l-amber-500',
                    badge: 'bg-amber-100 text-amber-800 border-amber-300',
                    siguiente: 'preparando',
                    textoSiguiente: I18N_COCINA.btn_start_preparing,
                    btnSiguiente: 'bg-orange-600 hover:bg-orange-700 text-white',
                },
                preparando: {
                    label: I18N_COCINA.status_preparando,
                    borde: 'border-l-4 border-l-orange-500',
                    badge: 'bg-orange-100 text-orange-800 border-orange-300',
                    siguiente: 'listo',
                    textoSiguiente: I18N_COCINA.btn_mark_ready,
                    btnSiguiente: 'bg-emerald-600 hover:bg-emerald-700 text-white',
                },
                listo: {
                    label: I18N_COCINA.status_listo,
                    borde: 'border-l-4 border-l-emerald-500',
                    badge: 'bg-emerald-100 text-emerald-800 border-emerald-300',
                    siguiente: 'entregado',
                    textoSiguiente: I18N_COCINA.btn_mark_delivered,
                    btnSiguiente: 'bg-[#24140d] hover:bg-[#3a2217] text-amber-300',
                },
            };
            return mapa[estado] || mapa.pendiente;
        }

        function crearTarjetaPedido(pedido) {
            const info = estilosEstado(pedido.estado);
            const turno = String(pedido.numero_turno).padStart(3, '0');
            const ocupado = enActualizacion.has(Number(pedido.id));

            const card = document.createElement('article');
            card.className = `animate-card bg-white rounded-2xl p-4 sm:p-5 shadow-sm border border-stone-200 ${info.borde} flex flex-col gap-3.5`;
            card.dataset.pedidoId = String(pedido.id);

            // Cabecera tarjeta
            const header = document.createElement('div');
            header.className = 'flex items-start justify-between gap-2';

            const tituloWrap = document.createElement('div');
            tituloWrap.innerHTML = `
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="font-display text-2xl font-extrabold text-[#24140d]">${escapeHtml(I18N_COCINA.turn_prefix.replace('__TURN__', turno))}</span>
                    <span class="px-2.5 py-0.5 rounded-full bg-stone-100 border border-stone-200 text-xs font-bold text-stone-700">
                        ${pedido.mesa_numero ? escapeHtml(I18N_COCINA.table_prefix.replace('__NUM__', pedido.mesa_numero)) : escapeHtml(I18N_COCINA.no_table)}
                    </span>
                </div>
                <div class="text-xs text-stone-500 mt-0.5 flex items-center gap-2 flex-wrap">
                    <span>🕒 ${formatearHoraLocal(pedido)}</span>
                    <span class="font-semibold text-orange-700">· ${tiempoTranscurrido(pedido)}</span>
                    ${pedido.nombre_cliente ? `<span class="text-stone-700 font-semibold">· 👤 ${escapeHtml(pedido.nombre_cliente)}</span>` : ''}
                </div>
            `;

            const badge = document.createElement('span');
            badge.className = `px-2.5 py-1 rounded-full text-[11px] font-extrabold border shrink-0 ${info.badge}`;
            badge.textContent = info.label;

            header.append(tituloWrap, badge);

            // Lista de productos
            const ul = document.createElement('ul');
            ul.className = 'divide-y divide-stone-100 bg-stone-50/80 rounded-xl px-3.5 py-2 border border-stone-200/70';

            (pedido.detalles || []).forEach(det => {
                const li = document.createElement('li');
                li.className = 'py-1.5 flex items-center justify-between gap-2 text-sm';

                const izq = document.createElement('div');
                izq.className = 'flex items-center gap-2 font-semibold text-[#24140d]';

                const cantBadge = document.createElement('span');
                cantBadge.className = 'inline-flex items-center justify-center min-w-6 h-6 px-1.5 rounded-md bg-amber-100 text-orange-800 text-xs font-extrabold';
                cantBadge.textContent = det.cantidad + 'x';

                const nombre = document.createElement('span');
                nombre.textContent = det.nombre_producto;

                izq.append(cantBadge, nombre);

                const sub = document.createElement('span');
                sub.className = 'text-xs font-semibold text-stone-500';
                sub.textContent = 'S/ ' + Number(det.subtotal).toFixed(2);

                li.append(izq, sub);
                ul.appendChild(li);
            });

            // Total
            const totalRow = document.createElement('div');
            totalRow.className = 'flex items-center justify-between text-sm font-extrabold pt-0.5';
            totalRow.innerHTML = `<span class="text-stone-600">${escapeHtml(I18N_COCINA.order_total)}</span><span class="text-lg text-[#d66b14]">S/ ${Number(pedido.total).toFixed(2)}</span>`;

            // Acción principal
            const btnPrincipal = document.createElement('button');
            btnPrincipal.type = 'button';
            btnPrincipal.disabled = ocupado;
            btnPrincipal.className = `w-full py-3 px-4 rounded-xl font-extrabold text-sm shadow-xs transition cursor-pointer disabled:opacity-50 ${info.btnSiguiente}`;
            btnPrincipal.textContent = ocupado ? I18N_COCINA.updating : info.textoSiguiente;
            btnPrincipal.onclick = () => cambiarEstadoPedido(pedido.id, info.siguiente);

            // Botonera explícita de los 4 estados (Pendiente, Preparando, Listo, Entregado)
            const estadosWrap = document.createElement('div');
            estadosWrap.className = 'grid grid-cols-4 gap-1.5 pt-1';

            const opciones = [
                { key: 'pendiente', label: I18N_COCINA.short_pending },
                { key: 'preparando', label: I18N_COCINA.short_preparing },
                { key: 'listo', label: I18N_COCINA.short_ready },
                { key: 'entregado', label: I18N_COCINA.short_delivered },
            ];

            opciones.forEach(op => {
                const esActual = pedido.estado === op.key;
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.disabled = ocupado || esActual;
                btn.className = esActual
                    ? 'py-1.5 px-1 rounded-lg text-[11px] font-extrabold bg-[#24140d] text-amber-300 cursor-default'
                    : 'py-1.5 px-1 rounded-lg text-[11px] font-semibold bg-stone-100 hover:bg-stone-200 text-stone-700 transition cursor-pointer disabled:opacity-50';
                btn.textContent = op.label;
                btn.onclick = () => cambiarEstadoPedido(pedido.id, op.key);
                estadosWrap.appendChild(btn);
            });

            card.append(header, ul, totalRow, btnPrincipal, estadosWrap);
            return card;
        }

        function escapeHtml(str) {
            return String(str).replace(/[&<>"']/g, m => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[m]));
        }

        function renderizarTablero() {
            actualizarKpis();

            const kds = document.getElementById('tablero-kds');
            const filtrado = document.getElementById('tablero-filtrado');

            if (filtroActual === 'todos') {
                kds.classList.remove('hidden');
                filtrado.classList.add('hidden');
                filtrado.classList.remove('grid');
                kds.innerHTML = '';

                const columnas = [
                    { estado: 'pendiente', titulo: I18N_COCINA.col_pending, cabecera: 'bg-amber-100 text-amber-950 border-amber-300' },
                    { estado: 'preparando', titulo: I18N_COCINA.col_preparing, cabecera: 'bg-orange-100 text-orange-950 border-orange-300' },
                    { estado: 'listo', titulo: I18N_COCINA.col_ready, cabecera: 'bg-emerald-100 text-emerald-950 border-emerald-300' },
                ];

                columnas.forEach(col => {
                    const items = pedidos.filter(p => p.estado === col.estado);

                    const colEl = document.createElement('section');
                    colEl.className = 'space-y-3';

                    const colHeader = document.createElement('div');
                    colHeader.className = `px-4 py-2.5 rounded-xl border font-extrabold text-sm flex items-center justify-between ${col.cabecera}`;
                    colHeader.innerHTML = `<span>${col.titulo}</span><span class="px-2 py-0.5 rounded-full bg-white/80 text-xs">${items.length}</span>`;

                    colEl.appendChild(colHeader);

                    if (items.length === 0) {
                        const empty = document.createElement('div');
                        empty.className = 'rounded-2xl border border-dashed border-stone-300 bg-white/50 p-6 text-center text-xs text-stone-400 font-medium';
                        empty.textContent = I18N_COCINA.empty_column;
                        colEl.appendChild(empty);
                    } else {
                        items.forEach(p => colEl.appendChild(crearTarjetaPedido(p)));
                    }

                    kds.appendChild(colEl);
                });
                return;
            }

            kds.classList.add('hidden');
            filtrado.classList.remove('hidden');
            filtrado.classList.add('grid');
            filtrado.innerHTML = '';

            const lista = pedidos.filter(p => p.estado === filtroActual);
            if (lista.length === 0) {
                filtrado.innerHTML = `
                    <div class="md:col-span-2 xl:col-span-3 rounded-2xl border border-dashed border-stone-300 bg-white p-10 text-center text-stone-500">
                        ${escapeHtml(I18N_COCINA.empty_filtered)}
                    </div>
                `;
                return;
            }

            lista.forEach(p => filtrado.appendChild(crearTarjetaPedido(p)));
        }

        async function cambiarEstadoPedido(pedidoId, nuevoEstado) {
            const idNum = Number(pedidoId);
            if (enActualizacion.has(idNum)) return;

            const pedidoActual = pedidos.find(p => Number(p.id) === idNum);
            if (pedidoActual && pedidoActual.estado === nuevoEstado) return;

            enActualizacion.add(idNum);
            renderizarTablero();

            try {
                const res = await fetch(`${RUTA_ESTADO_BASE}/${idNum}/estado`, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ estado: nuevoEstado }),
                });

                const data = await res.json();
                if (!res.ok) {
                    mostrarToast(data.message || I18N_COCINA.error_update, 'error');
                    return;
                }

                aplicarActualizacionLocal(idNum, nuevoEstado);

                if (nuevoEstado === 'listo' && !data.duplicado) {
                    const turnoStr = String(data.pedido?.numero_turno || pedidoActual?.numero_turno || '').padStart(3, '0');
                    mostrarToast(I18N_COCINA.toast_marked_ready.replace(':turn', turnoStr), 'ok');
                } else if (nuevoEstado === 'entregado') {
                    mostrarToast(I18N_COCINA.toast_marked_delivered, 'info');
                }
            } catch (e) {
                mostrarToast(I18N_COCINA.error_network, 'error');
            } finally {
                enActualizacion.delete(idNum);
                renderizarTablero();
            }
        }

        function aplicarActualizacionLocal(pedidoId, nuevoEstado) {
            const idx = pedidos.findIndex(p => Number(p.id) === Number(pedidoId));
            if (nuevoEstado === 'entregado' || nuevoEstado === 'cancelado') {
                if (idx !== -1) {
                    pedidos.splice(idx, 1);
                }
                return;
            }

            if (idx !== -1) {
                pedidos[idx].estado = nuevoEstado;
            }
        }

        async function sincronizarPedidos() {
            try {
                const res = await fetch(RUTA_SYNC_PEDIDOS, {
                    headers: { 'Accept': 'application/json' },
                });
                if (!res.ok) return;
                const data = await res.json();
                if (Array.isArray(data.pedidos)) {
                    pedidos = data.pedidos;
                    renderizarTablero();
                }
            } catch (e) {
                // Reintento silencioso en siguiente evento o ciclo
            }
        }

        function conectarReverbCocina() {
            const dot = document.getElementById('ws-dot');
            const texto = document.getElementById('ws-texto');

            if (!window.Echo) {
                dot.className = 'w-2.5 h-2.5 rounded-full bg-red-400';
                texto.textContent = I18N_COCINA.ws_fallback;
                setInterval(sincronizarPedidos, 10000);
                return;
            }

            let conectadoAntes = false;
            const pusher = window.Echo.connector?.pusher;
            if (pusher?.connection) {
                pusher.connection.bind('connected', () => {
                    dot.className = 'w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse';
                    texto.textContent = I18N_COCINA.ws_connected;
                    if (conectadoAntes) {
                        sincronizarPedidos();
                    }
                    conectadoAntes = true;
                });
                pusher.connection.bind('unavailable', () => {
                    dot.className = 'w-2.5 h-2.5 rounded-full bg-amber-400';
                    texto.textContent = I18N_COCINA.ws_reconnecting;
                });
            }

            window.Echo.channel('pedidos')
                .listen('.pedido.creado', (nuevo) => {
                    const existe = pedidos.some(p => Number(p.id) === Number(nuevo.id));
                    if (existe) return;

                    pedidos.push(nuevo);
                    renderizarTablero();

                    const turno = String(nuevo.numero_turno).padStart(3, '0');
                    const mesaTxt = nuevo.mesa_numero
                        ? I18N_COCINA.table_prefix.replace('__NUM__', nuevo.mesa_numero)
                        : I18N_COCINA.no_table;
                    mostrarToast(
                        I18N_COCINA.toast_new_order.replace(':turn', turno).replace(':table', mesaTxt),
                        'nuevo'
                    );
                    sonarTimbreCocina();
                })
                .listen('.pedido.actualizado', (evento) => {
                    const idx = pedidos.findIndex(p => Number(p.id) === Number(evento.pedido_id));

                    if (evento.estado === 'entregado' || evento.estado === 'cancelado') {
                        if (idx !== -1) {
                            pedidos.splice(idx, 1);
                            renderizarTablero();
                        }
                        return;
                    }

                    if (idx === -1) {
                        sincronizarPedidos();
                        return;
                    }

                    if (pedidos[idx].estado !== evento.estado) {
                        pedidos[idx].estado = evento.estado;
                        renderizarTablero();
                    }
                });
        }

        document.addEventListener('DOMContentLoaded', () => {
            renderizarTablero();
            conectarReverbCocina();
            setInterval(renderizarTablero, 30000);
        });
    </script>
</body>
</html>
