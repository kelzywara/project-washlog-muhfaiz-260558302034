<?php

test('the application returns a successful response', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('Pesanan laundry,')
        ->assertSee('Pembayaran dan nota')
        ->assertSee('Diterima.')
        ->assertSee('data-enter', false);
});
