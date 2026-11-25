<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class UpdateDemoAccount
{
    public function handle(User $user, ?string $phone, string $password, ?string $demoEmail = null): void
    {
        Validator::make(['phone' => $phone], [
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($user->getKey())],
        ])->validate();

        Validator::make(['password' => $password], [
            'password' => ['required', 'string', 'min:8'],
        ])->validate();

        DB::transaction(function () use ($user, $phone, $password, $demoEmail): void {
            $attributes = [
                'phone' => $phone,
                'password' => Hash::make($password),
            ];

            if ($demoEmail !== null) {
                $attributes['email'] = $demoEmail;
            }

            $user->forceFill($attributes)->save();
        });
    }
}
