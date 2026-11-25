<?php

namespace App\Livewire\Owner\Services;

use App\Models\Service;
use App\Services\ServiceManagement;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

#[Layout('layouts::dashboard', [
    'title' => 'Kelola Layanan | Washlog',
    'pageTitle' => 'Kelola Layanan',
    'pageDescription' => 'Atur pilihan layanan, harga, satuan, dan estimasi pengerjaan laundry.',
])]
class Index extends OwnerServiceComponent
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: 'all')]
    public string $status = 'all';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->status = 'all';
        $this->resetPage();
    }

    public function setServiceStatus(int $serviceId, bool $isActive): void
    {
        $service = Service::query()->findOrFail($serviceId);
        $service->update(['is_active' => $isActive]);

        $this->dispatch(
            'washlog-alert',
            type: 'success',
            message: $service->is_active
                ? 'Layanan berhasil diaktifkan kembali.'
                : 'Layanan berhasil dinonaktifkan.',
        );
    }

    public function deleteService(ServiceManagement $services, int $serviceId): void
    {
        abort_unless(auth()->user()?->role === 'owner', 403);

        $failureMessage = $services->deletePermanently($serviceId);

        if ($failureMessage !== null) {
            $this->dispatch('washlog-alert', type: 'error', message: $failureMessage);

            return;
        }

        $this->resetPage();
        $this->dispatch('washlog-alert', type: 'success', message: 'Layanan berhasil dihapus permanen.');
    }

    public function render(): View
    {
        $search = trim($this->search);

        $services = Service::query()
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->when($this->status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($this->status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(12);

        return view('livewire.owner.services.index', [
            'services' => $services,
            'activeCount' => Service::query()->where('is_active', true)->count(),
            'inactiveCount' => Service::query()->where('is_active', false)->count(),
            'normalizedSearch' => $search,
        ]);
    }
}
