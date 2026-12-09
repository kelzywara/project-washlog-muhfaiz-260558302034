<?php

use App\Livewire\Auth\Login;
use App\Livewire\Auth\LogoutButton;
use App\Livewire\Auth\Register;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

it('registers a customer with email and creates a directly linked profile without a phone', function () {
    $component = Livewire::test(Register::class)
        ->set('name', 'Ayu Laundry')
        ->set('email', 'AYU@EXAMPLE.TEST ')
        ->set('password', 'washlog123')
        ->set('password_confirmation', 'washlog123')
        ->call('register')
        ->assertRedirect(route('login'))
        ->assertHasNoErrors();

    $user = User::query()->where('email', 'ayu@example.test')->firstOrFail();

    expect($user->role)->toBe('pelanggan')
        ->and($user->phone)->toBeNull()
        ->and(Hash::check('washlog123', $user->password))->toBeTrue()
        ->and(Customer::query()->whereBelongsTo($user)->firstOrFail()->phone)->toBeNull();
    $component->assertSessionHas('status', 'Akun pelanggan berhasil dibuat. Silakan masuk.');
});

it('does not claim an existing unlinked customer profile during registration', function () {
    $existingProfile = Customer::query()->create([
        'name' => 'Pelanggan Existing',
        'phone' => '081234567890',
    ]);

    Livewire::test(Register::class)
        ->set('name', 'Pelanggan Existing')
        ->set('email', 'new-customer@example.test')
        ->set('password', 'washlog123')
        ->set('password_confirmation', 'washlog123')
        ->call('register')
        ->assertRedirect(route('login'));

    $newUser = User::query()->where('email', 'new-customer@example.test')->firstOrFail();

    expect($existingProfile->fresh()->user_id)->toBeNull()
        ->and($newUser->customer)->not->toBeNull()
        ->and($newUser->customer->is($existingProfile))->toBeFalse();
});

it('rejects duplicate registration email and mismatched passwords', function () {
    User::factory()->create(['email' => 'existing@example.test']);

    Livewire::test(Register::class)
        ->set('name', 'Pelanggan Baru')
        ->set('email', 'EXISTING@example.test')
        ->set('password', 'password123')
        ->set('password_confirmation', 'different123')
        ->call('register')
        ->assertHasErrors(['email' => 'unique', 'password' => 'confirmed']);

    $this->assertDatabaseCount('users', 1);
});

it('logs in by email for each role and regenerates the session identifier', function (string $role, string $routeName) {
    User::factory()->create([
        'email' => 'login-'.$role.'@example.test',
        'password' => Hash::make('password123'),
        'role' => $role,
    ]);
    $this->get(route('login'))->assertOk();
    $sessionId = session()->getId();

    Livewire::test(Login::class)
        ->set('email', ' LOGIN-'.$role.'@EXAMPLE.TEST ')
        ->set('password', 'password123')
        ->call('authenticate')
        ->assertRedirect(route($routeName))
        ->assertHasNoErrors()
        ->assertDispatched('washlog-session-changed');

    $this->assertAuthenticated();
    expect(session()->getId())->not->toBe($sessionId);
})->with([
    'owner' => ['owner', 'owner.dashboard'],
    'cashier' => ['kasir', 'kasir.dashboard'],
    'customer' => ['pelanggan', 'pelanggan.pesanan'],
]);

it('rejects wrong passwords and unknown emails with the same safe message', function (string $email) {
    User::factory()->create([
        'email' => 'known@example.test',
        'password' => Hash::make('password123'),
    ]);

    Livewire::test(Login::class)
        ->set('email', $email)
        ->set('password', 'wrong-password')
        ->call('authenticate')
        ->assertHasErrors(['email' => 'Email atau password tidak sesuai.']);

    $this->assertGuest();
})->with([
    'known account' => 'known@example.test',
    'unknown account' => 'unknown@example.test',
]);

it('does not accept a phone number as a login credential', function () {
    User::factory()->create([
        'phone' => '08000000010',
        'password' => Hash::make('password123'),
    ]);

    Livewire::test(Login::class)
        ->set('email', '08000000010')
        ->set('password', 'password123')
        ->call('authenticate')
        ->assertHasErrors('email');

    $this->assertGuest();
});

it('rate limits failed Livewire login attempts by normalized email and IP', function () {
    $email = 'rate-limit@example.test';
    $key = 'login:'.hash('sha256', $email.'|'.request()->ip());
    RateLimiter::clear($key);

    $component = Livewire::test(Login::class);

    foreach (range(1, 5) as $attempt) {
        $component->set('email', $email)
            ->set('password', 'wrong-password')
            ->call('authenticate')
            ->assertHasErrors('email');
    }

    $component->call('authenticate')
        ->assertHasErrors('email')
        ->assertSee('Terlalu banyak percobaan masuk. Coba lagi dalam');

    expect(RateLimiter::attempts($key))->toBe(5);
    $this->assertGuest();
});

it('logs out through Livewire, invalidates the session, and rotates the CSRF token', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('pelanggan.pesanan'))->assertOk();
    $sessionId = session()->getId();
    $csrfToken = session()->token();

    Livewire::test(LogoutButton::class)
        ->call('logout')
        ->assertRedirect(route('login'))
        ->assertDispatched('washlog-session-changed');

    $this->assertGuest();
    expect(session()->getId())->not->toBe($sessionId)
        ->and(session()->token())->not->toBe($csrfToken);
    $this->get(route('owner.dashboard'))->assertRedirect(route('login'));
});

it('does not expose legacy authentication mutation endpoints or allow guest logout', function () {
    $this->post('/login')->assertMethodNotAllowed();
    $this->post('/register')->assertMethodNotAllowed();
    $this->post('/logout')->assertNotFound();
    $this->get('/logout')->assertNotFound();

    Livewire::test(LogoutButton::class)
        ->call('logout')
        ->assertForbidden();

    $this->assertGuest();
});

it('forbids non-owner roles from the owner dashboard', function (string $role) {
    $this->actingAs(User::factory()->create(['role' => $role]))
        ->get(route('owner.dashboard'))
        ->assertForbidden();
})->with([
    'cashier' => 'kasir',
    'customer' => 'pelanggan',
]);

it('redirects guests to login from role-protected dashboards', function (string $routeName) {
    $this->get(route($routeName))->assertRedirect(route('login'));
})->with([
    'owner' => 'owner.dashboard',
    'cashier' => 'kasir.dashboard',
    'customer' => 'pelanggan.pesanan',
]);

it('always assigns the customer role to public registration', function () {
    Livewire::test(Register::class)
        ->set('name', 'Public Signup')
        ->set('email', 'public-signup@example.test')
        ->set('password', 'washlog123')
        ->set('password_confirmation', 'washlog123')
        ->call('register')
        ->assertRedirect(route('login'));

    $this->assertDatabaseHas('users', [
        'email' => 'public-signup@example.test',
        'role' => 'pelanggan',
    ]);
});

it('rate limits Livewire registration attempts after five attempts per minute per IP while allowing other IPs', function () {
    $this->freezeTime();
    $defaultIpKey = 'register:'.hash('sha256', '127.0.0.1');
    $otherIp = '203.0.113.11';
    RateLimiter::clear($defaultIpKey);
    RateLimiter::clear('register:'.hash('sha256', $otherIp));

    foreach (range(1, 5) as $attempt) {
        Livewire::test(Register::class)
            ->set('name', 'Pelanggan '.$attempt)
            ->set('email', "limit-{$attempt}@example.test")
            ->set('password', 'washlog123')
            ->set('password_confirmation', 'washlog123')
            ->call('register')
            ->assertRedirect(route('login'))
            ->assertHasNoErrors();
    }

    Livewire::test(Register::class)
        ->set('name', 'Pelanggan 6')
        ->set('email', 'limit-6@example.test')
        ->set('password', 'washlog123')
        ->set('password_confirmation', 'washlog123')
        ->call('register')
        ->assertHasErrors('email')
        ->assertSee('Terlalu banyak percobaan pendaftaran. Coba lagi dalam');

    $this->assertDatabaseMissing('users', ['email' => 'limit-6@example.test']);
    expect(RateLimiter::attempts($defaultIpKey))->toBe(5);

    $page = $this->withServerVariables(['REMOTE_ADDR' => $otherIp])
        ->get(route('register'))
        ->assertOk();

    preg_match('/wire:snapshot="([^"]+)"/', $page->getContent(), $matches);
    $snapshot = html_entity_decode($matches[1], ENT_QUOTES);

    $this->withServerVariables(['REMOTE_ADDR' => $otherIp])
        ->withHeader('X-Livewire', 'true')
        ->postJson(route('default-livewire.update'), [
            '_token' => csrf_token(),
            'components' => [[
                'snapshot' => $snapshot,
                'updates' => [
                    'name' => 'Pelanggan IP Lain',
                    'email' => 'other-ip@example.test',
                    'password' => 'washlog123',
                    'password_confirmation' => 'washlog123',
                ],
                'calls' => [['path' => '', 'method' => 'register', 'params' => []]],
            ]],
        ])
        ->assertOk();

    $this->assertDatabaseHas('users', [
        'email' => 'other-ip@example.test',
        'role' => 'pelanggan',
    ]);
    expect(RateLimiter::attempts('register:'.hash('sha256', $otherIp)))->toBe(1);
});
