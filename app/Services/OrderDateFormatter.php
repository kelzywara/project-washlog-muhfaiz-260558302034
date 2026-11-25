<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class OrderDateFormatter
{
    private const DISPLAY_TIMEZONE = 'Asia/Jakarta';

    public function formatReceivedAt(?CarbonInterface $timestamp): ?string
    {
        if ($timestamp === null) {
            return null;
        }

        return CarbonImmutable::instance($timestamp)
            ->shiftTimezone(self::DISPLAY_TIMEZONE)
            ->locale('id')
            ->translatedFormat('d F Y, H:i');
    }

    public function formatApplicationTimestamp(?CarbonInterface $timestamp): ?string
    {
        if ($timestamp === null) {
            return null;
        }

        return CarbonImmutable::instance($timestamp)
            ->setTimezone(self::DISPLAY_TIMEZONE)
            ->locale('id')
            ->translatedFormat('d F Y, H:i');
    }
}
