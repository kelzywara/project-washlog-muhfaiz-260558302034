<?php

it('renders the login view for a guest on GET login', function () {
    $this->assertGuest();

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('<title>Masuk | Washlog</title>', false)
        ->assertSee('Masuk ke akunmu')
        ->assertSee('wire:submit="authenticate"', false)
        ->assertSee('type="email"', false)
        ->assertDontSee('Washlog — Laundry management, simplified');
});

it('renders the registration view for a guest on GET register', function () {
    $this->assertGuest();

    $this->get(route('register'))
        ->assertOk()
        ->assertSee('<title>Daftar | Washlog</title>', false)
        ->assertSee('Buat akun pelanggan')
        ->assertSee('wire:submit="register"', false)
        ->assertSee('type="email"', false)
        ->assertDontSee('Nomor HP', false)
        ->assertDontSee('Washlog — Laundry management, simplified');
});
