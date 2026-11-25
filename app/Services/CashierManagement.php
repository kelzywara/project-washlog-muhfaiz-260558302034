<?php

namespace App\Services;

use App\Models\User;
use App\Support\DemoAccountRegistry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class CashierManagement
{
    /**
     * @return array<int, int>
     */
    public function protectedDemoIds(): array
    {
        return collect(array_keys(DemoAccountRegistry::definitions()))
            ->map(fn (string $key): ?int => DemoAccountRegistry::find($key)?->getKey())
            ->filter()
            ->map(fn (int|string $id): int => (int) $id)
            ->values()
            ->all();
    }

    public function findActiveCashier(int $cashierId): User
    {
        $cashier = User::query()
            ->where('role', 'kasir')
            ->findOrFail($cashierId);

        $this->ensureNotDemoAccount($cashier);

        return $cashier;
    }

    public function findInactiveCashier(int $cashierId): User
    {
        $cashier = User::onlyTrashed()
            ->where('role', 'kasir')
            ->findOrFail($cashierId);

        $this->ensureNotDemoAccount($cashier);

        return $cashier;
    }

    /**
     * @param  array{name: string, phone: ?string, email: string, password: string}  $attributes
     */
    public function create(array $attributes): User
    {
        return User::query()->create([
            'name' => $attributes['name'],
            'phone' => $attributes['phone'],
            'email' => $attributes['email'],
            'password' => Hash::make($attributes['password']),
            'role' => 'kasir',
        ]);
    }

    /**
     * @param  array{name: string, phone: ?string, email: string}  $attributes
     */
    public function update(int $cashierId, array $attributes): User
    {
        $cashier = $this->findActiveCashier($cashierId);
        $cashier->update($attributes);

        return $cashier;
    }

    public function deactivate(int $cashierId): bool
    {
        $cashier = $this->findActiveCashier($cashierId);

        if (Auth::id() === $cashier->getKey()) {
            return false;
        }

        $cashier->delete();

        return true;
    }

    public function restore(int $cashierId): bool
    {
        $cashier = $this->findInactiveCashier($cashierId);
        $hasUniqueValueConflict = false;

        if ($cashier->phone !== null || $cashier->email !== null) {
            $hasUniqueValueConflict = User::withTrashed()
                ->where('id', '<>', $cashier->getKey())
                ->where(function (Builder $query) use ($cashier): void {
                    if ($cashier->phone !== null) {
                        $query->where('phone', $cashier->phone);
                    }

                    if ($cashier->email !== null) {
                        $query->orWhere('email', $cashier->email);
                    }
                })
                ->exists();
        }

        if ($hasUniqueValueConflict) {
            return false;
        }

        $cashier->restore();

        return true;
    }

    public function resetPassword(int $cashierId, string $password): void
    {
        $cashier = $this->findActiveCashier($cashierId);
        $cashier->update(['password' => Hash::make($password)]);
    }

    private function ensureNotDemoAccount(User $cashier): void
    {
        foreach (array_keys(DemoAccountRegistry::definitions()) as $key) {
            if (DemoAccountRegistry::find($key)?->is($cashier)) {
                abort(404);
            }
        }
    }
}
