<?php

namespace App\Support;

use App\Models\User;

class DemoAccountRegistry
{
    /**
     * @return array<string, array{email: string, name: string, role: string, phone: string, password: string}>
     */
    public static function definitions(): array
    {
        return [
            'owner' => ['email' => 'washlog-demo-owner@washlog.invalid', 'name' => 'Owner Washlog', 'role' => 'owner', 'phone' => '08000000001', 'password' => 'owner123'],
            'kasir' => ['email' => 'washlog-demo-kasir@washlog.invalid', 'name' => 'Kasir Washlog', 'role' => 'kasir', 'phone' => '08000000002', 'password' => 'kasir123'],
            'pelanggan' => ['email' => 'washlog-demo-pelanggan@washlog.invalid', 'name' => 'Pelanggan Demo', 'role' => 'pelanggan', 'phone' => '08000000003', 'password' => 'pelanggan123'],
        ];
    }

    public static function find(string $key): ?User
    {
        $account = self::definitions()[$key] ?? null;

        if ($account === null) {
            return null;
        }

        return User::withTrashed()->where('email', $account['email'])->first()
            ?? User::withTrashed()
                ->where('phone', $account['phone'])
                ->where('name', $account['name'])
                ->where('role', $account['role'])
                ->first();
    }

    public static function isProtected(User $user): bool
    {
        foreach (array_keys(self::definitions()) as $key) {
            if (self::find($key)?->is($user)) {
                return true;
            }
        }

        return false;
    }
}
