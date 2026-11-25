<?php

namespace App\Livewire\Owner\Cashiers\Forms;

use Livewire\Attributes\Locked;
use Livewire\Form;

class CashierPasswordForm extends Form
{
    #[Locked]
    public int $cashierId = 0;

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    /**
     * @return array<string, array<mixed>>
     */
    protected function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function setCashierId(int $cashierId): void
    {
        $this->cashierId = $cashierId;
    }

    public function validatedPassword(): string
    {
        return $this->validate()['password'];
    }
}
