<?php

use App\Livewire\Cashier\OrderQueue;
use App\Livewire\Cashier\OrderReceipt;
use App\Livewire\Cashier\OrderShow;
use App\Livewire\Owner\Reports\Index as OwnerReportIndex;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use App\Services\OrderPaymentManager;
use App\Services\OrderPricing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

function cashierPaymentOrder(User $cashier, string $total = '100000.00', string $status = 'diterima'): Order
{
    $customer = Customer::query()->create([
        'name' => 'Pelanggan Nota',
        'phone' => '081299998888',
        'address' => 'Alamat privat pelanggan',
    ]);
    $service = Service::query()->create([
        'name' => 'Layanan Saat Ini '.Str::ulid(),
        'unit' => 'kg',
        'price' => '999999.00',
        'is_active' => true,
    ]);
    $order = Order::query()->create([
        'order_number' => 'WASH-PAY-'.strtoupper(substr((string) Str::ulid(), -10)),
        'customer_id' => $customer->id,
        'created_by' => $cashier->id,
        'status' => $status,
        'subtotal' => $total,
        'discount_amount' => '0.00',
        'total_amount' => $total,
    ]);
    $order->items()->create([
        'service_id' => $service->id,
        'service_name' => 'Cuci Kiloan Snapshot',
        'unit' => 'kg',
        'quantity' => '2.000',
        'unit_price' => $total === '100000.00' ? '50000.00' : $total,
        'line_total' => $total,
    ]);

    return $order;
}

it('records a confirmed partial payment and refreshes the order payment summary', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = cashierPaymentOrder($cashier);
    $this->actingAs($cashier);

    $component = Livewire::test(OrderShow::class, ['order' => $order])
        ->set('paymentAmount', '40000.00')
        ->set('paymentMethod', 'qris')
        ->call('recordPayment')
        ->assertDispatched('washlog-alert', fn (string $event, array $parameters): bool => $parameters === [
            'type' => 'success',
            'message' => 'Pembayaran berhasil dicatat.',
        ])
        ->assertSee('Dibayar sebagian')
        ->assertSee('Rp 40.000,00')
        ->assertSee('Rp 60.000,00');

    $payment = Payment::query()->firstOrFail();
    $this->assertDatabaseHas('payments', [
        'id' => $payment->id,
        'order_id' => $order->id,
        'received_by' => $cashier->id,
        'amount' => '40000.00',
        'method' => 'qris',
        'status' => 'berhasil',
    ]);
    expect($payment->paid_at)->not->toBeNull()
        ->and($order->fresh()->status)->toBe('diterima');

    $component->set('paymentAmount', '60000.00')
        ->set('paymentMethod', 'tunai')
        ->call('recordPayment')
        ->assertSee('Lunas')
        ->assertSee('Rp 0,00')
        ->assertSee('Tagihan sudah lunas.');

    expect(Payment::query()->where('order_id', $order->id)->count())->toBe(2)
        ->and((string) $order->fresh()->status)->toBe('diterima');
});

it('displays payment notes in payment history when present', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = cashierPaymentOrder($cashier);
    $this->actingAs($cashier);

    Livewire::test(OrderShow::class, ['order' => $order])
        ->set('paymentAmount', '30000.00')
        ->set('paymentMethod', 'transfer')
        ->set('paymentNotes', 'DP transfer BCA dari <pelanggan>')
        ->call('recordPayment')
        ->assertHasNoErrors()
        ->assertSet('paymentNotes', '')
        ->assertSeeText('DP transfer BCA dari <pelanggan>')
        ->assertDontSee('<pelanggan>', false);
});

it('shows payment history newest first by the displayed timestamp and breaks ties by ID', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = cashierPaymentOrder($cashier);

    foreach ([
        ['REC-FALLBACK', null, '2026-11-03 10:00:00', 'menunggu'],
        ['REC-SAME-TIME', '2026-11-03 10:00:00', '2026-11-04 10:00:00', 'dikembalikan'],
        ['REC-BACKDATED', '2026-11-01 10:00:00', '2026-11-05 10:00:00', 'gagal'],
    ] as [$reference, $paidAt, $createdAt, $status]) {
        $order->payments()->make([
            'amount' => '5000.00',
            'method' => 'transfer',
            'status' => $status,
            'reference_number' => $reference,
            'paid_at' => $paidAt,
        ])->forceFill(['created_at' => $createdAt])->save();
    }

    $this->actingAs($cashier)
        ->get(route('kasir.order.show', $order))
        ->assertOk()
        ->assertSeeTextInOrder(['REC-SAME-TIME', 'REC-FALLBACK', 'REC-BACKDATED']);

    expect(app(OrderPaymentManager::class)->summary($order)['paymentStatus'])->toBe('Gagal');
});

it('rejects malformed, zero, negative, and out-of-range payment amounts', function (string $amount) {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = cashierPaymentOrder($cashier);
    $this->actingAs($cashier);

    Livewire::test(OrderShow::class, ['order' => $order])
        ->set('paymentAmount', $amount)
        ->set('paymentMethod', 'tunai')
        ->call('recordPayment')
        ->assertHasErrors('paymentAmount');

    expect(Payment::query()->count())->toBe(0);
})->with([
    'empty' => '',
    'zero' => '0.00',
    'negative' => '-1.00',
    'too many decimals' => '1.001',
    'outside the payment column range' => '10000000000.00',
]);

it('does not allow a payment to exceed the remaining order total', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = cashierPaymentOrder($cashier);
    $this->actingAs($cashier);
    $component = Livewire::test(OrderShow::class, ['order' => $order])
        ->set('paymentAmount', '100000.01')
        ->set('paymentMethod', 'transfer')
        ->call('recordPayment')
        ->assertHasErrors('paymentAmount')
        ->assertDispatched('washlog-alert', fn (string $event, array $parameters): bool => $parameters['type'] === 'error');

    expect(Payment::query()->count())->toBe(0);
    $component->set('paymentAmount', '100000.00')->call('recordPayment')->assertSee('Lunas');
    expect(Payment::query()->where('order_id', $order->id)->where('status', 'berhasil')->exists())->toBeTrue();
    $this->assertDatabaseHas('payments', [
        'order_id' => $order->id,
        'amount' => '100000.00',
        'status' => 'berhasil',
    ]);
});

it('counts only active successful payments and retains non-successful payment history', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = cashierPaymentOrder($cashier);
    $this->actingAs($cashier);
    $order->payments()->createMany([
        ['received_by' => $cashier->id, 'amount' => '20000.00', 'method' => 'tunai', 'status' => 'berhasil', 'paid_at' => now()],
        ['received_by' => $cashier->id, 'amount' => '50000.00', 'method' => 'transfer', 'status' => 'menunggu'],
        ['received_by' => $cashier->id, 'amount' => '10000.00', 'method' => 'lainnya', 'status' => 'gagal'],
        ['received_by' => $cashier->id, 'amount' => '5000.00', 'method' => 'qris', 'status' => 'dikembalikan'],
    ]);
    $deletedPayment = $order->payments()->create([
        'received_by' => $cashier->id,
        'amount' => '10000.00',
        'method' => 'tunai',
        'status' => 'berhasil',
    ]);
    $deletedPayment->delete();

    Livewire::test(OrderShow::class, ['order' => $order])
        ->assertSee('Dibayar sebagian')
        ->assertSee('Rp 20.000,00')
        ->assertSee('Rp 80.000,00')
        ->assertSee('Menunggu konfirmasi')
        ->assertSee('Gagal')
        ->assertSee('Dikembalikan')
        ->assertSee('Dihapus · Berhasil');

    expect($order->payments()->count())->toBe(4)
        ->and($order->payments()->withTrashed()->count())->toBe(5);
});

it('shows unpaid, partial, and paid badges on the cashier order queue', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $unpaidOrder = cashierPaymentOrder($cashier);
    $partialOrder = cashierPaymentOrder($cashier);
    $paidOrder = cashierPaymentOrder($cashier);
    $partialOrder->payments()->create([
        'received_by' => $cashier->id,
        'amount' => '25000.00',
        'method' => 'tunai',
        'status' => 'berhasil',
    ]);
    $paidOrder->payments()->create([
        'received_by' => $cashier->id,
        'amount' => '100000.00',
        'method' => 'transfer',
        'status' => 'berhasil',
    ]);
    $this->actingAs($cashier);

    Livewire::test(OrderQueue::class)
        ->assertSee($unpaidOrder->order_number)
        ->assertSee($partialOrder->order_number)
        ->assertSee($paidOrder->order_number)
        ->assertSee('Belum Bayar')
        ->assertSee('Bayar Sebagian')
        ->assertSee('Lunas');
});

it('does not count waiting, failed, refunded, or soft-deleted payments in queue badges', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = cashierPaymentOrder($cashier);
    $order->payments()->createMany([
        ['received_by' => $cashier->id, 'amount' => '10000.00', 'method' => 'tunai', 'status' => 'menunggu'],
        ['received_by' => $cashier->id, 'amount' => '10000.00', 'method' => 'transfer', 'status' => 'gagal'],
        ['received_by' => $cashier->id, 'amount' => '10000.00', 'method' => 'qris', 'status' => 'dikembalikan'],
    ]);
    $deletedPayment = $order->payments()->create([
        'received_by' => $cashier->id,
        'amount' => '100000.00',
        'method' => 'tunai',
        'status' => 'berhasil',
    ]);
    $deletedPayment->delete();
    $this->actingAs($cashier);

    Livewire::test(OrderQueue::class)
        ->assertSee($order->order_number)
        ->assertSee('Belum Bayar')
        ->assertDontSee('Bayar Sebagian')
        ->assertDontSee('Lunas');
});

it('shows current payment totals after returning to the cashier queue', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = cashierPaymentOrder($cashier);
    $this->actingAs($cashier);

    $this->get(route('kasir.dashboard'))->assertOk()->assertSee('Belum Bayar');
    Livewire::test(OrderShow::class, ['order' => $order])
        ->set('paymentAmount', '25000.00')
        ->call('recordPayment');

    $this->get(route('kasir.dashboard'))->assertOk()->assertSee('Bayar Sebagian');
});

it('loads queue payment data with a single query for the visible orders', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    foreach (range(1, 3) as $_) {
        cashierPaymentOrder($cashier);
    }
    $this->actingAs($cashier);
    DB::enableQueryLog();

    Livewire::test(OrderQueue::class);

    $paymentQueries = collect(DB::getQueryLog())
        ->filter(fn (array $query): bool => str_contains(str_replace(['"', '`'], '', strtolower($query['query'])), 'from payments'));
    DB::disableQueryLog();
    DB::flushQueryLog();

    expect($paymentQueries)->toHaveCount(1);
});

it('reuses a persisted payment on replay and locks its order and submission identifiers', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = cashierPaymentOrder($cashier);
    $otherOrder = cashierPaymentOrder($cashier);
    $this->actingAs($cashier);
    $component = Livewire::test(OrderShow::class, ['order' => $order]);
    $attemptKey = $component->get('paymentSubmissionKey');
    $payments = app(OrderPaymentManager::class);
    $original = $payments->record($cashier, $order->id, 2_500_000, 'tunai', null, null, $attemptKey);

    expect(fn () => $component->set('orderId', $otherOrder->id))
        ->toThrow(CannotUpdateLockedPropertyException::class);
    expect(fn () => $component->set('paymentSubmissionKey', (string) Str::uuid()))
        ->toThrow(CannotUpdateLockedPropertyException::class);

    $component->set('paymentAmount', '25000.00')
        ->call('recordPayment')
        ->assertHasNoErrors()
        ->assertDispatched('washlog-alert');

    expect(Payment::query()->sole()->id)->toBe($original->id);
    expect(fn () => $payments->record($cashier, $order->id, 2_600_000, 'tunai', null, null, $attemptKey))
        ->toThrow(ValidationException::class);
});

it('rejects invalid payment methods and leaves the database unchanged', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = cashierPaymentOrder($cashier);
    $this->actingAs($cashier);

    Livewire::test(OrderShow::class, ['order' => $order])
        ->set('paymentAmount', '100.00')
        ->set('paymentMethod', 'gateway')
        ->call('recordPayment')
        ->assertHasErrors('paymentMethod');

    expect(Payment::query()->count())->toBe(0);
});

it('allows another active cashier and owner to view and record payment for an order', function () {
    $creator = User::factory()->create(['role' => 'kasir']);
    $otherCashier = User::factory()->create(['role' => 'kasir']);
    $owner = User::factory()->create(['role' => 'owner']);
    $order = cashierPaymentOrder($creator);

    $this->actingAs($otherCashier);
    $this->get(route('kasir.order.show', $order))->assertOk();
    Livewire::test(OrderShow::class, ['order' => $order])
        ->set('paymentAmount', '40000.00')
        ->set('paymentMethod', 'tunai')
        ->call('recordPayment')
        ->assertHasNoErrors();

    $this->actingAs($owner);
    $this->get(route('kasir.order.show', $order))->assertOk();
    Livewire::test(OrderShow::class, ['order' => $order])
        ->set('paymentAmount', '60000.00')
        ->set('paymentMethod', 'transfer')
        ->call('recordPayment')
        ->assertHasNoErrors();

    expect(Payment::query()->where('order_id', $order->id)->count())->toBe(2)
        ->and(Payment::query()->where('order_id', $order->id)->where('received_by', $otherCashier->id)->exists())->toBeTrue()
        ->and(Payment::query()->where('order_id', $order->id)->where('received_by', $owner->id)->exists())->toBeTrue();
});

it('rejects a stale payment page after the shared session switches to an unauthorized account', function (string $role) {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = cashierPaymentOrder($cashier);
    $this->actingAs($cashier);

    $stalePage = Livewire::test(OrderShow::class, ['order' => $order])
        ->set('paymentAmount', '25000.00')
        ->set('paymentMethod', 'tunai');

    $nextUser = User::factory()->create(['role' => $role === 'inactive_kasir' ? 'kasir' : $role]);
    if ($role === 'inactive_kasir') {
        $nextUser->delete();
    }

    $this->actingAs($nextUser);
    $stalePage->call('recordPayment')->assertForbidden();

    expect(Payment::query()->where('order_id', $order->id)->count())->toBe(0)
        ->and((string) $order->fresh()->status)->toBe('diterima');
})->with([
    'inactive cashier' => 'inactive_kasir',
    'customer' => 'pelanggan',
]);

it('rejects a stale payment page when the current account role has changed', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = cashierPaymentOrder($cashier);
    $this->actingAs($cashier);

    $stalePage = Livewire::test(OrderShow::class, ['order' => $order])
        ->set('paymentAmount', '25000.00');

    $cashier->forceFill(['role' => 'pelanggan'])->save();
    $this->actingAs($cashier->fresh());

    $stalePage->call('recordPayment')->assertForbidden();

    expect(Payment::query()->where('order_id', $order->id)->count())->toBe(0);
});

it('rejects a Livewire request with an invalid CSRF token before payment mutation', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = cashierPaymentOrder($cashier);
    $originalEnvironment = app()['env'];
    app()['env'] = 'local';

    try {
        $response = $this->actingAs($cashier)
            ->withSession(['_token' => 'current-session-token'])
            ->withHeader('X-CSRF-TOKEN', 'stale-page-token')
            ->post(route('default-livewire.update'), []);
    } finally {
        app()['env'] = $originalEnvironment;
    }

    $response->assertStatus(419);
    expect(Payment::query()->where('order_id', $order->id)->count())->toBe(0)
        ->and((string) $order->fresh()->status)->toBe('diterima');
});

it('forbids inactive cashiers and customers from cashier payment mutations and receipts', function (string $role) {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = cashierPaymentOrder($cashier);
    $user = User::factory()->create(['role' => $role === 'inactive_kasir' ? 'kasir' : $role]);
    if ($role === 'inactive_kasir') {
        $user->delete();
    }
    $this->actingAs($user);

    $this->get(route('kasir.order.show', $order))->assertForbidden();
    $this->get(route('kasir.order.receipt', $order))->assertForbidden();
    expect(Payment::query()->count())->toBe(0);
})->with([
    'inactive cashier' => 'inactive_kasir',
    'customer' => 'pelanggan',
]);

it('redirects guests from cashier order and receipt pages to login', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = cashierPaymentOrder($cashier);

    $this->get(route('kasir.order.show', $order))->assertRedirect(route('login'));
    $this->get(route('kasir.order.receipt', $order))->assertRedirect(route('login'));
});

it('forbids inactive cashiers and customers from recording payments directly through the manager', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $inactiveCashier = User::factory()->create(['role' => 'kasir']);
    $inactiveCashier->delete();
    $customer = User::factory()->create(['role' => 'pelanggan']);
    $order = cashierPaymentOrder($cashier);

    expect(fn () => app(OrderPaymentManager::class)->record($inactiveCashier, $order->id, 10000, 'tunai', null, null))
        ->toThrow(HttpException::class);
    expect(fn () => app(OrderPaymentManager::class)->record($customer, $order->id, 10000, 'tunai', null, null))
        ->toThrow(HttpException::class);
    expect(Payment::query()->count())->toBe(0);
});

it('rolls back a payment when its database record cannot be created', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = cashierPaymentOrder($cashier);
    $this->actingAs($cashier);
    Event::listen('eloquent.creating: '.Payment::class, function (): void {
        throw new RuntimeException('Simulasi kegagalan pembayaran.');
    });

    expect(fn () => Livewire::test(OrderShow::class, ['order' => $order])
        ->set('paymentAmount', '100.00')
        ->call('recordPayment'))
        ->toThrow(RuntimeException::class, 'Simulasi kegagalan pembayaran.');

    expect(Payment::query()->count())->toBe(0)
        ->and($order->fresh()->status)->toBe('diterima');
});

it('blocks payments on cancelled orders without changing their status', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = cashierPaymentOrder($cashier, '100000.00', 'dibatalkan');
    $this->actingAs($cashier);

    Livewire::test(OrderShow::class, ['order' => $order])
        ->set('paymentAmount', '100.00')
        ->call('recordPayment')
        ->assertHasErrors('paymentAmount')
        ->assertDispatched('washlog-alert');

    expect(Payment::query()->count())->toBe(0)
        ->and($order->fresh()->status)->toBe('dibatalkan');
});

it('prints only the authorized orders saved item snapshots and displays unpaid balances truthfully', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = cashierPaymentOrder($cashier);
    $order->customer->update(['phone' => '081299998888', 'address' => 'Alamat privat pelanggan']);
    $service = $order->items()->firstOrFail()->service;
    $service->update(['name' => 'Harga Terbaru', 'price' => '900000.00']);
    $this->actingAs($cashier);

    $this->get(route('kasir.order.receipt', $order))
        ->assertOk()
        ->assertSee('Nota Pembayaran')
        ->assertSee($order->order_number)
        ->assertSee('Cuci Kiloan Snapshot')
        ->assertSee('Rp 50.000,00')
        ->assertSee('Rp 100.000,00')
        ->assertSee('Sudah dibayar')
        ->assertSee('Rp 0,00')
        ->assertSee('Belum Bayar')
        ->assertSee('window.print()', false)
        ->assertDontSee('081299998888')
        ->assertDontSee('Alamat privat pelanggan')
        ->assertDontSee('Harga Terbaru');
});

it('prints partial payment status and remaining balance without labeling the order paid', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = cashierPaymentOrder($cashier);
    $order->payments()->create([
        'received_by' => $cashier->id,
        'amount' => '35000.00',
        'method' => 'transfer',
        'status' => 'berhasil',
        'paid_at' => now(),
    ]);
    $this->actingAs($cashier);

    $this->get(route('kasir.order.receipt', $order))
        ->assertOk()
        ->assertSee('Status pembayaran: Bayar Sebagian')
        ->assertSee('Rp 35.000,00')
        ->assertSee('Rp 65.000,00')
        ->assertSee('Transfer')
        ->assertSee('Berhasil')
        ->assertDontSee('Status pembayaran: Lunas');
});

it('renders a compact receipt with long order numbers and multiple item snapshots', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = cashierPaymentOrder($cashier);
    $orderNumber = 'WASH-'.str_repeat('1234567', 3).'123456';
    $order->update([
        'order_number' => $orderNumber,
        'subtotal' => '105000.00',
        'total_amount' => '105000.00',
    ]);
    $service = $order->items()->firstOrFail()->service;
    foreach (range(1, 5) as $number) {
        $order->items()->create([
            'service_id' => $service->id,
            'service_name' => 'Layanan tambahan dengan nama yang cukup panjang '.$number,
            'unit' => 'item',
            'quantity' => '1.000',
            'unit_price' => '1000.00',
            'line_total' => '1000.00',
        ]);
    }
    $this->actingAs($cashier);

    $this->get(route('kasir.order.receipt', $order))
        ->assertOk()
        ->assertSee($orderNumber)
        ->assertSee('Layanan tambahan dengan nama yang cukup panjang 5')
        ->assertSee('max-w-[420px]', false)
        ->assertSee('receipt-line-item', false)
        ->assertSee('Belum Bayar');
});

it('allows another active cashier and owner to print the order receipt', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $otherCashier = User::factory()->create(['role' => 'kasir']);
    $owner = User::factory()->create(['role' => 'owner']);
    $order = cashierPaymentOrder($cashier);

    $this->actingAs($otherCashier)->get(route('kasir.order.receipt', $order))->assertOk();
    Livewire::test(OrderReceipt::class, ['order' => $order])->assertOk();

    $this->actingAs($owner)->get(route('kasir.order.receipt', $order))->assertOk();
    Livewire::test(OrderReceipt::class, ['order' => $order])->assertOk();
});

it('keeps the full-page named receipt route and the existing order detail route', function () {
    expect(route('kasir.order.receipt', ['order' => 42]))->toContain('/kasir/order/42/nota')
        ->and(Route::has('kasir.order.receipt'))->toBeTrue()
        ->and(Route::has('kasir.order.show'))->toBeTrue();
});

it('keeps the payment obligation consistent across cashier, customer, and owner views', function (
    string $status,
    string $total,
    ?string $successfulPayment,
    string $paymentLabel,
    string $receiptLabel,
    int $remainingCents,
) {
    $this->freezeTime();
    $cashier = User::factory()->create(['role' => 'kasir']);
    $customer = User::factory()->create(['role' => 'pelanggan']);
    $owner = User::factory()->create(['role' => 'owner']);
    $order = cashierPaymentOrder($cashier, $total, $status);
    $order->update(['received_at' => now()]);
    $order->customer->update(['user_id' => $customer->id]);
    $pricing = app(OrderPricing::class);
    $paidCents = $successfulPayment === null ? 0 : $pricing->amountCents($successfulPayment);
    $remaining = $pricing->formatRupiah($pricing->formatCents($remainingCents));

    if ($successfulPayment !== null) {
        $order->payments()->create([
            'received_by' => $cashier->id,
            'amount' => $successfulPayment,
            'method' => 'tunai',
            'status' => 'berhasil',
            'paid_at' => now(),
        ]);
    }

    $this->actingAs($cashier);
    $detail = $this->get(route('kasir.order.show', $order))
        ->assertOk()
        ->assertSeeText($paymentLabel)
        ->assertSeeTextInOrder(['Sisa tagihan', $remaining]);
    $receipt = $this->get(route('kasir.order.receipt', $order))
        ->assertOk()
        ->assertSeeText('Status pembayaran: '.$receiptLabel)
        ->assertSeeTextInOrder(['Sisa tagihan', $remaining]);
    $this->get(route('kasir.dashboard', ['status' => 'semua']))
        ->assertOk()
        ->assertSeeText($receiptLabel);

    if ($status === 'dibatalkan') {
        $detail->assertDontSee('Simpan Pembayaran');
        $receipt->assertSeeText('Total order tercatat')->assertDontSeeText('Total tagihan');
    }

    if ($status === 'dibatalkan' && $successfulPayment !== null) {
        $receipt->assertSeeText('Berhasil')->assertSeeText($pricing->formatRupiah($successfulPayment))
            ->assertDontSeeText('Dikembalikan');
    }

    if ($total === '0.00') {
        $detail->assertDontSee('Simpan Pembayaran')->assertDontSeeText('Tagihan sudah lunas.');
        Livewire::test(OrderShow::class, ['order' => $order])
            ->set('paymentAmount', '1.00')
            ->call('recordPayment')
            ->assertHasErrors('paymentAmount');
    }

    $this->actingAs($customer)->get(route('pelanggan.pesanan.show', $order))
        ->assertOk()
        ->assertSeeText('Pembayaran '.$paymentLabel);

    $this->actingAs($owner);
    Livewire::test(OwnerReportIndex::class)
        ->assertSeeText('Sisa tagihan aktif')
        ->assertViewHas('report', fn (array $report): bool => $report['outstandingCents'] === $remainingCents
            && $report['cashReceivedCents'] === $paidCents
            && $report['orderValueCents'] === $pricing->amountCents($total));

    expect($order->payments()->count())->toBe($successfulPayment === null ? 0 : 1);
    if ($successfulPayment !== null) {
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'amount' => $successfulPayment,
            'status' => 'berhasil',
            'deleted_at' => null,
        ]);
    }
})->with([
    'unpaid' => ['diterima', '100000.00', null, 'Belum dibayar', 'Belum Bayar', 10_000_000],
    'partly paid' => ['diterima', '100000.00', '40000.00', 'Dibayar sebagian', 'Bayar Sebagian', 6_000_000],
    'fully paid' => ['selesai', '100000.00', '100000.00', 'Lunas', 'Lunas', 0],
    'cancelled without payment' => ['dibatalkan', '100000.00', null, 'Tidak ditagih', 'Tidak ditagih', 0],
    'cancelled with historical payment' => ['dibatalkan', '100000.00', '40000.00', 'Tidak ditagih', 'Tidak ditagih', 0],
    'zero total' => ['diterima', '0.00', null, 'Tanpa tagihan', 'Tanpa tagihan', 0],
]);
