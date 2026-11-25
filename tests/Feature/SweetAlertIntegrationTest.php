<?php

use App\Models\Customer;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;

it('renders status flash messages as escaped SweetAlert data', function () {
    $message = '<script>alert("tes")</script>';

    $response = $this->withSession(['status' => $message])
        ->get(route('login'))
        ->assertOk()
        ->assertSee('data-swal-flash="status"', false)
        ->assertSee('&lt;script&gt;alert(&quot;tes&quot;)&lt;/script&gt;', false)
        ->assertDontSee($message, false);

    expect(substr_count($response->getContent(), 'data-swal-flash="status"'))->toBe(1);
});

it('renders error flash messages through the shared alert component', function () {
    $owner = User::factory()->create(['role' => 'owner']);

    $this->actingAs($owner)
        ->withSession(['error' => 'Akun tidak dapat dipulihkan.'])
        ->get(route('owner.kasir.index'))
        ->assertOk()
        ->assertSee('data-swal-flash="error"', false)
        ->assertSee('Akun tidak dapat dipulihkan.');
});

it('renders success flash messages through the shared alert component', function () {
    $owner = User::factory()->create(['role' => 'owner']);

    $this->actingAs($owner)
        ->withSession(['success' => 'Perubahan layanan berhasil disimpan.'])
        ->get(route('owner.dashboard'))
        ->assertOk()
        ->assertSee('data-swal-flash="success"', false)
        ->assertSee('Perubahan layanan berhasil disimpan.');
});

it('loads the shared Vite JavaScript entry only once on dashboard pages', function () {
    $owner = User::factory()->create(['role' => 'owner']);

    $response = $this->actingAs($owner)
        ->get(route('owner.dashboard'))
        ->assertOk();
    preg_match_all('/<script\b[^>]*src="[^"]*(?:resources\/js\/app\.js|app-[^"]+\.js)[^"]*"[^>]*>/', $response->getContent(), $matches);

    expect($matches[0])->toHaveCount(1);
});

it('keeps service status changes behind the shared SweetAlert and a Livewire action', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $service = Service::query()->create([
        'name' => 'Cuci Kiloan',
        'unit' => 'kg',
        'price' => '7000.00',
        'is_active' => true,
    ]);

    $this->actingAs($owner)
        ->get(route('owner.layanan.index'))
        ->assertOk()
        ->assertSee('data-swal-confirm="Nonaktifkan layanan Cuci Kiloan?"', false)
        ->assertSee('data-swal-livewire-action="setServiceStatus"', false)
        ->assertSee('data-swal-service-id="'.$service->id.'"', false)
        ->assertSee('data-swal-service-status="false"', false)
        ->assertSee('wire:navigate', false)
        ->assertDontSee('owner.layanan.deactivate', false);
});

it('keeps permanent service deletion behind the shared destructive SweetAlert action', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $service = Service::query()->create([
        'name' => 'Layanan Salah Input',
        'unit' => 'kg',
        'price' => '7000.00',
        'is_active' => true,
    ]);

    $this->actingAs($owner)
        ->get(route('owner.layanan.index'))
        ->assertOk()
        ->assertSee('data-swal-livewire-action="deleteService"', false)
        ->assertSee('data-swal-service-id="'.$service->id.'"', false)
        ->assertSee('data-swal-title="Hapus layanan secara permanen?"', false)
        ->assertSee('Layanan &quot;Layanan Salah Input&quot; akan dihapus dan tidak dapat dikembalikan.', false)
        ->assertSee('data-swal-confirm-button="Ya, Hapus Permanen"', false)
        ->assertSee('data-swal-cancel-button="Batal"', false)
        ->assertSee('data-swal-danger="true"', false)
        ->assertDontSee('wire:click="deleteService', false)
        ->assertDontSee('onclick="confirm(', false);
});

it('keeps cashier disable and restore behind shared SweetAlert Livewire actions', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $cashier = User::factory()->create(['role' => 'kasir', 'name' => 'Kasir Uji']);
    $inactiveCashier = User::factory()->create(['role' => 'kasir', 'name' => 'Kasir Nonaktif']);
    $inactiveCashier->delete();

    $this->actingAs($owner)
        ->get(route('owner.kasir.index'))
        ->assertOk()
        ->assertSee('data-swal-confirm="Nonaktifkan akses akun kasir Kasir Uji?"', false)
        ->assertSee('data-swal-livewire-action="deactivateCashier"', false)
        ->assertSee('data-swal-confirm="Pulihkan akun kasir Kasir Nonaktif?"', false)
        ->assertSee('data-swal-livewire-action="restoreCashier"', false)
        ->assertSee('data-swal-scroll-return="/owner/kasir"', false)
        ->assertSee('data-swal-danger="true"', false)
        ->assertSee('wire:navigate', false)
        ->assertDontSee('owner.kasir.destroy', false)
        ->assertDontSee('owner.kasir.restore', false);
});

it('keeps eligible customer deletion behind the shared SweetAlert Livewire action', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $customer = Customer::query()->create(['name' => 'Pelanggan Uji']);

    $this->actingAs($owner)
        ->get(route('owner.pelanggan.index'))
        ->assertOk()
        ->assertSee('data-swal-confirm="Hapus data pelanggan Pelanggan Uji? Tindakan ini tidak dapat dibatalkan."', false)
        ->assertSee('data-swal-livewire-action="deleteCustomer"', false)
        ->assertSee('data-swal-customer-id="'.$customer->id.'"', false)
        ->assertSee('data-swal-danger="true"', false)
        ->assertDontSee('name="_method" value="DELETE"', false);
});

it('uses the shared SweetAlert action for order status and confirms cancellation only', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $customer = Customer::query()->create(['name' => 'Pelanggan Status']);
    $order = Order::query()->create([
        'order_number' => 'WASH-SWEETALERT-STATUS',
        'customer_id' => $customer->id,
        'created_by' => $cashier->id,
        'status' => 'diterima',
        'subtotal' => '1000.00',
        'discount_amount' => '0.00',
        'total_amount' => '1000.00',
    ]);

    $this->actingAs($cashier)
        ->get(route('kasir.order.show', $order))
        ->assertOk()
        ->assertSee('data-swal-livewire-action="updateOrderStatus"', false)
        ->assertSee('data-swal-confirm-when="dibatalkan"', false)
        ->assertSee('data-swal-title="Konfirmasi pembatalan"', false)
        ->assertSee('Batalkan pesanan WASH-SWEETALERT-STATUS? Perubahan ini tidak dapat dibatalkan.', false)
        ->assertDontSee('kasir.order.status.update', false);
});

it('renders the shared logout confirmation for every authenticated role', function (string $role, string $routeName) {
    $user = User::factory()->create(['role' => $role]);

    $response = $this->actingAs($user)
        ->get(route($routeName))
        ->assertOk()
        ->assertSee('data-swal-livewire-action="logout"', false)
        ->assertSee('data-swal-title="Yakin ingin keluar?"', false)
        ->assertSee('data-swal-confirm="Kamu akan keluar dari akun Washlog. Pastikan pekerjaanmu sudah tersimpan."', false)
        ->assertSee('data-swal-cancel-button="Batal"', false)
        ->assertSee('data-swal-confirm-button="Ya, Keluar"', false)
        ->assertSee('type="button"', false)
        ->assertDontSee('action="'.url('/logout').'"', false);

    expect(substr_count($response->getContent(), 'data-swal-livewire-action="logout"'))->toBe(1);
})->with([
    'owner' => ['owner', 'owner.dashboard'],
    'cashier' => ['kasir', 'kasir.dashboard'],
    'customer' => ['pelanggan', 'pelanggan.pesanan'],
]);
