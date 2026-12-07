<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('bico.admin.panel_title')) · {{ __('bico.common.brand') }}</title>
    <x-favicons />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,700;9..144,800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background-color: #faf6f0;
            color: #2b1810;
        }
        .font-display {
            font-family: 'Fraunces', Georgia, serif;
        }
    </style>
    @stack('styles')
</head>
<body class="min-h-screen flex bg-[#faf6f0]">

    <!-- Backdrop móvil para el sidebar -->
    <div
        id="admin-sidebar-backdrop"
        onclick="cerrarSidebarAdmin()"
        class="hidden fixed inset-0 z-40 bg-black/50 backdrop-blur-xs lg:hidden"
    ></div>

    <!-- Barra lateral de navegación -->
    <aside
        id="admin-sidebar"
        class="fixed inset-y-0 left-0 z-50 w-68 -translate-x-full lg:translate-x-0 lg:static lg:inset-auto lg:shrink-0 bg-[#3a203b] text-amber-50 flex flex-col border-r border-amber-400/20 shadow-2xl lg:shadow-none transition-transform duration-300"
    >
        <div class="px-5 py-4 border-b border-white/10 flex items-center justify-between gap-3">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                <img
                    src="{{ asset('images/branding/logo-bico.png') }}"
                    alt="{{ __('bico.common.brand') }}"
                    class="h-11 w-auto object-contain rounded-lg border border-amber-300/25 shadow-xs shrink-0"
                >
                <div>
                    <span class="font-display text-lg font-extrabold text-amber-300 block leading-none">
                        {{ __('bico.common.brand') }}
                    </span>
                    <span class="text-[11px] uppercase tracking-widest text-amber-100/65">
                        {{ __('bico.admin.brand_subtitle') }}
                    </span>
                </div>
            </a>

            <button
                type="button"
                onclick="cerrarSidebarAdmin()"
                class="lg:hidden w-8 h-8 rounded-lg bg-white/10 text-amber-100 flex items-center justify-center font-bold cursor-pointer"
                aria-label="{{ __('bico.common.close') }}"
            >
                ✕
            </button>
        </div>

        @php
            $navItems = [
                ['route' => 'admin.dashboard', 'match' => 'admin.dashboard', 'icon' => '📊', 'label' => __('bico.admin.nav_dashboard')],
                ['route' => 'admin.pedidos.index', 'match' => 'admin.pedidos.*', 'icon' => '🧾', 'label' => __('bico.admin.nav_orders')],
                ['route' => 'admin.productos.index', 'match' => 'admin.productos.*', 'icon' => '🍗', 'label' => __('bico.admin.nav_products')],
                ['route' => 'admin.categorias.index', 'match' => 'admin.categorias.*', 'icon' => '🏷️', 'label' => __('bico.admin.nav_categories')],
                ['route' => 'admin.mesas.index', 'match' => 'admin.mesas.*', 'icon' => '🪑', 'label' => __('bico.admin.nav_tables')],
                ['route' => 'admin.users.index', 'match' => 'admin.users.*', 'icon' => '👥', 'label' => __('bico.admin.nav_users')],
            ];
        @endphp

        <nav class="flex-1 px-3.5 py-5 space-y-1.5 overflow-y-auto">
            <div class="px-3 pb-2 text-[11px] font-bold uppercase tracking-wider text-amber-200/50">
                {{ __('bico.admin.nav_section_business') }}
            </div>

            @foreach($navItems as $item)
                @php $activo = request()->routeIs($item['match']); @endphp
                <a
                    href="{{ route($item['route']) }}"
                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition {{ $activo ? 'bg-gradient-to-r from-[#d66b14] to-[#b85408] text-white shadow-md' : 'text-amber-100/80 hover:bg-white/10 hover:text-amber-300' }}"
                >
                    <span class="text-base">{{ $item['icon'] }}</span>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach

            <div class="pt-5 pb-2 px-3 text-[11px] font-bold uppercase tracking-wider text-amber-200/50">
                {{ __('bico.admin.nav_section_screens') }}
            </div>

            <a href="{{ route('cocina.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-medium text-amber-100/75 hover:bg-white/10 hover:text-amber-300 transition">
                <span>🔥</span>
                <span>{{ __('bico.admin.nav_kitchen') }}</span>
            </a>
            <a href="{{ route('llamador.index') }}" target="_blank" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-medium text-amber-100/75 hover:bg-white/10 hover:text-amber-300 transition">
                <span>📺</span>
                <span>{{ __('bico.admin.nav_caller') }}</span>
            </a>
            <a href="{{ route('cliente.index') }}" target="_blank" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-medium text-amber-100/75 hover:bg-white/10 hover:text-amber-300 transition">
                <span>📱</span>
                <span>{{ __('bico.admin.nav_client_menu') }}</span>
            </a>
        </nav>

        <div class="p-4 border-t border-white/10 bg-black/20">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-9 h-9 rounded-full bg-amber-400/20 border border-amber-400/40 text-amber-300 flex items-center justify-center font-extrabold text-sm">
                    {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <div class="text-sm font-bold text-white truncate">{{ auth()->user()->name }}</div>
                    <div class="text-[11px] text-amber-300/80 uppercase font-bold tracking-wider">{{ __('bico.roles.' . auth()->user()->role) }}</div>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="w-full py-2 px-3 rounded-xl bg-red-600/90 hover:bg-red-700 text-white text-xs font-bold transition cursor-pointer"
                >
                    {{ __('bico.common.logout') }}
                </button>
            </form>
        </div>
    </aside>

    <!-- Columna principal -->
    <div class="flex-1 min-w-0 flex flex-col">
        <!-- Header superior -->
        <header class="sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-amber-900/10 px-4 sm:px-6 lg:px-8 py-3.5 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <button
                    type="button"
                    onclick="abrirSidebarAdmin()"
                    class="lg:hidden w-10 h-10 rounded-xl bg-[#24140d] text-amber-300 flex items-center justify-center text-lg cursor-pointer shrink-0"
                    aria-label="Menu"
                >
                    ☰
                </button>
                <div class="min-w-0">
                    <h1 class="font-display text-lg sm:text-2xl font-bold text-[#2b1810] truncate">
                        @yield('header_title', __('bico.admin.panel_title'))
                    </h1>
                    @hasSection('header_subtitle')
                        <p class="text-xs sm:text-sm text-stone-500 truncate">@yield('header_subtitle')</p>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <x-language-selector variant="light" />
                @yield('header_actions')
            </div>
        </header>

        <!-- Contenido -->
        <main class="flex-1 px-4 sm:px-6 lg:px-8 py-6 max-w-[1440px] w-full mx-auto space-y-6">
            @if(session('mensaje'))
                <div class="rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3.5 text-sm font-semibold flex items-center gap-2.5 shadow-xs">
                    <span>✅</span>
                    <span>{{ session('mensaje') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="rounded-2xl bg-red-50 border border-red-200 text-red-900 px-4 py-3.5 text-sm font-medium shadow-xs">
                    <div class="font-bold mb-1">⚠️ {{ __('bico.common.review_fields') }}</div>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <script>
        function abrirSidebarAdmin() {
            document.getElementById('admin-sidebar')?.classList.remove('-translate-x-full');
            document.getElementById('admin-sidebar-backdrop')?.classList.remove('hidden');
        }

        function cerrarSidebarAdmin() {
            document.getElementById('admin-sidebar')?.classList.add('-translate-x-full');
            document.getElementById('admin-sidebar-backdrop')?.classList.add('hidden');
        }
    </script>
    @stack('scripts')
</body>
</html>
