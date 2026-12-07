<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('bico.admin.tables.print_page_title') }}</title>
    <x-favicons />
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 24px;
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #faf6f0;
            color: #24140d;
        }
        .toolbar {
            max-width: 1080px;
            margin: 0 auto 24px;
            padding: 16px 20px;
            background: #24140d;
            color: #fff;
            border-radius: 16px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .toolbar h1 {
            margin: 0;
            font-size: 18px;
            color: #ffb33f;
        }
        .toolbar p {
            margin: 4px 0 0;
            font-size: 12px;
            color: #f4dec4;
        }
        .actions {
            display: flex;
            gap: 10px;
        }
        .btn {
            padding: 10px 18px;
            border-radius: 10px;
            border: none;
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-print {
            background: #d66b14;
            color: #fff;
        }
        .btn-back {
            background: rgba(255, 255, 255, 0.14);
            color: #fff;
        }
        .grid {
            max-width: 1080px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        .qr-card {
            background: #fff;
            border: 2px solid #24140d;
            border-radius: 20px;
            padding: 24px 20px;
            text-align: center;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .brand {
            font-size: 13px;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #d66b14;
        }
        .mesa-title {
            margin: 6px 0 14px;
            font-size: 28px;
            font-weight: 800;
            color: #24140d;
        }
        .qr-box {
            display: inline-block;
            padding: 12px;
            border: 1px solid #e6d7c6;
            border-radius: 16px;
            background: #fff;
        }
        .instruccion {
            margin: 14px 0 6px;
            font-size: 14px;
            font-weight: 700;
            color: #24140d;
        }
        .codigo {
            font-family: Consolas, monospace;
            font-size: 12px;
            color: #7c5844;
        }
        .url {
            margin-top: 4px;
            font-size: 10px;
            color: #8c7060;
            word-break: break-all;
        }
        @media (max-width: 680px) {
            .grid { grid-template-columns: 1fr; }
        }
        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .toolbar { display: none; }
            .grid { gap: 14px; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div>
            <h1>{{ __('bico.admin.tables.print_header') }}</h1>
            <p>{{ __('bico.admin.tables.print_sub', ['url' => $baseUrl, 'count' => $mesas->count()]) }}</p>
        </div>
        <div class="actions">
            <a href="{{ route('admin.mesas.index', ['base' => $baseUrl]) }}" class="btn btn-back">← {{ __('bico.common.back') }}</a>
            <button type="button" onclick="window.print()" class="btn btn-print">{{ __('bico.admin.tables.print_now') }}</button>
        </div>
    </div>

    @if($mesas->isEmpty())
        <div style="max-width: 600px; margin: 40px auto; background: #fff; padding: 32px; border-radius: 16px; text-align: center;">
            {{ __('bico.admin.tables.print_empty') }}
        </div>
    @else
        <div class="grid">
            @foreach($mesas as $mesa)
                <article class="qr-card">
                    <img
                        src="{{ asset('images/branding/logo-bico.png') }}"
                        alt="{{ __('bico.common.brand') }}"
                        style="height: 60px; width: auto; object-fit: contain; border-radius: 10px; margin: 0 auto 8px; display: block;"
                    >
                    <h2 class="mesa-title">{{ __('bico.admin.tables.print_table_heading', ['num' => $mesa->numero]) }}</h2>
                    <div class="qr-box">
                        {!! $mesa->qr_svg !!}
                    </div>
                    <p class="instruccion">{{ __('bico.admin.tables.print_scan_instruction') }}</p>
                    <div class="codigo">{{ $mesa->codigo_qr }}</div>
                    <div class="url">{{ $mesa->url_qr }}</div>
                </article>
            @endforeach
        </div>
    @endif
</body>
</html>
