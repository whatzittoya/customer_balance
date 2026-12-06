<?php

namespace App\Support;

use App\Models\ClientTheme;

/** The member balance as the store wants it shown: "Rp 250.000" or "250.000". */
class Balance
{
    public static function format(ClientTheme $theme, float $amount): string
    {
        $money = new Money();

        return $theme->balance_format === 'number' ? $money->format($amount, false) : $money->format($amount);
    }

    public static function signed(ClientTheme $theme, float $amount): string
    {
        return ($amount > 0 ? '+' : '') . self::format($theme, $amount);
    }
}
