<?php

namespace App\Helpers;

use Illuminate\Support\Carbon;

class IntHelper
{
    /**
     * Try to convert to integer.
     * This function is usefull to calculation in FInanceFormula
     *
     * @param float $value
     */
    public static function floor($value, $nullableReturn = false)
    {
        if ($value === null && $nullableReturn) return null;

        return floor(strval($value));
    }

    /**
     * Try to convert to integer with round function.
     * This function is usefull to calculation in FInanceFormula
     *
     * @param float $value
     */
    public static function round($value, int $precision = 0)
    {
        return round(strval($value), $precision);
    }
}
