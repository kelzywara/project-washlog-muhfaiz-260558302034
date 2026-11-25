<?php

use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;

it('allows missing user contact phones and preserves uniqueness for provided numbers', function () {
    $phoneColumn = collect(Schema::getColumns('users'))->firstWhere('name', 'phone');

    expect($phoneColumn['nullable'])->toBeTrue();

    User::factory()->create(['phone' => null]);
    User::factory()->create(['phone' => null]);
    User::factory()->create(['phone' => '081211110001']);

    expect(fn () => User::factory()->create(['phone' => '081211110001']))
        ->toThrow(QueryException::class);
});

it('refuses to roll back phone nullability while null phone values exist', function () {
    $user = User::factory()->create(['phone' => null]);
    $migration = require database_path('migrations/2026_11_18_043301_make_users_phone_nullable.php');

    expect(fn () => $migration->down())
        ->toThrow(RuntimeException::class, 'Kolom users.phone tidak dapat diwajibkan kembali selama masih ada akun tanpa nomor HP.');

    $this->assertModelExists($user);
    expect(collect(Schema::getColumns('users'))->firstWhere('name', 'phone')['nullable'])->toBeTrue();
});

it('retains customer account relations and order tracking with an optional account phone', function () {
    $customerAccount = User::factory()->create([
        'role' => 'pelanggan',
        'phone' => null,
    ]);
    $customer = Customer::query()->create([
        'user_id' => $customerAccount->id,
        'name' => $customerAccount->name,
        'phone' => null,
    ]);
    $order = Order::query()->create([
        'order_number' => 'WASH-PHONE-OPTIONAL-TEST',
        'customer_id' => $customer->id,
    ]);

    $this->actingAs($customerAccount)
        ->get(route('pelanggan.pesanan'))
        ->assertOk()
        ->assertSee($order->order_number);

    $this->get(route('pelanggan.pesanan.show', $order))
        ->assertOk()
        ->assertSee($order->order_number);

    expect($customerAccount->fresh()->customer->is($customer))->toBeTrue();
    expect($order->fresh()->customer_id)->toBe($customer->id);
});
