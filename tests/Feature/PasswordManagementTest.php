<?php

use App\Livewire\Account\Password as AccountPassword;
use App\Livewire\Customers\Show as ShowCustomer;
use App\Livewire\Owner\Cashiers\ResetPassword as ResetCashierPassword;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

it('redirects guests from the self-service password page to login', function () {
    $this->get(route('account.password.edit'))
        ->assertRedirect(route('login'));
});

it('allows owner, cashier, and customer to change their own password', function (string $role) {
    $user = User::factory()->create([
        'role' => $role,
        'password' => Hash::make('old-password-123'),
    ]);

    if ($role === 'pelanggan') {
        $user->customer()->create([
            'name' => $user->name,
            'phone' => $user->phone,
        ]);
    }

    $this->actingAs($user);

    $this->get(route('account.password.edit'))
        ->assertOk()
        ->assertSee('Ubah Password')
        ->assertSee('Password saat ini');

    Livewire::test(AccountPassword::class)
        ->set('current_password', 'old-password-123')
        ->set('password', 'new-password-456')
        ->set('password_confirmation', 'new-password-456')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('washlog-alert', fn (string $event, array $parameters): bool => $parameters === [
            'type' => 'success',
            'message' => 'Password berhasil diperbarui.',
        ]);

    expect(Hash::check('new-password-456', $user->fresh()->password))->toBeTrue();
})->with([
    'owner' => 'owner',
    'cashier' => 'kasir',
    'customer' => 'pelanggan',
]);

it('validates current password, minimum length, confirmation, and different password on self-service change', function () {
    $user = User::factory()->create([
        'role' => 'kasir',
        'password' => Hash::make('current-secret-1'),
    ]);
    $this->actingAs($user);

    Livewire::test(AccountPassword::class)
        ->set('current_password', 'wrong-secret')
        ->set('password', 'short')
        ->set('password_confirmation', 'mismatch')
        ->call('save')
        ->assertHasErrors([
            'current_password' => 'current_password',
            'password' => ['min', 'confirmed'],
        ]);

    Livewire::test(AccountPassword::class)
        ->set('current_password', 'current-secret-1')
        ->set('password', 'current-secret-1')
        ->set('password_confirmation', 'current-secret-1')
        ->call('save')
        ->assertHasErrors([
            'password' => 'different',
        ]);

    expect(Hash::check('current-secret-1', $user->fresh()->password))->toBeTrue();
});

it('rate limits self-service password change attempts to five per minute', function () {
    $this->freezeTime();
    $user = User::factory()->create([
        'role' => 'owner',
        'password' => Hash::make('owner-secret-1'),
    ]);
    RateLimiter::clear('change-password:'.hash('sha256', $user->getKey().'|127.0.0.1'));
    $this->actingAs($user);

    foreach (range(1, 5) as $attempt) {
        Livewire::test(AccountPassword::class)
            ->set('current_password', 'wrong-secret')
            ->set('password', 'new-secret-123')
            ->set('password_confirmation', 'new-secret-123')
            ->call('save')
            ->assertHasErrors('current_password');
    }

    Livewire::test(AccountPassword::class)
        ->set('current_password', 'owner-secret-1')
        ->set('password', 'new-secret-123')
        ->set('password_confirmation', 'new-secret-123')
        ->call('save')
        ->assertHasErrors('current_password')
        ->assertSee('Terlalu banyak percobaan ubah password. Coba lagi dalam');

    expect(Hash::check('owner-secret-1', $user->fresh()->password))->toBeTrue();
});

it('lets the owner generate a one-time temporary password for a cashier without logging or persisting it', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $cashier = User::factory()->create([
        'role' => 'kasir',
        'password' => Hash::make('old-cashier-pass'),
    ]);
    Log::spy();
    $this->actingAs($owner);

    $component = Livewire::test(ResetCashierPassword::class, ['cashier' => $cashier])
        ->call('generateTemporaryPassword')
        ->assertHasNoErrors()
        ->assertSee('Password sementara (ditampilkan satu kali saja)');

    preg_match('/data-temporary-password[^>]*>.*?<p[^>]*font-mono[^>]*>([^<]+)<\/p>/s', $component->html(), $matches);
    $temporaryPassword = trim(html_entity_decode($matches[1] ?? '', ENT_QUOTES));

    expect($temporaryPassword)->not->toBeEmpty()
        ->and(strlen($temporaryPassword))->toBeGreaterThanOrEqual(12)
        ->and(Hash::check($temporaryPassword, $cashier->fresh()->password))->toBeTrue()
        ->and(json_encode($component->snapshot))->not->toContain($temporaryPassword);

    $this->get(route('owner.kasir.password.edit', $cashier))
        ->assertOk()
        ->assertDontSee($temporaryPassword);

    Log::shouldNotHaveReceived('info');
    Log::shouldNotHaveReceived('warning');
    Log::shouldNotHaveReceived('error');
    Log::shouldNotHaveReceived('debug');
});

it('lets the owner generate a one-time temporary password for a linked customer and protects demo accounts', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $cashier = User::factory()->create(['role' => 'kasir']);
    $customerAccount = User::factory()->create([
        'role' => 'pelanggan',
        'password' => Hash::make('old-customer-pass'),
    ]);
    $customer = Customer::query()->create([
        'user_id' => $customerAccount->id,
        'name' => $customerAccount->name,
        'phone' => $customerAccount->phone,
    ]);
    $unlinkedCustomer = Customer::query()->create([
        'name' => 'Tanpa Akun',
        'phone' => '081200001111',
    ]);
    $demoCustomerUser = User::factory()->create([
        'name' => 'Pelanggan Demo',
        'phone' => '08000000003',
        'email' => 'washlog-demo-pelanggan@washlog.invalid',
        'password' => Hash::make('pelanggan123'),
        'role' => 'pelanggan',
    ]);
    $demoCustomer = Customer::query()->create([
        'user_id' => $demoCustomerUser->id,
        'name' => $demoCustomerUser->name,
        'phone' => $demoCustomerUser->phone,
    ]);
    $demoPasswordHash = $demoCustomerUser->password;

    $this->actingAs($cashier);
    Livewire::test(ShowCustomer::class, ['customer' => $customer])
        ->assertDontSee('Buat Password Sementara')
        ->call('resetCustomerPassword')
        ->assertForbidden();

    Log::spy();
    $this->actingAs($owner);

    $component = Livewire::test(ShowCustomer::class, ['customer' => $customer])
        ->assertSee('Buat Password Sementara')
        ->call('resetCustomerPassword')
        ->assertHasNoErrors()
        ->assertSee('Password sementara (ditampilkan satu kali saja)');

    preg_match('/data-temporary-password[^>]*>.*?<p[^>]*font-mono[^>]*>([^<]+)<\/p>/s', $component->html(), $matches);
    $temporaryPassword = trim(html_entity_decode($matches[1] ?? '', ENT_QUOTES));

    expect($temporaryPassword)->not->toBeEmpty()
        ->and(strlen($temporaryPassword))->toBeGreaterThanOrEqual(12)
        ->and(Hash::check($temporaryPassword, $customerAccount->fresh()->password))->toBeTrue()
        ->and(json_encode($component->snapshot))->not->toContain($temporaryPassword);

    $this->get(route('owner.pelanggan.show', $customer))
        ->assertOk()
        ->assertDontSee($temporaryPassword);

    Livewire::test(ShowCustomer::class, ['customer' => $unlinkedCustomer])
        ->assertDontSee('Buat Password Sementara')
        ->call('resetCustomerPassword')
        ->assertNotFound();

    Livewire::test(ShowCustomer::class, ['customer' => $demoCustomer])
        ->assertDontSee('Buat Password Sementara')
        ->assertSee('Akun demo pelanggan terlindungi')
        ->call('resetCustomerPassword')
        ->assertNotFound();

    expect($demoCustomerUser->fresh()->password)->toBe($demoPasswordHash);

    Log::shouldNotHaveReceived('info');
    Log::shouldNotHaveReceived('warning');
    Log::shouldNotHaveReceived('error');
    Log::shouldNotHaveReceived('debug');
});
