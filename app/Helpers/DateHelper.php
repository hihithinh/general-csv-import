<?php

namespace App\Helpers;

use Illuminate\Support\Carbon;

class DateHelper
{
    /**
     * Try to parse date to Carbon instance
     * Use to check date format and parse date at same time
     *
     * @param string $date
     * @param array $fromFormats
     * @return \Carbon\Carbon|false|null
     * @throws \Exception
     */
    public static function tryToParseDateFromFormats(string $date, array $fromFormats)
    {
        if (empty($date)) {
            throw new \Exception('Date is not given');
        } elseif (empty($fromFormats)) {
            throw new \Exception('From format is not given');
        }

        $exception = null;
        foreach ($fromFormats as $format) {
            try {
                return Carbon::createFromFormat($format, $date);
            } catch (\Exception $e) {
                $exception = $e;
            }
        }
        throw $exception;
    }

    /**
     * @throws \Exception
     */
    public static function getTimePeriod(string $from, string $to, array $fromFormats)
    {
        $from = self::tryToParseDateFromFormats($from, $fromFormats);
        $to = self::tryToParseDateFromFormats($to, $fromFormats);

        return $from->toPeriod($to);
    }

    public static function optionalFormat($time, string $toFormat = 'c')
    {
        if (empty($time)) {
            return null;
        }
        if (! ($time instanceof Carbon)) {
            $time = Carbon::parse($time);
        }

        return $time->format($toFormat);
    }

    public static function convertToTimeZone(string $date, $timezone = "Asia/Tokyo")
    {
        $givenDt = new \DateTime($date, new \DateTimeZone(config('app.timezone')));

        $givenDt->setTimeZone(new \DateTimeZone($timezone));

        return $givenDt->format("Y-m-d H:i:s");
    }
}
