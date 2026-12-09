<?php

namespace App\Livewire\Customers;

use App\Models\Customer;
use App\Models\User;
use App\Services\CustomerManagement;
use App\Support\DemoAccountRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;

#[Layout('layouts::dashboard', [
    'pageTitle' => 'Detail Pelanggan',
    'pageDescription' => 'Informasi profil dan riwayat order pelanggan.',
])]
#[Title('Detail Pelanggan | Washlog')]
class Show extends CustomerComponent
{
    #[Locked]
    public int $customerId;

    public string $historyEmail = '';

    public string $historyOrderNumber = '';

    public string $ownerPassword = '';

    public bool $identityVerified = false;

    private ?string $generatedTemporaryPassword = null;

    public function mount(Customer $customer): void
    {
        $this->customerId = (int) $customer->getKey();
    }

    public function render(): View
    {
        $customer = Customer::query()->with('user')->findOrFail($this->customerId);
        $customer->setRelation('orders', $customer->orders()
            ->withTrashed()
            ->with(['items', 'payments' => fn (HasMany $query) => $query->withTrashed()->select(['id', 'order_id'])])
            ->latest('received_at')
            ->limit(10)
            ->get());
        $linkedUser = $customer->user;
        $isProtectedDemoCustomer = $linkedUser instanceof User && DemoAccountRegistry::isProtected($linkedUser);
        $canResetCustomerPassword = auth()->user()?->role === 'owner'
            && $linkedUser instanceof User
            && $linkedUser->role === 'pelanggan'
            && ! $linkedUser->trashed()
            && ! $isProtectedDemoCustomer;

        return view('livewire.customers.show', [
            'customer' => $customer,
            'indexRoute' => route(auth()->user()->role.'.pelanggan.index'),
            'editRoute' => route(auth()->user()->role.'.pelanggan.edit', $customer),
            'canResetCustomerPassword' => $canResetCustomerPassword,
            'isProtectedDemoCustomer' => $isProtectedDemoCustomer,
            'temporaryPassword' => $this->generatedTemporaryPassword,
        ]);
    }

    public function resetCustomerPassword(): void
    {
        abort_unless(auth()->user()?->role === 'owner', 403);

        $customer = Customer::query()->with('user')->findOrFail($this->customerId);
        $user = $customer->user;

        abort_unless($user instanceof User && $user->role === 'pelanggan' && ! $user->trashed(), 404);
        abort_if(DemoAccountRegistry::isProtected($user), 404);

        $temporaryPassword = Str::password(12);
        $passwordHash = Hash::make($temporaryPassword);

        $user->getConnection()->transaction(function () use ($user, $passwordHash): void {
            $user->forceFill(['password' => $passwordHash])->save();

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))
                    ->table(config('session.table'))
                    ->where('user_id', $user->getKey())
                    ->delete();
            }
        });

        $this->generatedTemporaryPassword = $temporaryPassword;
        $this->dispatch('washlog-alert', type: 'success', message: 'Password sementara pelanggan berhasil dibuat.');
    }

    public function linkHistory(CustomerManagement $customers): void
    {
        abort_unless(auth()->user()?->role === 'owner', 403);

        try {
            $validated = $this->validate([
                'historyEmail' => ['required', 'email', 'max:255'],
                'historyOrderNumber' => ['required', 'string', 'max:32'],
                'ownerPassword' => ['required', 'current_password'],
                'identityVerified' => ['accepted'],
            ], [
                'ownerPassword.current_password' => 'Kata sandi owner tidak sesuai.',
                'identityVerified.accepted' => 'Konfirmasi bahwa identitas pemilik nota telah diperiksa.',
            ]);

            $customers->linkHistory($this->customerId, auth()->id(), $validated['historyEmail'], $validated['historyOrderNumber']);
        } finally {
            $this->ownerPassword = '';
        }

        $this->reset('historyEmail', 'historyOrderNumber', 'identityVerified');
        $this->dispatch('washlog-alert', type: 'success', message: 'Riwayat pesanan berhasil ditautkan.');
    }
}
