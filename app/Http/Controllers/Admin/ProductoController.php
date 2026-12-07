<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductoController extends Controller
{
    public function index(Request $request): View
    {
        $query = Producto::with('categoria')->orderBy('categoria_id')->orderBy('id');

        if ($request->filled('categoria_id')) {
            $query->where('categoria_id', (int) $request->query('categoria_id'));
        }

        if ($request->filled('buscar')) {
            $buscar = trim((string) $request->query('buscar'));
            $query->where('nombre', 'like', "%{$buscar}%");
        }

        if ($request->filled('estado')) {
            if ($request->query('estado') === 'disponible') {
                $query->where('disponible', true);
            } elseif ($request->query('estado') === 'inactivo') {
                $query->where('disponible', false);
            }
        }

        $productos = $query->get();
        $categorias = Categoria::orderBy('nombre')->get();

        return view('admin.productos.index', compact('productos', 'categorias'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'categoria_id' => ['required', 'integer', Rule::exists('categorias', 'id')],
            'nombre' => ['required', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'precio' => ['required', 'numeric', 'min:0.10', 'max:9999.99'],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'disponible' => ['nullable', 'boolean'],
        ], [
            'categoria_id.required' => __('bico.admin.products.err_category_required'),
            'nombre.required' => __('bico.admin.products.err_name_required'),
            'precio.required' => __('bico.admin.products.err_price_required'),
            'precio.min' => __('bico.admin.products.err_price_min'),
            'imagen.image' => __('bico.admin.products.err_image_invalid'),
            'imagen.max' => __('bico.admin.products.err_image_max'),
        ]);

        $rutaImagen = null;
        if ($request->hasFile('imagen')) {
            $rutaImagen = $request->file('imagen')->store('productos', 'public');
        }

        Producto::create([
            'categoria_id' => (int) $data['categoria_id'],
            'nombre' => trim($data['nombre']),
            'descripcion' => isset($data['descripcion']) ? trim($data['descripcion']) : null,
            'precio' => round((float) $data['precio'], 2),
            'imagen' => $rutaImagen,
            'disponible' => $request->boolean('disponible', true),
        ]);

        return redirect()
            ->route('admin.productos.index')
            ->with('mensaje', __('bico.admin.products.msg_created'));
    }

    public function update(Request $request, Producto $producto): RedirectResponse
    {
        $data = $request->validate([
            'categoria_id' => ['required', 'integer', Rule::exists('categorias', 'id')],
            'nombre' => ['required', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'precio' => ['required', 'numeric', 'min:0.10', 'max:9999.99'],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'disponible' => ['nullable', 'boolean'],
            'quitar_imagen' => ['nullable', 'boolean'],
        ], [
            'categoria_id.required' => __('bico.admin.products.err_category_required'),
            'nombre.required' => __('bico.admin.products.err_name_required'),
            'precio.required' => __('bico.admin.products.err_price_required'),
            'precio.min' => __('bico.admin.products.err_price_min'),
            'imagen.image' => __('bico.admin.products.err_image_invalid'),
            'imagen.max' => __('bico.admin.products.err_image_max'),
        ]);

        $rutaImagen = $producto->imagen;

        if ($request->boolean('quitar_imagen')) {
            $this->eliminarImagenSubida($producto->imagen);
            $rutaImagen = null;
        }

        if ($request->hasFile('imagen')) {
            $this->eliminarImagenSubida($producto->imagen);
            $rutaImagen = $request->file('imagen')->store('productos', 'public');
        }

        $producto->update([
            'categoria_id' => (int) $data['categoria_id'],
            'nombre' => trim($data['nombre']),
            'descripcion' => isset($data['descripcion']) ? trim($data['descripcion']) : null,
            'precio' => round((float) $data['precio'], 2),
            'imagen' => $rutaImagen,
            'disponible' => $request->boolean('disponible'),
        ]);

        return redirect()
            ->route('admin.productos.index')
            ->with('mensaje', __('bico.admin.products.msg_updated'));
    }

    public function toggle(Producto $producto): RedirectResponse
    {
        $producto->disponible = ! $producto->disponible;
        $producto->save();

        $estado = $producto->disponible
            ? __('bico.admin.categories.state_activated')
            : __('bico.admin.categories.state_deactivated');

        return redirect()
            ->route('admin.productos.index')
            ->with('mensaje', __('bico.admin.products.msg_toggled', [
                'name' => $producto->nombre,
                'state' => $estado,
            ]));
    }

    private function eliminarImagenSubida(?string $ruta): void
    {
        if (! empty($ruta) && Str::startsWith($ruta, 'productos/')) {
            Storage::disk('public')->delete($ruta);
        }
    }
}
