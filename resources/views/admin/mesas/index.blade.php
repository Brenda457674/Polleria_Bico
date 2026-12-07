@extends('admin.layouts.app')

@section('title', __('bico.admin.tables.title'))
@section('header_title', __('bico.admin.tables.title'))
@section('header_subtitle', __('bico.admin.tables.subtitle'))

@section('header_actions')
    <a
        href="{{ route('admin.mesas.imprimir', ['base' => $baseUrl]) }}"
        target="_blank"
        class="px-3.5 py-2 rounded-xl bg-[#24140d] hover:bg-[#3a2217] text-amber-300 text-xs sm:text-sm font-bold transition"
    >
        {{ __('bico.admin.tables.print_all') }}
    </a>
    <button
        type="button"
        onclick="abrirModalMesa('modal-nueva-mesa')"
        class="px-4 py-2 rounded-xl bg-[#d66b14] hover:bg-[#b8560b] text-white text-xs sm:text-sm font-bold shadow-xs transition cursor-pointer"
    >
        {{ __('bico.admin.tables.new_btn') }}
    </button>
@endsection

@section('content')
    <!-- Configurador de URL base para red local / producción -->
    <form method="GET" action="{{ route('admin.mesas.index') }}" class="bg-white rounded-2xl p-4 sm:p-5 border border-amber-900/10 shadow-xs flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div class="flex-1">
            <label for="input-base-url" class="block text-xs font-bold uppercase tracking-wider text-stone-600 mb-1">
                {{ __('bico.admin.tables.base_url_label') }}
            </label>
            <input
                id="input-base-url"
                type="url"
                name="base"
                value="{{ $baseUrl }}"
                placeholder="http://192.168.1.50:8000"
                class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm focus:outline-none focus:border-orange-500"
            >
            <p class="text-xs text-stone-500 mt-1">
                {!! __('bico.admin.tables.base_url_tip') !!}
            </p>
        </div>

        <div class="flex gap-2 shrink-0">
            <button type="submit" class="px-4 py-2.5 rounded-xl bg-[#24140d] hover:bg-[#3a2217] text-amber-300 text-sm font-bold cursor-pointer">
                {{ __('bico.admin.tables.update_qrs') }}
            </button>
            @if(request()->filled('base'))
                <a href="{{ route('admin.mesas.index') }}" class="px-4 py-2.5 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-700 text-sm font-semibold">
                    {{ __('bico.admin.tables.reset') }}
                </a>
            @endif
        </div>
    </form>

    <!-- Grid de mesas -->
    @if($mesas->isEmpty())
        <div class="bg-white rounded-2xl p-10 text-center border border-amber-900/10 text-stone-500 text-sm">
            {{ __('bico.admin.tables.empty') }}
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach($mesas as $mesa)
                <article class="bg-white rounded-2xl p-5 border border-amber-900/10 shadow-xs flex flex-col justify-between gap-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="font-display text-2xl font-extrabold text-[#2b1810]">
                                    {{ __('bico.common.table_n', ['num' => $mesa->numero]) }}
                                </h2>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $mesa->activa ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-200 text-stone-700' }}">
                                    {{ $mesa->activa ? __('bico.common.active_fem') : __('bico.common.inactive_fem') }}
                                </span>
                            </div>
                            <p class="text-xs font-mono font-bold text-[#d66b14] mt-0.5">{{ $mesa->codigo_qr }}</p>
                            <p class="text-xs text-stone-500 mt-0.5">{{ __('bico.admin.tables.orders_count', ['count' => $mesa->pedidos_count]) }}</p>
                        </div>
                    </div>

                    <!-- Vista previa QR SVG -->
                    <div class="bg-[#faf6f0] rounded-2xl p-4 border border-amber-900/10 flex flex-col items-center">
                        <div class="bg-white p-2.5 rounded-xl shadow-xs border border-stone-200">
                            {!! $mesa->qr_svg !!}
                        </div>
                        <a
                            href="{{ $mesa->url_qr }}"
                            target="_blank"
                            class="mt-2.5 text-[11px] text-stone-600 hover:text-[#d66b14] font-medium break-all text-center underline"
                        >
                            {{ $mesa->url_qr }}
                        </a>
                    </div>

                    <!-- Acciones -->
                    <div class="grid grid-cols-3 gap-2 pt-1">
                        <a
                            href="{{ route('admin.mesas.qr', ['mesa' => $mesa, 'base' => $baseUrl]) }}"
                            class="py-2 px-2 rounded-xl bg-[#d66b14] hover:bg-[#b8560b] text-white text-xs font-bold text-center transition"
                        >
                            {{ __('bico.admin.tables.download_svg') }}
                        </a>

                        @php
                            $mesaPayload = [
                                'id' => $mesa->id,
                                'numero' => $mesa->numero,
                                'codigo_qr' => $mesa->codigo_qr,
                                'activa' => (bool) $mesa->activa,
                            ];
                        @endphp
                        <button
                            type="button"
                            onclick='abrirModalEditarMesa(@json($mesaPayload))'
                            class="py-2 px-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-800 text-xs font-bold transition cursor-pointer"
                        >
                            ✏️ {{ __('bico.common.edit') }}
                        </button>

                        <form method="POST" action="{{ route('admin.mesas.toggle', $mesa) }}">
                            @csrf
                            @method('PATCH')
                            <button
                                type="submit"
                                class="w-full py-2 px-2 rounded-xl text-xs font-bold transition cursor-pointer {{ $mesa->activa ? 'bg-amber-100 hover:bg-amber-200 text-amber-900' : 'bg-emerald-600 hover:bg-emerald-700 text-white' }}"
                            >
                                {{ $mesa->activa ? __('bico.common.deactivate') : __('bico.common.activate') }}
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    <!-- Modal Nueva Mesa -->
    <div id="modal-nueva-mesa" class="hidden fixed inset-0 z-50 bg-black/55 backdrop-blur-xs items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-display text-xl font-bold text-[#2b1810]">{{ __('bico.admin.tables.modal_new') }}</h3>
                <button type="button" onclick="cerrarModalMesa('modal-nueva-mesa')" class="w-8 h-8 rounded-full bg-stone-100 text-stone-600 font-bold cursor-pointer">✕</button>
            </div>

            <form method="POST" action="{{ route('admin.mesas.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="mesa-numero-nuevo" class="block text-xs font-bold uppercase text-stone-600 mb-1">{{ __('bico.admin.tables.field_number') }}</label>
                    <input
                        id="mesa-numero-nuevo"
                        type="number"
                        name="numero"
                        min="1"
                        max="999"
                        required
                        value="{{ old('numero', $siguienteNumero) }}"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm"
                    >
                </div>

                <div>
                    <label for="mesa-codigo-nuevo" class="block text-xs font-bold uppercase text-stone-600 mb-1">{{ __('bico.admin.tables.field_qr_opt') }}</label>
                    <input
                        id="mesa-codigo-nuevo"
                        type="text"
                        name="codigo_qr"
                        maxlength="120"
                        value="{{ old('codigo_qr') }}"
                        placeholder="{{ $codigoSugerido }}"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm uppercase font-mono"
                    >
                    <p class="text-[11px] text-stone-500 mt-1">{{ __('bico.admin.tables.qr_auto_hint') }}</p>
                </div>

                <label class="flex items-center gap-2.5 text-sm font-medium text-stone-700 cursor-pointer">
                    <input type="hidden" name="activa" value="0">
                    <input type="checkbox" name="activa" value="1" checked class="w-4 h-4 accent-[#d66b14]">
                    <span>{{ __('bico.admin.tables.field_active_new') }}</span>
                </label>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="cerrarModalMesa('modal-nueva-mesa')" class="px-4 py-2.5 rounded-xl bg-stone-100 text-stone-700 text-sm font-bold cursor-pointer">{{ __('bico.common.cancel') }}</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#d66b14] hover:bg-[#b8560b] text-white text-sm font-bold cursor-pointer">{{ __('bico.admin.tables.create_table') }}</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Editar Mesa -->
    <div id="modal-editar-mesa" class="hidden fixed inset-0 z-50 bg-black/55 backdrop-blur-xs items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-display text-xl font-bold text-[#2b1810]">{{ __('bico.admin.tables.modal_edit') }}</h3>
                <button type="button" onclick="cerrarModalMesa('modal-editar-mesa')" class="w-8 h-8 rounded-full bg-stone-100 text-stone-600 font-bold cursor-pointer">✕</button>
            </div>

            <form id="form-editar-mesa" method="POST" action="#" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="mesa-numero-edit" class="block text-xs font-bold uppercase text-stone-600 mb-1">{{ __('bico.admin.tables.field_number') }}</label>
                    <input id="mesa-numero-edit" type="number" name="numero" min="1" max="999" required class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                </div>

                <div>
                    <label for="mesa-codigo-edit" class="block text-xs font-bold uppercase text-stone-600 mb-1">{{ __('bico.admin.tables.field_qr_req') }}</label>
                    <input id="mesa-codigo-edit" type="text" name="codigo_qr" maxlength="120" required class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm uppercase font-mono">
                </div>

                <label class="flex items-center gap-2.5 text-sm font-medium text-stone-700 cursor-pointer">
                    <input type="hidden" name="activa" value="0">
                    <input id="mesa-activa-edit" type="checkbox" name="activa" value="1" class="w-4 h-4 accent-[#d66b14]">
                    <span>{{ __('bico.admin.tables.field_active_edit') }}</span>
                </label>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="cerrarModalMesa('modal-editar-mesa')" class="px-4 py-2.5 rounded-xl bg-stone-100 text-stone-700 text-sm font-bold cursor-pointer">{{ __('bico.common.cancel') }}</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#24140d] hover:bg-[#3a2217] text-amber-300 text-sm font-bold cursor-pointer">{{ __('bico.common.update') }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const URL_MESA_BASE = @json(url('/admin/mesas'));

    function abrirModalMesa(id) {
        const el = document.getElementById(id);
        el.classList.remove('hidden');
        el.classList.add('flex');
    }

    function cerrarModalMesa(id) {
        const el = document.getElementById(id);
        el.classList.add('hidden');
        el.classList.remove('flex');
    }

    function abrirModalEditarMesa(mesa) {
        const form = document.getElementById('form-editar-mesa');
        form.action = `${URL_MESA_BASE}/${mesa.id}`;
        document.getElementById('mesa-numero-edit').value = mesa.numero;
        document.getElementById('mesa-codigo-edit').value = mesa.codigo_qr;
        document.getElementById('mesa-activa-edit').checked = Boolean(mesa.activa);
        abrirModalMesa('modal-editar-mesa');
    }
</script>
@endpush
