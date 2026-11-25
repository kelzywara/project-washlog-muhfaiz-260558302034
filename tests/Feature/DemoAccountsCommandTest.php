<?php

use App\Models\Customer;
use App\Models\Service;
use App\Models\User;
use App\Services\HiddenPasswordPrompt;
use App\Services\UpdateDemoAccount;
use Database\Seeders\WashlogSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Mockery;
use RuntimeException;

function makeLegacyDemoUser(string $role, string $phone, string $name): User
{
    return User::query()->create([
        'name' => $name,
        'phone' => $phone,
        'email' => null,
        'password' => 'old-password-hash',
        'role' => $role,
    ]);
}

test('hidden password prompt accepts a password and its matching confirmation', function () {
    $answers = ['washlog-test-123', 'washlog-test-123'];
    $prompts = [];

    $password = app(HiddenPasswordPrompt::class)->collect(function (string $prompt) use (&$answers, &$prompts): string {
        $prompts[] = $prompt;

        return array_shift($answers);
    });

    expect($password)->toBe('washlog-test-123')
        ->and($prompts)->toBe([
            'Masukkan password baru (minimal 8 karakter)',
            'Ulangi password baru',
        ]);
});

test('hidden password prompt retries a mismatched confirmation a limited number of times', function () {
    $answers = ['washlog-first-123', 'washlog-other-123', 'washlog-final-123', 'washlog-final-123'];

    $password = app(HiddenPasswordPrompt::class)->collect(function (string $prompt) use (&$answers): string {
        return array_shift($answers);
    });

    expect($password)->toBe('washlog-final-123')
        ->and($answers)->toBe([]);
});

test('hidden password prompt stops after three mismatched confirmations', function () {
    $answers = [
        'washlog-first-123', 'washlog-wrong-123',
        'washlog-second-123', 'washlog-wrong-123',
        'washlog-third-123', 'washlog-wrong-123',
    ];

    expect(fn () => app(HiddenPasswordPrompt::class)->collect(function (string $prompt) use (&$answers): string {
        return array_shift($answers);
    }))->toThrow(RuntimeException::class, 'Konfirmasi password tidak cocok setelah 3 percobaan.');
});

test('hidden password prompt stops clearly when the terminal cannot provide hidden input', function () {
    expect(fn () => app(HiddenPasswordPrompt::class)->collect(function (): never {
        throw new RuntimeException('Unable to hide the response.');
    }))->toThrow(RuntimeException::class, 'Input password tersembunyi tidak terbaca atau tidak didukung terminal.')
        ->and(fn () => app(HiddenPasswordPrompt::class)->collect(fn (): string => ''))
        ->toThrow(RuntimeException::class, 'di luar terminal VS Code ini');
});

test('short hidden password stops without asking for confirmation', function () {
    $prompts = [];
    $error = null;

    try {
        app(HiddenPasswordPrompt::class)->collect(function (string $prompt) use (&$prompts): string {
            $prompts[] = $prompt;

            return 'short';
        });
    } catch (RuntimeException $exception) {
        $error = $exception;
    }

    expect($error)->toBeInstanceOf(RuntimeException::class)
        ->and($error->getMessage())->toContain('Password harus minimal 8 karakter.')
        ->and($prompts)->toBe(['Masukkan password baru (minimal 8 karakter)']);
});

test('command leaves the legacy demo account unchanged when hidden input fails', function () {
    $this->app['env'] = 'local';
    $owner = makeLegacyDemoUser('owner', '08000000001', 'Owner Washlog');
    $originalPassword = $owner->password;
    $passwordPrompt = Mockery::mock(HiddenPasswordPrompt::class);
    $passwordPrompt->shouldReceive('collect')->once()->andThrow(new RuntimeException(
        'Input password tersembunyi tidak terbaca atau tidak didukung terminal.',
    ));
    $this->instance(HiddenPasswordPrompt::class, $passwordPrompt);

    $this->artisan('washlog:demo-accounts')
        ->expectsChoice('Pilih akun demo yang akan diperbarui', 'owner', ['owner', 'kasir', 'pelanggan'])
        ->expectsQuestion('Masukkan nomor HP baru (opsional; kosongkan jika tidak digunakan)', '08222222222')
        ->expectsOutput('Input password tersembunyi tidak terbaca atau tidak didukung terminal.')
        ->assertExitCode(1);

    expect($owner->fresh()->phone)->toBe('08000000001')
        ->and($owner->fresh()->email)->toBeNull()
        ->and($owner->fresh()->password)->toBe($originalPassword);
});

test('it hashes a new password and preserves the selected account customer relation', function () {

    $owner = makeLegacyDemoUser('owner', '08000000001', 'Owner Washlog');
    $customer = Customer::query()->create([
        'user_id' => $owner->id,
        'name' => 'Owner profile record',
        'phone' => '08111111111',
        'address' => 'Alamat tersimpan',
        'notes' => 'Catatan tersimpan',
    ]);

    app(UpdateDemoAccount::class)->handle($owner, '08222222222', 'password-baru-aman');

    expect($owner->fresh()->phone)->toBe('08222222222')
        ->and(Hash::check('password-baru-aman', $owner->fresh()->password))->toBeTrue()
        ->and($owner->fresh()->role)->toBe('owner')
        ->and($owner->fresh()->customer->is($customer))->toBeTrue()
        ->and($customer->fresh()->only(['name', 'phone', 'address', 'notes']))->toBe([
            'name' => 'Owner profile record',
            'phone' => '08111111111',
            'address' => 'Alamat tersimpan',
            'notes' => 'Catatan tersimpan',
        ]);
});

test('it rejects a phone already assigned to another user without changing either account', function () {
    $owner = makeLegacyDemoUser('owner', '08000000001', 'Owner Washlog');
    $other = User::factory()->create(['phone' => '08222222222', 'role' => 'kasir']);

    expect(fn () => app(UpdateDemoAccount::class)->handle($owner, '08222222222', 'password-baru-aman'))
        ->toThrow(ValidationException::class);

    expect($owner->fresh()->phone)->toBe('08000000001')
        ->and($other->fresh()->phone)->toBe('08222222222');
});

test('demo account maintenance accepts a missing contact phone', function () {
    $owner = makeLegacyDemoUser('owner', '08000000001', 'Owner Washlog');

    app(UpdateDemoAccount::class)->handle($owner, null, 'password-baru-aman');

    expect($owner->fresh()->phone)->toBeNull()
        ->and(Hash::check('password-baru-aman', $owner->fresh()->password))->toBeTrue()
        ->and($owner->fresh()->role)->toBe('owner');
});

test('seeder is repeatable and leaves customized demo and non-demo records unchanged', function () {
    $this->app['env'] = 'local';

    $nonDemo = User::factory()->create(['role' => 'kasir', 'phone' => '08999999999']);

    app(WashlogSeeder::class)->run();
    $demoCustomer = User::query()->where('email', 'washlog-demo-pelanggan@washlog.invalid')->firstOrFail();
    $profile = $demoCustomer->customer;
    $profile->update(['name' => 'Nama pelanggan pilihan', 'phone' => '08777777777', 'address' => 'Rumah']);

    $owner = User::query()->where('email', 'washlog-demo-owner@washlog.invalid')->firstOrFail();
    $owner->forceFill(['phone' => '08666666666', 'password' => Hash::make('password-custom')])->save();
    $service = Service::query()->where('name', 'Cuci Kiloan')->firstOrFail();
    $service->update(['price' => '7654.00']);

    app(WashlogSeeder::class)->run();

    expect(User::query()->whereIn('email', [
        'washlog-demo-owner@washlog.invalid',
        'washlog-demo-kasir@washlog.invalid',
        'washlog-demo-pelanggan@washlog.invalid',
    ])->count())->toBe(3)
        ->and($owner->fresh()->phone)->toBe('08666666666')
        ->and(Hash::check('password-custom', $owner->fresh()->password))->toBeTrue()
        ->and($demoCustomer->fresh()->customer->is($profile))->toBeTrue()
        ->and($profile->fresh()->only(['name', 'phone', 'address']))->toBe([
            'name' => 'Nama pelanggan pilihan',
            'phone' => '08777777777',
            'address' => 'Rumah',
        ])
        ->and($nonDemo->fresh()->only(['phone', 'role', 'name']))->toBe([
            'phone' => '08999999999',
            'role' => 'kasir',
            'name' => $nonDemo->name,
        ])
        ->and($service->fresh()->price)->toBe('7654.00');
});

test('it refuses to run outside local and development', function () {
    $this->app['env'] = 'production';

    $this->artisan('washlog:demo-accounts')
        ->expectsOutput('Perintah ini hanya dapat dijalankan pada environment local atau development.')
        ->assertExitCode(1);
});
