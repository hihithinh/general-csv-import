<?php

namespace App\Helpers;

use Illuminate\Support\Str;

class StringHelper
{
    public static function wrapAndJoinCsvFields(array $fields)
    {
        $text = '';
        foreach ($fields as $field) {
            $text .= "「{$field}」";
        }

        return $text;
    }

    /**
     * @param $input
     * @return array
     */
    public static function createEncryptSearch($input): array
    {
        if ($input) {
            $input = Str::lower($input);
            $subs = [];
            $length = strlen($input);
            for ($i = 0; $i < $length; $i++) {
                for ($j = $i; $j < $length; $j++) {
                    $string = substr($input, $i, ($j - $i) + 1);
                    $subs[] = SecurityHelper::hash($string);
                }
            }

            return array_values($subs);
        }

        return [];
    }
}
