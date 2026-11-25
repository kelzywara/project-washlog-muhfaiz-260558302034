<?php

use App\Livewire\Owner\Services\Create as CreateService;
use App\Livewire\Owner\Services\Edit as EditService;
use App\Livewire\Owner\Services\Index as IndexServices;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\WashlogSeeder;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

function createLaundryService(array $overrides = []): Service
{
    return Service::query()->create(array_merge([
        'name' => 'Cuci Kiloan',
        'description' => 'Cuci pakaian per kilogram',
        'unit' => 'kg',
        'price' => '7000.00',
        'estimated_duration_hours' => 24,
        'is_active' => true,
    ], $overrides));
}

function validLaundryServicePayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Cuci Express',
        'description' => 'Selesai lebih cepat',
        'unit' => 'kg',
        'price' => '15000.00',
        'estimatedDurationHours' => '12',
        'isActive' => true,
    ], $overrides);
}

function fillServiceForm(Testable $component, array $overrides = []): Testable
{
    $payload = validLaundryServicePayload($overrides);

    return $component
        ->set('form.name', $payload['name'])
        ->set('form.description', $payload['description'])
        ->set('form.unit', $payload['unit'])
        ->set('form.price', $payload['price'])
        ->set('form.estimatedDurationHours', $payload['estimatedDurationHours'])
        ->set('form.isActive', $payload['isActive']);
}

it('renders the full-page service list and status totals for owners', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    createLaundryService();
    createLaundryService(['name' => 'Setrika Saja', 'is_active' => false]);

    $this->actingAs($owner)
        ->get(route('owner.layanan.index'))
        ->assertOk()
        ->assertHeader('Pragma', 'no-cache')
        ->assertSee('Kelola Layanan')
        ->assertSee('Cuci Kiloan')
        ->assertSee('Setrika Saja')
        ->assertSee('Layanan aktif')
        ->assertSee('Layanan nonaktif')
        ->assertSee('aria-current="page"', false)
        ->assertSee('wire:navigate', false)
        ->assertSee('data-swal-livewire-action="setServiceStatus"', false);
});

it('creates services through the Livewire form and redirects with a success flash', function () {
    $this->actingAs(User::factory()->create(['role' => 'owner']))
        ->get(route('owner.layanan.create'))
        ->assertOk()
        ->assertSee('Tambah Layanan')
        ->assertSee('wire:submit="save"', false);

    $component = fillServiceForm(Livewire::test(CreateService::class));
    $component->call('save')
        ->assertRedirect(route('owner.layanan.index'))
        ->assertHasNoErrors();

    $this->assertDatabaseHas('services', [
        'name' => 'Cuci Express',
        'unit' => 'kg',
        'price' => '15000.00',
        'estimated_duration_hours' => 12,
        'is_active' => true,
    ]);
    expect(session('success'))->toBe('Layanan baru berhasil ditambahkan.');
});

it('updates services while keeping the same name and nullable estimates valid', function () {
    $this->actingAs(User::factory()->create(['role' => 'owner']));
    $service = createLaundryService();

    $this->get(route('owner.layanan.edit', $service))
        ->assertOk()
        ->assertSee('Edit Layanan')
        ->assertSee('Cuci Kiloan');

    $component = Livewire::test(EditService::class, ['service' => $service]);
    $component->set('form.name', $service->name)
        ->set('form.description', '')
        ->set('form.unit', 'item')
        ->set('form.price', '8750.50')
        ->set('form.estimatedDurationHours', '')
        ->set('form.isActive', false)
        ->call('save')
        ->assertRedirect(route('owner.layanan.index'))
        ->assertHasNoErrors();

    expect($service->fresh()->only(['name', 'description', 'price', 'unit', 'estimated_duration_hours', 'is_active']))
        ->toBe([
            'name' => 'Cuci Kiloan',
            'description' => null,
            'price' => '8750.50',
            'unit' => 'item',
            'estimated_duration_hours' => null,
            'is_active' => false,
        ]);
});

it('activates and deactivates services through a confirmed Livewire action without deleting them', function () {
    $this->actingAs(User::factory()->create(['role' => 'owner']));
    $service = createLaundryService();

    Livewire::test(IndexServices::class)
        ->call('setServiceStatus', $service->id, false)
        ->assertDispatched('washlog-alert', fn (string $event, array $parameters): bool => $parameters === [
            'type' => 'success',
            'message' => 'Layanan berhasil dinonaktifkan.',
        ]);

    expect($service->fresh()->is_active)->toBeFalse();
    $this->assertDatabaseHas('services', ['id' => $service->id]);

    Livewire::test(IndexServices::class)
        ->call('setServiceStatus', $service->id, true)
        ->assertDispatched('washlog-alert', fn (string $event, array $parameters): bool => $parameters === [
            'type' => 'success',
            'message' => 'Layanan berhasil diaktifkan kembali.',
        ]);

    expect($service->fresh()->is_active)->toBeTrue();
});

it('permanently deletes an unused service and refreshes the Livewire list', function () {
    $this->actingAs(User::factory()->create(['role' => 'owner']));
    $service = createLaundryService(['name' => 'Layanan Salah Input']);

    Livewire::test(IndexServices::class)
        ->assertSee('Layanan Salah Input')
        ->call('deleteService', $service->id)
        ->assertDispatched('washlog-alert', fn (string $event, array $parameters): bool => $parameters === [
            'type' => 'success',
            'message' => 'Layanan berhasil dihapus permanen.',
        ])
        ->assertDontSee('Layanan Salah Input');

    $this->assertModelMissing($service);
});

it('refuses to delete a service used by an order and preserves every transaction record', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $cashier = User::factory()->create(['role' => 'kasir']);
    $service = createLaundryService(['name' => 'Layanan Dengan Histori']);
    $customer = Customer::query()->create(['name' => 'Pelanggan Histori']);
    $order = Order::query()->create([
        'order_number' => 'WASH-SERVICE-DELETE-GUARD',
        'customer_id' => $customer->id,
        'created_by' => $cashier->id,
        'subtotal' => '7000.00',
        'discount_amount' => '0.00',
        'total_amount' => '7000.00',
    ]);
    $orderItem = OrderItem::query()->create([
        'order_id' => $order->id,
        'service_id' => $service->id,
        'service_name' => $service->name,
        'unit' => $service->unit,
        'quantity' => '1.000',
        'unit_price' => '7000.00',
        'line_total' => '7000.00',
    ]);
    $payment = Payment::query()->create([
        'order_id' => $order->id,
        'received_by' => $cashier->id,
        'amount' => '7000.00',
        'method' => 'tunai',
        'status' => 'berhasil',
        'paid_at' => now(),
    ]);
    $statusHistory = OrderStatusHistory::query()->create([
        'order_id' => $order->id,
        'changed_by' => $cashier->id,
        'from_status' => null,
        'to_status' => 'diterima',
    ]);
    $order->delete();
    $this->actingAs($owner);

    Livewire::test(IndexServices::class)
        ->call('deleteService', $service->id)
        ->assertDispatched('washlog-alert', fn (string $event, array $parameters): bool => $parameters === [
            'type' => 'error',
            'message' => 'Layanan tidak dapat dihapus karena sudah digunakan pada pesanan. Nonaktifkan layanan agar tidak dapat dipilih untuk order baru.',
        ]);

    $this->assertModelExists($service);
    $this->assertSoftDeleted($order);
    $this->assertModelExists($orderItem);
    $this->assertModelExists($payment);
    $this->assertModelExists($statusHistory);
    expect($orderItem->fresh()->service_id)->toBe($service->id)
        ->and($orderItem->fresh()->service_name)->toBe('Layanan Dengan Histori')
        ->and($orderItem->fresh()->unit_price)->toBe('7000.00');
});

it('handles a repeated permanent deletion without an exception or another mutation', function () {
    $this->actingAs(User::factory()->create(['role' => 'owner']));
    $service = createLaundryService(['name' => 'Layanan Sekali Hapus']);
    $component = Livewire::test(IndexServices::class);

    $component->call('deleteService', $service->id)
        ->assertDispatched('washlog-alert', fn (string $event, array $parameters): bool => $parameters === [
            'type' => 'success',
            'message' => 'Layanan berhasil dihapus permanen.',
        ]);

    $component->call('deleteService', $service->id)
        ->assertDispatched('washlog-alert', fn (string $event, array $parameters): bool => $parameters === [
            'type' => 'error',
            'message' => 'Layanan sudah tidak tersedia atau telah dihapus.',
        ]);

    $this->assertDatabaseMissing('services', ['id' => $service->id]);
});

it('searches and filters services reactively', function () {
    $this->actingAs(User::factory()->create(['role' => 'owner']));
    createLaundryService();
    createLaundryService(['name' => 'Setrika Saja', 'is_active' => false]);
    createLaundryService(['name' => 'Setrika Express', 'is_active' => true]);

    Livewire::test(IndexServices::class)
        ->set('search', 'Setrika')
        ->assertSee('Setrika Saja')
        ->assertSee('Setrika Express')
        ->assertDontSee('Cuci Kiloan')
        ->set('status', 'inactive')
        ->assertSee('Setrika Saja')
        ->assertDontSee('Setrika Express')
        ->set('status', 'active')
        ->assertSee('Setrika Express')
        ->assertDontSee('Setrika Saja')
        ->call('resetFilters')
        ->assertSee('Cuci Kiloan')
        ->assertSee('Setrika Express');
});

it('paginates the service list twelve items at a time', function () {
    $this->actingAs(User::factory()->create(['role' => 'owner']));

    foreach (range(1, 13) as $number) {
        createLaundryService(['name' => sprintf('Layanan %02d', $number)]);
    }

    Livewire::test(IndexServices::class)
        ->assertSee('Layanan 01')
        ->assertDontSee('Layanan 13')
        ->call('nextPage')
        ->assertSee('Layanan 13');
});

it('denies cashier and customer access to owner service pages and actions', function (string $role) {
    $user = User::factory()->create(['role' => $role]);
    $owner = User::factory()->create(['role' => 'owner']);
    $service = createLaundryService();

    $this->actingAs($user)
        ->get(route('owner.layanan.index'))
        ->assertForbidden();
    $this->get(route('owner.layanan.create'))->assertForbidden();
    $this->get(route('owner.layanan.edit', $service))->assertForbidden();

    $this->actingAs($owner);
    $component = Livewire::test(IndexServices::class);
    $this->actingAs($user);

    $component
        ->call('setServiceStatus', $service->id, false)
        ->assertForbidden();

    expect($service->fresh()->is_active)->toBeTrue();
})->with([
    'cashier' => 'kasir',
    'customer' => 'pelanggan',
]);

it('redirects guests from service pages and rejects guest Livewire actions', function () {
    $this->get(route('owner.layanan.index'))->assertRedirect(route('login'));
    $this->get(route('owner.layanan.create'))->assertRedirect(route('login'));

    $owner = User::factory()->create(['role' => 'owner']);
    $service = createLaundryService();
    $this->actingAs($owner);
    $component = Livewire::test(IndexServices::class);
    auth()->logout();

    $component
        ->call('setServiceStatus', $service->id, false)
        ->assertForbidden();

    expect($service->fresh()->is_active)->toBeTrue();
});

it('rejects permanent deletion when the current request is not an owner', function (string $role) {
    $owner = User::factory()->create(['role' => 'owner']);
    $service = createLaundryService(['name' => 'Layanan Terlindungi']);
    $this->actingAs($owner);
    $component = Livewire::test(IndexServices::class);

    if ($role === 'guest') {
        auth()->logout();
    } else {
        $this->actingAs(User::factory()->create(['role' => $role]));
    }

    $component->call('deleteService', $service->id)->assertForbidden();

    $this->assertModelExists($service);
})->with([
    'cashier' => 'kasir',
    'customer' => 'pelanggan',
    'guest' => 'guest',
]);

it('rejects duplicate service names through Livewire validation', function () {
    $this->actingAs(User::factory()->create(['role' => 'owner']));
    createLaundryService();

    fillServiceForm(Livewire::test(CreateService::class), ['name' => 'Cuci Kiloan'])
        ->call('save')
        ->assertHasErrors(['form.name' => 'unique']);

    $this->assertDatabaseMissing('services', ['name' => 'Cuci Express']);
});

it('rejects zero and negative service prices', function (string $price) {
    $this->actingAs(User::factory()->create(['role' => 'owner']));

    fillServiceForm(Livewire::test(CreateService::class), ['price' => $price])
        ->call('save')
        ->assertHasErrors('form.price');

    $this->assertDatabaseMissing('services', ['name' => 'Cuci Express']);
})->with([
    'zero' => '0',
    'negative' => '-1.00',
]);

it('rejects prices outside decimal precision or with more than two decimal places', function (string $price) {
    $this->actingAs(User::factory()->create(['role' => 'owner']));

    fillServiceForm(Livewire::test(CreateService::class), ['price' => $price])
        ->call('save')
        ->assertHasErrors('form.price');

    $this->assertDatabaseMissing('services', ['name' => 'Cuci Express']);
})->with([
    'over decimal capacity' => '10000000000.00',
    'too many decimal places' => '100.123',
]);

it('rejects units and estimates outside the allowed values', function (string $field, string $value) {
    $this->actingAs(User::factory()->create(['role' => 'owner']));
    $component = fillServiceForm(Livewire::test(CreateService::class));

    $component->set($field, $value)
        ->call('save')
        ->assertHasErrors($field);

    $this->assertDatabaseMissing('services', ['name' => 'Cuci Express']);
})->with([
    'unknown unit' => ['form.unit', 'meter'],
    'estimate below minimum' => ['form.estimatedDurationHours', '0'],
    'estimate above column capacity' => ['form.estimatedDurationHours', '65536'],
    'fractional estimate' => ['form.estimatedDurationHours', '1.5'],
]);

it('keeps historical order item price and totals when the service price changes', function () {
    $this->actingAs(User::factory()->create(['role' => 'owner']));
    $service = createLaundryService();
    $customer = Customer::query()->create(['name' => 'Pelanggan Tes']);
    $order = Order::query()->create([
        'order_number' => 'WASH-TEST-0001',
        'customer_id' => $customer->id,
    ]);
    $item = OrderItem::query()->create([
        'order_id' => $order->id,
        'service_id' => $service->id,
        'service_name' => $service->name,
        'unit' => $service->unit,
        'quantity' => '2.000',
        'unit_price' => '7000.00',
        'line_total' => '14000.00',
    ]);

    fillServiceForm(Livewire::test(EditService::class, ['service' => $service]), [
        'name' => $service->name,
        'price' => '9000.00',
    ])->call('save')->assertRedirect(route('owner.layanan.index'));

    expect($service->fresh()->price)->toBe('9000.00')
        ->and($item->fresh()->service_name)->toBe('Cuci Kiloan')
        ->and($item->fresh()->unit)->toBe('kg')
        ->and($item->fresh()->unit_price)->toBe('7000.00')
        ->and($item->fresh()->line_total)->toBe('14000.00');
});

it('does not expose legacy service mutation routes', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $service = createLaundryService();
    $this->actingAs($owner);

    $this->post('/owner/layanan')->assertMethodNotAllowed();
    $this->patch('/owner/layanan/'.$service->id)->assertNotFound();
    $this->patch('/owner/layanan/'.$service->id.'/activate')->assertNotFound();
    $this->patch('/owner/layanan/'.$service->id.'/deactivate')->assertNotFound();
});

it('preserves owner-edited service prices when the seeder runs again', function () {
    $this->app['env'] = 'local';
    $service = createLaundryService(['name' => 'Cuci Kiloan', 'price' => '8200.00']);

    app(WashlogSeeder::class)->run();

    expect($service->fresh()->price)->toBe('8200.00');
});
