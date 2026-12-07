@extends('admin.layouts.app')

@section('title', __('bico.admin.orders.title'))
@section('header_title', __('bico.admin.orders.title'))
@section('header_subtitle', __('bico.admin.orders.subtitle'))

@section('content')
    <!-- Barra de filtros -->
    <form method="GET" action="{{ route('admin.pedidos.index') }}" class="bg-white rounded-2xl p-4 sm:p-5 border border-amber-900/10 shadow-xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
        <div class="lg:col-span-3">
            <label for="f-buscar" class="block text-xs font-bold uppercase text-stone-500 mb-1">{{ __('bico.admin.orders.search_label') }}</label>
            <input
                id="f-buscar"
                type="search"
                name="buscar"
                value="{{ request('buscar') }}"
                placeholder="{{ __('bico.admin.orders.search_placeholder') }}"
                class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm"
            >
        </div>

        <div class="lg:col-span-2">
            <label for="f-estado" class="block text-xs font-bold uppercase text-stone-500 mb-1">{{ __('bico.admin.orders.status_label') }}</label>
            <select id="f-estado" name="estado" class="w-full px-3 py-2.5 rounded-xl border border-stone-300 text-sm bg-white">
                <option value="todos">{{ __('bico.common.all') }}</option>
                @foreach(['pendiente', 'preparando', 'listo', 'entregado', 'cancelado'] as $est)
                    <option value="{{ $est }}" @selected(request('estado') === $est)>{{ __('bico.statuses.' . $est) }}</option>
                @endforeach
            </select>
        </div>

        <div class="lg:col-span-2">
            <label for="f-mesa" class="block text-xs font-bold uppercase text-stone-500 mb-1">{{ __('bico.admin.orders.table_label') }}</label>
            <select id="f-mesa" name="mesa_id" class="w-full px-3 py-2.5 rounded-xl border border-stone-300 text-sm bg-white">
                <option value="">{{ __('bico.common.all') }}</option>
                @foreach($mesas as $mesa)
                    <option value="{{ $mesa->id }}" @selected((string) request('mesa_id') === (string) $mesa->id)>
                        {{ __('bico.common.table_n', ['num' => $mesa->numero]) }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="lg:col-span-2">
            <label for="f-desde" class="block text-xs font-bold uppercase text-stone-500 mb-1">{{ __('bico.admin.orders.from_label') }}</label>
            <input id="f-desde" type="date" name="fecha_desde" value="{{ request('fecha_desde') }}" class="w-full px-3 py-2.5 rounded-xl border border-stone-300 text-sm">
        </div>

        <div class="lg:col-span-2">
            <label for="f-hasta" class="block text-xs font-bold uppercase text-stone-500 mb-1">{{ __('bico.admin.orders.to_label') }}</label>
            <input id="f-hasta" type="date" name="fecha_hasta" value="{{ request('fecha_hasta') }}" class="w-full px-3 py-2.5 rounded-xl border border-stone-300 text-sm">
        </div>

        <div class="lg:col-span-1 flex gap-1.5">
            <button type="submit" class="w-full py-2.5 px-3 rounded-xl bg-[#24140d] hover:bg-[#3a2217] text-amber-300 text-sm font-bold cursor-pointer">
                {{ __('bico.admin.orders.go') }}
            </button>
        </div>
    </form>

    <!-- Resumen de resultados -->
    <div class="flex flex-wrap items-center justify-between gap-3 bg-[#24140d] text-white rounded-2xl px-5 py-3.5">
        <div class="text-sm">
            {!! __('bico.admin.orders.showing_count', ['count' => $pedidos->total()]) !!}
            @if(request()->hasAny(['buscar', 'estado', 'mesa_id', 'fecha_desde', 'fecha_hasta']))
                <a href="{{ route('admin.pedidos.index') }}" class="ml-3 text-xs underline text-amber-200 hover:text-white">{{ __('bico.admin.orders.clear_filters') }}</a>
            @endif
        </div>
        <div class="text-sm font-semibold">
            {{ __('bico.admin.orders.filtered_total') }}
            <strong class="text-lg text-amber-300 ml-1">S/ {{ number_format((float) $totalFiltrado, 2) }}</strong>
        </div>
    </div>

    <!-- Tabla de pedidos -->
    <div class="bg-white rounded-2xl border border-amber-900/10 shadow-xs overflow-hidden">
        @if($pedidos->isEmpty())
            <div class="p-10 text-center text-stone-500 text-sm">
                {{ __('bico.admin.orders.empty') }}
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-stone-50/80 border-b border-stone-200 text-xs uppercase text-stone-500">
                        <tr>
                            <th class="px-5 py-3">{{ __('bico.admin.orders.col_turn') }}</th>
                            <th class="px-5 py-3">{{ __('bico.admin.orders.col_table_client') }}</th>
                            <th class="px-5 py-3">{{ __('bico.admin.orders.col_products') }}</th>
                            <th class="px-5 py-3">{{ __('bico.admin.orders.col_datetime') }}</th>
                            <th class="px-5 py-3">{{ __('bico.admin.orders.col_status') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('bico.admin.orders.col_total') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('bico.admin.orders.col_actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach($pedidos as $pedido)
                            @php
                                $badgeMap = [
                                    'pendiente' => 'bg-amber-100 text-amber-800 border-amber-200',
                                    'preparando' => 'bg-orange-100 text-orange-800 border-orange-200',
                                    'listo' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                    'entregado' => 'bg-stone-200 text-stone-700 border-stone-300',
                                    'cancelado' => 'bg-red-100 text-red-700 border-red-200',
                                ];
                            @endphp
                            <tr class="hover:bg-amber-50/30 align-top">
                                <td class="px-5 py-3.5 font-display text-lg font-extrabold text-[#2b1810]">
                                    #{{ str_pad((string) $pedido->numero_turno, 3, '0', STR_PAD_LEFT) }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="font-bold text-stone-800">
                                        {{ $pedido->mesa ? __('bico.common.table_n', ['num' => $pedido->mesa->numero]) : __('bico.common.no_table') }}
                                    </div>
                                    <div class="text-xs text-stone-500">
                                        {{ $pedido->nombre_cliente ?: __('bico.admin.orders.anon_client') }}
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-stone-700 max-w-xs">
                                    @foreach($pedido->detalles->take(3) as $det)
                                        <div>{{ $det->cantidad }}x {{ $det->nombre_producto }}</div>
                                    @endforeach
                                    @if($pedido->detalles->count() > 3)
                                        <div class="text-stone-400 font-semibold">{{ __('bico.admin.orders.more_items', ['count' => $pedido->detalles->count() - 3]) }}</div>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-xs text-stone-600 whitespace-nowrap">
                                    <div>{{ $pedido->created_at?->format('d/m/Y') }}</div>
                                    <div class="font-semibold">{{ $pedido->created_at?->format('H:i:s') }}</div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-block px-2.5 py-1 rounded-full border text-xs font-bold uppercase {{ $badgeMap[$pedido->estado] ?? 'bg-stone-100 text-stone-700' }}">
                                        {{ __('bico.statuses.' . $pedido->estado) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right font-extrabold text-[#d66b14] whitespace-nowrap">
                                    S/ {{ number_format((float) $pedido->total, 2) }}
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <form method="POST" action="{{ route('admin.pedidos.estado', $pedido) }}" class="inline-flex items-center gap-1">
                                            @csrf
                                            @method('PATCH')
                                            <select name="estado" onchange="this.form.submit()" class="px-2 py-1 rounded-lg border border-stone-300 text-xs bg-white font-semibold cursor-pointer">
                                                @foreach(['pendiente', 'preparando', 'listo', 'entregado', 'cancelado'] as $est)
                                                    <option value="{{ $est }}" @selected($pedido->estado === $est)>{{ __('bico.statuses.' . $est) }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                        <a href="{{ route('admin.pedidos.show', $pedido) }}" class="px-3 py-1.5 rounded-lg bg-[#24140d] hover:bg-[#3a2217] text-amber-300 text-xs font-bold">
                                            {{ __('bico.admin.orders.view') }}
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($pedidos->hasPages())
                <div class="px-5 py-4 border-t border-stone-100">
                    {{ $pedidos->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
