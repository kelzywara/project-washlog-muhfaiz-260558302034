<?php

use App\Livewire\Cashier\OrderQueue;
use App\Livewire\Customers\Show;
use App\Livewire\Owner\Cashiers\Index as Cashiers;
use App\Livewire\Owner\Expenses\Index as Expenses;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderPaymentManager;
use App\Services\OwnerReportManager;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;

it('keeps a cashier active while a finished order has a balance and preserves its creator after settlement', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $cashier = User::factory()->create(['role' => 'kasir']);
    $other = User::factory()->create(['role' => 'kasir']);
    $customer = Customer::query()->create(['name' => 'Pelanggan tes']);
    $order = Order::query()->create([
        'customer_id' => $customer->id, 'created_by' => $cashier->id,
        'order_number' => 'WASH-OUTSTANDING', 'status' => 'selesai', 'total_amount' => '12000.00',
    ]);

    $screen = Livewire::actingAs($owner)->test(Cashiers::class)
        ->call('deactivateCashier', $cashier->id)
        ->assertDispatched('washlog-alert', fn ($event, $data) => $data['type'] === 'error' && str_contains($data['message'], 'tagihan'));
    expect($cashier->fresh()->trashed())->toBeFalse();

    $order->update(['status' => 'diproses']);
    $screen->call('deactivateCashier', $cashier->id)->assertDispatched('washlog-alert', fn ($event, $data) => $data['type'] === 'error');
    $order->update(['status' => 'selesai']);

    $screen->call('deactivateCashier', $other->id);
    $this->assertSoftDeleted($other);
    app(OrderPaymentManager::class)->record($cashier, $order->id, 1_200_000, 'tunai', null, null, (string) Str::uuid());
    $screen->call('deactivateCashier', $cashier->id);
    $this->assertSoftDeleted($cashier);
    expect($order->fresh()->created_by)->toBe($cashier->id);
});

it('records and corrects owner expenses with an audit trail and updates the cash report', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $cashier = User::factory()->create(['role' => 'kasir']);
    $this->actingAs($cashier)->get(route('owner.expenses.index'))->assertForbidden();
    Livewire::actingAs($cashier)->test(Expenses::class)->assertForbidden();

    $date = now('Asia/Jakarta')->toDateString();
    $screen = Livewire::actingAs($owner)->test(Expenses::class)->assertSee('Belum ada pengeluaran')
        ->set('entry.title', 'Sabun laundry')
        ->set('entry.category', 'Bahan')
        ->set('entry.expense_date', $date)
        ->set('entry.amount', '-1')->call('save')->assertHasErrors('entry.amount')
        ->set('entry.amount', '25000.00')->call('save')->assertHasNoErrors();
    $expense = Expense::query()->sole();
    $screen->call('edit', $expense->id)->set('entry.amount', '30000.00')
        ->call('save')->assertHasErrors('correctionReason')
        ->set('correctionReason', 'Nilai sesuai bukti pembelian')->call('save')->assertHasNoErrors()
        ->assertSee('Riwayat koreksi');

    expect($expense->fresh()->corrections[0]['owner_id'])->toBe($owner->id)
        ->and((float) $expense->fresh()->corrections[0]['previous']['amount'])->toBe(25000.0)
        ->and(app(OwnerReportManager::class)->summarize($date, $date)['expenseCents'])->toBe(3_000_000);
});

it('requires owner verification before exposing standalone history to one customer account', function () {
    $owner = User::factory()->create(['role' => 'owner', 'password' => Hash::make('owner-test-only')]);
    $cashier = User::factory()->create(['role' => 'kasir']);
    $customer = User::factory()->create(['role' => 'pelanggan']);
    $other = User::factory()->create(['role' => 'pelanggan']);
    Customer::query()->create(['name' => $customer->name, 'user_id' => $customer->id]);
    Customer::query()->create(['name' => $other->name, 'user_id' => $other->id]);
    $profile = Customer::query()->create(['name' => 'Data pelanggan lepas']);
    $order = Order::query()->create([
        'customer_id' => $profile->id, 'created_by' => $cashier->id,
        'order_number' => 'WASH-HISTORY', 'status' => 'selesai',
    ]);

    $this->actingAs($customer)->get(route('pelanggan.pesanan.show', $order))->assertNotFound();
    Livewire::actingAs($cashier)->test(Show::class, ['customer' => $profile])->call('linkHistory')->assertForbidden();
    Livewire::actingAs($owner)->test(Show::class, ['customer' => $profile])
        ->set('historyEmail', $customer->email)->set('identityVerified', true)
        ->set('historyOrderNumber', 'SALAH')->set('ownerPassword', 'owner-test-only')
        ->call('linkHistory')->assertHasErrors('historyOrderNumber')
        ->assertSet('ownerPassword', '')
        ->set('historyOrderNumber', $order->order_number)->set('ownerPassword', 'owner-test-only')
        ->call('linkHistory')->assertHasNoErrors();

    expect($profile->fresh()->history_linked_by)->toBe($owner->id)
        ->and($order->fresh()->customer_id)->toBe($profile->id);
    $this->actingAs($customer)->get(route('pelanggan.pesanan.show', $order))->assertOk()->assertSee('Pembayaran');
    $this->actingAs($other)->get(route('pelanggan.pesanan.show', $order))->assertNotFound();
});

it('filters the cashier history without including another cashier transactions', function () {
    $cashier = User::factory()->create(['role' => 'kasir']);
    $other = User::factory()->create(['role' => 'kasir']);
    $customer = Customer::query()->create(['name' => 'Uji Antrean']);
    foreach (['HIST-OWN' => $cashier, 'HIST-OTHER' => $other] as $number => $creator) {
        Order::query()->create([
            'customer_id' => $customer->id, 'created_by' => $creator->id, 'order_number' => $number, 'status' => 'selesai',
        ]);
    }

    Livewire::actingAs($cashier)->test(OrderQueue::class)->assertDontSee('HIST-OWN')
        ->set('statusFilter', 'selesai')->set('search', 'Uji Antrean')->assertSee('HIST-OWN')->assertDontSee('HIST-OTHER')
        ->assertSee('Lihat nota');
});

it('adds browser security headers without enabling hsts on plain http', function () {
    $this->app['env'] = 'production';
    config(['app.hsts' => true]);
    $this->get('/login')->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Content-Security-Policy', "base-uri 'self'; frame-ancestors 'none'; object-src 'none'; form-action 'self'")
        ->assertHeaderMissing('Strict-Transport-Security');

    $this->get('https://washlog.test/login')->assertOk()->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    $this->get('/halaman-uji-tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
});
