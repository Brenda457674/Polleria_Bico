<?php

namespace App\Http\Controllers;

use App\Support\LocaleManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    public function update(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'locale' => ['required', 'string', Rule::in(array_keys(LocaleManager::SUPPORTED))],
        ]);

        $locale = LocaleManager::normalize($data['locale']);

        $request->session()->put(LocaleManager::SESSION_KEY, $locale);
        App::setLocale($locale);

        $cookie = LocaleManager::makeCookie($request, $locale);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'locale' => $locale,
            ])->withCookie($cookie);
        }

        return back()->withCookie($cookie);
    }
}
