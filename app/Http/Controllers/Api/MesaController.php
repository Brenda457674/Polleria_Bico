<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Mesa;
use Illuminate\Http\JsonResponse;

class MesaController extends Controller
{
    /** GET /api/mesas */
    public function index(): JsonResponse
    {
        $mesas = Mesa::where('activa', true)
            ->orderBy('numero')
            ->get()
            ->map(fn (Mesa $mesa) => [
                'id'        => (int) $mesa->id,
                'numero'    => (int) $mesa->numero,
                'codigo_qr' => $mesa->codigo_qr,
                'url_qr'    => url('/mesa/' . $mesa->codigo_qr),
                'activa'    => (bool) $mesa->activa,
            ]);

        return response()->json([
            'ok'    => true,
            'mesas' => $mesas->values(),
        ]);
    }
}
