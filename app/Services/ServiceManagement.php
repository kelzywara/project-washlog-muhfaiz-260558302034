<?php

namespace App\Services;

use App\Models\Service;
use Illuminate\Support\Facades\DB;

class ServiceManagement
{
    public function deletePermanently(int $serviceId): ?string
    {
        return DB::transaction(function () use ($serviceId): ?string {
            $service = Service::query()->lockForUpdate()->find($serviceId);

            if (! $service instanceof Service) {
                return 'Layanan sudah tidak tersedia atau telah dihapus.';
            }

            if ($service->orderItems()->exists()) {
                return 'Layanan tidak dapat dihapus karena sudah digunakan pada pesanan. Nonaktifkan layanan agar tidak dapat dipilih untuk order baru.';
            }

            $service->delete();

            return null;
        });
    }
}
