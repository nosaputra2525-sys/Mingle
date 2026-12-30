<?php

namespace App\Services;

/** Kode acak 16 karakter dari 31 simbol (tanpa I, L, O, 0, 1): sekitar 80 bit entropi. */
final class OrderCodeGenerator
{
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    private const TOKEN_LENGTH = 16;

    public static function make(): string
    {
        $max = strlen(self::ALPHABET) - 1;
        $code = '';
        for ($i = 0; $i < self::TOKEN_LENGTH; $i++) {
            $code .= self::ALPHABET[random_int(0, $max)];
        }

        return 'MNG-'.$code;
    }

    public static function isValid(string $code): bool
    {
        return (bool) preg_match('/^MNG-['.self::ALPHABET.']{'.self::TOKEN_LENGTH.'}$/', $code);
    }
}
