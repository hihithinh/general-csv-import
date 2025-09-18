<?php

namespace App\Helpers;

class RequestHelper
{
    public static function boolValue($fieldName) {
        $val = request($fieldName);

        return $val === 'true' || $val === true;
    }
}
