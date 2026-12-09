<?php

namespace App\Livewire\Account;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::dashboard', [
    'pageTitle' => 'Ubah Password',
    'pageDescription' => 'Perbarui password akun yang digunakan untuk masuk ke Washlog.',
])]
#[Title('Ubah Password | Washlog')]
class Password extends Component
{
    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function boot(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && in_array($user->role, ['owner', 'kasir', 'pelanggan'], true), 403);
    }

    public function save(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && in_array($user->role, ['owner', 'kasir', 'pelanggan'], true), 403);

        $key = $this->rateLimitKey($user);

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'current_password' => "Terlalu banyak percobaan ubah password. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        RateLimiter::hit($key, 60);

        $validated = $this->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.different' => 'Password baru tidak boleh sama dengan password saat ini.',
        ]);

        $user->forceFill([
            'password' => Hash::make($validated['password']),
        ])->save();

        $this->reset('current_password', 'password', 'password_confirmation');
        $this->dispatch('washlog-alert', type: 'success', message: 'Password berhasil diperbarui.');
    }

    public function render(): View
    {
        return view('livewire.account.password');
    }

    private function rateLimitKey(User $user): string
    {
        return 'change-password:'.hash('sha256', $user->getKey().'|'.request()->ip());
    }
}
