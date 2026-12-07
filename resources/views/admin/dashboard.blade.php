@extends('admin.layouts.app')

@section('title', __('bico.admin.dashboard.title'))
@section('header_title', __('bico.admin.dashboard.title'))
@section('header_subtitle', __('bico.admin.dashboard.subtitle'))

@section('header_actions')
    <a href="{{ route('admin.pedidos.index') }}" class="px-3.5 py-2 rounded-xl bg-[#24140d] hover:bg-[#3a2116] text-amber-300 text-xs sm:text-sm font-bold transition">
        {{ __('bico.admin.dashboard.view_orders') }}
    </a>
    <a href="{{ route('admin.mesas.imprimir') }}" target="_blank" class="hidden sm:inline-flex px-3.5 py-2 rounded-xl bg-[#d66b14] hover:bg-[#b8560b] text-white text-xs sm:text-sm font-bold transition">
        {{ __('bico.admin.dashboard.print_qrs') }}
    </a>
@endsection

@section('content')
    <!-- KPIs principales -->
    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-amber-900/10 shadow-xs">
            <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider text-stone-500">
                <span>{{ __('bico.admin.dashboard.sales_today') }}</span>
                <span class="w-9 h-9 rounded-xl bg-amber-100 text-orange-700 flex items-center justify-center text-lg">💰</span>
            </div>
            <div class="font-display text-3xl font-extrabold text-[#2b1810] mt-2">
                S/ {{ number_format($resumen['ventas_hoy'], 2) }}
            </div>
            <p class="text-xs text-stone-500 mt-1">
                {{ __('bico.admin.dashboard.historical_total') }} <strong class="text-stone-700">S/ {{ number_format($resumen['ventas_totales'], 2) }}</strong>
            </p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-amber-900/10 shadow-xs">
            <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider text-stone-500">
                <span>{{ __('bico.admin.dashboard.orders_today') }}</span>
                <span class="w-9 h-9 rounded-xl bg-orange-100 text-orange-700 flex items-center justify-center text-lg">🧾</span>
            </div>
            <div class="font-display text-3xl font-extrabold text-[#2b1810] mt-2">
                {{ $resumen['pedidos_hoy'] }}
            </div>
            <p class="text-xs text-stone-500 mt-1">
                {{ __('bico.admin.dashboard.total_registered') }} <strong class="text-stone-700">{{ $resumen['pedidos_totales'] }}</strong>
            </p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-amber-900/10 shadow-xs">
            <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider text-stone-500">
                <span>{{ __('bico.admin.dashboard.avg_ticket') }}</span>
                <span class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-lg">📈</span>
            </div>
            <div class="font-display text-3xl font-extrabold text-[#2b1810] mt-2">
                S/ {{ number_format($resumen['ticket_promedio'], 2) }}
            </div>
            <p class="text-xs text-stone-500 mt-1">
                {{ __('bico.admin.dashboard.avg_ticket_note') }}
            </p>
        </div>

        <div class="bg-gradient-to-br from-[#24140d] to-[#4a2617] text-white rounded-2xl p-5 shadow-sm">
            <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider text-amber-200/80">
                <span>{{ __('bico.admin.dashboard.active_orders') }}</span>
                <span class="w-9 h-9 rounded-xl bg-white/10 text-amber-300 flex items-center justify-center text-lg">🔥</span>
            </div>
            <div class="font-display text-3xl font-extrabold text-amber-300 mt-2">
                {{ $resumen['pedidos_activos'] }}
            </div>
            <p class="text-xs text-amber-100/80 mt-1">
                {{ __('bico.admin.dashboard.active_orders_note') }}
            </p>
        </div>
    </section>

    <!-- Estado del catálogo e infraestructura -->
    <section class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <a href="{{ route('admin.productos.index') }}" class="bg-white hover:border-orange-300 transition rounded-2xl p-4 border border-amber-900/10 flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold text-stone-500">{{ __('bico.admin.dashboard.available_products') }}</div>
                <div class="text-xl font-extrabold text-[#2b1810] mt-0.5">
                    {{ $resumen['productos_disponibles'] }} <span class="text-sm font-medium text-stone-400">/ {{ $resumen['productos_totales'] }}</span>
                </div>
            </div>
            <span class="text-2xl">🍗</span>
        </a>

        <a href="{{ route('admin.categorias.index') }}" class="bg-white hover:border-orange-300 transition rounded-2xl p-4 border border-amber-900/10 flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold text-stone-500">{{ __('bico.admin.dashboard.active_categories') }}</div>
                <div class="text-xl font-extrabold text-[#2b1810] mt-0.5">
                    {{ $resumen['categorias_activas'] }} <span class="text-sm font-medium text-stone-400">/ {{ $resumen['categorias_totales'] }}</span>
                </div>
            </div>
            <span class="text-2xl">🏷️</span>
        </a>

        <a href="{{ route('admin.mesas.index') }}" class="bg-white hover:border-orange-300 transition rounded-2xl p-4 border border-amber-900/10 flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold text-stone-500">{{ __('bico.admin.dashboard.active_qr_tables') }}</div>
                <div class="text-xl font-extrabold text-[#2b1810] mt-0.5">
                    {{ $resumen['mesas_activas'] }} <span class="text-sm font-medium text-stone-400">/ {{ $resumen['mesas_totales'] }}</span>
                </div>
            </div>
            <span class="text-2xl">🪑</span>
        </a>

        <a href="{{ route('admin.users.index') }}" class="bg-white hover:border-orange-300 transition rounded-2xl p-4 border border-amber-900/10 flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold text-stone-500">{{ __('bico.admin.dashboard.active_staff') }}</div>
                <div class="text-xl font-extrabold text-[#2b1810] mt-0.5">
                    {{ $resumen['usuarios_activos'] }}
                </div>
            </div>
            <span class="text-2xl">👥</span>
        </a>
    </section>

    <!-- Ventas últimos 7 días + Distribución por estado -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 bg-white rounded-2xl p-5 sm:p-6 border border-amber-900/10 shadow-xs">
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h2 class="font-display text-lg font-bold text-[#2b1810]">{{ __('bico.admin.dashboard.sales_7_days') }}</h2>
                    <p class="text-xs text-stone-500">{{ __('bico.admin.dashboard.excludes_cancelled') }}</p>
                </div>
                <span class="text-xs font-bold px-3 py-1 rounded-full bg-amber-50 text-orange-800 border border-amber-200">
                    {{ __('bico.admin.dashboard.current_week') }}
                </span>
            </div>

            @php
                $maxVenta = max(array_column($ventasUltimos7Dias, 'total') ?: [0]);
                $maxVenta = $maxVenta > 0 ? $maxVenta : 1;
            @endphp

            <div class="grid grid-cols-7 gap-2 sm:gap-3 items-end h-52 pt-4">
                @foreach($ventasUltimos7Dias as $dia)
                    @php
                        $alturaPct = $dia['total'] > 0 ? max(10, round(($dia['total'] / $maxVenta) * 100)) : 4;
                    @endphp
                    <div class="flex flex-col items-center h-full justify-end group">
                        <div class="text-[10px] sm:text-xs font-bold text-[#d66b14] mb-1 opacity-90 text-center">
                            @if($dia['total'] > 0)
                                S/ {{ number_format($dia['total'], 0) }}
                            @else
                                —
                            @endif
                        </div>
                        <div class="w-full max-w-11 bg-stone-100 rounded-t-xl flex items-end h-32 overflow-hidden">
                            <div
                                class="w-full rounded-t-xl transition-all duration-300 {{ $dia['total'] > 0 ? 'bg-gradient-to-t from-[#d66b14] to-amber-400 group-hover:from-[#b85408]' : 'bg-stone-200' }}"
                                style="height: {{ $alturaPct }}%"
                                title="{{ $dia['fecha'] }}: {{ $dia['pedidos'] }} {{ __('bico.admin.dashboard.orders_short') }} · S/ {{ number_format($dia['total'], 2) }}"
                            ></div>
                        </div>
                        <div class="mt-2 text-xs font-bold text-stone-700">{{ $dia['fecha'] }}</div>
                        <div class="text-[10px] text-stone-400">{{ $dia['pedidos'] }} {{ __('bico.admin.dashboard.orders_short') }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="lg:col-span-5 bg-white rounded-2xl p-5 sm:p-6 border border-amber-900/10 shadow-xs flex flex-col justify-between">
            <div>
                <h2 class="font-display text-lg font-bold text-[#2b1810]">{{ __('bico.admin.dashboard.orders_by_status') }}</h2>
                <p class="text-xs text-stone-500 mb-4">{{ __('bico.admin.dashboard.flow_overview') }}</p>

                @php
                    $estadosUi = [
                        'pendiente' => ['label' => __('bico.statuses.pendiente'), 'color' => 'bg-amber-500', 'pill' => 'bg-amber-100 text-amber-800'],
                        'preparando' => ['label' => __('bico.statuses.preparando'), 'color' => 'bg-orange-500', 'pill' => 'bg-orange-100 text-orange-800'],
                        'listo' => ['label' => __('bico.statuses.listo'), 'color' => 'bg-emerald-500', 'pill' => 'bg-emerald-100 text-emerald-800'],
                        'entregado' => ['label' => __('bico.statuses.entregado'), 'color' => 'bg-stone-600', 'pill' => 'bg-stone-200 text-stone-800'],
                        'cancelado' => ['label' => __('bico.statuses.cancelado'), 'color' => 'bg-red-500', 'pill' => 'bg-red-100 text-red-800'],
                    ];
                    $totalPedidosAll = max(1, array_sum($porEstado));
                @endphp

                <div class="space-y-3">
                    @foreach($estadosUi as $clave => $meta)
                        @php
                            $cant = $porEstado[$clave] ?? 0;
                            $pct = round(($cant / $totalPedidosAll) * 100);
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs font-semibold mb-1">
                                <span class="text-stone-700">{{ $meta['label'] }}</span>
                                <span class="px-2 py-0.5 rounded-full font-bold {{ $meta['pill'] }}">{{ $cant }}</span>
                            </div>
                            <div class="h-2 rounded-full bg-stone-100 overflow-hidden">
                                <div class="h-full rounded-full {{ $meta['color'] }}" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="pt-4 mt-4 border-t border-stone-100 flex items-center justify-between text-xs">
                <span class="text-stone-500">{{ __('bico.admin.dashboard.need_live_status') }}</span>
                <a href="{{ route('cocina.index') }}" class="font-bold text-[#d66b14] hover:underline">{{ __('bico.admin.dashboard.open_kitchen') }}</a>
            </div>
        </div>
    </section>

    <!-- Top productos y últimos pedidos -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5 bg-white rounded-2xl p-5 sm:p-6 border border-amber-900/10 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-display text-lg font-bold text-[#2b1810]">{{ __('bico.admin.dashboard.top_products') }}</h2>
                <a href="{{ route('admin.productos.index') }}" class="text-xs font-bold text-[#d66b14] hover:underline">{{ __('bico.admin.dashboard.view_menu') }}</a>
            </div>

            @if($topProductos->isEmpty())
                <p class="text-sm text-stone-400 py-6 text-center">{{ __('bico.admin.dashboard.no_sales') }}</p>
            @else
                <ul class="divide-y divide-stone-100">
                    @foreach($topProductos as $index => $item)
                        <li class="py-3 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-7 h-7 rounded-lg bg-amber-100 text-orange-800 text-xs font-extrabold flex items-center justify-center shrink-0">
                                    #{{ $index + 1 }}
                                </span>
                                <div class="min-w-0">
                                    <div class="text-sm font-bold text-[#2b1810] truncate">{{ $item->nombre_producto }}</div>
                                    <div class="text-xs text-stone-500">{{ __('bico.admin.dashboard.units_sold', ['qty' => (int) $item->unidades_vendidas]) }}</div>
                                </div>
                            </div>
                            <span class="text-sm font-extrabold text-[#d66b14] shrink-0">
                                S/ {{ number_format((float) $item->ingresos, 2) }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="lg:col-span-7 bg-white rounded-2xl p-5 sm:p-6 border border-amber-900/10 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-display text-lg font-bold text-[#2b1810]">{{ __('bico.admin.dashboard.latest_orders') }}</h2>
                <a href="{{ route('admin.pedidos.index') }}" class="text-xs font-bold text-[#d66b14] hover:underline">{{ __('bico.admin.dashboard.full_history') }}</a>
            </div>

            @if($ultimosPedidos->isEmpty())
                <p class="text-sm text-stone-400 py-6 text-center">{{ __('bico.admin.dashboard.no_orders') }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-stone-200 text-xs uppercase text-stone-500">
                                <th class="py-2 pr-3">{{ __('bico.admin.dashboard.col_turn') }}</th>
                                <th class="py-2 pr-3">{{ __('bico.admin.dashboard.col_table_client') }}</th>
                                <th class="py-2 pr-3">{{ __('bico.admin.dashboard.col_status') }}</th>
                                <th class="py-2 pr-3 text-right">{{ __('bico.admin.dashboard.col_total') }}</th>
                                <th class="py-2 text-right">{{ __('bico.admin.dashboard.col_action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach($ultimosPedidos as $pedido)
                                @php
                                    $badgeMap = [
                                        'pendiente' => 'bg-amber-100 text-amber-800',
                                        'preparando' => 'bg-orange-100 text-orange-800',
                                        'listo' => 'bg-emerald-100 text-emerald-800',
                                        'entregado' => 'bg-stone-200 text-stone-700',
                                        'cancelado' => 'bg-red-100 text-red-700',
                                    ];
                                @endphp
                                <tr class="hover:bg-amber-50/40">
                                    <td class="py-2.5 pr-3 font-extrabold text-[#2b1810]">
                                        #{{ str_pad((string) $pedido->numero_turno, 3, '0', STR_PAD_LEFT) }}
                                    </td>
                                    <td class="py-2.5 pr-3">
                                        <div class="font-semibold text-stone-800">
                                            {{ $pedido->mesa ? __('bico.common.table_n', ['num' => $pedido->mesa->numero]) : __('bico.common.no_table') }}
                                        </div>
                                        <div class="text-xs text-stone-500">
                                            {{ $pedido->nombre_cliente ?: __('bico.admin.dashboard.anon_client') }} · {{ $pedido->created_at?->format('d/m H:i') }}
                                        </div>
                                    </td>
                                    <td class="py-2.5 pr-3">
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase {{ $badgeMap[$pedido->estado] ?? 'bg-stone-100 text-stone-700' }}">
                                            {{ __('bico.statuses.' . $pedido->estado) }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 pr-3 text-right font-bold text-[#d66b14]">
                                        S/ {{ number_format((float) $pedido->total, 2) }}
                                    </td>
                                    <td class="py-2.5 text-right">
                                        <a href="{{ route('admin.pedidos.show', $pedido) }}" class="text-xs font-bold text-[#24140d] hover:text-[#d66b14]">
                                            {{ __('bico.admin.dashboard.detail') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>
@endsection
