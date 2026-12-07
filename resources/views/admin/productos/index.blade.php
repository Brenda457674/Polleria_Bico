@extends('admin.layouts.app')

@section('title', __('bico.admin.products.title'))
@section('header_title', __('bico.admin.products.title'))
@section('header_subtitle', __('bico.admin.products.subtitle'))

@section('header_actions')
    <button
        type="button"
        onclick="abrirModalNuevoProducto()"
        class="px-4 py-2 rounded-xl bg-[#d66b14] hover:bg-[#b8560b] text-white text-xs sm:text-sm font-bold shadow-xs transition cursor-pointer"
    >
        {{ __('bico.admin.products.new_btn') }}
    </button>
@endsection

@section('content')
    <!-- Filtros -->
    <form method="GET" action="{{ route('admin.productos.index') }}" class="bg-white rounded-2xl p-4 sm:p-5 border border-amber-900/10 shadow-xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
        <div class="lg:col-span-4">
            <label for="filtro-buscar" class="block text-xs font-bold uppercase text-stone-500 mb-1">{{ __('bico.admin.products.search_label') }}</label>
            <input
                id="filtro-buscar"
                type="search"
                name="buscar"
                value="{{ request('buscar') }}"
                placeholder="{{ __('bico.admin.products.search_placeholder') }}"
                class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm focus:outline-none focus:border-orange-500"
            >
        </div>

        <div class="lg:col-span-3">
            <label for="filtro-categoria" class="block text-xs font-bold uppercase text-stone-500 mb-1">{{ __('bico.admin.products.category_label') }}</label>
            <select id="filtro-categoria" name="categoria_id" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm bg-white">
                <option value="">{{ __('bico.admin.products.all_categories') }}</option>
                @foreach($categorias as $categoria)
                    <option value="{{ $categoria->id }}" @selected((string) request('categoria_id') === (string) $categoria->id)>
                        {{ $categoria->nombre }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="lg:col-span-3">
            <label for="filtro-estado" class="block text-xs font-bold uppercase text-stone-500 mb-1">{{ __('bico.admin.products.availability_label') }}</label>
            <select id="filtro-estado" name="estado" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm bg-white">
                <option value="">{{ __('bico.common.all') }}</option>
                <option value="disponible" @selected(request('estado') === 'disponible')>{{ __('bico.admin.products.available_only') }}</option>
                <option value="inactivo" @selected(request('estado') === 'inactivo')>{{ __('bico.admin.products.unavailable_only') }}</option>
            </select>
        </div>

        <div class="lg:col-span-2 flex gap-2">
            <button type="submit" class="flex-1 py-2.5 px-4 rounded-xl bg-[#24140d] text-amber-300 text-sm font-bold hover:bg-[#3a2217] cursor-pointer">
                {{ __('bico.common.filter') }}
            </button>
            @if(request()->hasAny(['buscar', 'categoria_id', 'estado']))
                <a href="{{ route('admin.productos.index') }}" class="py-2.5 px-3 rounded-xl bg-stone-100 text-stone-700 text-sm font-semibold hover:bg-stone-200">
                    {{ __('bico.common.clear') }}
                </a>
            @endif
        </div>
    </form>

    <!-- Listado de productos -->
    @if($productos->isEmpty())
        <div class="bg-white rounded-2xl p-10 text-center border border-amber-900/10 text-stone-500 text-sm">
            {{ __('bico.admin.products.empty') }}
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach($productos as $producto)
                <article class="bg-white rounded-2xl overflow-hidden border border-amber-900/10 shadow-xs flex flex-col">
                    <div class="relative aspect-[16/10] bg-amber-100 overflow-hidden">
                        <img
                            src="{{ $producto->imagen_url }}"
                            alt="{{ $producto->nombre }}"
                            class="w-full h-full object-cover {{ $producto->disponible ? '' : 'grayscale opacity-70' }}"
                        >
                        <div class="absolute top-3 left-3 flex gap-1.5">
                            @if($producto->categoria)
                                <span class="px-2.5 py-1 rounded-full bg-black/65 text-amber-200 text-[11px] font-bold">
                                    {{ $producto->categoria->nombre }}
                                </span>
                            @endif
                        </div>
                        <span class="absolute top-3 right-3 px-2.5 py-1 rounded-full text-[11px] font-extrabold {{ $producto->disponible ? 'bg-emerald-500 text-white' : 'bg-stone-800 text-stone-200' }}">
                            {{ $producto->disponible ? __('bico.admin.products.badge_available') : __('bico.admin.products.badge_hidden') }}
                        </span>
                        <span class="absolute bottom-3 right-3 px-3 py-1 rounded-xl bg-white/95 text-[#2b1810] font-extrabold text-sm shadow">
                            S/ {{ number_format((float) $producto->precio, 2) }}
                        </span>
                    </div>

                    <div class="p-4 flex-1 flex flex-col justify-between gap-4">
                        <div>
                            <h3 class="font-bold text-lg text-[#2b1810]">{{ $producto->nombre }}</h3>
                            <p class="text-xs sm:text-sm text-stone-500 mt-1 line-clamp-2">
                                {{ $producto->descripcion ?: __('bico.admin.products.no_desc') }}
                            </p>
                        </div>

                        <div class="flex items-center gap-2 pt-2 border-t border-stone-100">
                            @php
                                $prodPayload = [
                                    'id' => $producto->id,
                                    'categoria_id' => $producto->categoria_id,
                                    'nombre' => $producto->nombre,
                                    'descripcion' => $producto->descripcion,
                                    'precio' => number_format((float) $producto->precio, 2, '.', ''),
                                    'disponible' => (bool) $producto->disponible,
                                    'tiene_imagen_propia' => ! empty($producto->imagen),
                                    'imagen_url' => $producto->imagen_url,
                                ];
                            @endphp
                            <button
                                type="button"
                                onclick='abrirModalEditarProducto(@json($prodPayload))'
                                class="flex-1 py-2 px-3 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-800 text-xs font-bold transition cursor-pointer"
                            >
                                ✏️ {{ __('bico.common.edit') }}
                            </button>

                            <form method="POST" action="{{ route('admin.productos.toggle', $producto) }}" class="flex-1">
                                @csrf
                                @method('PATCH')
                                <button
                                    type="submit"
                                    class="w-full py-2 px-3 rounded-xl text-xs font-bold transition cursor-pointer {{ $producto->disponible ? 'bg-amber-100 hover:bg-amber-200 text-amber-900' : 'bg-emerald-600 hover:bg-emerald-700 text-white' }}"
                                >
                                    {{ $producto->disponible ? __('bico.admin.products.mark_out') : __('bico.common.activate') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    <!-- Modal Nuevo Producto -->
    <div id="modal-nuevo-producto" class="hidden fixed inset-0 z-50 bg-black/55 backdrop-blur-xs items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl my-8">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-display text-xl font-bold text-[#2b1810]">{{ __('bico.admin.products.modal_new') }}</h3>
                <button type="button" onclick="cerrarModalProducto('modal-nuevo-producto')" class="w-8 h-8 rounded-full bg-stone-100 text-stone-600 font-bold cursor-pointer">✕</button>
            </div>

            <form method="POST" action="{{ route('admin.productos.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label for="prod-cat-nuevo" class="block text-xs font-bold uppercase text-stone-600 mb-1">{{ __('bico.admin.products.field_category') }}</label>
                        <select id="prod-cat-nuevo" name="categoria_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm bg-white">
                            <option value="">{{ __('bico.admin.products.select_category') }}</option>
                            @foreach($categorias as $cat)
                                <option value="{{ $cat->id }}" @selected((string) old('categoria_id') === (string) $cat->id)>{{ $cat->nombre }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="prod-precio-nuevo" class="block text-xs font-bold uppercase text-stone-600 mb-1">{{ __('bico.admin.products.field_price') }}</label>
                        <input id="prod-precio-nuevo" type="number" name="precio" step="0.10" min="0.10" max="9999.99" required value="{{ old('precio') }}" placeholder="25.00" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                    </div>
                </div>

                <div>
                    <label for="prod-nombre-nuevo" class="block text-xs font-bold uppercase text-stone-600 mb-1">{{ __('bico.admin.products.field_name') }}</label>
                    <input id="prod-nombre-nuevo" type="text" name="nombre" maxlength="120" required value="{{ old('nombre') }}" placeholder="{{ __('bico.admin.products.placeholder_name') }}" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                </div>

                <div>
                    <label for="prod-desc-nuevo" class="block text-xs font-bold uppercase text-stone-600 mb-1">{{ __('bico.admin.products.field_desc') }}</label>
                    <textarea id="prod-desc-nuevo" name="descripcion" rows="2" maxlength="255" placeholder="{{ __('bico.admin.products.placeholder_desc') }}" class="w-full px-3.5 py-2 rounded-xl border border-stone-300 text-sm">{{ old('descripcion') }}</textarea>
                </div>

                <div>
                    <label for="prod-img-nuevo" class="block text-xs font-bold uppercase text-stone-600 mb-1">{{ __('bico.admin.products.field_photo') }}</label>
                    <input id="prod-img-nuevo" type="file" name="imagen" accept=".jpg,.jpeg,.png,.webp" onchange="previsualizarImagen(this, 'preview-nuevo')" class="w-full text-xs text-stone-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-amber-100 file:text-orange-900 file:font-bold">
                    <img id="preview-nuevo" src="" alt="" class="hidden mt-2.5 h-32 w-full object-cover rounded-xl border border-stone-200">
                </div>

                <label class="flex items-center gap-2.5 text-sm font-medium text-stone-700 cursor-pointer">
                    <input type="hidden" name="disponible" value="0">
                    <input type="checkbox" name="disponible" value="1" checked class="w-4 h-4 accent-[#d66b14]">
                    <span>{{ __('bico.admin.products.field_available_new') }}</span>
                </label>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="cerrarModalProducto('modal-nuevo-producto')" class="px-4 py-2.5 rounded-xl bg-stone-100 text-stone-700 text-sm font-bold cursor-pointer">{{ __('bico.common.cancel') }}</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#d66b14] hover:bg-[#b8560b] text-white text-sm font-bold cursor-pointer">{{ __('bico.admin.products.save_product') }}</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Editar Producto -->
    <div id="modal-editar-producto" class="hidden fixed inset-0 z-50 bg-black/55 backdrop-blur-xs items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl my-8">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-display text-xl font-bold text-[#2b1810]">{{ __('bico.admin.products.modal_edit') }}</h3>
                <button type="button" onclick="cerrarModalProducto('modal-editar-producto')" class="w-8 h-8 rounded-full bg-stone-100 text-stone-600 font-bold cursor-pointer">✕</button>
            </div>

            <form id="form-editar-producto" method="POST" action="#" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label for="prod-cat-edit" class="block text-xs font-bold uppercase text-stone-600 mb-1">{{ __('bico.admin.products.field_category') }}</label>
                        <select id="prod-cat-edit" name="categoria_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm bg-white">
                            @foreach($categorias as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->nombre }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="prod-precio-edit" class="block text-xs font-bold uppercase text-stone-600 mb-1">{{ __('bico.admin.products.field_price') }}</label>
                        <input id="prod-precio-edit" type="number" name="precio" step="0.10" min="0.10" max="9999.99" required class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                    </div>
                </div>

                <div>
                    <label for="prod-nombre-edit" class="block text-xs font-bold uppercase text-stone-600 mb-1">{{ __('bico.admin.products.field_name') }}</label>
                    <input id="prod-nombre-edit" type="text" name="nombre" maxlength="120" required class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                </div>

                <div>
                    <label for="prod-desc-edit" class="block text-xs font-bold uppercase text-stone-600 mb-1">{{ __('bico.admin.products.field_desc') }}</label>
                    <textarea id="prod-desc-edit" name="descripcion" rows="2" maxlength="255" class="w-full px-3.5 py-2 rounded-xl border border-stone-300 text-sm"></textarea>
                </div>

                <div class="space-y-2">
                    <label for="prod-img-edit" class="block text-xs font-bold uppercase text-stone-600">{{ __('bico.admin.products.change_photo') }}</label>
                    <img id="preview-edit" src="" alt="" class="h-32 w-full object-cover rounded-xl border border-stone-200">
                    <input id="prod-img-edit" type="file" name="imagen" accept=".jpg,.jpeg,.png,.webp" onchange="previsualizarImagen(this, 'preview-edit')" class="w-full text-xs text-stone-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-amber-100 file:text-orange-900 file:font-bold">

                    <label id="wrap-quitar-imagen" class="hidden items-center gap-2 text-xs font-semibold text-red-700 cursor-pointer pt-1">
                        <input type="checkbox" id="prod-quitar-imagen" name="quitar_imagen" value="1" class="w-4 h-4 accent-red-600">
                        <span>{{ __('bico.admin.products.remove_photo') }}</span>
                    </label>
                </div>

                <label class="flex items-center gap-2.5 text-sm font-medium text-stone-700 cursor-pointer">
                    <input type="hidden" name="disponible" value="0">
                    <input id="prod-disponible-edit" type="checkbox" name="disponible" value="1" class="w-4 h-4 accent-[#d66b14]">
                    <span>{{ __('bico.admin.products.field_available_edit') }}</span>
                </label>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="cerrarModalProducto('modal-editar-producto')" class="px-4 py-2.5 rounded-xl bg-stone-100 text-stone-700 text-sm font-bold cursor-pointer">{{ __('bico.common.cancel') }}</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#24140d] hover:bg-[#3a2217] text-amber-300 text-sm font-bold cursor-pointer">{{ __('bico.admin.products.update_product') }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const URL_PRODUCTO_BASE = @json(url('/admin/productos'));

    function abrirModalNuevoProducto() {
        const el = document.getElementById('modal-nuevo-producto');
        el.classList.remove('hidden');
        el.classList.add('flex');
    }

    function cerrarModalProducto(id) {
        const el = document.getElementById(id);
        el.classList.add('hidden');
        el.classList.remove('flex');
    }

    function previsualizarImagen(input, imgId) {
        const img = document.getElementById(imgId);
        const file = input.files?.[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (e) => {
            img.src = e.target.result;
            img.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    }

    function abrirModalEditarProducto(prod) {
        const form = document.getElementById('form-editar-producto');
        form.action = `${URL_PRODUCTO_BASE}/${prod.id}`;
        document.getElementById('prod-cat-edit').value = prod.categoria_id || '';
        document.getElementById('prod-nombre-edit').value = prod.nombre || '';
        document.getElementById('prod-desc-edit').value = prod.descripcion || '';
        document.getElementById('prod-precio-edit').value = prod.precio || '';
        document.getElementById('prod-disponible-edit').checked = Boolean(prod.disponible);
        document.getElementById('prod-img-edit').value = '';
        document.getElementById('prod-quitar-imagen').checked = false;

        const preview = document.getElementById('preview-edit');
        preview.src = prod.imagen_url || '';

        const wrapQuitar = document.getElementById('wrap-quitar-imagen');
        if (prod.tiene_imagen_propia) {
            wrapQuitar.classList.remove('hidden');
            wrapQuitar.classList.add('flex');
        } else {
            wrapQuitar.classList.add('hidden');
            wrapQuitar.classList.remove('flex');
        }

        const el = document.getElementById('modal-editar-producto');
        el.classList.remove('hidden');
        el.classList.add('flex');
    }
</script>
@endpush
