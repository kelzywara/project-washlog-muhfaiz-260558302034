<?php

use App\Models\Customer;
use App\Models\Order;
use App\Models\User;

it('renders the dashboard layout for a full-page Livewire component', function () {
    $owner = User::factory()->create(['role' => 'owner']);

    $response = $this->actingAs($owner)
        ->get(route('livewire.dashboard-probe'))
        ->assertOk()
        ->assertSee('Uji Layout Livewire')
        ->assertSee('Layout dashboard siap untuk Livewire')
        ->assertSee('livewire.js', false)
        ->assertSee('data-swal-livewire-action="logout"', false)
        ->assertSee('type="button"', false);

    expect(substr_count($response->getContent(), 'livewire.js'))->toBe(1);
    expect($response->getContent())->toMatch('/(?:resources\/js\/app\.js|app-[^"]+\.js)/');
});

it('renders owner navigation with an active dashboard link', function () {
    $owner = User::factory()->create(['role' => 'owner']);

    $response = $this->actingAs($owner)->get(route('owner.dashboard'));

    $response->assertOk()
        ->assertSee('Navigasi utama')
        ->assertSee('Navigasi mobile')
        ->assertSee('Layanan')
        ->assertSee('Kasir')
        ->assertSee('Pelanggan')
        ->assertSee('Laporan')
        ->assertSee('Pengeluaran')
        ->assertSee('Prediksi')
        ->assertSee(route('owner.forecasts.index'), false)
        ->assertSee(route('owner.expenses.index'), false)
        ->assertSee(route('owner.reports.index'), false)
        ->assertDontSee('Order Baru')
        ->assertSee('aria-current="page"', false)
        ->assertSee(route('owner.kasir.index'), false)
        ->assertSee(route('owner.pelanggan.index'), false)
        ->assertSee('wire:navigate', false);

    expect(substr_count($response->getContent(), 'wire:navigate'))->toBe(16);
});

it('marks Pengeluaran active in owner desktop and mobile navigation when visiting expenses page', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $expensesUrl = preg_quote(route('owner.expenses.index'), '/');

    $response = $this->actingAs($owner)
        ->get(route('owner.expenses.index'))
        ->assertOk()
        ->assertSee('grid-cols-4 sm:grid-cols-7', false);

    expect(preg_match_all('/<a\b[^>]*href="'.$expensesUrl.'"[^>]*aria-current="page"[^>]*>/', $response->getContent()))
        ->toBe(2);
});

it('renders cashier navigation with an active queue link', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);

    $this->actingAs($cashier)
        ->get(route('kasir.dashboard'))
        ->assertOk()
        ->assertSee('Antrean')
        ->assertSee('Order Baru')
        ->assertSee('Pelanggan')
        ->assertDontSee('Laporan')
        ->assertDontSee('Prediksi')
        ->assertSee('aria-current="page"', false)
        ->assertSee(route('kasir.pelanggan.index'), false)
        ->assertSee('wire:navigate', false);

    $response = $this->actingAs($cashier)->get(route('kasir.dashboard'));

    expect(substr_count($response->getContent(), 'wire:navigate'))->toBe(4);
});

it('does not mark Order Baru active on order detail or edit pages', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $customer = Customer::query()->create([
        'name' => 'Pelanggan Layout',
        'phone' => '081234567890',
    ]);
    $order = Order::query()->create([
        'order_number' => 'WASH-LAYOUT-ORDER-NAV',
        'customer_id' => $customer->id,
        'created_by' => $cashier->id,
    ]);

    $detailResponse = $this->actingAs($cashier)
        ->get(route('kasir.order.show', $order))
        ->assertOk()
        ->assertSee('Order Baru')
        ->assertDontSee('aria-current="page"', false);

    $editResponse = $this->actingAs($cashier)
        ->get(route('kasir.order.edit', $order))
        ->assertOk()
        ->assertSee('Order Baru')
        ->assertDontSee('aria-current="page"', false);

    expect($detailResponse->getContent())->toContain(route('kasir.order.create'))
        ->and($editResponse->getContent())->toContain(route('kasir.order.create'));
});

it('renders customer navigation with an active orders link', function () {
    $customerAccount = User::factory()->create(['role' => 'pelanggan']);
    $customerAccount->customer()->create([
        'name' => $customerAccount->name,
        'phone' => $customerAccount->phone,
    ]);

    $this->actingAs($customerAccount)
        ->get(route('pelanggan.pesanan'))
        ->assertOk()
        ->assertSee('Pesanan')
        ->assertSee('Notifikasi')
        ->assertSee('Chatbot FAQ')
        ->assertSee('Profil')
        ->assertSee(route('pelanggan.notifikasi'), false)
        ->assertSee(route('pelanggan.profil'), false)
        ->assertDontSee('Order Baru')
        ->assertSee('aria-current="page"', false)
        ->assertSee('wire:navigate', false);

    $response = $this->get(route('pelanggan.pesanan'));
    expect(substr_count($response->getContent(), 'wire:navigate'))->toBe(8);
});

it('keeps the customer orders navigation active on order details', function () {
    $customerAccount = User::factory()->create(['role' => 'pelanggan']);
    $cashier = User::factory()->create(['role' => 'kasir']);
    $customer = Customer::query()->create([
        'user_id' => $customerAccount->id,
        'name' => $customerAccount->name,
        'phone' => $customerAccount->phone,
    ]);
    $order = Order::query()->create([
        'order_number' => 'WASH-LAYOUT-TEST',
        'customer_id' => $customer->id,
        'created_by' => $cashier->id,
    ]);

    $this->actingAs($customerAccount)
        ->get(route('pelanggan.pesanan.show', $order))
        ->assertOk()
        ->assertSee('aria-current="page"', false)
        ->assertSee('wire:navigate', false);
});

it('redirects guests from the full-page Livewire dashboard probe to login', function () {
    $this->get(route('livewire.dashboard-probe'))
        ->assertRedirect(route('login'));
});
