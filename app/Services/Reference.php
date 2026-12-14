<?php

namespace App\Services;

/** Human readable numbers per bakery: GRN-00001, BAT-00001, DSP-00001, SAL-00001, INV-00001. */
class Reference
{
    public static function next(string $modelClass, string $prefix): string
    {
        // withoutGlobalScope('issued'): proformas and cancelled invoices still use up their number.
        $last = $modelClass::query()->withoutGlobalScope('issued')->lockForUpdate()->latest('id')->value('reference');
        $n = $last ? ((int) preg_replace('/\D/', '', $last)) + 1 : 1;

        return $prefix.'-'.str_pad((string) $n, 5, '0', STR_PAD_LEFT);
    }
}
