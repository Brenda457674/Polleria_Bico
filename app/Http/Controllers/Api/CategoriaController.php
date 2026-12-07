<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use Illuminate\Http\JsonResponse;

class CategoriaController extends Controller
{
    /** GET /api/categorias */
    public function index(): JsonResponse
    {
        $categorias = Categoria::where('activo', true)
            ->orderBy('id')
            ->get(['id', 'nombre', 'activo']);

        return response()->json([
            'ok'         => true,
            'categorias' => $categorias,
        ]);
    }
}
