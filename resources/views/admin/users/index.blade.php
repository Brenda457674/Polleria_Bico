@extends('admin.layouts.app')

@section('title', __('bico.admin.users.title'))
@section('header_title', __('bico.admin.users.title'))
@section('header_subtitle', __('bico.admin.users.subtitle'))

@section('header_actions')
    <button
        type="button"
        onclick="abrirModalUser('modal-nuevo-usuario')"
        class="px-4 py-2 rounded-xl bg-[#d66b14] hover:bg-[#b8560b] text-white text-xs sm:text-sm font-bold shadow-xs transition cursor-pointer"
    >
        {{ __('bico.admin.users.new_btn') }}
    </button>
@endsection

@section('content')
    <div class="bg-white rounded-2xl border border-amber-900/10 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
            <div>
                <h2 class="font-display text-lg font-bold text-[#2b1810]">{{ __('bico.admin.users.list_title') }}</h2>
                <p class="text-xs text-stone-500">{{ __('bico.admin.users.list_note') }}</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-stone-50/80 border-b border-stone-200 text-xs uppercase text-stone-500">
                    <tr>
                        <th class="px-5 py-3">{{ __('bico.admin.users.col_name') }}</th>
                        <th class="px-5 py-3">{{ __('bico.admin.users.col_email') }}</th>
                        <th class="px-5 py-3">{{ __('bico.admin.users.col_role') }}</th>
                        <th class="px-5 py-3">{{ __('bico.admin.users.col_status') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('bico.admin.users.col_actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach($usuarios as $usuario)
                        @php $esActual = (int) auth()->id() === (int) $usuario->id; @endphp
                        <tr class="hover:bg-amber-50/30">
                            <td class="px-5 py-3.5 font-bold text-[#2b1810]">
                                {{ $usuario->name }}
                                @if($esActual)
                                    <span class="ml-1.5 px-2 py-0.5 rounded-full bg-amber-100 text-orange-800 text-[10px] font-extrabold uppercase">{{ __('bico.admin.users.you_badge') }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-stone-600">{{ $usuario->email }}</td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-1 rounded-full text-xs font-extrabold uppercase {{ $usuario->esAdmin() ? 'bg-[#24140d] text-amber-300' : 'bg-orange-100 text-orange-800' }}">
                                    {{ __('bico.roles.' . $usuario->role) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                @if($usuario->activo)
                                    <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold">{{ __('bico.common.active') }}</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-stone-200 text-stone-700 text-xs font-bold">{{ __('bico.common.inactive') }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center justify-end gap-2">
                                    @php
                                        $userPayload = [
                                            'id' => $usuario->id,
                                            'name' => $usuario->name,
                                            'email' => $usuario->email,
                                            'role' => $usuario->role,
                                            'activo' => (bool) $usuario->activo,
                                            'es_actual' => $esActual,
                                        ];
                                    @endphp
                                    <button
                                        type="button"
                                        onclick='abrirModalEditarUser(@json($userPayload))'
                                        class="px-3 py-1.5 rounded-lg bg-stone-100 hover:bg-stone-200 text-stone-800 text-xs font-bold transition cursor-pointer"
                                    >
                                        {{ __('bico.common.edit') }}
                                    </button>

                                    @if(! $esActual)
                                        <form method="POST" action="{{ route('admin.users.toggle', $usuario) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer {{ $usuario->activo ? 'bg-amber-100 hover:bg-amber-200 text-amber-900' : 'bg-emerald-600 hover:bg-emerald-700 text-white' }}"
                                            >
                                                {{ $usuario->activo ? __('bico.common.deactivate') : __('bico.common.activate') }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Nuevo Usuario -->
    <div id="modal-nuevo-usuario" class="hidden fixed inset-0 z-50 bg-black/55 backdrop-blur-xs items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl my-8">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-display text-xl font-bold text-[#2b1810]">{{ __('bico.admin.users.modal_new') }}</h3>
                <button type="button" onclick="cerrarModalUser('modal-nuevo-usuario')" class="w-8 h-8 rounded-full bg-stone-100 text-stone-600 font-bold cursor-pointer">✕</button>
            </div>

            <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="user-name-nuevo" class="block text-xs font-bold uppercase text-stone-600 mb-1">{{ __('bico.admin.users.field_name') }}</label>
                    <input id="user-name-nuevo" type="text" name="name" maxlength="120" required value="{{ old('name') }}" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                </div>

                <div>
                    <label for="user-email-nuevo" class="block text-xs font-bold uppercase text-stone-600 mb-1">{{ __('bico.admin.users.field_email') }}</label>
                    <input id="user-email-nuevo" type="email" name="email" maxlength="255" required value="{{ old('email') }}" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                </div>

                <div>
                    <label for="user-role-nuevo" class="block text-xs font-bold uppercase text-stone-600 mb-1">{{ __('bico.admin.users.field_role') }}</label>
                    <select id="user-role-nuevo" name="role" required class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm bg-white">
                        <option value="cocina" @selected(old('role') === 'cocina')>{{ __('bico.roles.cocina') }}</option>
                        <option value="admin" @selected(old('role') === 'admin')>{{ __('bico.roles.admin') }}</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="user-pass-nuevo" class="block text-xs font-bold uppercase text-stone-600 mb-1">{{ __('bico.admin.users.field_password') }}</label>
                        <input id="user-pass-nuevo" type="password" name="password" required minlength="8" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                    </div>
                    <div>
                        <label for="user-pass-conf-nuevo" class="block text-xs font-bold uppercase text-stone-600 mb-1">{{ __('bico.admin.users.field_confirm') }}</label>
                        <input id="user-pass-conf-nuevo" type="password" name="password_confirmation" required minlength="8" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                    </div>
                </div>
                <p class="text-[11px] text-stone-500">{{ __('bico.admin.users.password_hint') }}</p>

                <label class="flex items-center gap-2.5 text-sm font-medium text-stone-700 cursor-pointer">
                    <input type="hidden" name="activo" value="0">
                    <input type="checkbox" name="activo" value="1" checked class="w-4 h-4 accent-[#d66b14]">
                    <span>{{ __('bico.admin.users.active_account') }}</span>
                </label>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="cerrarModalUser('modal-nuevo-usuario')" class="px-4 py-2.5 rounded-xl bg-stone-100 text-stone-700 text-sm font-bold cursor-pointer">{{ __('bico.common.cancel') }}</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#d66b14] hover:bg-[#b8560b] text-white text-sm font-bold cursor-pointer">{{ __('bico.admin.users.create_user') }}</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Editar Usuario -->
    <div id="modal-editar-usuario" class="hidden fixed inset-0 z-50 bg-black/55 backdrop-blur-xs items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl my-8">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-display text-xl font-bold text-[#2b1810]">{{ __('bico.admin.users.modal_edit') }}</h3>
                <button type="button" onclick="cerrarModalUser('modal-editar-usuario')" class="w-8 h-8 rounded-full bg-stone-100 text-stone-600 font-bold cursor-pointer">✕</button>
            </div>

            <form id="form-editar-usuario" method="POST" action="#" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="user-name-edit" class="block text-xs font-bold uppercase text-stone-600 mb-1">{{ __('bico.admin.users.field_name') }}</label>
                    <input id="user-name-edit" type="text" name="name" maxlength="120" required class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                </div>

                <div>
                    <label for="user-email-edit" class="block text-xs font-bold uppercase text-stone-600 mb-1">{{ __('bico.admin.users.field_email') }}</label>
                    <input id="user-email-edit" type="email" name="email" maxlength="255" required class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                </div>

                <div>
                    <label for="user-role-edit" class="block text-xs font-bold uppercase text-stone-600 mb-1">{{ __('bico.admin.users.field_role') }}</label>
                    <select id="user-role-edit" name="role" required class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm bg-white">
                        <option value="cocina">{{ __('bico.roles.cocina') }}</option>
                        <option value="admin">{{ __('bico.roles.admin') }}</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="user-pass-edit" class="block text-xs font-bold uppercase text-stone-600 mb-1">{{ __('bico.admin.users.field_new_password') }}</label>
                        <input id="user-pass-edit" type="password" name="password" minlength="8" placeholder="{{ __('bico.admin.users.optional') }}" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                    </div>
                    <div>
                        <label for="user-pass-conf-edit" class="block text-xs font-bold uppercase text-stone-600 mb-1">{{ __('bico.admin.users.field_confirm_opt') }}</label>
                        <input id="user-pass-conf-edit" type="password" name="password_confirmation" minlength="8" placeholder="{{ __('bico.admin.users.optional') }}" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm">
                    </div>
                </div>

                <label class="flex items-center gap-2.5 text-sm font-medium text-stone-700 cursor-pointer">
                    <input type="hidden" name="activo" value="0">
                    <input id="user-activo-edit" type="checkbox" name="activo" value="1" class="w-4 h-4 accent-[#d66b14]">
                    <span>{{ __('bico.admin.users.active_account') }}</span>
                </label>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="cerrarModalUser('modal-editar-usuario')" class="px-4 py-2.5 rounded-xl bg-stone-100 text-stone-700 text-sm font-bold cursor-pointer">{{ __('bico.common.cancel') }}</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#24140d] hover:bg-[#3a2217] text-amber-300 text-sm font-bold cursor-pointer">{{ __('bico.common.update') }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const URL_USER_BASE = @json(url('/admin/users'));

    function abrirModalUser(id) {
        const el = document.getElementById(id);
        el.classList.remove('hidden');
        el.classList.add('flex');
    }

    function cerrarModalUser(id) {
        const el = document.getElementById(id);
        el.classList.add('hidden');
        el.classList.remove('flex');
    }

    function abrirModalEditarUser(u) {
        const form = document.getElementById('form-editar-usuario');
        form.action = `${URL_USER_BASE}/${u.id}`;
        document.getElementById('user-name-edit').value = u.name;
        document.getElementById('user-email-edit').value = u.email;
        document.getElementById('user-role-edit').value = u.role;
        document.getElementById('user-activo-edit').checked = Boolean(u.activo);
        document.getElementById('user-pass-edit').value = '';
        document.getElementById('user-pass-conf-edit').value = '';
        abrirModalUser('modal-editar-usuario');
    }
</script>
@endpush
