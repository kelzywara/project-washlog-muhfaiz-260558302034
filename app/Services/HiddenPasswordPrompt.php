<?php

namespace App\Services;

use RuntimeException;

class HiddenPasswordPrompt
{
    private const MAX_ATTEMPTS = 3;

    /**
     * @param  callable(string): (string|null)  $readHiddenInput
     *
     * @throws RuntimeException When hidden input is unavailable or validation fails repeatedly.
     */
    public function collect(callable $readHiddenInput): string
    {
        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            $password = $this->read($readHiddenInput, 'Masukkan password baru (minimal 8 karakter)');

            if (mb_strlen($password) < 8) {
                throw new RuntimeException('Password harus minimal 8 karakter. Perintah dihentikan tanpa mengubah akun.');
            }

            $confirmation = $this->read($readHiddenInput, 'Ulangi password baru');

            if (hash_equals($password, $confirmation)) {
                return $password;
            }
        }

        throw new RuntimeException('Konfirmasi password tidak cocok setelah 3 percobaan. Perintah dihentikan tanpa mengubah akun.');
    }

    /**
     * @param  callable(string): (string|null)  $readHiddenInput
     */
    private function read(callable $readHiddenInput, string $prompt): string
    {
        try {
            $value = $readHiddenInput($prompt);
        } catch (RuntimeException $exception) {
            throw new RuntimeException($this->unavailableMessage(), previous: $exception);
        }

        if (! is_string($value) || $value === '') {
            throw new RuntimeException($this->unavailableMessage());
        }

        return $value;
    }

    private function unavailableMessage(): string
    {
        return 'Input password tersembunyi tidak terbaca atau tidak didukung terminal. Jalankan ulang di terminal interaktif lain yang mendukung input tersembunyi, misalnya Windows Terminal atau Command Prompt di luar terminal VS Code ini. Password tidak ditampilkan dan akun belum diubah.';
    }
}
