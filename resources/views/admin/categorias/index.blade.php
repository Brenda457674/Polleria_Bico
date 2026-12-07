@extends('admin.layouts.app')

@section('title', __('bico.admin.categories.title'))
@section('header_title', __('bico.admin.categories.title'))
@section('header_subtitle', __('bico.admin.categories.subtitle'))

@section('header_actions')
    <button
        type="button"
        onclick="abrirModalNuevaCategoria()"
        class="px-4 py-2 rounded-xl bg-[#d66b14] hover:bg-[#b8560b] text-white text-xs sm:text-sm font-bold shadow-xs transition cursor-pointer"
    >
        {{ __('bico.admin.categories.new_btn') }}
    </button>
@endsection

@section('content')
    <div class="bg-white rounded-2xl border border-amber-900/10 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
            <div>
                <h2 class="font-display text-lg font-bold text-[#2b1810]">{{ __('bico.admin.categories.list_title') }}</h2>
                <p class="text-xs text-stone-500">{{ __('bico.admin.categories.registered_count', ['count' => $categorias->count()]) }}</p>
            </div>
        </div>

        @if($categorias->isEmpty())
            <div class="p-10 text-center text-stone-500 text-sm">
                {{ __('bico.admin.categories.empty') }}
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-stone-50/80 border-b border-stone-200 text-xs uppercase text-stone-500">
                        <tr>
                            <th class="px-5 py-3">{{ __('bico.admin.categories.col_id') }}</th>
                            <th class="px-5 py-3">{{ __('bico.admin.categories.col_name') }}</th>
                            <th class="px-5 py-3">{{ __('bico.admin.categories.col_products') }}</th>
                            <th class="px-5 py-3">{{ __('bico.admin.categories.col_status') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('bico.admin.categories.col_actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach($categorias as $categoria)
                            <tr class="hover:bg-amber-50/30">
                                <td class="px-5 py-3.5 text-stone-400 font-semibold">#{{ $categoria->id }}</td>
                                <td class="px-5 py-3.5 font-bold text-[#2b1810]">{{ $categoria->nombre }}</td>
                                <td class="px-5 py-3.5">
                                    <span class="px-2.5 py-1 rounded-full bg-amber-50 border border-amber-200 text-orange-800 text-xs font-bold">
                                        {{ __('bico.admin.categories.products_count', ['count' => $categoria->productos_count]) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5">
                                    @if($categoria->activo)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> {{ __('bico.common.active_fem') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-stone-200 text-stone-700 text-xs font-bold">
                                            <span class="w-1.5 h-1.5 rounded-full bg-stone-500"></span> {{ __('bico.common.inactive_fem') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center justify-end gap-2">
                                        @php
                                            $catPayload = [
                                                'id' => $categoria->id,
                                                'nombre' => $categoria->nombre,
                                                'activo' => (bool) $categoria->activo,
                                            ];
                                        @endphp
                                        <button
                                            type="button"
                                            onclick='abrirModalEditarCategoria(@json($catPayload))'
                                            class="px-3 py-1.5 rounded-lg bg-stone-100 hover:bg-stone-200 text-stone-800 text-xs font-bold transition cursor-pointer"
                                        >
                                            {{ __('bico.common.edit') }}
                                        </button>

                                        <form method="POST" action="{{ route('admin.categorias.toggle', $categoria) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer {{ $categoria->activo ? 'bg-amber-100 hover:bg-amber-200 text-amber-900' : 'bg-emerald-600 hover:bg-emerald-700 text-white' }}"
                                            >
                                                {{ $categoria->activo ? __('bico.common.deactivate') : __('bico.common.activate') }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Modal Nueva Categoría -->
    <div id="modal-nueva-categoria" class="hidden fixed inset-0 z-50 bg-black/55 backdrop-blur-xs items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-display text-xl font-bold text-[#2b1810]">{{ __('bico.admin.categories.modal_new') }}</h3>
                <button type="button" onclick="cerrarModal('modal-nueva-categoria')" class="w-8 h-8 rounded-full bg-stone-100 text-stone-600 font-bold cursor-pointer">✕</button>
            </div>

            <form method="POST" action="{{ route('admin.categorias.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="cat-nombre-nuevo" class="block text-xs font-bold uppercase tracking-wider text-stone-600 mb-1">{{ __('bico.admin.categories.field_name') }}</label>
                    <input
                        id="cat-nombre-nuevo"
                        type="text"
                        name="nombre"
                        maxlength="80"
                        required
                        value="{{ old('nombre') }}"
                        placeholder="{{ __('bico.admin.categories.placeholder_name') }}"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                    >
                </div>

                <label class="flex items-center gap-2.5 text-sm font-medium text-stone-700 cursor-pointer">
                    <input type="hidden" name="activo" value="0">
                    <input type="checkbox" name="activo" value="1" checked class="w-4 h-4 accent-[#d66b14]">
                    <span>{{ __('bico.admin.categories.field_active_new') }}</span>
                </label>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="cerrarModal('modal-nueva-categoria')" class="px-4 py-2.5 rounded-xl bg-stone-100 text-stone-700 text-sm font-bold cursor-pointer">{{ __('bico.common.cancel') }}</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#d66b14] hover:bg-[#b8560b] text-white text-sm font-bold cursor-pointer">{{ __('bico.common.save') }}</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Editar Categoría -->
    <div id="modal-editar-categoria" class="hidden fixed inset-0 z-50 bg-black/55 backdrop-blur-xs items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-display text-xl font-bold text-[#2b1810]">{{ __('bico.admin.categories.modal_edit') }}</h3>
                <button type="button" onclick="cerrarModal('modal-editar-categoria')" class="w-8 h-8 rounded-full bg-stone-100 text-stone-600 font-bold cursor-pointer">✕</button>
            </div>

            <form id="form-editar-categoria" method="POST" action="#" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="cat-nombre-edit" class="block text-xs font-bold uppercase tracking-wider text-stone-600 mb-1">{{ __('bico.admin.categories.field_name') }}</label>
                    <input
                        id="cat-nombre-edit"
                        type="text"
                        name="nombre"
                        maxlength="80"
                        required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                    >
                </div>

                <label class="flex items-center gap-2.5 text-sm font-medium text-stone-700 cursor-pointer">
                    <input type="hidden" name="activo" value="0">
                    <input id="cat-activo-edit" type="checkbox" name="activo" value="1" class="w-4 h-4 accent-[#d66b14]">
                    <span>{{ __('bico.admin.categories.field_active_edit') }}</span>
                </label>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="cerrarModal('modal-editar-categoria')" class="px-4 py-2.5 rounded-xl bg-stone-100 text-stone-700 text-sm font-bold cursor-pointer">{{ __('bico.common.cancel') }}</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#24140d] hover:bg-[#3b2217] text-amber-300 text-sm font-bold cursor-pointer">{{ __('bico.common.update') }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const URL_CATEGORIA_BASE = @json(url('/admin/categorias'));

    function abrirModal(id) {
        const el = document.getElementById(id);
        el.classList.remove('hidden');
        el.classList.add('flex');
    }

    function cerrarModal(id) {
        const el = document.getElementById(id);
        el.classList.add('hidden');
        el.classList.remove('flex');
    }

    function abrirModalNuevaCategoria() {
        abrirModal('modal-nueva-categoria');
    }

    function abrirModalEditarCategoria(cat) {
        const form = document.getElementById('form-editar-categoria');
        form.action = `${URL_CATEGORIA_BASE}/${cat.id}`;
        document.getElementById('cat-nombre-edit').value = cat.nombre;
        document.getElementById('cat-activo-edit').checked = Boolean(cat.activo);
        abrirModal('modal-editar-categoria');
    }
</script>
@endpush
