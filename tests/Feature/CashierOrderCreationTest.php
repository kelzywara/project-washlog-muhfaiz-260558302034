<?php

use App\Livewire\Cashier\OrderCreate;
use App\Livewire\Cashier\OrderEdit;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use App\Services\OrderWorkflow;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

function orderCustomer(array $attributes = []): Customer
{
    return Customer::query()->create(array_merge([
        'name' => 'Pelanggan Laundry',
        'phone' => '081234567000',
        'address' => 'Alamat uji',
    ], $attributes));
}

function orderService(array $attributes = []): Service
{
    return Service::query()->create(array_merge([
        'name' => 'Cuci Kiloan',
        'unit' => 'kg',
        'price' => '7000.00',
        'is_active' => true,
    ], $attributes));
}

function orderPayload(Customer $customer, Service $service, array $attributes = []): array
{
    return array_merge([
        'customer_id' => $customer->id,
        'items' => [['service_id' => $service->id, 'quantity' => '2.000']],
        'notes' => 'Catatan order',
    ], $attributes);
}

function createOrderComponent(array $payload): Testable
{
    return Livewire::test(OrderCreate::class)
        ->set('form.customerId', (string) ($payload['customer_id'] ?? ''))
        ->set('form.items', $payload['items'] ?? [['service_id' => '', 'quantity' => '']])
        ->set('form.notes', $payload['notes'] ?? '')
        ->call('save');
}

function editOrderComponent(Order $order, array $payload): Testable
{
    return Livewire::test(OrderEdit::class, ['order' => $order])
        ->set('form.customerId', (string) ($payload['customer_id'] ?? ''))
        ->set('form.items', $payload['items'] ?? [['service_id' => '', 'quantity' => '']])
        ->set('form.notes', $payload['notes'] ?? '')
        ->call('save');
}

it('creates an order using server pricing and immutable service snapshots', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $customer = orderCustomer();
    $service = orderService(['price' => '8750.25']);
    $this->actingAs($cashier);

    $this->get(route('kasir.order.create'))
        ->assertOk()
        ->assertSee('Input Order Laundry')
        ->assertSee('Pilih pelanggan')
        ->assertSee('Tambah layanan')
        ->assertSee('wire:submit="save"', false);
    $component = createOrderComponent(orderPayload($customer, $service))->assertHasNoErrors();

    $order = Order::query()->firstOrFail();
    $component->assertRedirect(route('kasir.order.show', $order));
    expect($order->created_by)->toBe($cashier->id)
        ->and($order->customer_id)->toBe($customer->id)
        ->and($order->order_number)->toStartWith('WASH-')
        ->and($order->status)->toBe('diterima')
        ->and((string) $order->subtotal)->toBe('17500.50')
        ->and((string) $order->discount_amount)->toBe('0.00')
        ->and((string) $order->total_amount)->toBe('17500.50');
    $this->assertDatabaseHas('order_items', [
        'order_id' => $order->id,
        'service_name' => $service->name,
        'unit' => 'kg',
        'quantity' => '2.000',
        'unit_price' => '8750.25',
        'line_total' => '17500.50',
    ]);
    $this->assertDatabaseHas('order_status_histories', [
        'order_id' => $order->id,
        'changed_by' => $cashier->id,
        'from_status' => null,
        'to_status' => 'diterima',
        'note' => 'Order diterima.',
    ]);
    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'order_number' => $order->order_number,
        'customer_id' => $customer->id,
        'created_by' => $cashier->id,
        'status' => 'diterima',
        'notes' => 'Catatan order',
    ]);

    $this->get(route('kasir.order.show', $order))
        ->assertOk()
        ->assertSee('Detail Pesanan')
        ->assertSee($order->order_number)
        ->assertSee('Rp 17.500,50');
});

it('previews totals on the server and prevents duplicate submission', function () {
    $this->actingAs(User::factory()->create(['role' => 'kasir']));
    $customer = orderCustomer();
    $service = orderService();

    $component = Livewire::test(OrderCreate::class)
        ->set('form.customerId', (string) $customer->id)
        ->set('form.items.0.service_id', (string) $service->id)
        ->set('form.items.0.quantity', '2.5')
        ->assertSee('Rp 17.500,00')
        ->call('save')
        ->call('save');

    $component->assertHasNoErrors();
    expect(Order::query()->count())->toBe(1)->and(OrderItem::query()->count())->toBe(1);
});

it('finds order customers by profile or account and keeps the selection while excluding linked history', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $account = User::factory()->create(['role' => 'pelanggan', 'name' => 'Akun Regresi', 'phone' => '081234567819']);
    $customer = orderCustomer(['user_id' => $account->id, 'name' => 'Profil Regresi']);
    orderCustomer(['name' => 'Pelanggan Lepas', 'phone' => '081234567820']);
    $history = orderCustomer(['name' => 'Arsip Regresi', 'phone' => $account->phone]);
    $history->forceFill(['history_user_id' => $account->id])->save();
    $service = orderService();
    $this->actingAs($cashier);

    $component = Livewire::test(OrderCreate::class)
        ->assertSee('Akun Regresi')
        ->assertDontSee('Arsip Regresi')
        ->set('customerSearch', '081234567820')
        ->assertSee('Pelanggan Lepas')
        ->assertDontSee('Akun Regresi')
        ->set('customerSearch', 'Akun Regresi')
        ->assertSee('Akun Regresi')
        ->assertDontSee('Pelanggan Lepas')
        ->set('customerSearch', 'Profil Regresi')
        ->assertSee('Akun Regresi')
        ->set('customerSearch', '081234567819')
        ->assertSee('Akun Regresi')
        ->assertDontSee('Arsip Regresi')
        ->set('form.customerId', (string) $customer->id)
        ->set('customerSearch', 'Pelanggan Lepas')
        ->assertSee('Pelanggan Lepas')
        ->assertSee('Akun Regresi')
        ->assertSet('form.customerId', (string) $customer->id)
        ->set('form.items.0.service_id', (string) $service->id)
        ->call('save')
        ->assertHasNoErrors();

    $order = Order::query()->sole();
    $component->assertRedirect(route('kasir.order.show', $order));
    $this->assertDatabaseHas('orders', ['id' => $order->id, 'customer_id' => $customer->id, 'created_by' => $cashier->id]);
    $this->assertDatabaseHas('customers', ['id' => $history->id, 'history_user_id' => $account->id]);
});

it('rejects invalid customers, inactive services, duplicate rows, and invalid quantities', function () {
    $this->actingAs(User::factory()->create(['role' => 'kasir']));
    $customer = orderCustomer();
    $active = orderService();
    $inactive = orderService(['name' => 'Nonaktif', 'is_active' => false]);

    createOrderComponent(orderPayload($customer, $inactive))->assertHasErrors('form.items.0.service_id');
    createOrderComponent(orderPayload($customer, $active, ['items' => [
        ['service_id' => $active->id, 'quantity' => '1'],
        ['service_id' => $active->id, 'quantity' => '2'],
    ]]))->assertHasErrors('form.items.1.service_id');
    createOrderComponent(orderPayload($customer, $active, ['items' => [
        ['service_id' => $active->id, 'quantity' => '1.0001'],
    ]]))->assertHasErrors('form.items.0.quantity');
    createOrderComponent(['customer_id' => '999999', 'items' => [], 'notes' => ''])->assertHasErrors();

    expect(Order::query()->count())->toBe(0);
});

it('accepts a standalone customer and does not link accounts by contact information', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $customer = orderCustomer();
    User::factory()->create(['role' => 'pelanggan', 'phone' => $customer->phone]);
    $service = orderService();
    $this->actingAs($cashier);

    createOrderComponent(orderPayload($customer, $service));

    expect($customer->fresh()->user_id)->toBeNull();
});

it('ignores manipulated price, totals, discount, status, and cashier identity', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $otherCashier = User::factory()->create(['role' => 'kasir']);
    $customer = orderCustomer();
    $service = orderService(['price' => '8750.25']);
    $this->actingAs($cashier);
    $attributes = orderPayload($customer, $service);
    $attributes += [
        'price' => '0.01', 'total_amount' => '0.01', 'discount_amount' => '500.00',
        'status' => 'selesai', 'created_by' => $otherCashier->id,
    ];

    createOrderComponent($attributes);

    $order = Order::query()->firstOrFail();
    expect($order->created_by)->toBe($cashier->id)->and($order->status)->toBe('diterima');
    $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'unit_price' => '8750.25']);
});

it('rejects extra item properties so client supplied prices cannot be persisted', function () {
    $this->actingAs(User::factory()->create(['role' => 'kasir']));
    $customer = orderCustomer();
    $service = orderService();

    Livewire::test(OrderCreate::class)
        ->set('form.customerId', (string) $customer->id)
        ->set('form.items', [['service_id' => (string) $service->id, 'quantity' => '1', 'unit_price' => '0.01']])
        ->call('save')
        ->assertHasErrors('form.items.0');

    expect(Order::query()->count())->toBe(0);
});

it('supports dynamic line item controls and requires integer item quantities', function () {
    $this->actingAs(User::factory()->create(['role' => 'kasir']));
    $component = Livewire::test(OrderCreate::class)->call('addItem')->assertCount('form.items', 2);
    $component->call('removeItem', 1)->assertCount('form.items', 1);
    $customer = orderCustomer();
    $service = orderService(['unit' => 'item']);

    createOrderComponent(orderPayload($customer, $service, ['items' => [
        ['service_id' => $service->id, 'quantity' => '1.5'],
    ]]))->assertHasErrors('form.items.0.quantity');
});

it('rolls back the order and snapshots when any line item fails to save', function () {
    $this->actingAs(User::factory()->create(['role' => 'kasir']));
    $customer = orderCustomer();
    $service = orderService();
    Event::listen('eloquent.creating: '.OrderItem::class, function (): void {
        throw new RuntimeException('Simulasi kegagalan item.');
    });

    expect(fn () => createOrderComponent(orderPayload($customer, $service)))->toThrow(RuntimeException::class);
    expect(Order::query()->count())->toBe(0)
        ->and(OrderItem::query()->count())->toBe(0)
        ->and(OrderStatusHistory::query()->count())->toBe(0);
});

it('denies guests and non-cashier roles access to order creation and edit', function () {
    $customer = orderCustomer();
    $service = orderService();
    $cashier = User::factory()->create(['role' => 'kasir']);
    $this->actingAs($cashier);
    createOrderComponent(orderPayload($customer, $service));
    $order = Order::query()->firstOrFail();

    $this->actingAs(User::factory()->create(['role' => 'pelanggan']));
    $this->get(route('kasir.order.create'))->assertForbidden();
    Livewire::test(OrderCreate::class)->assertForbidden();
    Livewire::test(OrderEdit::class, ['order' => $order])->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'owner']));
    $this->get(route('kasir.order.create'))->assertForbidden();
    Livewire::test(OrderCreate::class)->assertForbidden();

    auth()->logout();
    $this->get(route('kasir.order.create'))->assertRedirect(route('login'));
    $this->get(route('kasir.order.edit', $order))->assertRedirect(route('login'));
});

it('allows only the owning cashier to edit and preserves identity, discount, and snapshots', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $customer = orderCustomer();
    $newCustomer = orderCustomer(['name' => 'Pelanggan Baru', 'phone' => '081234567001']);
    $service = orderService();
    $newService = orderService(['name' => 'Cuci Express', 'price' => '10000.00']);
    $this->actingAs($cashier);
    createOrderComponent(orderPayload($customer, $service));
    $order = Order::query()->firstOrFail();
    $order->update(['discount_amount' => '1000.00', 'total_amount' => '13000.00']);

    $this->get(route('kasir.order.edit', $order))
        ->assertOk()
        ->assertSee('Edit Pesanan')
        ->assertSee('Simpan Perubahan')
        ->assertSee('wire:model="form.customerId"', false);
    Livewire::test(OrderEdit::class, ['order' => $order])
        ->assertSet('form.customerId', (string) $customer->id)
        ->assertSet('form.items.0.service_id', (string) $service->id)
        ->assertSet('form.items.0.quantity', '2.000')
        ->assertSet('form.notes', 'Catatan order');
    $editComponent = editOrderComponent($order, orderPayload($newCustomer, $newService, [
        'items' => [['service_id' => $newService->id, 'quantity' => '1.250']],
        'notes' => 'Catatan baru',
        'status' => 'selesai',
        'total_amount' => '0.01',
    ]))->assertHasNoErrors();
    $editComponent->assertRedirect(route('kasir.order.show', $order));

    $order->refresh();
    expect($order->customer_id)->toBe($newCustomer->id)
        ->and($order->created_by)->toBe($cashier->id)
        ->and($order->status)->toBe('diterima')
        ->and((string) $order->subtotal)->toBe('12500.00')
        ->and((string) $order->discount_amount)->toBe('1000.00')
        ->and((string) $order->total_amount)->toBe('11500.00')
        ->and($order->notes)->toBe('Catatan baru');
    $this->assertDatabaseHas('order_items', [
        'order_id' => $order->id, 'service_name' => 'Cuci Express', 'unit' => 'kg',
        'unit_price' => '10000.00', 'quantity' => '1.250', 'line_total' => '12500.00',
    ]);

    $this->actingAs(User::factory()->create(['role' => 'kasir']));
    $this->get(route('kasir.order.show', $order))->assertOk();
    $this->get(route('kasir.order.edit', $order))->assertOk();

    $inactiveCashier = User::factory()->create(['role' => 'kasir']);
    $inactiveCashier->delete();
    $this->actingAs($inactiveCashier);
    $this->get(route('kasir.order.show', $order))->assertForbidden();
    $this->get(route('kasir.order.edit', $order))->assertForbidden();
    expect(fn () => app(OrderWorkflow::class)->update($inactiveCashier, $order->id, []))
        ->toThrow(HttpException::class);
});

it('keeps an existing order unchanged when edit validation fails', function () {
    $this->actingAs(User::factory()->create(['role' => 'kasir']));
    $customer = orderCustomer();
    $active = orderService();
    $inactive = orderService(['name' => 'Layanan Nonaktif', 'is_active' => false]);
    createOrderComponent(orderPayload($customer, $active));
    $order = Order::query()->firstOrFail();

    editOrderComponent($order, orderPayload($customer, $inactive, ['notes' => 'Tidak tersimpan']))
        ->assertHasErrors('form.items.0.service_id');

    expect((string) $order->fresh()->subtotal)->toBe('14000.00')
        ->and($order->fresh()->notes)->toBe('Catatan order');
    $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'service_id' => $active->id]);
});

it('prevents editing orders with final statuses or payment records including soft deleted payments', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $customer = orderCustomer();
    $service = orderService();
    $this->actingAs($cashier);
    createOrderComponent(orderPayload($customer, $service));
    $order = Order::query()->firstOrFail();

    $order->update(['status' => 'diproses']);
    $this->get(route('kasir.order.edit', $order))->assertRedirect(route('kasir.order.show', $order));
    $order->update(['status' => 'diterima']);
    Payment::query()->create([
        'order_id' => $order->id, 'amount' => '100.00', 'method' => 'tunai', 'status' => 'berhasil',
    ])->delete();
    $this->get(route('kasir.order.edit', $order))->assertRedirect(route('kasir.order.show', $order));
    expect($order->fresh()->status)->toBe('diterima');
});

it('rolls back order edits if a replacement snapshot cannot be saved', function () {
    $this->actingAs(User::factory()->create(['role' => 'kasir']));
    $customer = orderCustomer();
    $oldService = orderService();
    $newService = orderService(['name' => 'Layanan Pengganti']);
    createOrderComponent(orderPayload($customer, $oldService));
    $order = Order::query()->firstOrFail();
    Event::listen('eloquent.creating: '.OrderItem::class, function (): void {
        throw new RuntimeException('Simulasi kegagalan item pengganti.');
    });

    expect(fn () => editOrderComponent($order, orderPayload($customer, $newService)))
        ->toThrow(RuntimeException::class);
    expect((string) $order->fresh()->subtotal)->toBe('14000.00')
        ->and($order->fresh()->notes)->toBe('Catatan order');
    $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'service_id' => $oldService->id]);
    $this->assertDatabaseMissing('order_items', ['order_id' => $order->id, 'service_id' => $newService->id]);
});

it('creates distinct order numbers on separate successful form submissions', function () {
    $this->actingAs(User::factory()->create(['role' => 'kasir']));
    $customer = orderCustomer();
    $service = orderService();

    createOrderComponent(orderPayload($customer, $service));
    createOrderComponent(orderPayload($customer, $service));

    expect(Order::query()->count())->toBe(2)
        ->and(Order::query()->pluck('order_number')->unique()->count())->toBe(2);
});

it('keeps a historical service price snapshot after the service price changes', function () {
    $this->actingAs(User::factory()->create(['role' => 'kasir']));
    $customer = orderCustomer();
    $service = orderService();
    createOrderComponent(orderPayload($customer, $service));
    $service->update(['price' => '9900.00']);

    $this->assertDatabaseHas('order_items', [
        'service_id' => $service->id,
        'service_name' => 'Cuci Kiloan',
        'unit_price' => '7000.00',
        'line_total' => '14000.00',
    ]);
});

it('calculates mixed kilogram and per-item lines with exact cent totals', function () {
    $this->actingAs(User::factory()->create(['role' => 'kasir']));
    $customer = orderCustomer();
    $kilogram = orderService(['price' => '7500.25']);
    $piece = orderService(['name' => 'Cuci Sepatu', 'unit' => 'item', 'price' => '12500.10']);

    createOrderComponent(orderPayload($customer, $kilogram, ['items' => [
        ['service_id' => $kilogram->id, 'quantity' => '1.125'],
        ['service_id' => $piece->id, 'quantity' => '2'],
    ]]));

    $order = Order::query()->firstOrFail();
    expect((string) $order->subtotal)->toBe('33437.98')
        ->and((string) $order->total_amount)->toBe('33437.98');
    $this->assertDatabaseHas('order_items', [
        'order_id' => $order->id, 'service_id' => $kilogram->id, 'line_total' => '8437.78',
    ]);
    $this->assertDatabaseHas('order_items', [
        'order_id' => $order->id, 'service_id' => $piece->id, 'line_total' => '25000.20',
    ]);
});

it('keeps the original service name, unit and price during note and quantity edits', function () {
    $this->actingAs(User::factory()->create(['role' => 'kasir']));
    $customer = orderCustomer();
    $service = orderService();
    $newService = orderService(['name' => 'Layanan baru', 'unit' => 'item', 'price' => '3000.00']);
    $originalName = $service->name;
    createOrderComponent(orderPayload($customer, $service));
    $order = Order::query()->sole();
    $initialTotal = $order->total_amount;

    $service->update(['name' => 'Nama katalog baru', 'unit' => 'item', 'price' => '20000.00']);
    editOrderComponent($order, orderPayload($customer, $service, ['notes' => 'Catatan baru']))->assertHasNoErrors();
    expect($order->fresh()->total_amount)->toBe($initialTotal);

    editOrderComponent($order, orderPayload($customer, $service, ['items' => [
        ['service_id' => (string) $service->id, 'quantity' => '2.500'],
        ['service_id' => (string) $newService->id, 'quantity' => '1'],
    ]]))->assertHasNoErrors();

    $snapshots = $order->items()->get()->keyBy('service_id');
    expect($snapshots[$service->id]->service_name)->toBe($originalName)
        ->and($snapshots[$service->id]->unit)->toBe('kg')
        ->and($snapshots[$service->id]->unit_price)->toBe('7000.00')
        ->and($snapshots[$newService->id]->unit_price)->toBe('3000.00')
        ->and($order->fresh()->total_amount)->toBe('20500.00');
});

it('returns the same order for a persisted submission and rejects a changed payload', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $customer = orderCustomer();
    $service = orderService();
    $key = (string) Str::uuid();
    $orders = app(OrderWorkflow::class);
    $payload = ['customer_id' => $customer->id, 'notes' => null, 'items' => [['service_id' => $service->id, 'quantity' => '1']]];

    $order = $orders->create($cashier, $payload, $key);
    expect($orders->create($cashier, $payload, $key)->id)->toBe($order->id);
    expect(fn () => $orders->create($cashier, [...$payload, 'notes' => 'Berbeda'], $key))
        ->toThrow(ValidationException::class);
    expect(Order::query()->count())->toBe(1);
});

it('retains an archived service snapshot when editing an older order', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $this->actingAs($cashier);
    $customer = orderCustomer();
    $service = orderService();
    createOrderComponent(orderPayload($customer, $service));
    $order = Order::query()->sole();
    $order->items()->update(['service_id' => null]);

    Livewire::test(OrderEdit::class, ['order' => $order])
        ->assertSee($service->name)
        ->set('form.notes', 'Arsip tidak mengubah tarif')->call('save')->assertHasNoErrors();

    expect($order->items()->sole()->service_id)->toBeNull()
        ->and($order->items()->sole()->unit_price)->toBe('7000.00')
        ->and($order->fresh()->total_amount)->toBe('14000.00');
});

it('rejects quantities beyond the supported range and fractional item units', function () {
    $this->actingAs(User::factory()->create(['role' => 'kasir']));
    $customer = orderCustomer();
    $service = orderService(['unit' => 'item']);

    createOrderComponent(orderPayload($customer, $service, ['items' => [
        ['service_id' => $service->id, 'quantity' => '1.5'],
    ]]))->assertHasErrors('form.items.0.quantity');
    createOrderComponent(orderPayload($customer, $service, ['items' => [
        ['service_id' => $service->id, 'quantity' => '10000000'],
    ]]))->assertHasErrors('form.items.0.quantity');

    expect(Order::query()->count())->toBe(0);
});

it('requires integral quantities for package services', function () {
    $this->actingAs(User::factory()->create(['role' => 'kasir']));
    $customer = orderCustomer();
    $service = orderService(['unit' => 'package']);

    createOrderComponent(orderPayload($customer, $service, ['items' => [
        ['service_id' => $service->id, 'quantity' => '1.25'],
    ]]))->assertHasErrors('form.items.0.quantity');

    expect(Order::query()->count())->toBe(0);
});

it('rejects totals that exceed the order amount columns', function () {
    $this->actingAs(User::factory()->create(['role' => 'kasir']));
    $customer = orderCustomer();
    $service = orderService(['price' => '9999999999.99']);

    createOrderComponent(orderPayload($customer, $service, ['items' => [
        ['service_id' => $service->id, 'quantity' => '2'],
    ]]))->assertHasErrors('form.items.0.quantity');

    expect(Order::query()->count())->toBe(0);
});

it('allows an already-selected service to remain after it becomes inactive', function () {
    $this->actingAs(User::factory()->create(['role' => 'kasir']));
    $customer = orderCustomer();
    $service = orderService();
    createOrderComponent(orderPayload($customer, $service));
    $order = Order::query()->firstOrFail();
    $service->update(['is_active' => false]);

    editOrderComponent($order, orderPayload($customer, $service, ['notes' => 'Tetap menggunakan snapshot lama']))
        ->assertHasNoErrors();

    expect($order->fresh()->notes)->toBe('Tetap menggunakan snapshot lama');
});

it('does not allow a newly selected inactive service during order edit', function () {
    $this->actingAs(User::factory()->create(['role' => 'kasir']));
    $customer = orderCustomer();
    $original = orderService();
    $inactive = orderService(['name' => 'Layanan baru nonaktif', 'is_active' => false]);
    createOrderComponent(orderPayload($customer, $original));
    $order = Order::query()->firstOrFail();

    editOrderComponent($order, orderPayload($customer, $inactive))
        ->assertHasErrors('form.items.0.service_id');

    $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'service_id' => $original->id]);
});

it('rejects edits when the retained discount exceeds the new subtotal', function () {
    $this->actingAs(User::factory()->create(['role' => 'kasir']));
    $customer = orderCustomer();
    $service = orderService();
    createOrderComponent(orderPayload($customer, $service));
    $order = Order::query()->firstOrFail();
    $order->update(['discount_amount' => '13000.00', 'total_amount' => '1000.00']);

    editOrderComponent($order, orderPayload($customer, $service, ['items' => [
        ['service_id' => $service->id, 'quantity' => '1'],
    ]]))->assertHasErrors('form.items');

    expect((string) $order->fresh()->subtotal)->toBe('14000.00');
});

it('rechecks order status if it changes after the edit page was opened', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $customer = orderCustomer();
    $service = orderService();
    $this->actingAs($cashier);
    createOrderComponent(orderPayload($customer, $service));
    $order = Order::query()->firstOrFail();
    $component = Livewire::test(OrderEdit::class, ['order' => $order]);
    $order->update(['status' => 'diproses']);

    $component->set('form.notes', 'Jangan simpan')->call('save')
        ->assertDispatched('washlog-alert');

    expect($order->fresh()->notes)->toBe('Catatan order');
});

it('rechecks soft-deleted payment records at the moment an edit is saved', function () {
    $this->actingAs(User::factory()->create(['role' => 'kasir']));
    $customer = orderCustomer();
    $service = orderService();
    createOrderComponent(orderPayload($customer, $service));
    $order = Order::query()->firstOrFail();
    $component = Livewire::test(OrderEdit::class, ['order' => $order]);
    Payment::query()->create([
        'order_id' => $order->id, 'amount' => '100.00', 'method' => 'tunai', 'status' => 'berhasil',
    ])->delete();

    $component->set('form.notes', 'Jangan simpan')->call('save')
        ->assertDispatched('washlog-alert');

    expect($order->fresh()->notes)->toBe('Catatan order');
});

it('keeps the order and its item when validation rejects an unknown customer', function () {
    $this->actingAs(User::factory()->create(['role' => 'kasir']));
    $customer = orderCustomer();
    $service = orderService();
    createOrderComponent(orderPayload($customer, $service));
    $order = Order::query()->firstOrFail();

    editOrderComponent($order, ['customer_id' => '999999', 'items' => [
        ['service_id' => $service->id, 'quantity' => '3'],
    ]])->assertHasErrors('form.customerId');

    expect($order->fresh()->customer_id)->toBe($customer->id);
    $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'quantity' => '2.000']);
});

it('moves a saved edit to the newly selected customer without changing the order identity', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $oldCustomer = orderCustomer();
    $newCustomer = orderCustomer(['name' => 'Pelanggan Riwayat Baru', 'phone' => '081234567002']);
    $service = orderService();
    $this->actingAs($cashier);
    createOrderComponent(orderPayload($oldCustomer, $service));
    $order = Order::query()->firstOrFail();
    $number = $order->order_number;

    editOrderComponent($order, orderPayload($newCustomer, $service));

    expect($order->fresh()->customer_id)->toBe($newCustomer->id)
        ->and($order->fresh()->order_number)->toBe($number)
        ->and($order->fresh()->created_by)->toBe($cashier->id);
});

it('shows saved item snapshots in the newly assigned customer order history', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $customer = orderCustomer(['name' => 'Pelanggan Riwayat Order']);
    $service = orderService(['name' => 'Setrika Kiloan']);
    $this->actingAs($cashier);
    createOrderComponent(orderPayload($customer, $service, [
        'items' => [['service_id' => $service->id, 'quantity' => '2.5']],
    ]));
    $order = Order::query()->firstOrFail();

    $this->get(route('kasir.pelanggan.show', $customer))
        ->assertOk()
        ->assertSee('Riwayat Pesanan')
        ->assertSee('Pelanggan Riwayat Order')
        ->assertSee($order->order_number)
        ->assertSee('Setrika Kiloan')
        ->assertSee('Rp 17.500,00');
});

it('does not render an order edit form for an inactive cashier or customer', function () {
    $creator = User::factory()->create(['role' => 'kasir']);
    $customer = orderCustomer();
    $service = orderService();
    $this->actingAs($creator);
    createOrderComponent(orderPayload($customer, $service));
    $order = Order::query()->firstOrFail();

    $inactiveCashier = User::factory()->create(['role' => 'kasir']);
    $inactiveCashier->delete();
    $this->actingAs($inactiveCashier);
    Livewire::test(OrderEdit::class, ['order' => $order])->assertForbidden();

    $this->actingAs(User::factory()->create(['role' => 'pelanggan']));
    Livewire::test(OrderEdit::class, ['order' => $order])->assertForbidden();
});

it('keeps the named create and edit page routes while removing legacy mutation routes', function () {
    expect(route('kasir.order.create'))->toContain('/kasir/order/baru')
        ->and(route('kasir.order.edit', ['order' => 42]))->toContain('/kasir/order/42/edit')
        ->and(Route::has('kasir.order.store'))->toBeFalse()
        ->and(Route::has('kasir.order.update'))->toBeFalse();
});

it('clears the only row instead of removing the required item row', function () {
    $this->actingAs(User::factory()->create(['role' => 'kasir']));

    Livewire::test(OrderCreate::class)
        ->set('form.items.0.service_id', '17')
        ->call('removeItem', 0)
        ->assertSet('form.items.0.service_id', '')
        ->assertSet('form.items.0.quantity', '1');
});
