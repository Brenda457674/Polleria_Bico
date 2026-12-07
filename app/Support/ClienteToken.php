<?php

namespace App\Support;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

class ClienteToken
{
    public const COOKIE_NAME = 'bico_cliente_token';

    public const SESSION_KEY = 'cliente_token';

    public static function resolve(Request $request): string
    {
        $sessionToken = $request->session()->get(self::SESSION_KEY);
        if (is_string($sessionToken) && self::isValid($sessionToken)) {
            return $sessionToken;
        }

        $cookieToken = $request->cookie(self::COOKIE_NAME);
        if (is_string($cookieToken) && self::isValid($cookieToken)) {
            $request->session()->put(self::SESSION_KEY, $cookieToken);

            return $cookieToken;
        }

        $nuevo = bin2hex(random_bytes(24));
        $request->session()->put(self::SESSION_KEY, $nuevo);

        return $nuevo;
    }

    public static function makeCookie(Request $request, string $token): Cookie
    {
        return cookie(
            name: self::COOKIE_NAME,
            value: $token,
            minutes: 60 * 24,
            path: '/',
            domain: null,
            secure: $request->isSecure(),
            httpOnly: true,
            raw: false,
            sameSite: 'lax',
        );
    }

    private static function isValid(string $token): bool
    {
        return (bool) preg_match('/^[a-f0-9]{48,64}$/', $token);
    }
}
