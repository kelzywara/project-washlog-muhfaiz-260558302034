<?php

namespace App\Livewire\Owner\Cashiers;

use App\Models\User;
use App\Services\CashierManagement;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

#[Layout('layouts::dashboard', [
    'pageTitle' => 'Kelola Kasir',
    'pageDescription' => 'Kelola akun kerja kasir dan status aksesnya.',
])]
#[Title('Kelola Kasir | Washlog')]
class Index extends OwnerCashierComponent
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: 'all')]
    public string $status = 'all';

    public function updatedSearch(): void
    {
        $this->resetLists();
    }

    public function updatedStatus(): void
    {
        $this->resetLists();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->status = 'all';
        $this->resetLists();
    }

    public function deactivateCashier(CashierManagement $cashiers, int $cashierId): void
    {
        $restriction = $cashiers->deactivate($cashierId);

        if ($restriction !== null) {
            $this->dispatch('washlog-alert', type: 'error', message: $restriction);

            return;
        }

        $this->dispatch('washlog-alert', type: 'success', message: 'Akun kasir berhasil dinonaktifkan.');
    }

    public function restoreCashier(CashierManagement $cashiers, int $cashierId): void
    {
        if (! $cashiers->restore($cashierId)) {
            $this->dispatch('washlog-alert', type: 'error', message: 'Akun tidak dapat dipulihkan karena nomor HP atau email sudah digunakan.');

            return;
        }

        $this->dispatch('washlog-alert', type: 'success', message: 'Akun kasir berhasil dipulihkan.');
    }

    public function render(): View
    {
        $search = trim($this->search);
        $protectedDemoIds = $this->cashierManagement->protectedDemoIds();

        $cashiers = User::query()
            ->where('role', 'kasir')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('phone', 'like', '%'.$search.'%')
                ->orWhere('email', 'like', '%'.$search.'%')))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(12, ['*'], 'cashiers_page');

        $deletedCashiers = User::onlyTrashed()
            ->where('role', 'kasir')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('phone', 'like', '%'.$search.'%')
                ->orWhere('email', 'like', '%'.$search.'%')))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(12, ['*'], 'deleted_cashiers_page');

        return view('livewire.owner.cashiers.index', [
            'cashiers' => $cashiers,
            'deletedCashiers' => $deletedCashiers,
            'activeCount' => User::query()->where('role', 'kasir')->count(),
            'inactiveCount' => User::onlyTrashed()->where('role', 'kasir')->count(),
            'normalizedSearch' => $search,
            'protectedDemoIds' => $protectedDemoIds,
        ]);
    }

    private function resetLists(): void
    {
        $this->resetPage('cashiers_page');
        $this->resetPage('deleted_cashiers_page');
    }
}
