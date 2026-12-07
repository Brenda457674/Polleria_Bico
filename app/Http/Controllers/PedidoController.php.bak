<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Mesa;
use App\Support\QrCodeSvg;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MesaController extends Controller
{
    public function index(Request $request): View
    {
        $baseUrl = $this->resolverBaseUrl($request);
        $mesas = Mesa::withCount('pedidos')->orderBy('numero')->get()->map(function (Mesa $mesa) use ($baseUrl) {
            $urlQr = $baseUrl . '/mesa/' . $mesa->codigo_qr;
            $mesa->setAttribute('url_qr', $urlQr);
            $mesa->setAttribute('qr_svg', QrCodeSvg::generate($urlQr, 176, 2));

            return $mesa;
        });

        $siguienteNumero = ((int) Mesa::max('numero')) + 1;
        $codigoSugerido = 'BICO-MESA-' . str_pad((string) $siguienteNumero, 2, '0', STR_PAD_LEFT);

        return view('admin.mesas.index', compact('mesas', 'baseUrl', 'siguienteNumero', 'codigoSugerido'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'numero' => ['required', 'integer', 'min:1', 'max:999', Rule::unique('mesas', 'numero')],
            'codigo_qr' => ['nullable', 'string', 'max:120', 'alpha_dash', Rule::unique('mesas', 'codigo_qr')],
            'activa' => ['nullable', 'boolean'],
        ], [
            'numero.required' => __('bico.admin.tables.err_number_required'),
            'numero.unique' => __('bico.admin.tables.err_number_unique'),
            'codigo_qr.unique' => __('bico.admin.tables.err_qr_unique'),
            'codigo_qr.alpha_dash' => __('bico.admin.tables.err_qr_alpha_dash'),
        ]);

        $codigo = ! empty($data['codigo_qr'])
            ? Str::upper(trim($data['codigo_qr']))
            : 'BICO-MESA-' . str_pad((string) $data['numero'], 2, '0', STR_PAD_LEFT);

        if (Mesa::where('codigo_qr', $codigo)->exists()) {
            return back()->withInput()->withErrors([
                'codigo_qr' => __('bico.admin.tables.err_qr_generated_exists'),
            ]);
        }

        Mesa::create([
            'numero' => (int) $data['numero'],
            'codigo_qr' => $codigo,
            'activa' => $request->boolean('activa', true),
        ]);

        return redirect()
            ->route('admin.mesas.index')
            ->with('mensaje', __('bico.admin.tables.msg_created', ['num' => $data['numero']]));
    }

    public function update(Request $request, Mesa $mesa): RedirectResponse
    {
        $data = $request->validate([
            'numero' => ['required', 'integer', 'min:1', 'max:999', Rule::unique('mesas', 'numero')->ignore($mesa->id)],
            'codigo_qr' => ['required', 'string', 'max:120', 'alpha_dash', Rule::unique('mesas', 'codigo_qr')->ignore($mesa->id)],
            'activa' => ['nullable', 'boolean'],
        ], [
            'numero.unique' => __('bico.admin.tables.err_number_unique_other'),
            'codigo_qr.unique' => __('bico.admin.tables.err_qr_unique_other'),
            'codigo_qr.alpha_dash' => __('bico.admin.tables.err_qr_alpha_dash'),
        ]);

        $mesa->update([
            'numero' => (int) $data['numero'],
            'codigo_qr' => Str::upper(trim($data['codigo_qr'])),
            'activa' => $request->boolean('activa'),
        ]);

        return redirect()
            ->route('admin.mesas.index')
            ->with('mensaje', __('bico.admin.tables.msg_updated', ['num' => $mesa->numero]));
    }

    public function toggle(Mesa $mesa): RedirectResponse
    {
        $mesa->activa = ! $mesa->activa;
        $mesa->save();

        $estado = $mesa->activa
            ? __('bico.admin.categories.state_activated')
            : __('bico.admin.categories.state_deactivated');

        return redirect()
            ->route('admin.mesas.index')
            ->with('mensaje', __('bico.admin.tables.msg_toggled', [
                'num' => $mesa->numero,
                'state' => $estado,
            ]));
    }

    public function descargarQr(Request $request, Mesa $mesa): Response
    {
        $baseUrl = $this->resolverBaseUrl($request);
        $urlQr = $baseUrl . '/mesa/' . $mesa->codigo_qr;
        $svg = QrCodeSvg::generate($urlQr, 480, 4);
        $filename = Str::slug($mesa->codigo_qr) . '.svg';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function imprimir(Request $request): View
    {
        $baseUrl = $this->resolverBaseUrl($request);
        $mesas = Mesa::where('activa', true)->orderBy('numero')->get()->map(function (Mesa $mesa) use ($baseUrl) {
            $urlQr = $baseUrl . '/mesa/' . $mesa->codigo_qr;
            $mesa->setAttribute('url_qr', $urlQr);
            $mesa->setAttribute('qr_svg', QrCodeSvg::generate($urlQr, 260, 3));

            return $mesa;
        });

        return view('admin.mesas.imprimir', compact('mesas', 'baseUrl'));
    }

    private function resolverBaseUrl(Request $request): string
    {
        $raw = trim((string) $request->query('base', ''));
        if ($raw !== '' && filter_var($raw, FILTER_VALIDATE_URL)) {
            $scheme = parse_url($raw, PHP_URL_SCHEME);
            if (in_array($scheme, ['http', 'https'], true)) {
                return rtrim($raw, '/');
            }
        }

        return rtrim($request->getSchemeAndHttpHost(), '/');
    }
}
