<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;

class LocaleManager
{
    public const DEFAULT_LOCALE = 'es';

    public const COOKIE_NAME = 'bico_locale';

    public const SESSION_KEY = 'app_locale';

    /**
     * @var array<string, array{code: string, name: string, short: string, flag: string}>
     */
    public const SUPPORTED = [
        'es' => ['code' => 'es', 'name' => 'Español', 'short' => 'ES', 'flag' => '🇵🇪'],
        'en' => ['code' => 'en', 'name' => 'English', 'short' => 'EN', 'flag' => '🇺🇸'],
        'pt' => ['code' => 'pt', 'name' => 'Português', 'short' => 'PT', 'flag' => '🇧🇷'],
    ];

    public static function isSupported(?string $locale): bool
    {
        return is_string($locale) && array_key_exists($locale, self::SUPPORTED);
    }

    public static function normalize(?string $locale): string
    {
        if (! is_string($locale)) {
            return self::DEFAULT_LOCALE;
        }

        $clean = strtolower(trim($locale));
        if (self::isSupported($clean)) {
            return $clean;
        }

        $prefix = substr($clean, 0, 2);

        return self::isSupported($prefix) ? $prefix : self::DEFAULT_LOCALE;
    }

    public static function resolve(Request $request): string
    {
        $queryLocale = $request->query('lang');
        if (is_string($queryLocale) && self::isSupported(strtolower(trim($queryLocale)))) {
            $resolved = strtolower(trim($queryLocale));
            $request->session()->put(self::SESSION_KEY, $resolved);

            return $resolved;
        }

        $sessionLocale = $request->session()->get(self::SESSION_KEY);
        if (self::isSupported($sessionLocale)) {
            return $sessionLocale;
        }

        $cookieLocale = $request->cookie(self::COOKIE_NAME);
        if (self::isSupported($cookieLocale)) {
            $request->session()->put(self::SESSION_KEY, $cookieLocale);

            return $cookieLocale;
        }

        return self::normalize((string) config('app.locale', self::DEFAULT_LOCALE));
    }

    public static function makeCookie(Request $request, string $locale): Cookie
    {
        return cookie(
            name: self::COOKIE_NAME,
            value: self::normalize($locale),
            minutes: 60 * 24 * 30,
            path: '/',
            domain: null,
            secure: $request->isSecure(),
            httpOnly: true,
            raw: false,
            sameSite: 'lax',
        );
    }

    public static function catalogCategoria(?string $nombre): string
    {
        if ($nombre === null || $nombre === '') {
            return '';
        }

        $slug = Str::slug($nombre);
        $key = "catalog.categories.{$slug}";
        $translated = __($key);

        return $translated !== $key ? $translated : $nombre;
    }

    public static function catalogProducto(?string $nombre): string
    {
        if ($nombre === null || $nombre === '') {
            return '';
        }

        $slug = Str::slug($nombre);
        $key = "catalog.products.{$slug}.name";
        $translated = __($key);

        return $translated !== $key ? $translated : $nombre;
    }

    public static function catalogDescripcion(?string $nombreProducto, ?string $descripcionOriginal): string
    {
        if ($nombreProducto !== null && $nombreProducto !== '') {
            $slug = Str::slug($nombreProducto);
            $key = "catalog.products.{$slug}.description";
            $translated = __($key);

            if ($translated !== $key) {
                return $translated;
            }
        }

        return $descripcionOriginal ?: __('bico.client.default_product_desc');
    }
}
