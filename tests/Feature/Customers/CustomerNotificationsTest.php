<?php

use App\Livewire\Customers\Notifications\Index as CustomerNotifications;
use App\Models\Order;
use App\Models\User;
use Livewire\Livewire;

it('shows only real status changes for orders linked to the signed-in customer', function () {
    $customer = User::factory()->create(['role' => 'pelanggan']);
    $profile = $customer->customer()->create([
        'name' => $customer->name,
        'phone' => $customer->phone,
    ]);
    $otherCustomer = User::factory()->create(['role' => 'pelanggan']);
    $otherProfile = $otherCustomer->customer()->create([
        'name' => $otherCustomer->name,
        'phone' => $otherCustomer->phone,
    ]);
    $customerOrder = Order::query()->create([
        'order_number' => 'WASH-NOTIFY-OWN',
        'customer_id' => $profile->id,
        'status' => 'diproses',
    ]);
    $otherOrder = Order::query()->create([
        'order_number' => 'WASH-NOTIFY-OTHER',
        'customer_id' => $otherProfile->id,
        'status' => 'diproses',
    ]);
    $customerOrder->statusHistories()->create([
        'from_status' => null,
        'to_status' => 'diterima',
        'note' => 'Catatan awal yang bukan perubahan.',
    ]);
    $customerOrder->statusHistories()->create([
        'from_status' => 'diterima',
        'to_status' => 'diproses',
        'note' => 'Cucian mulai diproses.',
    ]);
    $otherOrder->statusHistories()->create([
        'from_status' => 'diterima',
        'to_status' => 'diproses',
        'note' => 'Catatan pelanggan lain.',
    ]);

    $this->actingAs($customer)
        ->get(route('pelanggan.notifikasi'))
        ->assertOk()
        ->assertHeader('Pragma', 'no-cache')
        ->assertSee($customerOrder->order_number)
        ->assertSee('Cucian mulai diproses.')
        ->assertSee('Diterima')
        ->assertSee('Diproses')
        ->assertDontSee('Catatan awal yang bukan perubahan.')
        ->assertDontSee($otherOrder->order_number)
        ->assertDontSee('Catatan pelanggan lain.');

    Livewire::test(CustomerNotifications::class)
        ->assertSee($customerOrder->order_number)
        ->assertDontSee($otherOrder->order_number);
});

it('shows an honest empty state when the customer has no status changes', function () {
    $customer = User::factory()->create(['role' => 'pelanggan']);
    $profile = $customer->customer()->create(['name' => $customer->name]);
    $order = Order::query()->create([
        'order_number' => 'WASH-NOTIFY-EMPTY',
        'customer_id' => $profile->id,
    ]);
    $order->statusHistories()->create([
        'from_status' => null,
        'to_status' => 'diterima',
        'note' => 'Status awal.',
    ]);

    $this->actingAs($customer)
        ->get(route('pelanggan.notifikasi'))
        ->assertOk()
        ->assertSee('Belum ada pembaruan status')
        ->assertDontSee('Status awal.');
});

it('redirects guests and forbids other roles from customer notifications', function (?string $role) {
    if ($role !== null) {
        $this->actingAs(User::factory()->create(['role' => $role]));
    }

    $response = $this->get(route('pelanggan.notifikasi'));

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
