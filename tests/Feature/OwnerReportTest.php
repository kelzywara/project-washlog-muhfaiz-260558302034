<?php

use App\Livewire\Owner\Reports\Index as OwnerReportIndex;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use App\Services\OwnerReportManager;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

function ownerReportTimestamp(string $jakartaDateTime): CarbonImmutable
{
    return CarbonImmutable::parse($jakartaDateTime, 'Asia/Jakarta')->setTimezone('UTC');
}

function ownerReportOrder(
    User $cashier,
    Customer $customer,
    string $orderNumber,
    string $receivedAt,
    string $total,
    string $status = 'diterima',
): Order {
    return Order::query()->create([
        'order_number' => $orderNumber,
        'customer_id' => $customer->id,
        'created_by' => $cashier->id,
        'status' => $status,
        'received_at' => ownerReportTimestamp($receivedAt),
        'subtotal' => $total,
        'discount_amount' => '0.00',
        'total_amount' => $total,
    ]);
}

function ownerReportItem(Order $order, string $serviceName, string $quantity, string $unit = 'kg'): OrderItem
{
    return $order->items()->create([
        'service_id' => null,
        'service_name' => $serviceName,
        'unit' => $unit,
        'quantity' => $quantity,
        'unit_price' => '1000.00',
        'line_total' => '1000.00',
    ]);
}

function ownerReportPayment(
    Order $order,
    string $amount,
    string $status,
    ?string $paidAt,
): Payment {
    return $order->payments()->create([
        'amount' => $amount,
        'method' => 'tunai',
        'status' => $status,
        'paid_at' => $paidAt === null ? null : ownerReportTimestamp($paidAt),
    ]);
}

function ownerReportCustomer(): Customer
{
    return Customer::query()->create([
        'name' => 'Pelanggan Privat Laporan',
        'phone' => '081234560001',
    ]);
}

it('allows only owners to open the report page', function (string $role) {
    $this->actingAs(User::factory()->create(['role' => $role]))
        ->get(route('owner.reports.index'))
        ->assertForbidden();
})->with([
    'cashier' => 'kasir',
    'customer' => 'pelanggan',
]);

it('redirects guests to login and renders the named Livewire route for owners', function () {
    $this->get(route('owner.reports.index'))->assertRedirect(route('login'));
    expect(Route::has('owner.reports.index'))->toBeTrue();

    $owner = User::factory()->create(['role' => 'owner']);
    $this->actingAs($owner)
        ->get(route('owner.reports.index'))
        ->assertOk()
        ->assertSee('Laporan Owner')
        ->assertSee('Navigasi mobile')
        ->assertSee('aria-current="page"', false)
        ->assertSee('wire:navigate', false)
        ->assertDontSee('Pelanggan Privat Laporan');
});

it('separates order value, period cash receipts, and current outstanding balances', function () {
    $this->travelTo(ownerReportTimestamp('2026-11-21 12:00:00'));
    $owner = User::factory()->create(['role' => 'owner']);
    $cashier = User::factory()->create(['role' => 'kasir']);
    $customer = ownerReportCustomer();
    $firstOrder = ownerReportOrder($cashier, $customer, 'WASH-RPT-ORDER-001', '2026-11-01 00:00:00', '100000.00');
    $secondOrder = ownerReportOrder($cashier, $customer, 'WASH-RPT-ORDER-002', '2026-11-02 10:00:00', '50000.00', 'selesai');
    ownerReportOrder($cashier, $customer, 'WASH-RPT-ORDER-003', '2026-11-02 12:00:00', '20000.00', 'dibatalkan');
    ownerReportOrder($cashier, $customer, 'WASH-RPT-ORDER-004', '2026-11-03 00:00:00', '90000.00');
    ownerReportPayment($firstOrder, '30000.00', 'berhasil', '2026-11-01 00:00:00');
    ownerReportPayment($firstOrder, '10000.00', 'berhasil', '2026-11-02 23:59:59');
    ownerReportPayment($firstOrder, '5000.00', 'berhasil', '2026-10-31 23:00:00');
    ownerReportPayment($secondOrder, '50000.00', 'berhasil', '2026-11-02 12:00:00');
    ownerReportPayment($firstOrder, '25000.00', 'menunggu', '2026-11-01 09:00:00');
    ownerReportPayment($firstOrder, '12000.00', 'gagal', '2026-11-01 10:00:00');
    ownerReportPayment($firstOrder, '15000.00', 'dikembalikan', '2026-11-01 11:00:00');
    $deletedPayment = ownerReportPayment($firstOrder, '70000.00', 'berhasil', '2026-11-01 12:00:00');
    $deletedPayment->delete();

    $this->actingAs($owner);

    Livewire::test(OwnerReportIndex::class)
        ->set('startDate', '2026-11-01')
        ->set('endDate', '2026-11-02')
        ->call('applyFilters')
        ->assertHasNoErrors()
        ->assertSee('3')
        ->assertSee('Rp 170.000,00')
        ->assertSee('Rp 90.000,00')
        ->assertSee('Rp 55.000,00')
        ->assertSee('Dibatalkan')
        ->assertSee('Sisa tagihan aktif')
        ->assertDontSee('Pelanggan Privat Laporan');
});

it('includes outstanding balances across report batches without rounding away cents', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $customer = ownerReportCustomer();
    $receivedAt = ownerReportTimestamp('2026-11-02 10:00:00');

    Order::query()->insert(array_map(fn (int $index): array => [
        'order_number' => 'WASH-RPT-BATCH-'.$index,
        'customer_id' => $customer->id,
        'created_by' => $cashier->id,
        'status' => 'diterima',
        'received_at' => $receivedAt,
        'subtotal' => '100.01',
        'total_amount' => '100.01',
    ], range(1, 500)));
    $lastOrder = ownerReportOrder($cashier, $customer, 'WASH-RPT-BATCH-501', '2026-11-02 10:00:00', '100.01');
    ownerReportPayment($lastOrder, '87.65', 'berhasil', '2026-11-02 10:05:00');

    $report = app(OwnerReportManager::class)->summarize('2026-11-02', '2026-11-02');

    expect($report['orderCount'])->toBe(501)
        ->and($report['outstandingCents'])->toBe(5_001_736)
        ->and($report['cashReceivedCents'])->toBe(8_765);
});

it('groups daily cash receipts by WIB date and includes both local day boundaries', function () {
    $this->travelTo(ownerReportTimestamp('2026-11-21 12:00:00'));
    $owner = User::factory()->create(['role' => 'owner']);
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = ownerReportOrder($cashier, ownerReportCustomer(), 'WASH-RPT-BOUNDARY-01', '2026-10-15 10:00:00', '100000.00');
    ownerReportPayment($order, '10000.00', 'berhasil', '2026-10-31 23:59:59');
    ownerReportPayment($order, '20000.00', 'berhasil', '2026-11-01 00:00:00');
    ownerReportPayment($order, '30000.00', 'berhasil', '2026-11-01 23:59:59');
    ownerReportPayment($order, '40000.00', 'berhasil', '2026-11-02 00:00:00');
    $this->actingAs($owner);

    Livewire::test(OwnerReportIndex::class)
        ->set('startDate', '2026-11-01')
        ->set('endDate', '2026-11-01')
        ->call('applyFilters')
        ->assertHasNoErrors()
        ->assertSee('Rp 50.000,00')
        ->assertSee('data-report-date="2026-11-01"', false)
        ->assertSee('data-amount-cents="5000000"', false)
        ->assertDontSee('data-report-date="2026-10-31"', false)
        ->assertDontSee('data-report-date="2026-11-02"', false);
});

it('ranks snapshot services by quantity and totals recorded expenses by expense date', function () {
    $this->travelTo(ownerReportTimestamp('2026-11-21 12:00:00'));
    $owner = User::factory()->create(['role' => 'owner']);
    $cashier = User::factory()->create(['role' => 'kasir']);
    $customer = ownerReportCustomer();
    $firstOrder = ownerReportOrder($cashier, $customer, 'WASH-RPT-SERVICE-001', '2026-11-01 08:00:00', '10000.00');
    $secondOrder = ownerReportOrder($cashier, $customer, 'WASH-RPT-SERVICE-002', '2026-11-02 08:00:00', '10000.00');
    $cancelledOrder = ownerReportOrder($cashier, $customer, 'WASH-RPT-SERVICE-003', '2026-11-02 09:00:00', '10000.00', 'dibatalkan');
    ownerReportOrder($cashier, $customer, 'WASH-RPT-SERVICE-004', '2026-10-31 23:00:00', '10000.00');
    ownerReportItem($firstOrder, 'Cuci Kiloan Snapshot', '2.500');
    ownerReportItem($secondOrder, 'Cuci Kiloan Snapshot', '1.500');
    ownerReportItem($cancelledOrder, 'Cuci Kiloan Snapshot', '90.000');
    ownerReportItem($firstOrder, 'Setrika Satuan', '2.000', 'item');
    Expense::query()->create([
        'created_by' => $owner->id,
        'title' => 'Detergen',
        'category' => 'Bahan operasional',
        'amount' => '12500.75',
        'expense_date' => '2026-11-01',
    ]);
    Expense::query()->create([
        'created_by' => $owner->id,
        'title' => 'Biaya di luar periode',
        'category' => 'Lainnya',
        'amount' => '40000.00',
        'expense_date' => '2026-11-03',
    ]);
    $this->actingAs($owner);

    Livewire::test(OwnerReportIndex::class)
        ->set('startDate', '2026-11-01')
        ->set('endDate', '2026-11-02')
        ->call('applyFilters')
        ->assertHasNoErrors()
        ->assertSee('Cuci Kiloan Snapshot')
        ->assertSee('4 kg')
        ->assertDontSee('90 kg')
        ->assertSee('Setrika Satuan')
        ->assertSee('Rp 12.500,75')
        ->assertSee('Pengeluaran tercatat')
        ->assertSee('Biaya yang belum dicatat tidak tercakup.')
        ->assertDontSee('Laba bersih');
});

it('keeps the applied report period when a custom date range is invalid', function () {
    $this->travelTo(ownerReportTimestamp('2026-11-21 12:00:00'));
    $owner = User::factory()->create(['role' => 'owner']);
    $this->actingAs($owner);

    Livewire::test(OwnerReportIndex::class)
        ->call('setPeriod', 'bulan_lalu')
        ->assertSet('appliedStartDate', '2026-10-01')
        ->assertSet('appliedEndDate', '2026-10-31')
        ->set('startDate', '2025-01-01')
        ->set('endDate', '2026-11-01')
        ->call('applyFilters')
        ->assertHasErrors('startDate')
        ->assertSet('appliedStartDate', '2026-10-01')
        ->assertSet('appliedEndDate', '2026-10-31');
});

it('renders a clear empty state when the selected period has no report data', function () {
    $this->travelTo(ownerReportTimestamp('2026-11-21 12:00:00'));
    $owner = User::factory()->create(['role' => 'owner']);
    $this->actingAs($owner);

    Livewire::test(OwnerReportIndex::class)
        ->assertSee('Belum ada order, pembayaran, atau pengeluaran tercatat')
        ->assertSee('Belum ada pembayaran berhasil pada periode ini.')
        ->assertSee('Belum ada item layanan pada periode ini.')
        ->assertSee('Rp 0,00');
});

it('groups cash chart data for 7, 30, 90 and 366 days without changing totals', function () {
    $this->travelTo(ownerReportTimestamp('2026-11-21 12:00:00'));
    $owner = User::factory()->create(['role' => 'owner']);
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = ownerReportOrder($cashier, ownerReportCustomer(), 'WASH-RPT-LONG-01', '2025-11-22 10:00:00', '500000.00');

    ownerReportPayment($order, '25000.00', 'berhasil', '2025-11-25 10:00:00');
    ownerReportPayment($order, '40000.00', 'berhasil', '2026-09-01 10:00:00');
    ownerReportPayment($order, '60000.00', 'berhasil', '2026-11-20 15:00:00');

    $manager = app(OwnerReportManager::class);

    $sevenDays = $manager->summarize('2026-11-15', '2026-11-21');
    expect($sevenDays['cashChartGranularity'])->toBe('day')
        ->and($sevenDays['cashChart'])->toHaveCount(7)
        ->and($sevenDays['cashReceivedCents'])->toBe(6_000_000)
        ->and(array_sum(array_column($sevenDays['cashChart'], 'amountCents')))->toBe($sevenDays['cashReceivedCents']);

    $daily = $manager->summarize('2026-10-23', '2026-11-21');
    expect($daily['cashChartGranularity'])->toBe('day')
        ->and($daily['cashChart'])->toHaveCount(30)
        ->and($daily['cashReceivedCents'])->toBe(6_000_000)
        ->and(array_sum(array_column($daily['cashChart'], 'amountCents')))->toBe($daily['cashReceivedCents']);

    $weekly = $manager->summarize('2026-08-24', '2026-11-21');
    expect($weekly['cashChartGranularity'])->toBe('week')
        ->and($weekly['cashChart'])->toHaveCount(13)
        ->and($weekly['cashReceivedCents'])->toBe(10_000_000)
        ->and(array_sum(array_column($weekly['cashChart'], 'amountCents')))->toBe($weekly['cashReceivedCents']);

    $yearly = $manager->summarize('2025-11-21', '2026-11-21');
    expect($yearly['cashChartGranularity'])->toBe('month')
        ->and($yearly['cashChart'])->toHaveCount(13)
        ->and($yearly['cashReceivedCents'])->toBe(12_500_000)
        ->and(array_sum(array_column($yearly['cashChart'], 'amountCents')))->toBe($yearly['cashReceivedCents']);

    $this->actingAs($owner);

    foreach (['2026-11-15', '2026-10-23'] as $startDate) {
        Livewire::test(OwnerReportIndex::class)
            ->set('startDate', $startDate)
            ->set('endDate', '2026-11-21')
            ->call('applyFilters')
            ->assertHasNoErrors()
            ->assertSee('Grafik pemasukan harian')
            ->assertSee('Rp 60.000,00')
            ->assertSee('data-report-date="'.$startDate.'"', false)
            ->assertSee('data-report-date="2026-11-21"', false);
    }

    Livewire::test(OwnerReportIndex::class)
        ->set('startDate', '2026-08-24')
        ->set('endDate', '2026-11-21')
        ->call('applyFilters')
        ->assertHasNoErrors()
        ->assertSee('Grafik pemasukan mingguan')
        ->assertSee('Rp 100.000,00')
        ->assertSee('data-report-date="2026-08-31"', false)
        ->assertSee('data-amount-cents="4000000"', false);

    Livewire::test(OwnerReportIndex::class)
        ->set('startDate', '2025-11-21')
        ->set('endDate', '2026-11-21')
        ->call('applyFilters')
        ->assertHasNoErrors()
        ->assertSee('Grafik pemasukan bulanan')
        ->assertSee('Rp 125.000,00')
        ->assertSee('data-report-date="2026-09-01"', false)
        ->assertSee('data-amount-cents="4000000"', false);
});
