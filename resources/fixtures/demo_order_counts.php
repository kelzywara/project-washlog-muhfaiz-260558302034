<?php

/**
 * Deterministic daily order-count fixture for the owner-only prediction demo.
 * It is deliberately stored outside the database and must never be used by reporting.
 *
 * @return array<int, int>
 */
return array_map(static function (int $day): int {
    $weekday = $day % 7;
    $weeklyDemand = [8, 10, 11, 12, 13, 16, 14][$weekday];
    $slowSeason = $day >= 55 && $day < 82 ? -3 : 0;
    $busyPeriod = $day >= 118 && $day < 151 ? 5 : 0;
    $gradualGrowth = intdiv($day, 45);
    $deterministicVariation = (($day * 17 + intdiv($day, 7) * 13) % 7) - 3;

    return max(1, $weeklyDemand + $slowSeason + $busyPeriod + $gradualGrowth + $deterministicVariation);
}, range(0, 179));
