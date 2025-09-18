<?php

namespace App\Helpers;

use App\Enums\ENumberTypeConverter;

class NumberHelper
{
    /**
     * Normalize a number that can return null
     *
     * @param numeric $value
     * @param ENumberTypeConverter $type
     */
    public static function normalize($value, $type = null)
    {
        // Defaul converting
        if (empty($type)) {
            $type = ENumberTypeConverter::NOTHING;
        }

        $strval = strval($value);
        switch ($type) {
            case ENumberTypeConverter::INT_CONVERTER:
                return (int) $strval;
            case ENumberTypeConverter::FLOOR_CONVERTER:
                return IntHelper::floor((float)$value);
            case ENumberTypeConverter::ROUND_CONVERTER_WITHOUT_DECIMAL:
                return IntHelper::round((float)$value, 0);
            case ENumberTypeConverter::CEIL_CONVERTER:
                return ceil($strval);
            case ENumberTypeConverter::FLOAT_CONVERTER:
                return (float) $strval;
        }

        return $value;
    }

    /**
     * Normalize a number that can return null
     *
     * @param numeric $value
     * @param ENumberTypeConverter $type
     */
    public static function normalizeWithNullableReturn($value, $type = null)
    {
        if ($value === null) {
            return null;
        }

        return self::normalize($value, $type);
    }
}
