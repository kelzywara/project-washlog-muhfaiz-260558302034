<?php

use App\Livewire\Auth\Login;
use App\Livewire\Customers\Profile\Edit as CustomerProfile;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Exceptions\PublicPropertyNotFoundException;
use Livewire\Livewire;

it('renders the customer profile with account data and editable fields', function () {
    $customer = User::factory()->create(['role' => 'pelanggan']);
    $customer->customer()->create([
        'name' => $customer->name,
        'phone' => $customer->phone,
    ]);

    $this->actingAs($customer)
        ->get(route('pelanggan.profil'))
        ->assertOk()
        ->assertSee('Profil Saya')
        ->assertSee('Email untuk masuk')
        ->assertSee($customer->email)
        ->assertSee('wire:submit="save"', false)
        ->assertHeader('Pragma', 'no-cache');
});

it('updates only allowed profile fields and keeps email login working', function () {
    $customer = User::factory()->create([
        'role' => 'pelanggan',
        'password' => Hash::make('customer-password'),
        'email_verified_at' => now(),
    ]);
    $profile = $customer->customer()->create([
        'name' => $customer->name,
        'phone' => $customer->phone,
        'address' => 'Alamat lama',
        'notes' => 'Catatan internal tetap ada',
    ]);
    $originalId = $customer->id;
    $originalPassword = $customer->password;

    $this->actingAs($customer);
    Livewire::test(CustomerProfile::class)
        ->set('name', 'Nama Baru')
        ->set('email', '  CUSTOMER-BARU@EXAMPLE.TEST  ')
        ->set('phone', '081234567899')
        ->call('save')
        ->assertDispatched('washlog-alert', fn (string $event, array $parameters): bool => $parameters === [
            'type' => 'success',
            'message' => 'Profil berhasil diperbarui.',
        ])
        ->assertHasNoErrors();

    expect($customer->fresh()->only(['name', 'email', 'phone', 'role', 'email_verified_at']))
        ->toBe([
            'name' => 'Nama Baru',
            'email' => 'customer-baru@example.test',
            'phone' => '081234567899',
            'role' => 'pelanggan',
            'email_verified_at' => null,
        ])
        ->and($customer->fresh()->id)->toBe($originalId)
        ->and($customer->fresh()->password)->toBe($originalPassword);
    expect($profile->fresh()->only(['user_id', 'name', 'phone', 'address', 'notes']))
        ->toBe([
            'user_id' => $customer->id,
            'name' => 'Nama Baru',
            'phone' => '081234567899',
            'address' => 'Alamat lama',
            'notes' => 'Catatan internal tetap ada',
        ]);

    auth()->logout();
    Livewire::test(Login::class)
        ->set('email', 'customer-baru@example.test')
        ->set('password', 'customer-password')
        ->call('authenticate')
        ->assertRedirect(route('pelanggan.pesanan'))
        ->assertHasNoErrors();
});

it('validates customer profile email and phone values', function () {
    $customer = User::factory()->create(['role' => 'pelanggan']);
    $customer->customer()->create(['name' => $customer->name]);
    $otherAccount = User::factory()->create();

    $this->actingAs($customer);

    Livewire::test(CustomerProfile::class)
        ->set('name', '')
        ->call('save')
        ->assertHasErrors('name');

    Livewire::test(CustomerProfile::class)
        ->set('email', 'alamat-tidak-valid')
        ->call('save')
        ->assertHasErrors(['email' => 'email']);

    Livewire::test(CustomerProfile::class)
        ->set('email', $otherAccount->email)
        ->call('save')
        ->assertHasErrors(['email' => 'unique']);

    Livewire::test(CustomerProfile::class)
        ->set('phone', $otherAccount->phone)
        ->call('save')
        ->assertHasErrors(['phone' => 'unique']);
});

it('does not expose role, user id, or secret fields as editable Livewire properties', function (string $property, mixed $value) {
    $customer = User::factory()->create(['role' => 'pelanggan']);
    $customer->customer()->create(['name' => $customer->name]);
    $this->actingAs($customer);

    expect(fn () => Livewire::test(CustomerProfile::class)->set($property, $value))
        ->toThrow(PublicPropertyNotFoundException::class);

    expect($customer->fresh()->role)->toBe('pelanggan')
        ->and($customer->fresh()->id)->toBe($customer->id);
})->with([
    'role' => ['role', 'owner'],
    'user id' => ['user_id', 99],
    'password' => ['password', 'attacker-controlled'],
]);

it('redirects guests and forbids non-customers from customer profiles', function (?string $role) {
    if ($role !== null) {
        $this->actingAs(User::factory()->create(['role' => $role]));
    }

    $response = $this->get(route('pelanggan.profil'));

    if ($role === null) {
        $response->assertRedirect(route('login'));

        return;
    }

    $response->assertForbidden();
})->with([
    'guest' => null,
    'owner' => 'owner',
    'cashier' => 'kasir',
]);
