<?php

if (! function_exists('money')) {
    /** Amount with the bakery's currency, no decimals (TSh 12,500). */
    function money(float|int|string|null $amount): string
    {
        $currency = auth()->user()?->tenant?->currency ?? 'TSh';

        return $currency.' '.number_format((float) $amount, 0);
    }
}

if (! function_exists('qty')) {
    /** Quantity without trailing zeros (12.5, 3, 0.25). */
    function qty(float|int|string|null $n): string
    {
        $s = number_format((float) $n, 3, '.', ',');

        return rtrim(rtrim($s, '0'), '.');
    }
}
