<?php

namespace App\Helpers;

use Illuminate\Support\Arr;

class CsvHelper
{
    public static function getCsvHeaders(int $csvType)
    {
        // Get selected type CSV config to validate csv structure
        $config = config("import.$csvType");
        throw_if(
            empty($config),
            new \Exception(
                "Select type ($csvType) is not configured"
            )
        );

        return collect((array) Arr::get($config, 'validate'))
            ->sortBy('position')
            ->pluck('text')
            ->toArray();
    }
}
