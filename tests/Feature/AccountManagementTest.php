<?php

use App\Livewire\Auth\Login;
use App\Livewire\Customers\Create as CreateCustomer;
use App\Livewire\Customers\Edit as EditCustomer;
use App\Livewire\Customers\Index as IndexCustomers;
use App\Livewire\Owner\Cashiers\Create as CreateCashier;
use App\Livewire\Owner\Cashiers\Edit as EditCashier;
use App\Livewire\Owner\Cashiers\Index as IndexCashiers;
use App\Livewire\Owner\Cashiers\ResetPassword as ResetCashierPassword;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

it('lets the owner see cashier accounts and create a cashier with a hashed password', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $this->actingAs($owner);

    $this->get(route('owner.kasir.index'))
        ->assertOk()
        ->assertSee('Kelola Kasir')
        ->assertSee('Tambah Kasir');

    $this->get(route('owner.kasir.create'))
        ->assertOk()
        ->assertSee('wire:submit="save"', false)
        ->assertDontSee('name="role"', false);

    Livewire::test(CreateCashier::class)
        ->set('form.name', 'Kasir Baru')
        ->set('form.phone', '081234560001')
        ->set('form.email', 'kasir@example.test')
        ->set('form.password', 'secure-pass-123')
        ->call('save')
        ->assertRedirect(route('owner.kasir.index'))
        ->assertHasNoErrors();

    $cashier = User::query()->where('phone', '081234560001')->firstOrFail();
    expect($cashier->role)->toBe('kasir')
        ->and(Hash::check('secure-pass-123', $cashier->password))->toBeTrue();
    expect($cashier->toArray())->not->toHaveKey('password');
});

it('finds active and inactive cashiers by a partial email match', function () {
    $this->actingAs(User::factory()->create(['role' => 'owner']));
    $activeCashier = User::factory()->create(['role' => 'kasir', 'email' => 'shift-pagi@laundry.test']);
    $inactiveCashier = User::factory()->create(['role' => 'kasir', 'email' => 'shift-sore@laundry.test']);
    $inactiveCashier->delete();
    $unmatchedCashier = User::factory()->create(['role' => 'kasir', 'email' => 'kasir@example.test']);
    $customer = User::factory()->create(['role' => 'pelanggan', 'email' => 'pelanggan@laundry.test']);

    Livewire::test(IndexCashiers::class)
        ->set('search', ' @laundry.test ')
        ->assertSee($activeCashier->name)
        ->assertSee($inactiveCashier->name)
        ->assertDontSee($unmatchedCashier->name)
        ->assertDontSee($customer->name);
});

it('ignores a role submitted with the cashier create form', function () {
    $this->actingAs(User::factory()->create(['role' => 'owner']));

    Livewire::test(CreateCashier::class)
        ->set('form.role', 'owner')
        ->set('form.name', 'Kasir Proteksi')
        ->set('form.phone', '081234560091')
        ->set('form.email', 'kasir-proteksi@example.test')
        ->set('form.password', 'secure-pass-123')
        ->call('save')
        ->assertRedirect(route('owner.kasir.index'));

    $this->assertDatabaseHas('users', [
        'phone' => '081234560091',
        'role' => 'kasir',
    ]);
});

it('lets the owner edit and deactivate a cashier without deleting their user record', function () {
    $this->actingAs(User::factory()->create(['role' => 'owner']));
    $cashier = User::factory()->create(['role' => 'kasir']);

    Livewire::test(EditCashier::class, ['cashier' => $cashier])
        ->set('form.name', 'Kasir Diperbarui')
        ->set('form.phone', '081234560003')
        ->set('form.email', 'kasir-diperbarui@example.test')
        ->call('save')
        ->assertRedirect(route('owner.kasir.index'))
        ->assertHasNoErrors();

    expect($cashier->fresh()->only(['name', 'phone', 'email', 'role']))
        ->toBe(['name' => 'Kasir Diperbarui', 'phone' => '081234560003', 'email' => 'kasir-diperbarui@example.test', 'role' => 'kasir']);

    Livewire::test(IndexCashiers::class)
        ->call('deactivateCashier', $cashier->id)
        ->assertDispatched('washlog-alert', fn (string $event, array $parameters): bool => $parameters === [
            'type' => 'success',
            'message' => 'Akun kasir berhasil dinonaktifkan.',
        ]);

    expect($cashier->fresh()->trashed())->toBeTrue();
    $this->assertDatabaseHas('users', ['id' => $cashier->id, 'role' => 'kasir']);

    Livewire::test(IndexCashiers::class)
        ->call('restoreCashier', $cashier->id)
        ->assertDispatched('washlog-alert', fn (string $event, array $parameters): bool => $parameters === [
            'type' => 'success',
            'message' => 'Akun kasir berhasil dipulihkan.',
        ]);

    expect($cashier->fresh()->trashed())->toBeFalse();
});

it('does not authenticate a cashier after soft deletion', function () {
    $cashier = User::factory()->create([
        'role' => 'kasir',
        'email' => 'inactive-cashier@example.test',
        'password' => Hash::make('secure-pass-123'),
    ]);
    $cashier->delete();

    Livewire::test(Login::class)
        ->set('email', 'inactive-cashier@example.test')
        ->set('password', 'secure-pass-123')
        ->call('authenticate')
        ->assertHasErrors('email');
    $this->assertGuest();
});

it('allows the owner to create a cashier without a contact phone', function () {
    $this->actingAs(User::factory()->create(['role' => 'owner']));

    Livewire::test(CreateCashier::class)
        ->set('form.name', 'Kasir Tanpa Nomor')
        ->set('form.email', 'kasir-tanpa-nomor@example.test')
        ->set('form.password', 'secure-pass-123')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('owner.kasir.index'));

    $this->assertDatabaseHas('users', [
        'name' => 'Kasir Tanpa Nomor',
        'email' => 'kasir-tanpa-nomor@example.test',
        'phone' => null,
        'role' => 'kasir',
    ]);
});

it('does not allow the owner to edit an owner account through cashier endpoints', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $this->actingAs($owner);

    $this->get(route('owner.kasir.edit', $owner))->assertNotFound();

    Livewire::test(IndexCashiers::class)
        ->call('deactivateCashier', $owner->id)
        ->assertNotFound();

    expect($owner->fresh()->role)->toBe('owner');
});

it('denies cashier and customer roles access to cashier management', function (string $role) {
    $this->actingAs(User::factory()->create(['role' => $role]))
        ->get(route('owner.kasir.index'))
        ->assertForbidden();
})->with(['cashier' => 'kasir', 'customer' => 'pelanggan']);

it('lets owner and cashier create customer profiles and edit their details', function (string $role, string $routePrefix) {
    $this->actingAs(User::factory()->create(['role' => $role]));

    Livewire::test(CreateCustomer::class)
        ->set('form.name', 'Pelanggan Baru')
        ->set('form.phone', '081234560002')
        ->set('form.address', 'Jl. Melati 10')
        ->set('form.notes', 'Hubungi sebelum pengambilan')
        ->call('save')
        ->assertRedirect(route($routePrefix.'.pelanggan.index'))
        ->assertHasNoErrors();
    $customer = Customer::query()->where('phone', '081234560002')->firstOrFail();

    Livewire::test(EditCustomer::class, ['customer' => $customer])
        ->set('form.name', 'Nama Diperbarui')
        ->set('form.phone', '081234560002')
        ->set('form.address', 'Alamat Baru')
        ->set('form.notes', 'Hubungi sebelum pengambilan')
        ->call('save')
        ->assertRedirect(route($routePrefix.'.pelanggan.index'))
        ->assertHasNoErrors();

    expect($customer->fresh()->only(['name', 'phone', 'address', 'notes']))
        ->toBe(['name' => 'Nama Diperbarui', 'phone' => '081234560002', 'address' => 'Alamat Baru', 'notes' => 'Hubungi sebelum pengambilan']);
})->with([
    'owner' => ['owner', 'owner'],
    'cashier' => ['kasir', 'kasir'],
]);

it('keeps linked account identity fields unchanged when editing its customer profile', function () {
    $this->actingAs(User::factory()->create(['role' => 'kasir']));
    $account = User::factory()->create([
        'role' => 'pelanggan',
        'name' => 'Nama Akun',
        'phone' => '081234560005',
        'password' => Hash::make('customer-pass'),
    ]);
    $customer = Customer::query()->create([
        'user_id' => $account->id,
        'name' => $account->name,
        'phone' => $account->phone,
    ]);

    Livewire::test(EditCustomer::class, ['customer' => $customer])
        ->set('form.name', 'Manipulasi')
        ->set('form.phone', '081234569999')
        ->set('form.address', 'Alamat Baru')
        ->call('save')
        ->assertRedirect(route('kasir.pelanggan.index'))
        ->assertHasNoErrors();

    expect($account->fresh()->only(['name', 'phone', 'role']))
        ->toBe(['name' => 'Nama Akun', 'phone' => '081234560005', 'role' => 'pelanggan']);
    expect(Hash::check('customer-pass', $account->fresh()->password))->toBeTrue();
    expect($customer->fresh()->only(['user_id', 'name', 'phone', 'address']))
        ->toBe(['user_id' => $account->id, 'name' => 'Nama Akun', 'phone' => '081234560005', 'address' => 'Alamat Baru']);
});

it('denies customers access to customer management', function () {
    $this->actingAs(User::factory()->create(['role' => 'pelanggan']))
        ->get(route('kasir.pelanggan.index'))
        ->assertForbidden();
});

it('redirects guests to login from account management pages', function () {
    $this->get(route('owner.kasir.index'))->assertRedirect(route('login'));
    $this->get(route('owner.pelanggan.index'))->assertRedirect(route('login'));
});

it('rejects duplicate cashier phone and email values', function (string $field, string $value) {
    $this->actingAs(User::factory()->create(['role' => 'owner']));
    User::factory()->create([$field => $value]);

    $component = Livewire::test(CreateCashier::class)
        ->set('form.name', 'Kasir Baru')
        ->set('form.phone', '081234560001')
        ->set('form.email', 'kasir@example.test')
        ->set('form.password', 'secure-pass-123')
        ->set('form.'.$field, $value)
        ->call('save');

    $component->assertHasErrors('form.'.$field);

    $this->assertDatabaseMissing('users', ['phone' => '081234560001']);
})->with([
    'duplicate phone' => ['phone', '081234560010'],
    'duplicate email' => ['email', 'existing@example.test'],
]);

it('does not automatically link a new or edited customer profile to a matching account', function () {
    $this->actingAs(User::factory()->create(['role' => 'kasir']));
    $account = User::factory()->create([
        'role' => 'pelanggan',
        'name' => 'Nama Akun',
        'phone' => '081234560011',
    ]);
    $unrelatedAccount = User::factory()->create(['role' => 'pelanggan']);

    Livewire::test(CreateCustomer::class)
        ->set('form.name', 'Pelanggan Baru')
        ->set('form.phone', $account->phone)
        ->set('form.address', 'Jl. Melati 10')
        ->set('form.notes', 'Hubungi sebelum pengambilan')
        ->call('save')
        ->assertRedirect(route('kasir.pelanggan.index'));

    $createdCustomer = Customer::query()->where('phone', $account->phone)->firstOrFail();
    expect($createdCustomer->user_id)->toBeNull()
        ->and($createdCustomer->name)->toBe('Pelanggan Baru');

    Livewire::test(EditCustomer::class, ['customer' => $createdCustomer])
        ->set('form.name', 'Profil Diperbarui')
        ->set('form.phone', $account->phone)
        ->set('form.address', 'Jl. Melati 10')
        ->set('form.notes', 'Hubungi sebelum pengambilan')
        ->call('save')
        ->assertRedirect(route('kasir.pelanggan.index'));

    expect($createdCustomer->fresh()->user_id)->toBeNull()
        ->and($createdCustomer->fresh()->name)->toBe('Profil Diperbarui');
    $this->assertDatabaseMissing('customers', ['user_id' => $unrelatedAccount->id]);
});

it('refuses deletion of customers with orders or a linked login account', function () {
    $this->actingAs(User::factory()->create(['role' => 'owner']));
    $withOrder = Customer::query()->create(['name' => 'Ada Order']);
    Order::query()->create(['order_number' => 'WASH-TEST-CUSTOMER-1', 'customer_id' => $withOrder->id]);
    $linkedAccount = User::factory()->create(['role' => 'pelanggan']);
    $linked = Customer::query()->create(['user_id' => $linkedAccount->id, 'name' => $linkedAccount->name, 'phone' => $linkedAccount->phone]);

    Livewire::test(IndexCustomers::class)
        ->call('deleteCustomer', $withOrder->id)
        ->assertDispatched('washlog-alert', fn (string $event, array $parameters): bool => $parameters === [
            'type' => 'error',
            'message' => 'Profil yang memiliki riwayat pesanan tidak dapat dihapus.',
        ]);
    Livewire::test(IndexCustomers::class)
        ->call('deleteCustomer', $linked->id)
        ->assertDispatched('washlog-alert', fn (string $event, array $parameters): bool => $parameters === [
            'type' => 'error',
            'message' => 'Profil yang terhubung ke akun login tidak dapat dihapus.',
        ]);

    $this->assertModelExists($withOrder);
    $this->assertModelExists($linked);
});

it('requires the owner password confirmation for cashier password resets', function () {
    $owner = User::factory()->create(['role' => 'owner', 'password' => Hash::make('owner-current')]);
    $cashier = User::factory()->create(['role' => 'kasir', 'password' => Hash::make('old-password')]);
    $this->actingAs($owner);

    Livewire::test(ResetCashierPassword::class, ['cashier' => $cashier])
        ->set('form.current_password', 'wrong-password')
        ->set('form.password', 'new-password-123')
        ->set('form.password_confirmation', 'new-password-123')
        ->call('save')
        ->assertHasErrors('form.current_password');
    expect(Hash::check('old-password', $cashier->fresh()->password))->toBeTrue();

    Livewire::test(ResetCashierPassword::class, ['cashier' => $cashier])
        ->set('form.current_password', 'owner-current')
        ->set('form.password', 'new-password-123')
        ->set('form.password_confirmation', 'new-password-123')
        ->call('save')
        ->assertRedirect(route('owner.kasir.index'))
        ->assertHasNoErrors();

    expect(Hash::check('new-password-123', $cashier->fresh()->password))->toBeTrue();
});

it('preserves demo account identity and credentials through account management', function () {
    $demo = User::factory()->create([
        'name' => 'Kasir Washlog',
        'phone' => '08000000002',
        'email' => 'washlog-demo-kasir@washlog.invalid',
        'password' => Hash::make('kasir123'),
        'role' => 'kasir',
    ]);
    $originalPhone = $demo->phone;
    $originalPassword = $demo->password;
    $owner = User::factory()->create(['role' => 'owner']);
    $this->actingAs($owner);

    $this->get(route('owner.kasir.edit', $demo))->assertNotFound();
    $this->get(route('owner.kasir.password.edit', $demo))->assertNotFound();

    Livewire::test(EditCashier::class, ['cashier' => $demo])->assertNotFound();
    Livewire::test(IndexCashiers::class)->call('deactivateCashier', $demo->id)->assertNotFound();

    $demo->delete();
    Livewire::test(IndexCashiers::class)->call('restoreCashier', $demo->id)->assertNotFound();

    expect($demo->fresh()->phone)->toBe($originalPhone)
        ->and($demo->fresh()->password)->toBe($originalPassword)
        ->and($demo->fresh()->role)->toBe('kasir');
});
