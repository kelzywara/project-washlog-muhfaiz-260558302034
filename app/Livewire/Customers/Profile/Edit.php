<?php

namespace App\Livewire\Customers\Profile;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::dashboard', [
    'pageTitle' => 'Profil Saya',
    'pageDescription' => 'Perbarui informasi akun yang digunakan untuk masuk ke Washlog.',
])]
#[Title('Profil Saya | Washlog')]
class Edit extends Component
{
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public function boot(): void
    {
        abort_unless(auth()->user()?->role === 'pelanggan', 403);
    }

    public function mount(): void
    {
        $user = $this->customerUser();

        $this->name = $user->name;
        $this->email = $user->email ?? '';
        $this->phone = $user->phone ?? '';
    }

    public function save(): void
    {
        $user = $this->customerUser();
        $this->name = trim($this->name);
        $this->email = Str::lower(trim($this->email));
        $this->phone = trim($this->phone);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->getKey())],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($user->getKey())],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.unique' => 'Email sudah digunakan.',
            'phone.unique' => 'Nomor HP sudah digunakan.',
        ]);

        $validated['phone'] = $validated['phone'] === '' ? null : $validated['phone'];
        $emailChanged = Str::lower((string) $user->email) !== $validated['email'];

        DB::transaction(function () use ($emailChanged, $user, $validated): void {
            $user->name = $validated['name'];
            $user->email = $validated['email'];
            $user->phone = $validated['phone'];

            if ($emailChanged) {
                $user->email_verified_at = null;
            }

            $user->save();

            $user->customer()->update([
                'name' => $validated['name'],
                'phone' => $validated['phone'],
            ]);
        });

        $this->email = $validated['email'];
        $this->phone = $validated['phone'] ?? '';
        $this->dispatch('washlog-alert', type: 'success', message: 'Profil berhasil diperbarui.');
    }

    public function render(): View
    {
        return view('livewire.customers.profile.edit', [
            'user' => $this->customerUser(),
        ]);
    }

    private function customerUser(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->role === 'pelanggan', 403);

        return $user;
    }
}
