<?php

declare(strict_types=1);

namespace App\Security;

use App\Session\Session;

final class Csrf
{
    private const KEY = 'csrf_token';
    private const TOKEN_BYTES = 32;

    public static function token(): string
    {
        Session::start();
        $token = Session::get(self::KEY);

        if (!is_string($token) || strlen($token) !== self::TOKEN_BYTES * 2) {
            $token = self::generate();
            Session::set(self::KEY, $token);
        }

        return $token;
    }

    public static function validate(?string $token): bool
    {
        $expected = Session::get(self::KEY);

        return is_string($expected)
            && is_string($token)
            && $token !== ''
            && hash_equals($expected, $token);
    }

    public static function rotate(): void
    {
        Session::set(self::KEY, self::generate());
    }

    private static function generate(): string
    {
        return bin2hex(random_bytes(self::TOKEN_BYTES));
    }
}
