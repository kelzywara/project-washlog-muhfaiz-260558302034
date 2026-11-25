<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::app')]
#[Title('Masuk | Washlog')]
class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public function authenticate(): void
    {
        $this->email = Str::lower(trim($this->email));

        $validated = $this->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $key = $this->rateLimitKey($validated['email']);

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        RateLimiter::hit($key, 60);

        if (! Auth::attempt(['email' => $validated['email'], 'password' => $validated['password']])) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password tidak sesuai.',
            ]);
        }

        RateLimiter::clear($key);
        session()->regenerate();
        $this->dispatch('washlog-session-changed');

        $user = Auth::user();

        abort_unless($user instanceof User, 403);

        $destination = match ($user->role) {
            'owner' => route('owner.dashboard'),
            'kasir' => route('kasir.dashboard'),
            'pelanggan' => route('pelanggan.pesanan'),
            default => abort(403),
        };

        $this->redirect($destination, navigate: false);
    }

    public function render(): View
    {
        return view('livewire.auth.login');
    }

    private function rateLimitKey(string $email): string
    {
        return 'login:'.hash('sha256', $email.'|'.request()->ip());
    }
}
