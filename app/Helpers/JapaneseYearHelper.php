<?php

namespace App\Helpers;

class JapaneseYearHelper
{
    /**
     * Get Japanese year from international year
     */
    public static function getJapaneseYear(int $year)
    {
        $yearsConfig = config('app.japanese_year_names', null);
        if (empty($yearsConfig)) {
            return $year;
        }

        // Sort desc by year
        krsort($yearsConfig);

        foreach ($yearsConfig as $firstYear => $basename) {
            if ($year < $firstYear) {
                continue;
            }

            $number = $year - $firstYear + 1;
            if ($year == 2019) {
                $number = '元';
            } // special

            return (__('viewing.japanese_year', [
                'basename' => $basename,
                'number'   => $number,
            ]));
        }

        return $year;
    }
}
