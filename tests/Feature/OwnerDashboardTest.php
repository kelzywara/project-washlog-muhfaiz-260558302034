<?php

use App\Livewire\Owner\Dashboard;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use App\Services\OwnerDashboardManager;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

function ownerDashboardTimestamp(string $jakartaDateTime): CarbonImmutable
{
    return CarbonImmutable::parse($jakartaDateTime, 'Asia/Jakarta')->setTimezone('UTC');
}

function ownerDashboardCustomer(string $name, string $phone): Customer
{
    return Customer::query()->create([
        'name' => $name,
        'phone' => $phone,
    ]);
}

function ownerDashboardOrder(
    User $cashier,
    Customer $customer,
    string $orderNumber,
    string $status,
    string $receivedAt,
    string $total = '10000.00',
): Order {
    return Order::query()->create([
        'order_number' => $orderNumber,
        'customer_id' => $customer->id,
        'created_by' => $cashier->id,
        'status' => $status,
        'received_at' => ownerDashboardTimestamp($receivedAt),
        'subtotal' => $total,
        'discount_amount' => '0.00',
        'total_amount' => $total,
    ]);
}

function ownerDashboardPayment(Order $order, string $amount, string $status, ?string $paidAt): Payment
{
    return $order->payments()->create([
        'amount' => $amount,
        'method' => 'tunai',
        'status' => $status,
        'paid_at' => $paidAt === null ? null : ownerDashboardTimestamp($paidAt),
    ]);
}

it('renders zero values and a clear empty state when operational data is empty', function () {
    $this->travelTo(ownerDashboardTimestamp('2026-11-24 12:00:00'));
    $owner = User::factory()->create(['role' => 'owner']);

    $this->actingAs($owner)
        ->get(route('owner.dashboard'))
        ->assertOk()
        ->assertSee('Order aktif')
        ->assertSee('Total pelanggan')
        ->assertSee('Layanan aktif')
        ->assertSee('Kas diterima hari ini')
        ->assertSee('Rp 0,00')
        ->assertSee('Belum ada order')
        ->assertDontSee('Belum terhubung')
        ->assertDontSee('Ringkasan layanan belum tersedia')
        ->assertDontSee('—');
});

it('calculates operational totals and successful cash receipts from real records', function () {
    $this->travelTo(ownerDashboardTimestamp('2026-11-24 12:00:00'));
    $owner = User::factory()->create(['role' => 'owner']);
    $cashier = User::factory()->create(['role' => 'kasir']);
    $firstCustomer = ownerDashboardCustomer('Pelanggan Dashboard Satu', '081111111111');
    ownerDashboardCustomer('Pelanggan Dashboard Dua', '082222222222');
    Service::query()->create(['name' => 'Cuci Aktif', 'unit' => 'kg', 'price' => '8000.00', 'is_active' => true]);
    Service::query()->create(['name' => 'Setrika Aktif', 'unit' => 'item', 'price' => '4000.00', 'is_active' => true]);
    Service::query()->create(['name' => 'Layanan Nonaktif', 'unit' => 'package', 'price' => '12000.00', 'is_active' => false]);
    $received = ownerDashboardOrder($cashier, $firstCustomer, 'WASH-DASH-001', 'diterima', '2026-11-24 11:00:00', '100000.00');
    ownerDashboardOrder($cashier, $firstCustomer, 'WASH-DASH-002', 'diproses', '2026-11-24 10:00:00');
    ownerDashboardOrder($cashier, $firstCustomer, 'WASH-DASH-003', 'siap_diambil', '2026-11-24 09:00:00');
    ownerDashboardOrder($cashier, $firstCustomer, 'WASH-DASH-004', 'selesai', '2026-11-23 09:00:00');
    ownerDashboardOrder($cashier, $firstCustomer, 'WASH-DASH-005', 'dibatalkan', '2026-11-23 08:00:00');
    $deletedOrder = ownerDashboardOrder($cashier, $firstCustomer, 'WASH-DASH-006', 'diterima', '2026-11-24 11:30:00');
    $deletedOrder->delete();
    ownerDashboardPayment($received, '10000.00', 'berhasil', '2026-11-24 00:00:00');
    ownerDashboardPayment($received, '25000.00', 'berhasil', '2026-11-24 23:59:59');
    ownerDashboardPayment($received, '9000.00', 'menunggu', '2026-11-24 09:00:00');
    ownerDashboardPayment($received, '8000.00', 'gagal', '2026-11-24 09:00:00');
    ownerDashboardPayment($received, '7000.00', 'dikembalikan', '2026-11-24 09:00:00');
    ownerDashboardPayment($received, '6000.00', 'berhasil', null);
    ownerDashboardPayment($received, '5000.00', 'berhasil', '2026-11-23 23:59:59');
    $deletedPayment = ownerDashboardPayment($received, '70000.00', 'berhasil', '2026-11-24 12:00:00');
    $deletedPayment->delete();

    $summary = app(OwnerDashboardManager::class)->summarize();

    expect($summary['activeOrderCount'])->toBe(3)
        ->and($summary['customerCount'])->toBe(2)
        ->and($summary['activeServiceCount'])->toBe(2)
        ->and($summary['cashReceivedTodayCents'])->toBe(3_500_000)
        ->and($summary['statusCounts'])->toBe([
            'diterima' => 1,
            'diproses' => 1,
            'siap_diambil' => 1,
            'selesai' => 1,
        ]);

    $this->actingAs($owner);

    Livewire::test(Dashboard::class)
        ->assertSee('Rp 35.000,00')
        ->assertSee('WASH-DASH-001')
        ->assertSee('Pelanggan Dashboard Satu')
        ->assertSee('Rp 100.000,00');
});

it('uses Asia Jakarta day boundaries for cash received today', function () {
    $this->travelTo(ownerDashboardTimestamp('2026-11-24 12:00:00'));
    $cashier = User::factory()->create(['role' => 'kasir']);
    $customer = ownerDashboardCustomer('Pelanggan Batas Waktu', '083333333333');
    $order = ownerDashboardOrder($cashier, $customer, 'WASH-DASH-TIME', 'diterima', '2026-11-24 08:00:00');
    ownerDashboardPayment($order, '10000.00', 'berhasil', '2026-11-23 23:59:59');
    ownerDashboardPayment($order, '20000.00', 'berhasil', '2026-11-24 00:00:00');
    ownerDashboardPayment($order, '30000.00', 'berhasil', '2026-11-24 23:59:59');
    ownerDashboardPayment($order, '40000.00', 'berhasil', '2026-11-25 00:00:00');

    $summary = app(OwnerDashboardManager::class)->summarize();

    expect($summary['cashReceivedTodayCents'])->toBe(5_000_000);
});

it('shows only the five newest non deleted orders in recent activity', function () {
    $this->travelTo(ownerDashboardTimestamp('2026-11-24 12:00:00'));
    $owner = User::factory()->create(['role' => 'owner']);
    $cashier = User::factory()->create(['role' => 'kasir']);
    $customer = ownerDashboardCustomer('Pelanggan Aktivitas', '084444444444');

    foreach (range(1, 6) as $sequence) {
        ownerDashboardOrder(
            $cashier,
            $customer,
            'WASH-DASH-RECENT-'.str_pad((string) $sequence, 2, '0', STR_PAD_LEFT),
            'diterima',
            '2026-11-24 '.str_pad((string) ($sequence + 5), 2, '0', STR_PAD_LEFT).':00:00',
        );
    }

    $deletedNewest = ownerDashboardOrder($cashier, $customer, 'WASH-DASH-RECENT-DELETED', 'diterima', '2026-11-24 12:00:00');
    $deletedNewest->delete();
    $this->actingAs($owner);

    $summary = app(OwnerDashboardManager::class)->summarize();

    expect($summary['recentOrders']->pluck('order_number')->all())->toBe([
        'WASH-DASH-RECENT-06',
        'WASH-DASH-RECENT-05',
        'WASH-DASH-RECENT-04',
        'WASH-DASH-RECENT-03',
        'WASH-DASH-RECENT-02',
    ]);

    Livewire::test(Dashboard::class)
        ->assertSee('WASH-DASH-RECENT-06')
        ->assertDontSee('WASH-DASH-RECENT-01')
        ->assertDontSee('WASH-DASH-RECENT-DELETED');
});

it('keeps the owner dashboard route and rejects guests and non owners', function (string $role) {
    expect(Route::has('owner.dashboard'))->toBeTrue();

    $this->actingAs(User::factory()->create(['role' => $role]))
        ->get(route('owner.dashboard'))
        ->assertForbidden();
})->with([
    'cashier' => 'kasir',
    'customer' => 'pelanggan',
]);

it('redirects guests from the owner dashboard to login', function () {
    $this->get(route('owner.dashboard'))
        ->assertRedirect(route('login'));
});
