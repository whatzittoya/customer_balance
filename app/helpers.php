<?php

use Illuminate\Support\HtmlString;

if (!function_exists('brand')) {
    /** Brand mark: the first word plain, the rest in the accent colour. */
    function brand(?string $name = null): HtmlString
    {
        $parts = explode(' ', trim((string) ($name ?? config('pointmember.name'))), 2);

        return new HtmlString(e($parts[0]) . (isset($parts[1]) ? ' <span>' . e($parts[1]) . '</span>' : ''));
    }
}

if (!function_exists('money')) {
    function money(): \App\Support\Money
    {
        static $m = null;

        return $m ??= new \App\Support\Money();
    }
}
