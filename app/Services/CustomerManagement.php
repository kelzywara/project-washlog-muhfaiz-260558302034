<?php

namespace App\Services;

use App\Models\Customer;
use Illuminate\Support\Arr;

class CustomerManagement
{
    /**
     * @param  array{name: string, phone?: ?string, address?: ?string, notes?: ?string}  $attributes
     */
    public function create(array $attributes): Customer
    {
        return Customer::query()->create(Arr::only($attributes, ['name', 'phone', 'address', 'notes']));
    }

    /**
     * @param  array{name: string, phone?: ?string, address?: ?string, notes?: ?string}  $attributes
     */
    public function update(int $customerId, array $attributes): Customer
    {
        $customer = Customer::query()->findOrFail($customerId);
        $attributes = Arr::only($attributes, ['name', 'phone', 'address', 'notes']);

        if ($customer->user_id !== null) {
            unset($attributes['name'], $attributes['phone']);
        }

        $customer->update($attributes);

        return $customer;
    }

    public function delete(int $customerId): ?string
    {
        $customer = Customer::query()->findOrFail($customerId);

        if ($customer->user_id !== null) {
            return 'Profil yang terhubung ke akun login tidak dapat dihapus.';
        }

        if ($customer->orders()->withTrashed()->exists()) {
            return 'Profil yang memiliki riwayat pesanan tidak dapat dihapus.';
        }

        $customer->delete();

        return null;
    }
}
