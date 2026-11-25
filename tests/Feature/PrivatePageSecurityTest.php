<?php

use App\Models\User;

it('allows each role to access only its own dashboard and disables private response caching', function (string $userRole, string $routeRole, string $routeName) {
    $user = User::factory()->create(['role' => $userRole]);

    if ($userRole === 'pelanggan') {
        $user->customer()->create([
            'name' => $user->name,
            'phone' => $user->phone,
        ]);
    }

    $response = $this->actingAs($user)->get(route($routeName));

    if ($userRole === $routeRole) {
        $response->assertOk()
            ->assertHeader('Pragma', 'no-cache')
            ->assertHeader('Expires', 'Fri, 01 Jan 1990 00:00:00 GMT');

        expect($response->headers->get('Cache-Control'))->toContain('no-store');

        return;
    }

    $response->assertForbidden();
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
})->with([
    'owner opens owner dashboard' => ['owner', 'owner', 'owner.dashboard'],
    'owner cannot open cashier dashboard' => ['owner', 'kasir', 'kasir.dashboard'],
    'owner cannot open customer dashboard' => ['owner', 'pelanggan', 'pelanggan.pesanan'],
    'cashier cannot open owner dashboard' => ['kasir', 'owner', 'owner.dashboard'],
    'cashier opens cashier dashboard' => ['kasir', 'kasir', 'kasir.dashboard'],
    'cashier cannot open customer dashboard' => ['kasir', 'pelanggan', 'pelanggan.pesanan'],
    'customer cannot open owner dashboard' => ['pelanggan', 'owner', 'owner.dashboard'],
    'customer cannot open cashier dashboard' => ['pelanggan', 'kasir', 'kasir.dashboard'],
    'customer opens customer dashboard' => ['pelanggan', 'pelanggan', 'pelanggan.pesanan'],
]);

it('redirects guests away from every role dashboard and the Livewire probe', function (string $routeName) {
    $this->get(route($routeName))
        ->assertRedirect(route('login'));
})->with([
    'owner dashboard' => 'owner.dashboard',
    'cashier dashboard' => 'kasir.dashboard',
    'customer dashboard' => 'pelanggan.pesanan',
    'Livewire probe' => 'livewire.dashboard-probe',
]);

it('renders only the current role navigation destinations without Livewire page caching', function (string $role, string $allowedRoute, string $forbiddenRoute) {
    $user = User::factory()->create(['role' => $role]);

    if ($role === 'pelanggan') {
        $user->customer()->create([
            'name' => $user->name,
            'phone' => $user->phone,
        ]);
    }

    $response = $this->actingAs($user)->get(route($allowedRoute))->assertOk();

    $response->assertSee(route($allowedRoute), false)
        ->assertDontSee(route($forbiddenRoute), false);

    if ($role === 'owner') {
        $response->assertSee(route('owner.layanan.index'), false)
            ->assertSee('wire:navigate', false);
    } elseif ($role === 'kasir') {
        $response->assertSee(route('kasir.pelanggan.index'), false)
            ->assertSee(route('kasir.dashboard'), false)
            ->assertSee('wire:navigate', false);

        expect(substr_count($response->getContent(), 'wire:navigate'))->toBe(4);
    } else {
        $response->assertSee('wire:navigate', false)
            ->assertSee(route('pelanggan.notifikasi'), false)
            ->assertSee(route('pelanggan.profil'), false);
    }
})->with([
    'owner navigation' => ['owner', 'owner.dashboard', 'kasir.dashboard'],
    'cashier navigation' => ['kasir', 'kasir.dashboard', 'owner.dashboard'],
    'customer navigation' => ['pelanggan', 'pelanggan.pesanan', 'owner.dashboard'],
]);
