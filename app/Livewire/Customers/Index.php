<?php

namespace App\Livewire\Customers;

use App\Models\Customer;
use App\Services\CustomerManagement;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

#[Layout('layouts::dashboard', [
    'pageTitle' => 'Data Pelanggan',
    'pageDescription' => 'Kelola profil pelanggan dan lihat hubungan dengan akun serta pesanan.',
])]
#[Title('Data Pelanggan | Washlog')]
class Index extends CustomerComponent
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function resetSearch(): void
    {
        $this->search = '';
        $this->resetPage();
    }

    public function deleteCustomer(CustomerManagement $customers, int $customerId): void
    {
        $this->authorizeCustomerManagement();
        $failureMessage = $customers->delete($customerId);

        if ($failureMessage !== null) {
            $this->dispatch('washlog-alert', type: 'error', message: $failureMessage);

            return;
        }

        $this->dispatch('washlog-alert', type: 'success', message: 'Data pelanggan berhasil dihapus.');
    }

    public function render(): View
    {
        $search = trim($this->search);

        $customers = Customer::query()
            ->with('user')
            ->withCount(['orders' => fn (Builder $query) => $query->withTrashed()])
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('phone', 'like', '%'.$search.'%')
                ->orWhereHas('user', fn (Builder $userQuery) => $userQuery
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%'))))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(12);

        return view('livewire.customers.index', [
            'customers' => $customers,
            'customerCount' => Customer::query()->count(),
            'normalizedSearch' => $search,
            'indexRoute' => route(auth()->user()->role.'.pelanggan.index'),
            'createRoute' => route(auth()->user()->role.'.pelanggan.create'),
        ]);
    }
}
