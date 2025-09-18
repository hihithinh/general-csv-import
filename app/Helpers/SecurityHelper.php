<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;

class SecurityHelper
{
    /**
     * Encrypt
     * @param $value
     * @return string
     */
    public static function encrypt($value)
    {
        if (empty($value)) return null;
        return Crypt::encryptString($value);
    }

    /**
     * Decrypt
     * @param $payload
     * @return string
     */
    public static function decrypt($payload)
    {
        if (empty($payload)) return null;
        return Crypt::decryptString($payload);
    }

    /**
     * Hash value
     * @param $value
     * @return false|string
     */
    public static function hash($value)
    {
        return hash('sha256', $value);
    }

    /**
     * Check hash
     * @param $value
     * @param $hashedValue
     * @return bool
     */
    public static function checkHash($value, $hashedValue)
    {
        return hash_equals($hashedValue, hash('sha256', $value));
    }

    /**
     * Hash for password only
     * @param $value
     * @return false|string
     */
    public static function hashPassword($value)
    {
        return Hash::make($value);
    }

    /**
     * Check hash for password only
     * @param $value
     * @param $hashedValue
     * @return bool
     */
    public static function checkHashPassword($value, $hashedValue)
    {
        return Hash::check($value, $hashedValue);
    }
}
