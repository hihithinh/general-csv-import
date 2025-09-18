<?php


namespace App\Helpers;


use Illuminate\Support\Arr;

class ValidatorHelper
{
    private static function requireRule($option)
    {
        $required = Arr::get($option, 'required', false);
        $requiredIf = Arr::get($option, 'required_if', null);
        $requiredWith = (array)Arr::get($option, 'required_with', []);
        $requiredWithout = (array)Arr::get($option, 'required_without', []);
        $requiredWithoutAll = (array)Arr::get($option, 'required_without_all', []);
        if (
            !$required
            && empty($requiredIf)
            && empty($requiredWith)
            && empty($requiredWithOut)
            && empty($requiredWithoutAll)
        ) {
            return ['nullable'];
        }

        $result = [];
        if (!empty($requiredIf)) {
            $result[] = "required_if:$requiredIf";
        }
        if (!empty($requiredWith)) {
            $result[] = 'required_with:' . implode(',', $requiredWith);
        }
        if (!empty($requiredWithout)) {
            $result[] = 'required_without:' . implode(',', $requiredWithout);
        }
        if (!empty($requiredWithoutAll)) {
            $result[] = 'required_without_all:' . implode(',', $requiredWithoutAll);
        }
        if (!empty($result)) {
            return $result;
        }

        return ['required'];
    }

    public static function nameRule(array $option = [])
    {
        $maxLength = Arr::get($option, 'max', 60);
        return [
            'bail',
            ...self::requireRule($option),
            "max:$maxLength",
        ];
    }

    public static function emailRule(array $option = [])
    {
        $minLength = Arr::get($option, 'min', 0);
        $maxLength = Arr::get($option, 'max', 255);
        $emailRegex =  "/^[a-z0-9!#$%&'*+=\/?^_`{|}~-]+(?:\.[a-z0-9!#$%&'*+=?^_`{|}~-]+)*@(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,})$/ix";
        return [
            'bail',
            ...self::requireRule($option),
            'email',
            "min:$minLength",
            "max:$maxLength",
            "regex:$emailRegex",
        ];
    }

    public static function dateOfBirthRule(array $option = [])
    {
        return [
            'bail',
            ...self::requireRule($option),
        ];
    }

    public static function standardDateRule(array $option = [])
    {
        return self::dateOfBirthRule($option);
    }

    public static function phoneRule(array $option = [])
    {
        return [
            'bail',
            ...self::requireRule($option),
            'min:' . (Arr::get($option, 'pbxNumber', false) ? 8 : 10),
            'max:12',
        ];
    }

    public static function numberRule(array $option = [])
    {
        $rules = [
            'bail',
            ...self::requireRule($option),
            'numeric',
        ];

        $min = Arr::get($option, 'min');
        if (!is_null($min)) {
            $rules[] = "min:$min";
        }

        $max = Arr::get($option, 'max');
        if (!is_null($max)) {
            $rules[] = "max:$max";
        }
        return $rules;
    }

    public static function imageRule(array $option = [])
    {
        return [
            'bail',
            ...self::requireRule($option),
            'file',
            'mimes:jpeg,bmp,png',
            'dimensions:min_width=100,min_height=100',
        ];
    }

    public static function descriptionRule(array $option = [])
    {
        return [
            'bail',
            ...self::requireRule($option),
        ];
    }

    public static function timeRule(array $option = [])
    {
        return [
            'bail',
            ...self::requireRule($option),
            'date_format:' . Arr::get($option, 'format', 'H:i'),
        ];
    }

    public static function booleanRule(array $option = [])
    {
        return [
            'bail',
            ...self::requireRule($option),
            'boolean'
        ];
    }

    public static function urlRule(array $option = [])
    {
        return [
            'bail',
            ...self::requireRule($option),
            'url'
        ];
    }

    public static function arrayRule(array $option = [])
    {
        $result = [
            'bail',
            ...self::requireRule($option),
            'array'
        ];

        $maxLength = Arr::get($option, 'max');
        if ($maxLength) {
            $result[] = "max:$maxLength";
        }

        $minLength = Arr::get($option, 'min');
        if ($minLength) {
            $result[] = "min:$minLength";
        }

        return $result;
    }

    public static function commissionContentRule(array $option = [])
    {
        $maxLength = Arr::get($option, 'max', 512);
        return [
            'bail',
            ...self::requireRule($option),
            "max:$maxLength"
        ];
    }

    public static function address(array $option = [])
    {
        $maxLength = Arr::get($option, 'max', 60);
        return [
            'bail',
            ...self::requireRule($option),
            "max:$maxLength",
        ];
    }

    public static function passwordRule(array $option = [])
    {
        $minLength = Arr::get($option, 'min', 8);
        $maxLength = Arr::get($option, 'max', 64);
        $result = [
            'bail',
            self::requireRule($option),
            "max:$maxLength",
            "min:$minLength",
            "string",
            "regex:/^([a-zA-Z0-9!_\/`()+-=$#@&~]+)$/ix",
        ];
        return $result;
    }
}
