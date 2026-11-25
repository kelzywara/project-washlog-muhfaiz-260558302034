<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Service;
use App\Models\User;
use App\Support\DemoAccountRegistry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class WashlogSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'development'])) {
            return;
        }

        $demoUsers = [];

        foreach (DemoAccountRegistry::definitions() as $key => $account) {
            $user = DemoAccountRegistry::find($key);

            if ($user === null && ! User::withTrashed()->where('phone', $account['phone'])->exists()) {
                $user = User::query()->create([
                    'name' => $account['name'],
                    'phone' => $account['phone'],
                    'email' => $account['email'],
                    'password' => Hash::make($account['password']),
                    'role' => $account['role'],
                ]);
            } elseif ($user !== null && ! $user->trashed() && $user->email === null) {
                // Adopt only the exact legacy demo tuple; never claim an account by role or phone alone.
                $user->forceFill(['email' => $account['email']])->save();
            }

            if ($user !== null && ! $user->trashed()) {
                $demoUsers[$key] = $user;
            }
        }

        if (isset($demoUsers['pelanggan'])) {
            Customer::query()->firstOrCreate(
                ['user_id' => $demoUsers['pelanggan']->id],
                ['name' => $demoUsers['pelanggan']->name, 'phone' => $demoUsers['pelanggan']->phone],
            );
        }

        foreach ([
            ['Cuci Kiloan', 'kg', '7000.00'],
            ['Cuci + Setrika', 'kg', '9000.00'],
            ['Setrika Saja', 'kg', '5000.00'],
            ['Express', 'kg', '15000.00'],
        ] as [$name, $unit, $price]) {
            Service::firstOrCreate(
                ['name' => $name],
                ['unit' => $unit, 'price' => $price, 'is_active' => true],
            );
        }
    }
}
