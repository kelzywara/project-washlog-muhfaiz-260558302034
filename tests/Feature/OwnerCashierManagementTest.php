<?php

use App\Livewire\Owner\Cashiers\Create as CreateCashier;
use App\Livewire\Owner\Cashiers\Edit as EditCashier;
use App\Livewire\Owner\Cashiers\Index as IndexCashiers;
use App\Livewire\Owner\Cashiers\ResetPassword as ResetCashierPassword;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Testing\TestResponse;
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

function cashierBrowserRequest(string $method, string $uri, ?string $cookie = null, array $payload = [], bool $sameOrigin = true): TestResponse
{
    Auth::forgetGuards();
    app()->forgetInstance('auth.driver');
    Session::forgetDrivers();
    app()->forgetInstance('session.store');
    app('livewire')->flushState();

    $cookies = $cookie === null ? [] : [config('session.cookie') => $cookie];
    $headers = $method === 'POST' ? ['CONTENT_TYPE' => 'application/json', 'HTTP_X_LIVEWIRE' => '1'] : [];

    if ($sameOrigin) {
        $headers['HTTP_SEC_FETCH_SITE'] = 'same-origin';
    }

    return test()->call($method, $uri, [], $cookies, [], $headers, json_encode($payload, JSON_THROW_ON_ERROR));
}

function cashierLivewireForm(TestResponse $page, string $component, string $method, array $updates = []): array
{
    preg_match_all('/\bwire:snapshot="([^"]+)"/', $page->getContent(), $matches);

    foreach ($matches[1] as $attribute) {
        $snapshot = html_entity_decode($attribute, ENT_QUOTES, 'UTF-8');
        $metadata = json_decode($snapshot, true, flags: JSON_THROW_ON_ERROR)['memo'];

        if ($metadata['name'] === $component) {
            return ['components' => [[
                'snapshot' => $snapshot,
                'updates' => $updates,
                'calls' => [['path' => '', 'method' => $method, 'params' => []]],
            ]]];
        }
    }

    throw new RuntimeException("Component {$component} is missing from the response.");
}

it('revokes existing database sessions of the cashier after an owner password reset', function () {
    config(['session.driver' => 'database', 'session.connection' => config('database.default'), 'session.table' => 'sessions']);
    app()->instance('env', 'local');

    $cashier = User::factory()->create(['role' => 'kasir', 'password' => Hash::make('cashier-old-password')]);
    $owner = User::factory()->create(['role' => 'owner', 'password' => Hash::make('owner-current-password')]);
    $customer = Customer::query()->create(['name' => 'Pelanggan Regresi Sesi']);
    $order = Order::query()->create([
        'order_number' => 'WASH-SESSION-001',
        'customer_id' => $customer->id,
        'created_by' => $cashier->id,
        'status' => 'diterima',
        'subtotal' => '20000.00',
        'total_amount' => '20000.00',
    ]);
    $cookieName = config('session.cookie');
    $updateUri = app('livewire')->getUpdateUri();

    $login = function (User $user, string $password) use ($cookieName, $updateUri): TestResponse {
        $page = cashierBrowserRequest('GET', route('login'))->assertOk();

        return cashierBrowserRequest('POST', $updateUri, $page->getCookie($cookieName, false)->getValue(), cashierLivewireForm(
            $page, 'auth.login', 'authenticate', ['email' => $user->email, 'password' => $password],
        ));
    };
    $cashierLogin = $login($cashier, 'cashier-old-password')->assertOk()
        ->assertJsonPath('components.0.effects.redirect', route('kasir.dashboard'));
    $cashierCookie = $cashierLogin->getCookie($cookieName, false)->getValue();
    $secondCashierCookie = $login($cashier, 'cashier-old-password')->assertOk()
        ->getCookie($cookieName, false)->getValue();
    $ownerCookie = $login($owner, 'owner-current-password')->assertOk()
        ->getCookie($cookieName, false)->getValue();

    $orderPage = cashierBrowserRequest('GET', route('kasir.order.show', $order), $cashierCookie)->assertOk();
    $paymentForm = cashierLivewireForm($orderPage, 'cashier.order-show', 'recordPayment', ['paymentAmount' => '5000.00']);
    cashierBrowserRequest('POST', $updateUri, $cashierCookie, $paymentForm)->assertOk();
    $orderPage = cashierBrowserRequest('GET', route('kasir.order.show', $order), $cashierCookie)->assertOk();
    $paymentForm = cashierLivewireForm($orderPage, 'cashier.order-show', 'recordPayment', ['paymentAmount' => '6000.00']);
    $staleToken = session()->token();
    $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'amount' => '5000.00', 'status' => 'berhasil']);
    $this->assertDatabaseHas('sessions', ['user_id' => $cashier->id]);

    $resetPage = cashierBrowserRequest('GET', route('owner.kasir.password.edit', $cashier), $ownerCookie)->assertOk();
    $resetForm = cashierLivewireForm($resetPage, 'owner.cashiers.reset-password', 'save', [
        'form.current_password' => 'owner-current-password',
        'form.password' => 'cashier-new-password',
        'form.password_confirmation' => 'cashier-new-password',
    ]);
    cashierBrowserRequest('POST', $updateUri, $ownerCookie, $resetForm)
        ->assertOk()
        ->assertJsonPath('components.0.effects.redirect', route('owner.kasir.index'));

    $this->assertDatabaseMissing('sessions', ['user_id' => $cashier->id]);
    $this->assertDatabaseHas('sessions', ['user_id' => $owner->id]);
    cashierBrowserRequest('GET', route('kasir.dashboard'), $secondCashierCookie)->assertRedirect(route('login'));
    cashierBrowserRequest('POST', $updateUri, $cashierCookie, ['_token' => $staleToken, ...$paymentForm], sameOrigin: false)->assertStatus(419);
    cashierBrowserRequest('POST', $updateUri, $cashierCookie, $paymentForm)->assertUnauthorized();
    $this->assertDatabaseCount('payments', 1);
    cashierBrowserRequest('GET', route('owner.dashboard'), $ownerCookie)->assertOk();

    $login($cashier, 'cashier-old-password')->assertOk()->assertJsonMissingPath('components.0.effects.redirect');
    $newLogin = $login($cashier, 'cashier-new-password')->assertOk()
        ->assertJsonPath('components.0.effects.redirect', route('kasir.dashboard'));
    cashierBrowserRequest('GET', route('kasir.order.show', $order), $newLogin->getCookie($cookieName, false)->getValue())->assertOk();
});

it('forbids other roles from resetting a cashier password', function (string $role) {
    $cashier = User::factory()->create(['role' => 'kasir', 'password' => Hash::make('cashier-current-password')]);
    $this->actingAs(User::factory()->create(['role' => $role]))
        ->get(route('owner.kasir.password.edit', $cashier))
        ->assertForbidden();

    Livewire::test(ResetCashierPassword::class, ['cashier' => $cashier])->assertForbidden();
    expect(Hash::check('cashier-current-password', $cashier->fresh()->password))->toBeTrue();
})->with(['kasir', 'pelanggan']);
