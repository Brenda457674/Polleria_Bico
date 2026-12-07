<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('bico.auth.title') }} - {{ __('bico.common.brand') }}</title>
    <x-favicons />
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #241226 0%, #3a203b 52%, #69321b 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #38251b;
        }
        .card {
            width: 100%;
            max-width: 420px;
            background: #fffaf3;
            border-radius: 18px;
            padding: 32px 28px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.35);
        }
        .brand {
            text-align: center;
            margin-bottom: 24px;
        }
        .brand img {
            height: 82px;
            width: auto;
            max-width: 100%;
            object-fit: contain;
            border-radius: 12px;
            margin: 0 auto 12px;
            display: block;
            box-shadow: 0 8px 20px rgba(58, 32, 59, 0.22);
        }
        .brand h1 {
            margin: 0;
            font-size: 24px;
            color: #3a203b;
        }
        .brand p {
            margin: 6px 0 0;
            color: #7c5844;
            font-size: 14px;
        }
        label {
            display: block;
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 6px;
            color: #4a2e1f;
        }
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #dfd0c0;
            border-radius: 10px;
            font-size: 15px;
            margin-bottom: 16px;
            background: #fff;
        }
        input:focus {
            outline: none;
            border-color: #d66b14;
            box-shadow: 0 0 0 3px rgba(214, 107, 20, 0.16);
        }
        .remember {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            color: #5d4335;
            margin-bottom: 20px;
        }
        button {
            width: 100%;
            padding: 13px;
            border: none;
            border-radius: 10px;
            background: #d66b14;
            color: #fff;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s ease;
        }
        button:hover {
            background: #b5540a;
        }
        .alert-error {
            background: #fde8e8;
            color: #9b1c1c;
            border: 1px solid #f8b4b4;
            border-radius: 10px;
            padding: 12px 14px;
            font-size: 14px;
            margin-bottom: 16px;
        }
        .alert-success {
            background: #def7ec;
            color: #03543f;
            border: 1px solid #84e1bc;
            border-radius: 10px;
            padding: 12px 14px;
            font-size: 14px;
            margin-bottom: 16px;
        }
        .links {
            margin-top: 20px;
            text-align: center;
            font-size: 13px;
        }
        .links a {
            color: #a94d08;
            text-decoration: none;
            font-weight: 600;
        }
        .links a:hover {
            text-decoration: underline;
        }
        .lang-bar {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 14px;
        }
        .lang-group {
            display: inline-flex;
            background: #f3ebe1;
            border: 1px solid #e2d3c2;
            border-radius: 999px;
            padding: 3px;
            gap: 2px;
        }
        .lang-btn {
            width: auto;
            padding: 5px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 800;
            background: transparent;
            color: #6b4c3b;
        }
        .lang-btn:hover {
            background: #fff;
        }
        .lang-btn.active {
            background: #382016;
            color: #ffb33f;
        }
    </style>
</head>
<body>
    <main class="card">
        <div class="lang-bar">
            <form method="POST" action="{{ route('locale.switch') }}" class="lang-group" aria-label="{{ __('bico.common.language_selector') }}">
                @csrf
                @foreach(\App\Support\LocaleManager::SUPPORTED as $code => $meta)
                    <button
                        type="submit"
                        name="locale"
                        value="{{ $code }}"
                        class="lang-btn {{ app()->getLocale() === $code ? 'active' : '' }}"
                        title="{{ $meta['name'] }}"
                    >
                        {{ $meta['short'] }}
                    </button>
                @endforeach
            </form>
        </div>

        <div class="brand">
            <img src="{{ asset('images/branding/logo-bico.png') }}" alt="{{ __('bico.common.brand') }}">
            <h1>{{ __('bico.common.brand') }}</h1>
            <p>{{ __('bico.auth.subtitle') }}</p>
        </div>

        @if(session('mensaje'))
            <div class="alert-success">{{ session('mensaje') }}</div>
        @endif

        @if($errors->any())
            <div class="alert-error">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.post') }}">
            @csrf

            <label for="email">{{ __('bico.auth.email') }}</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                placeholder="{{ __('bico.auth.email_placeholder') }}"
                required
                autofocus
                autocomplete="email"
            >

            <label for="password">{{ __('bico.auth.password') }}</label>
            <input
                id="password"
                type="password"
                name="password"
                placeholder="••••••••••••"
                required
                autocomplete="current-password"
            >

            <label class="remember">
                <input type="checkbox" name="remember" value="1">
                {{ __('bico.auth.remember') }}
            </label>

            <button type="submit">{{ __('bico.auth.submit') }}</button>
        </form>

        <div class="links">
            <a href="{{ route('cliente.index') }}">{{ __('bico.auth.back_to_menu') }}</a>
        </div>
    </main>
</body>
</html>
