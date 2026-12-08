<?php

namespace App\Services;

use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

class OrderForecastManager
{
    private const DISPLAY_TIMEZONE = 'Asia/Jakarta';

    private const MAX_HISTORY_DAYS = 365;

    private const MINIMUM_HISTORY_DAYS = 90;

    private const MINIMUM_TRAINING_SAMPLES = 56;

    private const MINIMUM_EVALUATION_SAMPLES = 14;

    private const LAG_DAYS = 7;

    private const REGULARIZATION = 4.0;

    public function __construct(private readonly RegularizedLinearRegression $model) {}

    /**
     * @return array{
     *     mode: 'machine_learning'|'statistical_estimate',
     *     source: string,
     *     method: string,
     *     historyOrderCount: int,
     *     historyDayCount: int,
     *     historyStartDate: ?string,
     *     historyEndDate: ?string,
     *     trainingSamples: int,
     *     evaluationSamples: int,
     *     trainingEndDate: ?string,
     *     evaluationStartDate: ?string,
     *     modelMae: ?float,
     *     baselineMae: ?float,
     *     forecast: array<int, array{date: string, label: string, count: int}>,
     *     forecastTotal: int,
     *     historical: array<int, array{date: string, label: string, count: int}>,
     *     lastCalculatedAt: string,
     *     fallbackReason: ?string
     * }
     */
    public function forecast(string $mode = 'operational'): array
    {
        $today = CarbonImmutable::now(self::DISPLAY_TIMEZONE)->startOfDay();
        abort_unless(in_array($mode, ['operational', 'demo'], true), 404);

        if ($mode === 'demo') {
            return Cache::remember(
                'washlog:owner-order-forecast:demo:v1:'.$today->toDateString(),
                now()->addMinutes(15),
                fn (): array => $this->buildDemoForecast($today),
            );
        }

        $signature = Order::query()
            ->selectRaw('COUNT(*) as order_count, MAX(id) as maximum_id, MAX(updated_at) as latest_update, MAX(received_at) as latest_received_at')
            ->first();
        $cacheSignature = hash('sha256', implode('|', [
            $today->toDateString(),
            (string) $signature->order_count,
            (string) $signature->maximum_id,
            (string) $signature->latest_update,
            (string) $signature->latest_received_at,
            (string) config('app.timezone', 'UTC'),
        ]));

        return Cache::remember(
            'washlog:owner-order-forecast:operational:v1:'.$cacheSignature,
            now()->addMinutes(15),
            fn (): array => $this->buildForecast($today),
        );
    }

    private function buildDemoForecast(CarbonImmutable $today): array
    {
        /** @var array<int, int> $dailyCounts */
        $dailyCounts = require resource_path('fixtures/demo_order_counts.php');
        $historyDayCount = count($dailyCounts);
        $splitIndex = (int) floor($historyDayCount * 0.8);
        $trainingRows = $this->trainingRows($dailyCounts, $splitIndex, $today);
        $coefficients = $this->model->fit($trainingRows, self::REGULARIZATION);
        $evaluationRows = $historyDayCount - $splitIndex;
        [$modelMae, $baselineMae] = $this->evaluate(
            $dailyCounts,
            $splitIndex,
            $coefficients,
            $this->lagScale(array_slice($dailyCounts, 0, $splitIndex)),
            $today,
        );
        $forecast = $this->machineLearningForecast($dailyCounts, $today, $this->model->fit(
            $this->trainingRows($dailyCounts, $historyDayCount, $today),
            self::REGULARIZATION,
        ));

        return [
            'mode' => 'machine_learning',
            'source' => 'SIMULASI — BUKAN DATA TRANSAKSI ASLI',
            'method' => 'Regresi Linear Ridge (regularisasi L2), fitur kalender dan lag 7 hari',
            'historyOrderCount' => array_sum($dailyCounts),
            'historyDayCount' => $historyDayCount,
            'historyStartDate' => $today->subDays($historyDayCount)->toDateString(),
            'historyEndDate' => $today->subDay()->toDateString(),
            'trainingSamples' => count($this->trainingRows($dailyCounts, $historyDayCount, $today)),
            'evaluationSamples' => $evaluationRows,
            'trainingEndDate' => $today->subDays($historyDayCount - $splitIndex + 1)->toDateString(),
            'evaluationStartDate' => $today->subDays($evaluationRows)->toDateString(),
            'modelMae' => $modelMae,
            'baselineMae' => $baselineMae,
            'forecast' => $forecast,
            'forecastTotal' => array_sum(array_column($forecast, 'count')),
            'historical' => $this->historicalChart($dailyCounts, $today),
            'lastCalculatedAt' => CarbonImmutable::now(self::DISPLAY_TIMEZONE)
                ->locale('id')
                ->translatedFormat('d F Y, H:i').' WIB',
            'fallbackReason' => null,
        ];
    }

    private function buildForecast(CarbonImmutable $today): array
    {
        $dailyCounts = $this->loadDailyCounts($today);
        $historyDayCount = count($dailyCounts);
        $historyOrderCount = array_sum($dailyCounts);
        $splitIndex = (int) floor($historyDayCount * 0.8);
        $trainingRows = $this->trainingRows($dailyCounts, $splitIndex, $today);
        $evaluationRows = max(0, $historyDayCount - $splitIndex);
        $trainingEndDate = $splitIndex > 0
            ? $today->subDays($historyDayCount - $splitIndex + 1)->toDateString()
            : null;
        $evaluationStartDate = $evaluationRows > 0
            ? $today->subDays($evaluationRows)->toDateString()
            : null;

        $isReadyForMachineLearning = $historyDayCount >= self::MINIMUM_HISTORY_DAYS
            && count($trainingRows) >= self::MINIMUM_TRAINING_SAMPLES
            && $evaluationRows >= self::MINIMUM_EVALUATION_SAMPLES;
        $modelCoefficients = null;
        $modelMae = null;
        $baselineMae = null;
        $fallbackReason = null;

        if ($isReadyForMachineLearning) {
            try {
                $modelCoefficients = $this->model->fit($trainingRows, self::REGULARIZATION);
                [$modelMae, $baselineMae] = $this->evaluate(
                    $dailyCounts,
                    $splitIndex,
                    $modelCoefficients,
                    $this->lagScale(array_slice($dailyCounts, 0, $splitIndex)),
                    $today,
                );
            } catch (RuntimeException) {
                $modelCoefficients = null;
                $fallbackReason = 'Parameter model belum stabil untuk pola data yang tersedia.';
            }
        } else {
            $fallbackReason = sprintf(
                'Model membutuhkan sedikitnya %d hari kalender, %d sampel pelatihan, dan %d sampel evaluasi kronologis. Saat ini tersedia %d hari kalender.',
                self::MINIMUM_HISTORY_DAYS,
                self::MINIMUM_TRAINING_SAMPLES,
                self::MINIMUM_EVALUATION_SAMPLES,
                $historyDayCount,
            );
        }

        $mode = $modelCoefficients === null ? 'statistical_estimate' : 'machine_learning';
        $forecast = $mode === 'machine_learning'
            ? $this->machineLearningForecast($dailyCounts, $today, $modelCoefficients)
            : $this->statisticalForecast($dailyCounts, $today);

        return [
            'mode' => $mode,
            'source' => 'Histori order Washlog yang diterima (tanpa order dibatalkan)',
            'method' => $mode === 'machine_learning'
                ? 'Regresi Linear Ridge (regularisasi L2), fitur kalender dan lag 7 hari'
                : 'Rata-rata 7 hari kalender terakhir (Estimasi statistik)'.($historyDayCount === 0 ? ', tanpa histori' : ''),
            'historyOrderCount' => $historyOrderCount,
            'historyDayCount' => $historyDayCount,
            'historyStartDate' => $historyDayCount > 0
                ? $today->subDays($historyDayCount)->toDateString()
                : null,
            'historyEndDate' => $historyDayCount > 0
                ? $today->subDay()->toDateString()
                : null,
            'trainingSamples' => $mode === 'machine_learning' ? count($this->trainingRows($dailyCounts, $historyDayCount, $today)) : count($trainingRows),
            'evaluationSamples' => $modelCoefficients === null ? 0 : $evaluationRows,
            'trainingEndDate' => $modelCoefficients === null ? null : $trainingEndDate,
            'evaluationStartDate' => $modelCoefficients === null ? null : $evaluationStartDate,
            'modelMae' => $modelCoefficients === null ? null : $modelMae,
            'baselineMae' => $modelCoefficients === null ? null : $baselineMae,
            'forecast' => $forecast,
            'forecastTotal' => array_sum(array_column($forecast, 'count')),
            'historical' => $this->historicalChart($dailyCounts, $today),
            'lastCalculatedAt' => CarbonImmutable::now(self::DISPLAY_TIMEZONE)
                ->locale('id')
                ->translatedFormat('d F Y, H:i').' WIB',
            'fallbackReason' => $mode === 'statistical_estimate' ? $fallbackReason : null,
        ];
    }

    /**
     * @return array<int, int>
     */
    private function loadDailyCounts(CarbonImmutable $today): array
    {
        $databaseTimezone = (string) config('app.timezone', 'UTC');
        $historyFloor = $today->subDays(self::MAX_HISTORY_DAYS);
        $startTimestamp = $historyFloor->setTimezone($databaseTimezone);
        $endTimestamp = $today->setTimezone($databaseTimezone);
        $orders = Order::query()
            ->where('status', '!=', 'dibatalkan')
            ->whereNotNull('received_at')
            ->where('received_at', '>=', $startTimestamp)
            ->where('received_at', '<', $endTimestamp)
            ->select(['id', 'received_at'])
            ->lazyById(500, 'id');
        $countsByDate = [];
        $firstDate = null;

        foreach ($orders as $order) {
            $localDate = CarbonImmutable::instance($order->received_at)
                ->setTimezone(self::DISPLAY_TIMEZONE)
                ->toDateString();
            $firstDate = $firstDate === null ? $localDate : min($firstDate, $localDate);
            $countsByDate[$localDate] = ($countsByDate[$localDate] ?? 0) + 1;
        }

        if ($firstDate === null) {
            return [];
        }

        $dailyCounts = [];
        $date = CarbonImmutable::parse($firstDate, self::DISPLAY_TIMEZONE);

        while ($date->lessThan($today)) {
            $dailyCounts[] = $countsByDate[$date->toDateString()] ?? 0;
            $date = $date->addDay();
        }

        return $dailyCounts;
    }

    /**
     * @param  array<int, int>  $dailyCounts
     * @return array<int, array{features: array<int, float>, target: float}>
     */
    private function trainingRows(array $dailyCounts, int $endIndex, CarbonImmutable $today): array
    {
        $lagScale = $this->lagScale(array_slice($dailyCounts, 0, $endIndex));
        $trendScale = max(1, $endIndex - 1);
        $samples = [];

        for ($index = self::LAG_DAYS; $index < $endIndex; $index++) {
            $samples[] = [
                'features' => $this->features($index, $this->dateForIndex($index, count($dailyCounts), $today), $dailyCounts, $trendScale, $lagScale),
                'target' => (float) $dailyCounts[$index],
            ];
        }

        return $samples;
    }

    /**
     * @param  array<int, int>  $dailyCounts
     * @param  array<int, float>  $coefficients
     * @return array{0: float, 1: float}
     */
    private function evaluate(array $dailyCounts, int $splitIndex, array $coefficients, float $lagScale, CarbonImmutable $today): array
    {
        $modelAbsoluteError = 0.0;
        $baselineAbsoluteError = 0.0;
        $sampleCount = count($dailyCounts);

        for ($index = $splitIndex; $index < $sampleCount; $index++) {
            $features = $this->features(
                $index,
                $this->dateForIndex($index, $sampleCount, $today),
                $dailyCounts,
                max(1, $splitIndex - 1),
                $lagScale,
            );
            $prediction = max(0, $this->model->predict($features, $coefficients));
            $actual = $dailyCounts[$index];
            $baseline = $dailyCounts[$index - self::LAG_DAYS];
            $modelAbsoluteError += abs($prediction - $actual);
            $baselineAbsoluteError += abs($baseline - $actual);
        }

        $evaluationCount = $sampleCount - $splitIndex;

        return [
            round($modelAbsoluteError / $evaluationCount, 2),
            round($baselineAbsoluteError / $evaluationCount, 2),
        ];
    }

    /**
     * @param  array<int, int>  $dailyCounts
     * @param  array<int, float>  $coefficients
     * @return array<int, array{date: string, label: string, count: int}>
     */
    private function machineLearningForecast(array $dailyCounts, CarbonImmutable $today, array $coefficients): array
    {
        $lagScale = $this->lagScale($dailyCounts);
        $knownValues = $dailyCounts;
        $forecasts = [];
        $historyDayCount = count($dailyCounts);
        $trendScale = max(1, $historyDayCount - 1);

        $todayFeatures = $this->features($historyDayCount, $today, $knownValues, $trendScale, $lagScale);
        $knownValues[] = max(0, (int) round($this->model->predict($todayFeatures, $coefficients)));

        for ($offset = 0; $offset < 7; $offset++) {
            $forecastDate = $today->addDays($offset + 1);
            $index = $historyDayCount + $offset + 1;
            $features = $this->features($index, $forecastDate, $knownValues, $trendScale, $lagScale);
            $prediction = max(0, (int) round($this->model->predict($features, $coefficients)));
            $knownValues[] = $prediction;
            $forecasts[] = $this->chartPoint($forecastDate, $prediction);
        }

        return $forecasts;
    }

    /**
     * @param  array<int, int>  $dailyCounts
     * @return array<int, array{date: string, label: string, count: int}>
     */
    private function statisticalForecast(array $dailyCounts, CarbonImmutable $today): array
    {
        $recentCounts = array_slice($dailyCounts, -self::LAG_DAYS);
        $estimate = $recentCounts === [] ? 0 : max(0, (int) round(array_sum($recentCounts) / count($recentCounts)));
        $forecast = [];

        for ($offset = 0; $offset < 7; $offset++) {
            $forecast[] = $this->chartPoint($today->addDays($offset + 1), $estimate);
        }

        return $forecast;
    }

    /**
     * @param  array<int, int>  $dailyCounts
     * @return array<int, array{date: string, label: string, count: int}>
     */
    private function historicalChart(array $dailyCounts, CarbonImmutable $today): array
    {
        $startIndex = max(0, count($dailyCounts) - 30);
        $history = [];

        foreach (array_slice($dailyCounts, $startIndex, null, true) as $index => $count) {
            $history[] = $this->chartPoint($this->dateForIndex($index, count($dailyCounts), $today), $count);
        }

        return $history;
    }

    /**
     * @param  array<int, int>  $values
     */
    private function lagScale(array $values): float
    {
        return $values === [] ? 1.0 : max(1.0, array_sum($values) / count($values));
    }

    /**
     * @param  array<int, int>  $values
     * @return array<int, float>
     */
    private function features(int $index, CarbonImmutable $date, array $values, int $trendScale, float $lagScale): array
    {
        $weekday = $date->dayOfWeekIso - 1;
        $weekdayFeatures = [];

        for ($day = 1; $day <= 6; $day++) {
            $weekdayFeatures[] = $weekday === $day ? 1.0 : 0.0;
        }

        return [
            1.0,
            $index / $trendScale,
            ...$weekdayFeatures,
            ($values[$index - self::LAG_DAYS] ?? 0) / $lagScale,
        ];
    }

    private function dateForIndex(int $index, int $historyDayCount, CarbonImmutable $today): CarbonImmutable
    {
        return $today->subDays($historyDayCount - $index);
    }

    /**
     * @return array{date: string, label: string, count: int}
     */
    private function chartPoint(CarbonImmutable $date, int $count): array
    {
        return [
            'date' => $date->toDateString(),
            'label' => $date->locale('id')->translatedFormat('d M'),
            'count' => $count,
        ];
    }
}
