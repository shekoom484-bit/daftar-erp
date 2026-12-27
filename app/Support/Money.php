<?php

namespace App\Support;

/**
 * Money is stored as integer piastres (EGP minor units) everywhere.
 * Floats are never used for amounts, so totals always reconcile exactly.
 */
final class Money
{
    public static function format(int $cents, bool $withCurrency = true): string
    {
        $formatted = number_format($cents / 100, 2, '.', ',');

        return $withCurrency ? $formatted.' EGP' : $formatted;
    }

    /** Parse a user typed amount such as "1,250.5" into piastres. */
    public static function parse(string|int|float|null $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        $clean = str_replace([',', ' ', 'EGP', 'egp'], '', (string) $value);

        return (int) round(((float) $clean) * 100);
    }
}
