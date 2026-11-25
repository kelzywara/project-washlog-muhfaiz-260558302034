<?php

use App\Livewire\Auth\Login;
use App\Livewire\Auth\LogoutButton;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

it('redirects authenticated users from login and registration to their role dashboard', function (string $role, string $routeName) {
    $this->actingAs(User::factory()->create(['role' => $role]));

    $this->get(route('login'))->assertRedirect(route($routeName));
    $this->get(route('register'))->assertRedirect(route($routeName));
})->with([
    'owner' => ['owner', 'owner.dashboard'],
    'cashier' => ['kasir', 'kasir.dashboard'],
    'customer' => ['pelanggan', 'pelanggan.pesanan'],
]);

it('invalidates the authenticated session and permits a fresh email login', function (string $role, string $routeName, string $protectedRoute) {
    $user = User::factory()->create([
        'email' => 'session-'.$role.'@example.test',
        'password' => Hash::make('password123'),
        'role' => $role,
    ]);
    $this->actingAs($user)->get(route($protectedRoute))->assertOk();
    $authenticatedSessionId = session()->getId();
    $authenticatedCsrfToken = session()->token();

    Livewire::test(LogoutButton::class)
        ->call('logout')
        ->assertRedirect(route('login'));

    $this->assertGuest();
    expect(session()->getId())->not->toBe($authenticatedSessionId)
        ->and(session()->token())->not->toBe($authenticatedCsrfToken);

    $this->get(route('login'))->assertOk();
    $this->get(route('register'))->assertOk();
    $this->get(route($protectedRoute))->assertRedirect(route('login'));

    $this->get(route('login'))->assertOk();
    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'password123')
        ->call('authenticate')
        ->assertRedirect(route($routeName));

    $this->assertAuthenticatedAs($user);
    $this->get(route($protectedRoute))->assertOk();
})->with([
    'owner' => ['owner', 'owner.dashboard', 'owner.dashboard'],
    'cashier' => ['kasir', 'kasir.dashboard', 'kasir.dashboard'],
    'customer' => ['pelanggan', 'pelanggan.pesanan', 'pelanggan.pesanan'],
]);
