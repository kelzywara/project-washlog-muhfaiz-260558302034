<?php

use App\Livewire\Cashier\OrderQueue;
use App\Livewire\Cashier\OrderShow;
use App\Livewire\Customers\Tracking\Index as CustomerTrackingIndex;
use App\Livewire\Customers\Tracking\Show as CustomerTrackingShow;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use App\Services\OrderPaymentManager;
use App\Services\OrderStatusManager;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

function trackingCustomer(array $attributes = []): Customer
{
    return Customer::query()->create(array_merge([
        'name' => 'Pelanggan Tracking',
        'phone' => '081298765400',
    ], $attributes));
}

function trackingService(): Service
{
    return Service::query()->create([
        'name' => 'Cuci Tracking '.strtoupper(substr((string) Str::ulid(), -6)),
        'unit' => 'kg',
        'price' => '8000.00',
        'is_active' => true,
    ]);
}

function createTrackedOrder(User $cashier, Customer $customer): Order
{
    $service = trackingService();
    $order = Order::query()->create([
        'order_number' => 'WASH-'.strtoupper((string) Str::ulid()),
        'customer_id' => $customer->id,
        'created_by' => $cashier->id,
        'status' => 'diterima',
        'subtotal' => '12000.00',
        'discount_amount' => '0.00',
        'total_amount' => '12000.00',
    ]);
    $order->items()->create([
        'service_id' => $service->id,
        'service_name' => $service->name,
        'unit' => $service->unit,
        'quantity' => '1.500',
        'unit_price' => $service->price,
        'line_total' => '12000.00',
    ]);
    $order->statusHistories()->create([
        'changed_by' => $cashier->id,
        'from_status' => null,
        'to_status' => 'diterima',
        'note' => 'Order diterima.',
        'created_at' => now(),
    ]);

    return $order;
}

it('shows active orders from all cashiers in the queue and excludes completed orders', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $otherCashier = User::factory()->create(['role' => 'kasir']);
    $order = createTrackedOrder($cashier, trackingCustomer());
    $otherOrder = createTrackedOrder($otherCashier, trackingCustomer(['phone' => '081298765401']));
    $completedOrder = createTrackedOrder($cashier, trackingCustomer(['phone' => '081298765402']));
    $completedOrder->update(['status' => 'selesai']);

    $this->actingAs($cashier)
        ->get(route('kasir.dashboard'))
        ->assertOk()
        ->assertSee('livewire.js', false)
        ->assertSee($order->order_number)
        ->assertSee($otherOrder->order_number)
        ->assertDontSee($completedOrder->order_number)
        ->assertSee('Pesanan diterima');

    Livewire::test(OrderQueue::class)
        ->assertSee($order->order_number)
        ->assertSee($otherOrder->order_number)
        ->assertDontSee($completedOrder->order_number);
});

it('keeps the queue route named and removes the legacy status mutation route', function () {
    expect(Route::has('kasir.dashboard'))->toBeTrue()
        ->and(Route::has('kasir.order.status.update'))->toBeFalse();

    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = createTrackedOrder($cashier, trackingCustomer());

    $this->actingAs($cashier)
        ->patch('/kasir/order/'.$order->id.'/status', ['status' => 'diproses'])
        ->assertNotFound();
});

it('paginates the queue and renders per-status counts across cashiers', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $otherCashier = User::factory()->create(['role' => 'kasir']);
    $customer = trackingCustomer();

    foreach (range(1, 13) as $number) {
        $order = createTrackedOrder($cashier, $customer);
        $order->update([
            'order_number' => 'WASH-QUEUE-'.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
            'received_at' => now()->subMinutes($number),
        ]);
        $order->update(['status' => match ($number) {
            1, 2, 3, 4, 5 => 'diterima',
            6, 7, 8, 9 => 'diproses',
            default => 'siap_diambil',
        }]);
    }

    $otherOrder = createTrackedOrder($otherCashier, $customer);

    $this->actingAs($cashier);

    $component = Livewire::test(OrderQueue::class)
        ->call('gotoPage', 1)
        ->assertSee('WASH-QUEUE-01')
        ->assertDontSee('WASH-QUEUE-13')
        ->assertSee($otherOrder->order_number)
        ->assertSee('Pesanan diterima')
        ->assertSee('Sedang diproses')
        ->assertSee('Siap diambil')
        ->call('nextPage')
        ->assertSee('WASH-QUEUE-13');

    $html = $component->html();

    expect($html)->toContain('>6<')->toContain('>4<');
});

it('clears the status note only after a successful transition', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = createTrackedOrder($cashier, trackingCustomer());
    $this->actingAs($cashier);

    $component = Livewire::test(OrderShow::class, ['order' => $order])
        ->assertSeeHtml('wire:model="statusNote"')
        ->set('statusNote', 'Mulai dicuci');

    $component->call('updateStatus', 'siap_diambil')
        ->assertDispatched('washlog-alert', fn (string $event, array $parameters): bool => $parameters['type'] === 'error')
        ->assertSet('statusNote', 'Mulai dicuci');

    $component->call('updateStatus', 'diproses')
        ->assertHasNoErrors()
        ->assertSet('statusNote', '');

    $this->assertDatabaseHas('order_status_histories', [
        'order_id' => $order->id,
        'to_status' => 'diproses',
        'note' => 'Mulai dicuci',
    ]);
});

it('moves a cashier order through each normal status and records every transition', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = createTrackedOrder($cashier, trackingCustomer());
    $this->actingAs($cashier);
    $component = Livewire::test(OrderShow::class, ['order' => $order]);

    foreach ([
        ['diterima', 'diproses'],
        ['diproses', 'siap_diambil'],
        ['siap_diambil', 'selesai'],
    ] as [$fromStatus, $toStatus]) {
        $component->call('updateStatus', $toStatus, 'Pembaruan '.$toStatus)
            ->assertDispatched('washlog-alert', fn (string $event, array $parameters): bool => $parameters === [
                'type' => 'success',
                'message' => 'Status pesanan berhasil diperbarui.',
            ])
            ->assertSee('Status: '.ucfirst(str_replace('_', ' ', $toStatus)))
            ->assertSee('Pembaruan '.$toStatus)
            ->assertDontSee('Edit Pesanan');

        if ($toStatus === 'diproses') {
            $component->assertSeeHtml('<option value="siap_diambil">Siap diambil</option>')
                ->assertDontSeeHtml('<option value="diproses">');
        } elseif ($toStatus === 'siap_diambil') {
            $component->assertSeeHtml('<option value="selesai">Selesai</option>')
                ->assertDontSeeHtml('<option value="siap_diambil">');
        } else {
            $component->assertSee('Status pesanan ini sudah final.')
                ->assertDontSee('data-order-status-form');
        }

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => $toStatus]);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'changed_by' => $cashier->id,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'note' => 'Pembaruan '.$toStatus,
        ]);
    }

    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'order_number' => $order->order_number,
        'customer_id' => $order->customer_id,
        'created_by' => $cashier->id,
        'subtotal' => '12000.00',
        'total_amount' => '12000.00',
    ]);
    $this->assertDatabaseHas('order_items', [
        'order_id' => $order->id,
        'quantity' => '1.500',
        'unit_price' => '8000.00',
        'line_total' => '12000.00',
    ]);

    expect($order->fresh()->completed_at)->not->toBeNull()
        ->and(OrderStatusHistory::query()->where('order_id', $order->id)->count())->toBe(4);
});

it('renders the current status and status form from fresh data on the full-page detail route', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = createTrackedOrder($cashier, trackingCustomer());

    $this->actingAs($cashier)
        ->get(route('kasir.order.show', $order))
        ->assertOk()
        ->assertSee('wire:id', false)
        ->assertSee('Status: Diterima')
        ->assertSeeHtml('<option value="diproses">Diproses</option>')
        ->assertSee('Edit Pesanan');
});

it('renders the MySQL received time and historical status time at the same Jakarta time', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = createTrackedOrder($cashier, trackingCustomer());
    $order->received_at = '2026-11-19 10:45:00';
    $order->save();

    $history = $order->statusHistories()->firstOrFail();
    $history->created_at = '2026-11-19 03:45:00';
    $history->save();

    $response = $this->actingAs($cashier)
        ->get(route('kasir.order.show', $order))
        ->assertOk()
        ->assertSee('Tanggal diterima')
        ->assertSee('19 November 2026, 10:45');

    expect(substr_count($response->getContent(), '19 November 2026, 10:45'))->toBe(2);
});

it('does not allow skipping a status or writing duplicate status history', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = createTrackedOrder($cashier, trackingCustomer());
    $this->actingAs($cashier);

    $component = Livewire::test(OrderShow::class, ['order' => $order]);
    $component->call('updateStatus', 'siap_diambil')
        ->assertDispatched('washlog-alert', fn (string $event, array $parameters): bool => $parameters === [
            'type' => 'error',
            'message' => 'Status hanya dapat bergerak ke tahap berikutnya.',
        ]);
    $component->call('updateStatus', 'diterima')
        ->assertDispatched('washlog-alert', fn (string $event, array $parameters): bool => $parameters === [
            'type' => 'error',
            'message' => 'Pesanan sudah berada pada status tersebut.',
        ]);

    $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'diterima']);
    expect(OrderStatusHistory::query()->where('order_id', $order->id)->count())->toBe(1);
});

it('does not write duplicate history when a successful status request is submitted again', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = createTrackedOrder($cashier, trackingCustomer());
    $this->actingAs($cashier);
    $component = Livewire::test(OrderShow::class, ['order' => $order]);

    $component->call('updateStatus', 'diproses', 'Pembaruan diproses')->assertHasNoErrors();
    $component->call('updateStatus', 'diproses')
        ->assertDispatched('washlog-alert', fn (string $event, array $parameters): bool => $parameters === [
            'type' => 'error',
            'message' => 'Pesanan sudah berada pada status tersebut.',
        ]);

    $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'diproses']);
    $component->assertSee('Status: Diproses')
        ->assertSee('Pembaruan diproses')
        ->assertSeeHtml('<option value="siap_diambil">Siap diambil</option>')
        ->assertDontSee('Edit Pesanan');
    expect(OrderStatusHistory::query()->where('order_id', $order->id)->count())->toBe(2);
});

it('keeps completed and cancelled orders final', function (string $finalStatus) {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = createTrackedOrder($cashier, trackingCustomer());
    $this->actingAs($cashier);
    $component = Livewire::test(OrderShow::class, ['order' => $order]);

    if ($finalStatus === 'selesai') {
        foreach (['diproses', 'siap_diambil', 'selesai'] as $status) {
            $component->call('updateStatus', $status)->assertHasNoErrors();
        }
    } else {
        $component->call('updateStatus', $finalStatus)->assertHasNoErrors();
    }

    $historyCount = OrderStatusHistory::query()->where('order_id', $order->id)->count();

    $component->call('updateStatus', 'diproses')
        ->assertDispatched('washlog-alert', fn (string $event, array $parameters): bool => $parameters === [
            'type' => 'error',
            'message' => 'Status pesanan sudah final dan tidak dapat diubah.',
        ]);

    $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => $finalStatus]);
    expect(OrderStatusHistory::query()->where('order_id', $order->id)->count())->toBe($historyCount);
})->with(['completed' => 'selesai', 'cancelled' => 'dibatalkan']);

it('allows cancellation before completion but blocks it when a payment record exists', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $customer = trackingCustomer();
    $unpaidOrder = createTrackedOrder($cashier, $customer);
    $this->actingAs($cashier);

    Livewire::test(OrderShow::class, ['order' => $unpaidOrder])
        ->call('updateStatus', 'dibatalkan', 'Alasan pembatalan')
        ->assertDispatched('washlog-alert', fn (string $event, array $parameters): bool => $parameters === [
            'type' => 'success',
            'message' => 'Status pesanan berhasil diperbarui.',
        ]);
    $this->assertDatabaseHas('order_status_histories', [
        'order_id' => $unpaidOrder->id,
        'from_status' => 'diterima',
        'to_status' => 'dibatalkan',
    ]);

    $paidOrder = createTrackedOrder($cashier, trackingCustomer(['phone' => '081298765402']));
    $payment = Payment::query()->create([
        'order_id' => $paidOrder->id,
        'amount' => '1000.00',
        'method' => 'tunai',
        'status' => 'berhasil',
    ]);
    $payment->delete();

    Livewire::test(OrderShow::class, ['order' => $paidOrder])
        ->call('updateStatus', 'dibatalkan')
        ->assertDispatched('washlog-alert', fn (string $event, array $parameters): bool => $parameters === [
            'type' => 'error',
            'message' => 'Pesanan dengan catatan pembayaran tidak dapat dibatalkan.',
        ]);

    $this->assertDatabaseHas('orders', ['id' => $paidOrder->id, 'status' => 'diterima']);
    expect(OrderStatusHistory::query()->where('order_id', $paidOrder->id)->count())->toBe(1);
});

it('exposes status updates to active cashiers and owners while rejecting inactive cashiers, customers, and guests', function () {
    $creator = User::factory()->create(['role' => 'kasir']);
    $order = createTrackedOrder($creator, trackingCustomer());

    $otherCashier = User::factory()->create(['role' => 'kasir']);
    $this->actingAs($otherCashier)
        ->get(route('kasir.order.show', $order))
        ->assertOk();

    $owner = User::factory()->create(['role' => 'owner']);
    $this->actingAs($owner)
        ->get(route('kasir.order.show', $order))
        ->assertOk();

    $inactiveCashier = User::factory()->create(['role' => 'kasir']);
    $inactiveCashier->delete();
    $this->actingAs($inactiveCashier)
        ->get(route('kasir.order.show', $order))
        ->assertForbidden();

    expect(fn () => app(OrderStatusManager::class)->transition($inactiveCashier, $order->id, 'diproses'))
        ->toThrow(HttpException::class);

    $customerAccount = User::factory()->create(['role' => 'pelanggan']);
    $this->actingAs($customerAccount)
        ->get(route('kasir.order.show', $order))
        ->assertForbidden();

    $this->actingAs($customerAccount)
        ->get(route('kasir.dashboard'))
        ->assertForbidden();

    expect(fn () => app(OrderStatusManager::class)->transition($customerAccount, $order->id, 'diproses'))
        ->toThrow(HttpException::class);

    auth()->logout();
    $this->get(route('kasir.order.show', $order))
        ->assertRedirect(route('login'));

    $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'diterima']);
});

it('rechecks the operator role on every Livewire queue and status request', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = createTrackedOrder($cashier, trackingCustomer());

    $this->actingAs($cashier);
    $queue = Livewire::test(OrderQueue::class);
    $status = Livewire::test(OrderShow::class, ['order' => $order]);

    $this->actingAs(User::factory()->create(['role' => 'pelanggan']));

    $queue->call('nextPage')->assertForbidden();
    $status->call('updateStatus', 'diproses')->assertForbidden();

    $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'diterima']);
    expect(OrderStatusHistory::query()->where('order_id', $order->id)->count())->toBe(1);
});

it('rejects a stale status page after the shared session switches to an inactive cashier', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = createTrackedOrder($cashier, trackingCustomer());
    $this->actingAs($cashier);
    $stalePage = Livewire::test(OrderShow::class, ['order' => $order]);

    $inactiveCashier = User::factory()->create(['role' => 'kasir']);
    $inactiveCashier->delete();
    $this->actingAs($inactiveCashier);
    $stalePage->call('updateStatus', 'diproses')->assertForbidden();

    $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'diterima']);
    expect(OrderStatusHistory::query()->where('order_id', $order->id)->count())->toBe(1);
});

it('validates Livewire status and note values and locks the order identifier', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = createTrackedOrder($cashier, trackingCustomer());
    $otherOrder = createTrackedOrder($cashier, trackingCustomer(['phone' => '081298765499']));
    $this->actingAs($cashier);

    $component = Livewire::test(OrderShow::class, ['order' => $order]);

    expect(fn () => $component->set('orderId', $otherOrder->id))
        ->toThrow(CannotUpdateLockedPropertyException::class);

    $component->call('updateStatus', 'mungkin')
        ->assertHasErrors(['status' => 'in']);
    $component->call('updateStatus', 'diproses', str_repeat('a', 501))
        ->assertHasErrors(['note' => 'max']);

    $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'diterima']);
    expect(OrderStatusHistory::query()->where('order_id', $order->id)->count())->toBe(1);
});

it('rolls back the order status if its history cannot be saved', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $order = createTrackedOrder($cashier, trackingCustomer());
    $this->actingAs($cashier);
    Event::listen('eloquent.creating: '.OrderStatusHistory::class, function (): void {
        throw new RuntimeException('Simulated status history failure.');
    });

    expect(fn () => Livewire::test(OrderShow::class, ['order' => $order])
        ->call('updateStatus', 'diproses'))
        ->toThrow(RuntimeException::class, 'Simulated status history failure.');

    $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'diterima']);
    expect(OrderStatusHistory::query()->where('order_id', $order->id)->count())->toBe(1);
});

it('shows only the authenticated customers own orders and tracking details', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $customerAccount = User::factory()->create(['role' => 'pelanggan']);
    $otherAccount = User::factory()->create(['role' => 'pelanggan']);
    $customer = trackingCustomer(['user_id' => $customerAccount->id]);
    $otherCustomer = trackingCustomer(['user_id' => $otherAccount->id, 'phone' => '081298765403']);
    $ownOrder = createTrackedOrder($cashier, $customer);
    $otherOrder = createTrackedOrder($cashier, $otherCustomer);

    $this->actingAs($customerAccount)
        ->get(route('pelanggan.pesanan'))
        ->assertOk()
        ->assertSee('wire:id', false)
        ->assertSee('livewire.js', false)
        ->assertSee($ownOrder->order_number)
        ->assertDontSee($otherOrder->order_number)
        ->assertSee('Cuci Tracking');

    $this->get(route('pelanggan.pesanan.show', $ownOrder))
        ->assertOk()
        ->assertSee('wire:id', false)
        ->assertSee('Riwayat status')
        ->assertSee('Diterima')
        ->assertSee('Order diterima.');

    $this->get(route('pelanggan.pesanan.show', $otherOrder))->assertNotFound();
});

it('paginates only the authenticated customers orders through Livewire', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $account = User::factory()->create(['role' => 'pelanggan']);
    $otherAccount = User::factory()->create(['role' => 'pelanggan']);
    $customer = trackingCustomer(['user_id' => $account->id]);
    $otherCustomer = trackingCustomer(['user_id' => $otherAccount->id, 'phone' => '081298765404']);

    foreach (range(1, 11) as $number) {
        $order = createTrackedOrder($cashier, $customer);
        $order->update([
            'order_number' => 'WASH-CUSTOMER-PAGE-'.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
            'received_at' => now()->subMinutes($number),
        ]);
    }

    $otherOrder = createTrackedOrder($cashier, $otherCustomer);
    $this->actingAs($account);

    Livewire::test(CustomerTrackingIndex::class)
        ->assertSee('WASH-CUSTOMER-PAGE-01')
        ->assertDontSee('WASH-CUSTOMER-PAGE-11')
        ->assertDontSee($otherOrder->order_number)
        ->call('nextPage')
        ->assertSee('WASH-CUSTOMER-PAGE-11')
        ->assertDontSee('WASH-CUSTOMER-PAGE-01')
        ->assertDontSee($otherOrder->order_number);
});

it('renders the customer order snapshot, full status history, estimate, and WIB timestamps', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $account = User::factory()->create(['role' => 'pelanggan']);
    $customer = trackingCustomer(['user_id' => $account->id]);
    $order = createTrackedOrder($cashier, $customer);
    $order->update([
        'status' => 'siap_diambil',
        'received_at' => '2026-11-19 10:45:00',
        'estimated_completed_at' => '2026-11-20 12:30:00',
    ]);
    $history = $order->statusHistories()->create([
        'changed_by' => $cashier->id,
        'from_status' => 'diterima',
        'to_status' => 'siap_diambil',
        'note' => 'Cucian siap diambil',
    ]);
    $history->created_at = '2026-11-19 03:45:00';
    $history->save();

    $this->actingAs($account)
        ->get(route('pelanggan.pesanan.show', $order))
        ->assertOk()
        ->assertSee($order->order_number)
        ->assertSee('Status saat ini')
        ->assertSee('Siap diambil')
        ->assertSee('Riwayat status')
        ->assertSee('Order diterima.')
        ->assertSee('Cucian siap diambil')
        ->assertSee('1.5 kg')
        ->assertSee('Rp 8.000,00 per kg')
        ->assertSee('Rp 12.000,00')
        ->assertSee('Estimasi selesai')
        ->assertSee('19 November 2026, 10:45')
        ->assertSee('20 November 2026, 19:30');

    expect($history->fresh()->order_id)->toBe($order->id)
        ->and($history->fresh()->created_at->format('H:i'))->toBe('03:45');
});

it('renders final customer order states and optional completion estimates', function (string $status) {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $account = User::factory()->create(['role' => 'pelanggan']);
    $customer = trackingCustomer(['user_id' => $account->id]);
    $order = createTrackedOrder($cashier, $customer);
    $order->update([
        'status' => $status,
        'estimated_completed_at' => null,
    ]);

    $this->actingAs($account)
        ->get(route('pelanggan.pesanan.show', $order))
        ->assertOk()
        ->assertSee(ucfirst($status === 'dibatalkan' ? 'Dibatalkan' : $status))
        ->assertDontSee('Estimasi selesai')
        ->assertDontSee('Ubah status');
})->with([
    'completed' => 'selesai',
    'cancelled' => 'dibatalkan',
]);

it('does not reveal unlinked customer orders even when contact details match', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $account = User::factory()->create(['role' => 'pelanggan', 'phone' => '081298765405']);
    $unlinkedProfile = trackingCustomer(['phone' => $account->phone]);
    $unlinkedOrder = createTrackedOrder($cashier, $unlinkedProfile);
    $this->actingAs($account);

    Livewire::test(CustomerTrackingIndex::class)
        ->assertSee('Belum ada pesanan terhubung')
        ->assertDontSee($unlinkedOrder->order_number);

    $this->get(route('pelanggan.pesanan.show', $unlinkedOrder))->assertNotFound();
    Livewire::test(CustomerTrackingShow::class, ['order' => $unlinkedOrder])->assertNotFound();
});

it('rejects tracking order identifier tampering and rechecks ownership on each request', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $account = User::factory()->create(['role' => 'pelanggan']);
    $otherAccount = User::factory()->create(['role' => 'pelanggan']);
    $customer = trackingCustomer(['user_id' => $account->id]);
    $otherCustomer = trackingCustomer(['user_id' => $otherAccount->id, 'phone' => '081298765406']);
    $ownOrder = createTrackedOrder($cashier, $customer);
    $otherOrder = createTrackedOrder($cashier, $otherCustomer);
    $this->actingAs($account);
    $component = Livewire::test(CustomerTrackingShow::class, ['order' => $ownOrder]);

    expect(fn () => $component->set('orderId', $otherOrder->id))
        ->toThrow(CannotUpdateLockedPropertyException::class);

    $customer->update(['user_id' => null]);
    $component->call('$refresh')->assertNotFound();
});

it('keeps tracking page routes named and bound to full-page Livewire', function () {
    expect(Route::has('pelanggan.pesanan'))->toBeTrue()
        ->and(Route::has('pelanggan.pesanan.show'))->toBeTrue();

    $routes = collect(Route::getRoutes()->getRoutesByName())
        ->only(['pelanggan.pesanan', 'pelanggan.pesanan.show'])
        ->map(fn ($route): string => $route->getActionName());

    expect($routes)->toHaveCount(2)
        ->and($routes->every(fn (string $action): bool => str_contains($action, 'LivewirePageController')))->toBeTrue();
});

it('forbids owner and cashier from both customer tracking routes', function (string $role) {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $account = User::factory()->create(['role' => 'pelanggan']);
    $customer = trackingCustomer(['user_id' => $account->id]);
    $order = createTrackedOrder($cashier, $customer);
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->get(route('pelanggan.pesanan'))
        ->assertForbidden();
    $this->get(route('pelanggan.pesanan.show', $order))->assertForbidden();
})->with(['owner' => 'owner', 'cashier' => 'kasir']);

it('rechecks customer role during Livewire pagination requests', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $account = User::factory()->create(['role' => 'pelanggan']);
    $customer = trackingCustomer(['user_id' => $account->id]);
    createTrackedOrder($cashier, $customer);
    $this->actingAs($account);
    $component = Livewire::test(CustomerTrackingIndex::class);

    $account->update(['role' => 'kasir']);

    $component->call('nextPage')->assertForbidden();
});

it('shows an empty customer tracking state without a linked profile or orders', function () {
    $accountWithoutProfile = User::factory()->create(['role' => 'pelanggan']);
    $this->actingAs($accountWithoutProfile)
        ->get(route('pelanggan.pesanan'))
        ->assertOk()
        ->assertSee('Belum ada pesanan terhubung');

    $customerWithoutOrders = trackingCustomer(['user_id' => $accountWithoutProfile->id]);
    expect($customerWithoutOrders->orders()->count())->toBe(0);
    $this->get(route('pelanggan.pesanan'))->assertSee('Belum ada pesanan terhubung');
});

it('requires guests to log in before viewing tracking pages', function () {
    $this->get(route('pelanggan.pesanan'))->assertRedirect(route('login'));
    $this->get(route('pelanggan.pesanan.show', 1))->assertRedirect(route('login'));
});

it('lets another active cashier and owner process cashier A order while isolating customers and blocking inactive cashiers', function () {
    $cashierA = User::factory()->create(['role' => 'kasir']);
    $cashierB = User::factory()->create(['role' => 'kasir']);
    $inactiveCashier = User::factory()->create(['role' => 'kasir']);
    $inactiveCashier->delete();
    $owner = User::factory()->create(['role' => 'owner']);

    $orderOwnerUser = User::factory()->create(['role' => 'pelanggan']);
    $otherCustomerUser = User::factory()->create(['role' => 'pelanggan']);
    $customerProfile = trackingCustomer(['user_id' => $orderOwnerUser->id]);
    $order = createTrackedOrder($cashierA, $customerProfile);
    $order->update(['subtotal' => '50000.00', 'total_amount' => '50000.00']);

    $this->actingAs($cashierB);
    $this->get(route('kasir.dashboard'))->assertOk()->assertSee($order->order_number);
    $this->get(route('kasir.order.show', $order))->assertOk()->assertSee($order->order_number);
    $this->get(route('kasir.order.receipt', $order))->assertOk();

    Livewire::test(OrderShow::class, ['order' => $order])
        ->call('updateStatus', 'diproses', 'Diproses oleh kasir B')
        ->assertHasNoErrors()
        ->set('paymentAmount', '20000.00')
        ->set('paymentMethod', 'tunai')
        ->call('recordPayment')
        ->assertHasNoErrors();

    $this->actingAs($owner);
    $this->get(route('kasir.dashboard'))->assertOk()->assertSee($order->order_number);
    $this->get(route('kasir.order.show', $order))->assertOk()->assertSee($order->order_number);
    $this->get(route('kasir.order.receipt', $order))->assertOk();

    Livewire::test(OrderShow::class, ['order' => $order])
        ->call('updateStatus', 'siap_diambil', 'Siap oleh owner')
        ->assertHasNoErrors()
        ->set('paymentAmount', '30000.00')
        ->set('paymentMethod', 'transfer')
        ->call('recordPayment')
        ->assertHasNoErrors();

    expect($order->fresh()->status)->toBe('siap_diambil')
        ->and(OrderStatusHistory::query()->where('order_id', $order->id)->where('changed_by', $cashierB->id)->where('to_status', 'diproses')->exists())->toBeTrue()
        ->and(OrderStatusHistory::query()->where('order_id', $order->id)->where('changed_by', $owner->id)->where('to_status', 'siap_diambil')->exists())->toBeTrue()
        ->and(Payment::query()->where('order_id', $order->id)->where('received_by', $cashierB->id)->exists())->toBeTrue()
        ->and(Payment::query()->where('order_id', $order->id)->where('received_by', $owner->id)->exists())->toBeTrue();

    $this->actingAs($orderOwnerUser)
        ->get(route('pelanggan.pesanan.show', $order))
        ->assertOk()
        ->assertSee($order->order_number);

    $this->actingAs($otherCustomerUser)
        ->get(route('pelanggan.pesanan.show', $order))
        ->assertNotFound();
    $this->actingAs($otherCustomerUser)
        ->get(route('kasir.order.show', $order))
        ->assertForbidden();

    $this->actingAs($inactiveCashier)
        ->get(route('kasir.dashboard'))
        ->assertForbidden();
    $this->actingAs($inactiveCashier)
        ->get(route('kasir.order.show', $order))
        ->assertForbidden();
    $this->actingAs($inactiveCashier)
        ->get(route('kasir.order.receipt', $order))
        ->assertForbidden();

    expect(fn () => app(OrderStatusManager::class)->transition($inactiveCashier, $order->id, 'selesai'))
        ->toThrow(HttpException::class);
    expect(fn () => app(OrderPaymentManager::class)->record($inactiveCashier, $order->id, 1000, 'tunai', null, null))
        ->toThrow(HttpException::class);
});
