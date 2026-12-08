<?php

use App\Livewire\Owner\Forecasts\Index as OwnerForecastIndex;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderForecastManager;
use App\Services\RegularizedLinearRegression;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

function ownerForecastTimestamp(string $localDateTime): CarbonImmutable
{
    return CarbonImmutable::parse($localDateTime, 'Asia/Jakarta')->setTimezone('UTC');
}

function ownerForecastOrder(User $cashier, Customer $customer, string $number, string $receivedAt, string $status = 'diterima'): Order
{
    return Order::query()->create([
        'order_number' => $number,
        'customer_id' => $customer->id,
        'created_by' => $cashier->id,
        'status' => $status,
        'received_at' => ownerForecastTimestamp($receivedAt),
        'subtotal' => '10000.00',
        'discount_amount' => '0.00',
        'total_amount' => '10000.00',
    ]);
}

function ownerForecastActors(): array
{
    return [
        User::factory()->create(['role' => 'kasir']),
        Customer::query()->create(['name' => 'Pelanggan Forecast Test', 'phone' => '081234567891']),
    ];
}

it('allows only owners to view order forecasts', function (string $role) {
    $this->actingAs(User::factory()->create(['role' => $role]))
        ->get(route('owner.forecasts.index'))
        ->assertForbidden();
})->with([
    'cashier' => 'kasir',
    'customer' => 'pelanggan',
]);

it('redirects guests and renders the owner full-page Livewire forecast', function () {
    $this->get(route('owner.forecasts.index'))->assertRedirect(route('login'));
    expect(Route::has('owner.forecasts.index'))->toBeTrue();

    $owner = User::factory()->create(['role' => 'owner']);
    $this->actingAs($owner)
        ->get(route('owner.forecasts.index'))
        ->assertOk()
        ->assertSee('Prediksi Order Berbasis AI')
        ->assertSee('Estimasi statistik')
        ->assertSee('Data historis belum cukup untuk prediksi AI yang andal')
        ->assertSee(route('owner.forecasts.index'), false)
        ->assertDontSee('Pelanggan Forecast Test');
});

it('uses a clearly labeled statistical fallback for short history and excludes cancelled orders', function () {
    $this->travelTo(ownerForecastTimestamp('2026-11-22 12:00:00'));
    [$cashier, $customer] = ownerForecastActors();

    for ($day = 8; $day <= 21; $day++) {
        ownerForecastOrder($cashier, $customer, 'WASH-FC-SHORT-'.$day, sprintf('2026-11-%02d 12:00:00', $day));
    }

    ownerForecastOrder($cashier, $customer, 'WASH-FC-CANCELLED', '2026-11-21 15:00:00', 'dibatalkan');

    $forecast = app(OrderForecastManager::class)->forecast();

    expect($forecast['mode'])->toBe('statistical_estimate')
        ->and($forecast['method'])->toContain('Estimasi statistik')
        ->and($forecast['historyOrderCount'])->toBe(14)
        ->and($forecast['historyDayCount'])->toBe(14)
        ->and($forecast['fallbackReason'])->toContain('sedikitnya 90 hari kalender')
        ->and($forecast['forecast'])->toHaveCount(7)
        ->and(array_column($forecast['forecast'], 'count'))->toBe([1, 1, 1, 1, 1, 1, 1])
        ->and(array_column($forecast['forecast'], 'date'))->toBe([
            '2026-11-23', '2026-11-24', '2026-11-25', '2026-11-26', '2026-11-27', '2026-11-28', '2026-11-29',
        ])
        ->and($forecast['forecastTotal'])->toBe(7);
});

it('returns seven non-negative zero estimates when there is no order history', function () {
    $this->travelTo(ownerForecastTimestamp('2026-11-22 12:00:00'));

    $forecast = app(OrderForecastManager::class)->forecast();

    expect($forecast['mode'])->toBe('statistical_estimate')
        ->and($forecast['historyOrderCount'])->toBe(0)
        ->and($forecast['historyDayCount'])->toBe(0)
        ->and($forecast['historical'])->toBeEmpty()
        ->and(array_column($forecast['forecast'], 'count'))->toBe([0, 0, 0, 0, 0, 0, 0]);
});

it('trains Ridge on enough historical data and evaluates on a later chronological holdout', function () {
    $this->travelTo(ownerForecastTimestamp('2026-11-22 12:00:00'));
    [$cashier, $customer] = ownerForecastActors();
    $today = CarbonImmutable::now('Asia/Jakarta')->startOfDay();
    $firstDate = $today->subDays(100);

    for ($index = 0; $index < 100; $index++) {
        $date = $firstDate->addDays($index);
        $dailyOrderCount = 1 + ($index % 3);

        for ($orderNumber = 0; $orderNumber < $dailyOrderCount; $orderNumber++) {
            ownerForecastOrder(
                $cashier,
                $customer,
                sprintf('WASH-FC-ML-%03d-%d', $index, $orderNumber),
                $date->setTime(12, 0)->toDateTimeString(),
            );
        }
    }

    $forecast = app(OrderForecastManager::class)->forecast();

    expect($forecast['mode'])->toBe('machine_learning')
        ->and($forecast['method'])->toContain('Regresi Linear Ridge')
        ->and($forecast['historyDayCount'])->toBe(100)
        ->and($forecast['trainingSamples'])->toBe(93)
        ->and($forecast['evaluationSamples'])->toBe(20)
        ->and(CarbonImmutable::parse($forecast['trainingEndDate'])->lessThan(CarbonImmutable::parse($forecast['evaluationStartDate'])))->toBeTrue()
        ->and($forecast['modelMae'])->toBeFloat()
        ->and($forecast['baselineMae'])->toBeFloat()
        ->and($forecast['forecast'])->toHaveCount(7)
        ->and(array_column($forecast['forecast'], 'date'))->toBe([
            '2026-11-23', '2026-11-24', '2026-11-25', '2026-11-26', '2026-11-27', '2026-11-28', '2026-11-29',
        ]);

    foreach ($forecast['forecast'] as $point) {
        expect($point['count'])->toBeInt()->toBeGreaterThanOrEqual(0);
    }
});

it('groups received orders by Jakarta dates and omits cancelled history', function () {
    $this->travelTo(ownerForecastTimestamp('2026-11-22 12:00:00'));
    [$cashier, $customer] = ownerForecastActors();
    ownerForecastOrder($cashier, $customer, 'WASH-FC-WIB-20', '2026-11-20 23:59:00');
    ownerForecastOrder($cashier, $customer, 'WASH-FC-WIB-21', '2026-11-21 00:01:00');
    ownerForecastOrder($cashier, $customer, 'WASH-FC-WIB-CANCEL', '2026-11-20 18:00:00', 'dibatalkan');

    $forecast = app(OrderForecastManager::class)->forecast();

    expect($forecast['historyOrderCount'])->toBe(2)
        ->and($forecast['historyDayCount'])->toBe(2)
        ->and(array_column($forecast['historical'], 'date'))->toBe(['2026-11-20', '2026-11-21'])
        ->and(array_column($forecast['historical'], 'count'))->toBe([1, 1]);
});

it('refreshes the cached model result when order history changes', function () {
    $this->travelTo(ownerForecastTimestamp('2026-11-22 12:00:00'));
    [$cashier, $customer] = ownerForecastActors();
    ownerForecastOrder($cashier, $customer, 'WASH-FC-CACHE-01', '2026-11-21 12:00:00');

    $firstForecast = app(OrderForecastManager::class)->forecast();
    ownerForecastOrder($cashier, $customer, 'WASH-FC-CACHE-02', '2026-11-21 13:00:00');
    $updatedForecast = app(OrderForecastManager::class)->forecast();

    expect($firstForecast['historyOrderCount'])->toBe(1)
        ->and($updatedForecast['historyOrderCount'])->toBe(2)
        ->and($updatedForecast['historical'][0]['count'])->toBe(2);
});

it('keeps forecast details free of customer information', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    [$cashier, $customer] = ownerForecastActors();
    ownerForecastOrder($cashier, $customer, 'WASH-FC-PRIVATE', '2026-11-20 12:00:00');

    Livewire::actingAs($owner)
        ->test(OwnerForecastIndex::class)
        ->assertSee('Estimasi statistik')
        ->assertDontSee('Pelanggan Forecast Test')
        ->assertDontSee($customer->phone);
});

it('trains and evaluates Ridge on a deterministic demo fixture without querying order records', function () {
    $this->travelTo(ownerForecastTimestamp('2026-11-22 12:00:00'));
    $owner = User::factory()->create(['role' => 'owner']);

    $firstForecast = app(OrderForecastManager::class)->forecast('demo');
    $this->app['cache']->flush();
    $secondForecast = app(OrderForecastManager::class)->forecast('demo');

    expect($firstForecast['source'])->toBe('SIMULASI — BUKAN DATA TRANSAKSI ASLI')
        ->and($firstForecast['historyDayCount'])->toBe(180)
        ->and($firstForecast['historyOrderCount'])->toBeGreaterThan(0)
        ->and($firstForecast['mode'])->toBe('machine_learning')
        ->and($firstForecast['trainingSamples'])->toBe(173)
        ->and($firstForecast['evaluationSamples'])->toBe(36)
        ->and($firstForecast['modelMae'])->toBeFloat()
        ->and($firstForecast['baselineMae'])->toBeFloat()
        ->and($firstForecast['forecast'])->toHaveCount(7)
        ->and($firstForecast['forecast'])->toBe($secondForecast['forecast'])
        ->and(Order::query()->count())->toBe(0);

    Livewire::actingAs($owner)
        ->test(OwnerForecastIndex::class)
        ->set('mode', 'demo')
        ->assertSee('SIMULASI — BUKAN DATA TRANSAKSI ASLI')
        ->assertSee('MAE model (holdout)')
        ->assertSee('180 hari data sintetis deterministik');
});

it('keeps demo and operational forecast caches isolated', function () {
    $this->travelTo(ownerForecastTimestamp('2026-11-22 12:00:00'));

    $demoForecast = app(OrderForecastManager::class)->forecast('demo');
    $operationalForecast = app(OrderForecastManager::class)->forecast('operational');

    expect($demoForecast['historyDayCount'])->toBe(180)
        ->and($operationalForecast['historyDayCount'])->toBe(0)
        ->and($operationalForecast['mode'])->toBe('statistical_estimate');
});

it('aligns dateForIndex and 7-day lag features with each forecast date without a one-day shift', function () {
    $this->travelTo(ownerForecastTimestamp('2026-11-22 12:00:00'));
    [$cashier, $customer] = ownerForecastActors();
    $today = CarbonImmutable::now('Asia/Jakarta')->startOfDay();
    $historyDayCount = 98;
    $firstDate = $today->subDays($historyDayCount);
    $weekdayCounts = [
        1 => 1,
        2 => 2,
        3 => 3,
        4 => 4,
        5 => 5,
        6 => 12,
        7 => 6,
    ];
    $countsByDate = [];

    for ($dayIndex = 0; $dayIndex < $historyDayCount; $dayIndex++) {
        $date = $firstDate->addDays($dayIndex);
        $dailyOrderCount = $weekdayCounts[$date->dayOfWeekIso];
        $countsByDate[$date->toDateString()] = $dailyOrderCount;

        for ($orderNumber = 0; $orderNumber < $dailyOrderCount; $orderNumber++) {
            ownerForecastOrder(
                $cashier,
                $customer,
                sprintf('WASH-FC-ALIGN-%03d-%d', $dayIndex, $orderNumber),
                $date->setTime(12, 0)->toDateTimeString(),
            );
        }
    }

    $recordedPredictions = [];
    $regressionSpy = new class($recordedPredictions) extends RegularizedLinearRegression
    {
        /** @var array<int, array{features: array<int, float>, prediction: float}> */
        private array $records;

        /**
         * @param  array<int, array{features: array<int, float>, prediction: float}>  $records
         */
        public function __construct(array &$records)
        {
            $this->records = &$records;
        }

        public function predict(array $features, array $coefficients): float
        {
            $prediction = parent::predict($features, $coefficients);
            $this->records[] = [
                'features' => $features,
                'prediction' => $prediction,
            ];

            return $prediction;
        }
    };
    $this->app->instance(RegularizedLinearRegression::class, $regressionSpy);
    $manager = app(OrderForecastManager::class);

    $forecast = $manager->forecast();

    expect($forecast['mode'])->toBe('machine_learning')
        ->and($forecast['historyDayCount'])->toBe($historyDayCount)
        ->and($forecast['forecast'])->toHaveCount(7);

    $mlCalls = array_slice($recordedPredictions, -8);
    expect($mlCalls)->toHaveCount(8);

    $trendScale = max(1, $historyDayCount - 1);
    $lagScale = max(1.0, $forecast['historyOrderCount'] / $historyDayCount);
    $dateForIndex = new ReflectionMethod(OrderForecastManager::class, 'dateForIndex');

    $todayCall = $mlCalls[0];
    $todayIndex = (int) round($todayCall['features'][1] * $trendScale);
    $todayIntermediatePrediction = max(0, (int) round($todayCall['prediction']));

    expect($todayIndex)->toBe($historyDayCount)
        ->and($dateForIndex->invoke($manager, $todayIndex, $historyDayCount, $today)->toDateString())
        ->toBe($today->toDateString())
        ->and($todayCall['features'][8] * $lagScale)
        ->toEqualWithDelta((float) $countsByDate[$today->subDays(7)->toDateString()], 1.0e-9);

    $saturdayForecastCount = null;
    $otherForecastCounts = [];

    foreach ($forecast['forecast'] as $offset => $point) {
        $forecastDate = CarbonImmutable::parse($point['date'], 'Asia/Jakarta');
        $call = $mlCalls[$offset + 1];
        $index = (int) round($call['features'][1] * $trendScale);
        $lagDate = $forecastDate->subDays(7);
        $expectedLagCount = $lagDate->equalTo($today)
            ? $todayIntermediatePrediction
            : $countsByDate[$lagDate->toDateString()];

        expect($index)->toBe($historyDayCount + $offset + 1)
            ->and($dateForIndex->invoke($manager, $index, $historyDayCount, $today)->toDateString())
            ->toBe($point['date'])
            ->and($call['features'][8] * $lagScale)
            ->toEqualWithDelta((float) $expectedLagCount, 1.0e-9);

        if ($forecastDate->dayOfWeekIso === 6) {
            $saturdayForecastCount = $point['count'];
        } else {
            $otherForecastCounts[] = $point['count'];
        }
    }

    expect($saturdayForecastCount)->not->toBeNull();

    foreach ($otherForecastCounts as $otherCount) {
        expect($saturdayForecastCount)->toBeGreaterThan($otherCount);
    }
});
