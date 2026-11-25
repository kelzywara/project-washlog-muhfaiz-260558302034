<?php

use App\Livewire\Customers\Create as CreateCustomer;
use App\Livewire\Customers\Edit as EditCustomer;
use App\Livewire\Customers\Index as IndexCustomers;
use App\Livewire\Customers\Show as ShowCustomer;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

it('renders each full-page customer screen for owner and cashier roles', function (string $role, string $prefix) {
    $this->actingAs(User::factory()->create(['role' => $role]));
    $customer = Customer::query()->create(['name' => 'Pelanggan Halaman']);

    $this->get(route($prefix.'.pelanggan.index'))
        ->assertOk()
        ->assertSee('Data Pelanggan')
        ->assertSee('wire:model.live.debounce.300ms="search"', false)
        ->assertSee('wire:navigate', false);
    $this->get(route($prefix.'.pelanggan.create'))
        ->assertOk()
        ->assertSee('wire:submit="save"', false)
        ->assertSee('Profil tidak ditautkan otomatis', false);
    $this->get(route($prefix.'.pelanggan.edit', $customer))
        ->assertOk()
        ->assertSee('Edit Pelanggan');
    $this->get(route($prefix.'.pelanggan.show', $customer))
        ->assertOk()
        ->assertSee('Detail Pelanggan')
        ->assertSee('Riwayat Pesanan');
})->with([
    'owner' => ['owner', 'owner'],
    'cashier' => ['kasir', 'kasir'],
]);

it('keeps customer management routes and removes controller mutation endpoints', function () {
    expect(Route::has('owner.pelanggan.index'))->toBeTrue()
        ->and(Route::has('owner.pelanggan.create'))->toBeTrue()
        ->and(Route::has('owner.pelanggan.show'))->toBeTrue()
        ->and(Route::has('owner.pelanggan.edit'))->toBeTrue()
        ->and(Route::has('kasir.pelanggan.index'))->toBeTrue()
        ->and(Route::has('kasir.pelanggan.create'))->toBeTrue()
        ->and(Route::has('kasir.pelanggan.show'))->toBeTrue()
        ->and(Route::has('kasir.pelanggan.edit'))->toBeTrue()
        ->and(Route::has('owner.pelanggan.store'))->toBeFalse()
        ->and(Route::has('owner.pelanggan.update'))->toBeFalse()
        ->and(Route::has('owner.pelanggan.destroy'))->toBeFalse();

    $this->actingAs(User::factory()->create(['role' => 'owner']))
        ->post('/owner/pelanggan')
        ->assertMethodNotAllowed();
});

it('forbids customers and redirects guests from every customer management page', function (string $role) {
    if ($role !== 'guest') {
        $this->actingAs(User::factory()->create(['role' => $role]));
    }

    $customer = Customer::query()->create(['name' => 'Pelanggan Proteksi']);
    $routes = [
        route('owner.pelanggan.index'),
        route('owner.pelanggan.create'),
        route('owner.pelanggan.edit', $customer),
        route('owner.pelanggan.show', $customer),
        route('kasir.pelanggan.index'),
        route('kasir.pelanggan.create'),
        route('kasir.pelanggan.edit', $customer),
        route('kasir.pelanggan.show', $customer),
    ];

    foreach ($routes as $url) {
        $response = $this->get($url);

        if ($role === 'guest') {
            $response->assertRedirect(route('login'));
        } else {
            $response->assertForbidden();
        }
    }

})->with([
    'customer account' => 'pelanggan',
    'guest' => 'guest',
]);

it('rechecks the management role before a Livewire action mutates a customer', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $customer = Customer::query()->create(['name' => 'Target Aksi']);
    $this->actingAs($owner);
    $component = Livewire::test(IndexCustomers::class);
    $this->actingAs(User::factory()->create(['role' => 'pelanggan']));

    $component->call('deleteCustomer', $customer->id)->assertForbidden();

    $this->assertModelExists($customer);
});

it('validates required customer names and accepts an optional phone without linking matching accounts', function () {
    $this->actingAs(User::factory()->create(['role' => 'kasir']));
    $matchingAccount = User::factory()->create([
        'role' => 'pelanggan',
        'name' => 'Nama Akun Cocok',
        'phone' => '081234560202',
    ]);

    Livewire::test(CreateCustomer::class)
        ->set('form.phone', $matchingAccount->phone)
        ->call('save')
        ->assertHasErrors('form.name');

    Livewire::test(CreateCustomer::class)
        ->set('form.name', 'Profil Mandiri')
        ->set('form.phone', $matchingAccount->phone)
        ->set('form.address', '')
        ->set('form.notes', '')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('kasir.pelanggan.index'));

    $profile = Customer::query()->where('phone', $matchingAccount->phone)->firstOrFail();

    expect($profile->only(['user_id', 'name', 'phone']))
        ->toBe(['user_id' => null, 'name' => 'Profil Mandiri', 'phone' => $matchingAccount->phone]);
    $this->assertDatabaseMissing('customers', ['user_id' => $matchingAccount->id]);
});

it('rejects tampering with linked customer identity and route model properties', function () {
    $this->actingAs(User::factory()->create(['role' => 'owner']));
    $account = User::factory()->create(['role' => 'pelanggan']);
    $linkedCustomer = Customer::query()->create([
        'user_id' => $account->id,
        'name' => $account->name,
        'phone' => $account->phone,
    ]);
    $otherCustomer = Customer::query()->create(['name' => 'Pelanggan Lain']);

    expect(fn () => Livewire::test(EditCustomer::class, ['customer' => $linkedCustomer])
        ->set('form.customer', $otherCustomer))
        ->toThrow(CannotUpdateLockedPropertyException::class);
    expect(fn () => Livewire::test(ShowCustomer::class, ['customer' => $linkedCustomer])
        ->set('customerId', $otherCustomer->id))
        ->toThrow(CannotUpdateLockedPropertyException::class);

    Livewire::test(EditCustomer::class, ['customer' => $linkedCustomer])
        ->set('form.name', 'Nama Manipulasi')
        ->set('form.phone', '089999999999')
        ->set('form.address', 'Alamat Diubah')
        ->call('save')
        ->assertRedirect(route('owner.pelanggan.index'));

    expect($linkedCustomer->fresh()->only(['user_id', 'name', 'phone', 'address']))
        ->toBe(['user_id' => $account->id, 'name' => $account->name, 'phone' => $account->phone, 'address' => 'Alamat Diubah']);
});

it('searches customer and linked account contact fields and resets pagination', function () {
    $this->actingAs(User::factory()->create(['role' => 'owner']));

    foreach (range(1, 13) as $number) {
        Customer::query()->create(['name' => sprintf('Pelanggan %02d', $number)]);
    }

    $linkedAccount = User::factory()->create([
        'role' => 'pelanggan',
        'name' => 'Akun Dicari',
        'phone' => '081234560213',
    ]);
    Customer::query()->create([
        'user_id' => $linkedAccount->id,
        'name' => 'Profil Dengan Akun',
        'phone' => '081234560214',
    ]);

    $component = Livewire::test(IndexCustomers::class)
        ->assertSee('Pelanggan 01')
        ->assertDontSee('Pelanggan 13')
        ->call('nextPage')
        ->assertSee('Pelanggan 13')
        ->set('search', '081234560213')
        ->assertSee('Akun Dicari')
        ->assertDontSee('Pelanggan 13');

    $component->assertSee('Akun Dicari');
});

it('shows the latest ten orders including archived orders and preserves snapshot values', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $this->actingAs($cashier);
    $customer = Customer::query()->create(['name' => 'Pelanggan Dengan Riwayat']);
    $orders = [];

    foreach (range(0, 11) as $number) {
        $orders[] = Order::query()->create([
            'order_number' => sprintf('WASH-CUSTOMER-HISTORY-%02d', $number),
            'customer_id' => $customer->id,
            'created_by' => $cashier->id,
            'received_at' => now()->subMinutes($number),
            'total_amount' => '7000.00',
        ]);
    }

    $orders[0]->delete();
    OrderItem::query()->create([
        'order_id' => $orders[0]->id,
        'service_name' => 'Snapshot Layanan Lama',
        'unit' => 'kg',
        'quantity' => '1.000',
        'unit_price' => '7000.00',
        'line_total' => '7000.00',
    ]);
    $archivedPayment = Payment::query()->create([
        'order_id' => $orders[1]->id,
        'amount' => '7000.00',
        'method' => 'tunai',
        'status' => 'berhasil',
        'paid_at' => now(),
    ]);
    $archivedPayment->delete();

    $response = $this->get(route('kasir.pelanggan.show', $customer))
        ->assertOk()
        ->assertSee('WASH-CUSTOMER-HISTORY-00')
        ->assertSee('Snapshot Layanan Lama')
        ->assertSee('Rp 7.000,00')
        ->assertSee('Diarsipkan')
        ->assertDontSee('WASH-CUSTOMER-HISTORY-11');

    expect(substr_count($response->getContent(), 'Edit Pesanan'))->toBe(8);
    expect($orders[0]->fresh('items')->items->first()->unit_price)->toBe('7000.00');
});

it('deletes eligible profiles through a confirmed Livewire action and refuses archived order history', function () {
    $this->actingAs(User::factory()->create(['role' => 'owner']));
    $eligible = Customer::query()->create(['name' => 'Pelanggan Bisa Dihapus']);
    $withArchivedOrder = Customer::query()->create(['name' => 'Pelanggan Berorder Arsip']);
    $archivedOrder = Order::query()->create([
        'order_number' => 'WASH-CUSTOMER-ARCHIVED-ORDER',
        'customer_id' => $withArchivedOrder->id,
    ]);
    $archivedOrder->delete();

    $this->get(route('owner.pelanggan.index'))
        ->assertOk()
        ->assertSee('data-swal-livewire-action="deleteCustomer"', false)
        ->assertSee('data-swal-customer-id="'.$eligible->id.'"', false)
        ->assertDontSee('data-swal-customer-id="'.$withArchivedOrder->id.'"', false);

    Livewire::test(IndexCustomers::class)
        ->call('deleteCustomer', $withArchivedOrder->id)
        ->assertDispatched('washlog-alert', fn (string $event, array $parameters): bool => $parameters === [
            'type' => 'error',
            'message' => 'Profil yang memiliki riwayat pesanan tidak dapat dihapus.',
        ]);
    $this->assertModelExists($withArchivedOrder);
    $this->assertModelExists($archivedOrder);

    Livewire::test(IndexCustomers::class)
        ->call('deleteCustomer', $eligible->id)
        ->assertDispatched('washlog-alert', fn (string $event, array $parameters): bool => $parameters === [
            'type' => 'success',
            'message' => 'Data pelanggan berhasil dihapus.',
        ]);
    $this->assertDatabaseMissing('customers', ['id' => $eligible->id]);
});

it('keeps linked profiles ineligible for deletion even when called directly', function () {
    $this->actingAs(User::factory()->create(['role' => 'kasir']));
    $account = User::factory()->create(['role' => 'pelanggan']);
    $customer = Customer::query()->create([
        'user_id' => $account->id,
        'name' => $account->name,
        'phone' => $account->phone,
    ]);

    Livewire::test(IndexCustomers::class)
        ->call('deleteCustomer', $customer->id)
        ->assertDispatched('washlog-alert', fn (string $event, array $parameters): bool => $parameters === [
            'type' => 'error',
            'message' => 'Profil yang terhubung ke akun login tidak dapat dihapus.',
        ]);

    $this->assertModelExists($customer);
    expect($account->fresh()->customer->is($customer))->toBeTrue();
});
