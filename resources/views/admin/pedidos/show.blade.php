@extends('admin.layouts.app')

@section('title', __('bico.admin.orders.detail_title', ['turn' => str_pad((string) $pedido->numero_turno, 3, '0', STR_PAD_LEFT)]))
@section('header_title', __('bico.admin.orders.heading_turn', ['turn' => str_pad((string) $pedido->numero_turno, 3, '0', STR_PAD_LEFT)]))
@section('header_subtitle', __('bico.admin.orders.registered_on', ['date' => $pedido->created_at?->format('d/m/Y H:i:s') ?? '—']))

@section('header_actions')
    <a href="{{ route('admin.pedidos.index') }}" class="px-4 py-2 rounded-xl bg-stone-200 hover:bg-stone-300 text-stone-800 text-xs sm:text-sm font-bold transition">
        {{ __('bico.admin.orders.back_to_history') }}
    </a>
@endsection

@section('content')
    @php
        $badgeMap = [
            'pendiente' => 'bg-amber-100 text-amber-800 border-amber-300',
            'preparando' => 'bg-orange-100 text-orange-800 border-orange-300',
            'listo' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
            'entregado' => 'bg-stone-200 text-stone-800 border-stone-300',
            'cancelado' => 'bg-red-100 text-red-800 border-red-300',
        ];
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Detalle principal -->
        <div class="lg:col-span-8 space-y-6">
            <div class="bg-white rounded-2xl p-5 sm:p-6 border border-amber-900/10 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-stone-100">
                    <div>
                        <h2 class="font-display text-xl font-bold text-[#2b1810]">{{ __('bico.admin.orders.products_detail') }}</h2>
                        <p class="text-xs text-stone-500">{{ __('bico.admin.orders.captured_prices') }}</p>
                    </div>
                    <span class="px-3.5 py-1.5 rounded-full border text-xs font-extrabold uppercase {{ $badgeMap[$pedido->estado] ?? 'bg-stone-100 text-stone-700' }}">
                        {{ __('bico.statuses.' . $pedido->estado) }}
                    </span>
                </div>

                <div class="overflow-x-auto mt-4">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-stone-200 text-xs uppercase text-stone-500">
                                <th class="py-2 pr-3">{{ __('bico.admin.orders.col_qty') }}</th>
                                <th class="py-2 pr-3">{{ __('bico.admin.orders.col_product') }}</th>
                                <th class="py-2 pr-3 text-right">{{ __('bico.admin.orders.col_unit_price') }}</th>
                                <th class="py-2 text-right">{{ __('bico.admin.orders.col_subtotal') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach($pedido->detalles as $detalle)
                                <tr>
                                    <td class="py-3 pr-3 font-extrabold text-[#d66b14]">{{ $detalle->cantidad }}x</td>
                                    <td class="py-3 pr-3 font-bold text-[#2b1810]">{{ $detalle->nombre_producto }}</td>
                                    <td class="py-3 pr-3 text-right text-stone-600">S/ {{ number_format((float) $detalle->precio_unitario, 2) }}</td>
                                    <td class="py-3 text-right font-bold text-[#2b1810]">S/ {{ number_format((float) $detalle->subtotal, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="border-t-2 border-stone-200">
                                <td colspan="3" class="py-3.5 pr-3 text-right font-bold text-stone-600">{{ __('bico.admin.orders.order_total') }}</td>
                                <td class="py-3.5 text-right font-display text-2xl font-extrabold text-[#d66b14]">
                                    S/ {{ number_format((float) $pedido->total, 2) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- Información y cambio de estado -->
        <div class="lg:col-span-4 space-y-6">
            <div class="bg-white rounded-2xl p-5 sm:p-6 border border-amber-900/10 shadow-xs space-y-3 text-sm">
                <h3 class="font-display text-lg font-bold text-[#2b1810]">{{ __('bico.admin.orders.service_info') }}</h3>
                <div class="flex justify-between py-1.5 border-b border-stone-100">
                    <span class="text-stone-500">{{ __('bico.admin.orders.table_label') }}</span>
                    <span class="font-bold">{{ $pedido->mesa ? __('bico.common.table_n', ['num' => $pedido->mesa->numero]) . ' (' . $pedido->mesa->codigo_qr . ')' : __('bico.common.no_table') }}</span>
                </div>
                <div class="flex justify-between py-1.5 border-b border-stone-100">
                    <span class="text-stone-500">{{ __('bico.admin.orders.client') }}</span>
                    <span class="font-bold">{{ $pedido->nombre_cliente ?: __('bico.admin.orders.not_specified') }}</span>
                </div>
                <div class="flex justify-between py-1.5 border-b border-stone-100">
                    <span class="text-stone-500">{{ __('bico.admin.orders.language') }}</span>
                    <span class="font-bold uppercase">{{ $pedido->idioma }}</span>
                </div>
                <div class="flex justify-between py-1.5">
                    <span class="text-stone-500">{{ __('bico.admin.orders.called_on_screen') }}</span>
                    <span class="font-bold">{{ $pedido->llamado_en ? $pedido->llamado_en->format('d/m/Y H:i:s') : __('bico.admin.orders.pending_call') }}</span>
                </div>
            </div>

            <div class="bg-white rounded-2xl p-5 sm:p-6 border border-amber-900/10 shadow-xs space-y-3">
                <h3 class="font-display text-lg font-bold text-[#2b1810]">{{ __('bico.admin.orders.live_status_title') }}</h3>
                <p class="text-xs text-stone-500">
                    {{ __('bico.admin.orders.live_status_desc') }}
                </p>

                <div class="grid grid-cols-1 gap-2 pt-1">
                    @php
                        $acciones = [
                            'pendiente' => ['label' => __('bico.admin.orders.action_pendiente'), 'cls' => 'bg-amber-100 hover:bg-amber-200 text-amber-900'],
                            'preparando' => ['label' => __('bico.admin.orders.action_preparando'), 'cls' => 'bg-orange-600 hover:bg-orange-700 text-white'],
                            'listo' => ['label' => __('bico.admin.orders.action_listo'), 'cls' => 'bg-emerald-600 hover:bg-emerald-700 text-white'],
                            'entregado' => ['label' => __('bico.admin.orders.action_entregado'), 'cls' => 'bg-[#24140d] hover:bg-[#3a2217] text-amber-300'],
                            'cancelado' => ['label' => __('bico.admin.orders.action_cancelado'), 'cls' => 'bg-red-100 hover:bg-red-200 text-red-800'],
                        ];
                    @endphp

                    @foreach($acciones as $estadoKey => $meta)
                        <form method="POST" action="{{ route('admin.pedidos.estado', $pedido) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="estado" value="{{ $estadoKey }}">
                            <button
                                type="submit"
                                @disabled($pedido->estado === $estadoKey)
                                class="w-full py-2.5 px-4 rounded-xl text-xs sm:text-sm font-bold transition cursor-pointer disabled:opacity-45 disabled:cursor-default {{ $meta['cls'] }}"
                            >
                                {{ $meta['label'] }} @if($pedido->estado === $estadoKey) {{ __('bico.admin.orders.current_tag') }} @endif
                            </button>
                        </form>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
