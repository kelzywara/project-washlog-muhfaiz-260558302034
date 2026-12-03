<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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

        if ($customer->user_id !== null || $customer->history_user_id !== null) {
            unset($attributes['name'], $attributes['phone']);
        }

        $customer->update($attributes);

        return $customer;
    }

    public function linkHistory(int $customerId, int $ownerId, string $email, string $orderNumber): void
    {
        abort_unless(auth()->id() === $ownerId && auth()->user()?->role === 'owner', 403);

        DB::transaction(function () use ($customerId, $ownerId, $email, $orderNumber): void {
            $customer = Customer::query()->lockForUpdate()->findOrFail($customerId);
            if ($customer->user_id !== null || $customer->history_user_id !== null) {
                throw ValidationException::withMessages(['historyEmail' => 'Profil ini sudah terhubung ke akun pelanggan.']);
            }

            $user = User::query()->where('role', 'pelanggan')->where('email', Str::lower(trim($email)))->first();
            if ($user === null || ! Customer::query()->where('user_id', $user->id)->exists()) {
                throw ValidationException::withMessages(['historyEmail' => 'Akun pelanggan dengan email tersebut tidak ditemukan.']);
            }

            if (! $customer->orders()->where('order_number', Str::upper(trim($orderNumber)))->exists()) {
                throw ValidationException::withMessages(['historyOrderNumber' => 'Nomor nota tidak tercatat untuk profil ini.']);
            }

            $customer->forceFill([
                'history_user_id' => $user->id,
                'history_linked_by' => $ownerId,
                'history_linked_at' => now(),
            ])->save();
        });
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
