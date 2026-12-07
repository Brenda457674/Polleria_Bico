<?php

namespace App\Http\Middleware;

use App\Support\LocaleManager;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Aplica el idioma preferido del usuario desde sesión, cookie o configuración por defecto.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = LocaleManager::resolve($request);

        App::setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
