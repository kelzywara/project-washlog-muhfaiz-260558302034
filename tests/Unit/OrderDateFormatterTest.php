<?php

use App\Services\OrderDateFormatter;
use Carbon\CarbonImmutable;

it('formats database-local received timestamps as Jakarta time without shifting their clock twice', function () {
    $formatter = app(OrderDateFormatter::class);
    $databaseTimestamp = CarbonImmutable::parse('2026-11-19 10:45:00', 'UTC');

    expect($formatter->formatReceivedAt($databaseTimestamp))
        ->toBe('19 November 2026, 10:45')
        ->and($formatter->formatReceivedAt($databaseTimestamp))
        ->toBe('19 November 2026, 10:45')
        ->and($databaseTimestamp->format('H:i'))
        ->toBe('10:45');
});

it('converts application-generated UTC timestamps to Jakarta time once', function () {
    $formatter = app(OrderDateFormatter::class);
    $applicationTimestamp = CarbonImmutable::parse('2026-11-19 03:45:00', 'UTC');

    expect($formatter->formatApplicationTimestamp($applicationTimestamp))
        ->toBe('19 November 2026, 10:45')
        ->and($applicationTimestamp->format('H:i'))
        ->toBe('03:45');
});

it('returns no formatted value for a missing optional timestamp', function () {
    $formatter = app(OrderDateFormatter::class);

    expect($formatter->formatReceivedAt(null))->toBeNull()
        ->and($formatter->formatApplicationTimestamp(null))->toBeNull();
});
