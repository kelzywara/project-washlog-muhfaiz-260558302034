<?php

namespace App\Console\Commands;

use App\Services\HiddenPasswordPrompt;
use App\Services\UpdateDemoAccount;
use App\Support\DemoAccountRegistry;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use RuntimeException;

#[Signature('washlog:demo-accounts')]
#[Description('Perbarui nomor HP opsional dan password akun demo Washlog yang sudah ada.')]
class ManageDemoAccounts extends Command
{
    public function handle(UpdateDemoAccount $updater, HiddenPasswordPrompt $passwordPrompt): int
    {
        if (! app()->environment(['local', 'development'])) {
            $this->error('Perintah ini hanya dapat dijalankan pada environment local atau development.');

            return self::FAILURE;
        }

        $key = $this->choice('Pilih akun demo yang akan diperbarui', ['owner', 'kasir', 'pelanggan']);
        $account = DemoAccountRegistry::definitions()[$key];
        $user = DemoAccountRegistry::find($key);

        if ($user === null) {
            $this->error('Akun demo yang dipilih tidak ditemukan. Seeder tidak dijalankan dan akun baru tidak dibuat.');

            return self::FAILURE;
        }

        if ($user->trashed()) {
            $this->error('Akun demo tersebut sudah dihapus lunak dan tidak dapat diperbarui.');

            return self::FAILURE;
        }

        $demoEmail = null;

        if ($user->email !== $account['email']) {
            if ($user->email !== null) {
                $this->error('Akun demo lama memiliki email yang sudah digunakan; identitasnya tidak dapat ditandai dengan aman.');

                return self::FAILURE;
            }

            $demoEmail = $account['email'];
        }

        do {
            $phoneInput = trim((string) $this->ask('Masukkan nomor HP baru (opsional; kosongkan jika tidak digunakan)'));
            $phone = $phoneInput === '' ? null : $phoneInput;
            $errors = Validator::make(
                ['phone' => $phone],
                ['phone' => ['nullable', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($user->getKey())]],
            )->errors();

            if ($errors->has('phone')) {
                $this->error($errors->first('phone'));
            }
        } while ($errors->has('phone'));

        try {
            $password = $passwordPrompt->collect(
                fn (string $prompt): ?string => $this->secret($prompt, false),
            );
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $updater->handle($user, $phone, $password, $demoEmail);

        $this->info('Akun demo berhasil diperbarui.');

        return self::SUCCESS;
    }
}
