<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoriaController extends Controller
{
    public function index(): View
    {
        $categorias = Categoria::withCount('productos')
            ->orderBy('id')
            ->get();

        return view('admin.categorias.index', compact('categorias'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:80', Rule::unique('categorias', 'nombre')],
            'activo' => ['nullable', 'boolean'],
        ], [
            'nombre.required' => __('bico.admin.categories.err_name_required'),
            'nombre.unique' => __('bico.admin.categories.err_name_unique'),
        ]);

        Categoria::create([
            'nombre' => trim($data['nombre']),
            'activo' => $request->boolean('activo', true),
        ]);

        return redirect()
            ->route('admin.categorias.index')
            ->with('mensaje', __('bico.admin.categories.msg_created'));
    }

    public function update(Request $request, Categoria $categoria): RedirectResponse
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:80', Rule::unique('categorias', 'nombre')->ignore($categoria->id)],
            'activo' => ['nullable', 'boolean'],
        ], [
            'nombre.required' => __('bico.admin.categories.err_name_required'),
            'nombre.unique' => __('bico.admin.categories.err_name_unique_other'),
        ]);

        $categoria->update([
            'nombre' => trim($data['nombre']),
            'activo' => $request->boolean('activo'),
        ]);

        return redirect()
            ->route('admin.categorias.index')
            ->with('mensaje', __('bico.admin.categories.msg_updated'));
    }

    public function toggle(Categoria $categoria): RedirectResponse
    {
        $categoria->activo = ! $categoria->activo;
        $categoria->save();

        $estado = $categoria->activo
            ? __('bico.admin.categories.state_activated')
            : __('bico.admin.categories.state_deactivated');

        return redirect()
            ->route('admin.categorias.index')
            ->with('mensaje', __('bico.admin.categories.msg_toggled', [
                'name' => $categoria->nombre,
                'state' => $estado,
            ]));
    }
}
