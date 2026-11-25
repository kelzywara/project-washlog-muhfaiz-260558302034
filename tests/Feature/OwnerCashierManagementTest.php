<?php

use App\Livewire\Owner\Cashiers\Create as CreateCashier;
use App\Livewire\Owner\Cashiers\Edit as EditCashier;
use App\Livewire\Owner\Cashiers\Index as IndexCashiers;
use App\Livewire\Owner\Cashiers\ResetPassword as ResetCashierPassword;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

it('requires a valid email for new cashiers and allows an optional contact phone', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $this->actingAs($owner);

    Livewire::test(CreateCashier::class)
        ->set('form.name', 'Kasir Email Wajib')
        ->set('form.phone', '081211110099')
        ->set('form.password', 'cashier-password-123')
        ->call('save')
        ->assertHasErrors('form.email');

    Livewire::test(CreateCashier::class)
        ->set('form.name', 'Kasir Email Wajib')
        ->set('form.phone', '081211110099')
        ->set('form.email', 'bukan-email')
        ->set('form.password', 'cashier-password-123')
        ->call('save')
        ->assertHasErrors('form.email');

    Livewire::test(CreateCashier::class)
        ->set('form.name', 'Kasir Email Wajib')
        ->set('form.phone', '081211110099')
        ->set('form.email', 'kasir-email-baru@example.test')
        ->set('form.password', 'cashier-password-123')
        ->call('save')
        ->assertRedirect(route('owner.kasir.index'))
        ->assertHasNoErrors();

    $cashier = User::query()->where('email', 'kasir-email-baru@example.test')->firstOrFail();

    expect($cashier->only(['phone', 'role']))
        ->toBe(['phone' => '081211110099', 'role' => 'kasir']);
    expect(Hash::check('cashier-password-123', $cashier->password))->toBeTrue();

    Livewire::test(CreateCashier::class)
        ->set('form.name', 'Kasir Belum Siap Email Saja')
        ->set('form.email', 'kasir-belum-cutover@example.test')
        ->set('form.password', 'cashier-password-123')
        ->call('save')
        ->assertRedirect(route('owner.kasir.index'))
        ->assertHasNoErrors();

    $cashierWithoutPhone = User::query()->where('email', 'kasir-belum-cutover@example.test')->firstOrFail();
    expect($cashierWithoutPhone->phone)->toBeNull();
});

it('lets the owner add an email to a legacy cashier without changing other account data', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $cashier = User::factory()->create([
        'role' => 'kasir',
        'phone' => '081200009901',
        'email' => null,
        'password' => Hash::make('legacy-cashier-password'),
    ]);
    $originalPhone = $cashier->phone;
    $originalPassword = $cashier->password;
    $this->actingAs($owner);

    Livewire::test(EditCashier::class, ['cashier' => $cashier])
        ->set('form.email', 'kasir-legacy-updated@example.test')
        ->call('save')
        ->assertRedirect(route('owner.kasir.index'))
        ->assertHasNoErrors();

    expect($cashier->fresh()->only(['phone', 'role', 'deleted_at', 'email']))
        ->toBe([
            'phone' => $originalPhone,
            'role' => 'kasir',
            'deleted_at' => null,
            'email' => 'kasir-legacy-updated@example.test',
        ]);
    expect($cashier->fresh()->password)->toBe($originalPassword);
});

it('restores a cashier with no phone when another account also has no phone', function () {
    $this->actingAs(User::factory()->create(['role' => 'owner']));
    User::factory()->create(['role' => 'kasir', 'phone' => null]);
    $inactiveCashier = User::factory()->create([
        'role' => 'kasir',
        'phone' => null,
        'email' => 'kasir-pulih@example.test',
    ]);
    $inactiveCashier->delete();

    Livewire::test(IndexCashiers::class)
        ->call('restoreCashier', $inactiveCashier->id)
        ->assertDispatched('washlog-alert', fn (string $event, array $parameters): bool => $parameters === [
            'type' => 'success',
            'message' => 'Akun kasir berhasil dipulihkan.',
        ]);

    expect($inactiveCashier->fresh()->trashed())->toBeFalse();
});

it('searches and filters active and inactive cashiers reactively', function () {
    $this->actingAs(User::factory()->create(['role' => 'owner']));
    $activeCashier = User::factory()->create(['role' => 'kasir', 'name' => 'Kasir Aktif Uji']);
    $inactiveCashier = User::factory()->create(['role' => 'kasir', 'name' => 'Kasir Nonaktif Uji']);
    $inactiveCashier->delete();

    Livewire::test(IndexCashiers::class)
        ->set('search', 'Uji')
        ->assertSee('Kasir Aktif Uji')
        ->assertSee('Kasir Nonaktif Uji')
        ->set('status', 'inactive')
        ->assertDontSee('Kasir Aktif Uji')
        ->assertSee('Kasir Nonaktif Uji')
        ->set('status', 'active')
        ->assertSee('Kasir Aktif Uji')
        ->assertDontSee('Kasir Nonaktif Uji')
        ->call('resetFilters')
        ->assertSee('Kasir Aktif Uji')
        ->assertSee('Kasir Nonaktif Uji');

    expect($activeCashier->fresh()->trashed())->toBeFalse();
});

it('paginates active and inactive cashier lists independently', function () {
    $this->actingAs(User::factory()->create(['role' => 'owner']));

    foreach (range(1, 13) as $number) {
        User::factory()->create([
            'role' => 'kasir',
            'name' => sprintf('Kasir Aktif %02d', $number),
        ]);

        $inactiveCashier = User::factory()->create([
            'role' => 'kasir',
            'name' => sprintf('Kasir Nonaktif %02d', $number),
        ]);
        $inactiveCashier->delete();
    }

    Livewire::test(IndexCashiers::class)
        ->assertSee('Kasir Aktif 01')
        ->assertDontSee('Kasir Aktif 13')
        ->call('nextPage', 'cashiers_page')
        ->assertSee('Kasir Aktif 13')
        ->set('status', 'inactive')
        ->assertSee('Kasir Nonaktif 01')
        ->assertDontSee('Kasir Nonaktif 13')
        ->call('nextPage', 'deleted_cashiers_page')
        ->assertSee('Kasir Nonaktif 13');
});

it('denies guests and non-owner roles on every cashier management page and action', function (?string $role) {
    $owner = User::factory()->create(['role' => 'owner']);

    if ($role !== null) {
        $this->actingAs(User::factory()->create(['role' => $role]));
    }

    $cashier = User::factory()->create(['role' => 'kasir']);

    foreach ([
        route('owner.kasir.index'),
        route('owner.kasir.create'),
        route('owner.kasir.edit', $cashier),
        route('owner.kasir.password.edit', $cashier),
    ] as $url) {
        $response = $this->get($url);

        if ($role === null) {
            $response->assertRedirect(route('login'));
        } else {
            $response->assertForbidden();
        }
    }

    $this->actingAs($owner);
    $component = Livewire::test(IndexCashiers::class);

    if ($role === null) {
        auth()->logout();
    } else {
        $this->actingAs(User::factory()->create(['role' => $role]));
    }

    $component->call('deactivateCashier', $cashier->id)->assertForbidden();

    expect($cashier->fresh()->trashed())->toBeFalse();
})->with([
    'guest' => null,
    'cashier' => 'kasir',
    'customer' => 'pelanggan',
]);

it('does not expose legacy cashier mutation routes', function () {
    $this->actingAs(User::factory()->create(['role' => 'owner']));
    $cashier = User::factory()->create(['role' => 'kasir']);

    $this->post('/owner/kasir')->assertMethodNotAllowed();
    $this->patch('/owner/kasir/'.$cashier->id)->assertNotFound();
    $this->delete('/owner/kasir/'.$cashier->id)->assertNotFound();
    $this->patch('/owner/kasir/'.$cashier->id.'/restore')->assertNotFound();
    $this->put('/owner/kasir/'.$cashier->id.'/password')->assertMethodNotAllowed();

    expect($cashier->fresh()->only(['role', 'deleted_at']))
        ->toBe(['role' => 'kasir', 'deleted_at' => null]);
});

it('revalidates cashier identity on every action and refuses locked id changes', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $cashier = User::factory()->create(['role' => 'kasir']);
    $otherCashier = User::factory()->create(['role' => 'kasir']);
    $this->actingAs($owner);

    expect(fn () => Livewire::test(EditCashier::class, ['cashier' => $cashier])
        ->set('form.cashierId', $otherCashier->id))
        ->toThrow(CannotUpdateLockedPropertyException::class);

    Livewire::test(IndexCashiers::class)
        ->call('deactivateCashier', $owner->id)
        ->assertNotFound();

    expect($cashier->fresh()->trashed())->toBeFalse()
        ->and($otherCashier->fresh()->trashed())->toBeFalse()
        ->and($owner->fresh()->role)->toBe('owner');
});

it('preserves the confirmation action contract and sends only generic status messages', function () {
    $this->actingAs(User::factory()->create(['role' => 'owner']));
    $cashier = User::factory()->create(['role' => 'kasir', 'name' => 'Kasir Konfirmasi']);

    $response = $this->get(route('owner.kasir.index'))
        ->assertOk()
        ->assertHeader('Pragma', 'no-cache')
        ->assertSee('data-swal-livewire-action="deactivateCashier"', false)
        ->assertSee('data-swal-cashier-id="'.$cashier->id.'"', false)
        ->assertSee('data-swal-confirm="Nonaktifkan akses akun kasir Kasir Konfirmasi?"', false)
        ->assertSee('data-swal-danger="true"', false)
        ->assertSee('aria-current="page"', false)
        ->assertSee(route('owner.kasir.edit', $cashier), false)
        ->assertSee(route('owner.kasir.password.edit', $cashier), false);

    $cashierIndexUrl = preg_quote(route('owner.kasir.index'), '/');
    preg_match_all('/<a\b[^>]*href="'.$cashierIndexUrl.'"[^>]*wire:navigate[^>]*>/', $response->getContent(), $navigationLinks);

    expect($navigationLinks[0])->toHaveCount(2);

    Livewire::test(IndexCashiers::class)
        ->call('deactivateCashier', $cashier->id)
        ->assertDispatched('washlog-alert', fn (string $event, array $parameters): bool => $parameters === [
            'type' => 'success',
            'message' => 'Akun kasir berhasil dinonaktifkan.',
        ]);

    expect($cashier->fresh()->trashed())->toBeTrue();
});

it('requires matching password confirmation and never includes passwords in the Livewire alert', function () {
    $this->actingAs(User::factory()->create([
        'role' => 'owner',
        'password' => Hash::make('owner-current'),
    ]));
    $cashier = User::factory()->create(['role' => 'kasir', 'password' => Hash::make('cashier-old')]);

    $component = Livewire::test(ResetCashierPassword::class, ['cashier' => $cashier])
        ->set('form.current_password', 'owner-current')
        ->set('form.password', 'cashier-new-123')
        ->set('form.password_confirmation', 'does-not-match')
        ->call('save')
        ->assertHasErrors('form.password');

    expect(Hash::check('cashier-old', $cashier->fresh()->password))->toBeTrue();

    Livewire::test(ResetCashierPassword::class, ['cashier' => $cashier])
        ->set('form.current_password', 'owner-current')
        ->set('form.password', 'cashier-new-123')
        ->set('form.password_confirmation', 'cashier-new-123')
        ->call('save')
        ->assertRedirect(route('owner.kasir.index'))
        ->assertNotDispatched('washlog-alert')
        ->assertHasNoErrors();

    expect(Hash::check('cashier-new-123', $cashier->fresh()->password))->toBeTrue()
        ->and(session('success'))->toBe('Password kasir berhasil diatur ulang.');
});
