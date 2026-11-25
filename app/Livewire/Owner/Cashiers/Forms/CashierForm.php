<?php

namespace App\Livewire\Owner\Cashiers\Forms;

use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Form;

class CashierForm extends Form
{
    #[Locked]
    public ?int $cashierId = null;

    public string $name = '';

    public ?string $phone = '';

    public string $email = '';

    public string $password = '';

    /**
     * @return array<string, array<mixed>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($this->cashierId)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->cashierId)],
            'password' => [$this->cashierId === null ? 'required' : 'nullable', 'string', 'min:8'],
        ];
    }

    public function setCashier(User $cashier): void
    {
        $this->cashierId = (int) $cashier->getKey();
        $this->name = $cashier->name;
        $this->phone = $cashier->phone ?? '';
        $this->email = $cashier->email ?? '';
        $this->password = '';
    }

    /**
     * @return array{name: string, phone: ?string, email: string, password: string}
     */
    public function validatedForCreate(): array
    {
        $validated = $this->validate();

        return [
            'name' => $validated['name'],
            'phone' => $validated['phone'] === '' ? null : $validated['phone'],
            'email' => $validated['email'] === '' ? null : $validated['email'],
            'password' => $validated['password'],
        ];
    }

    /**
     * @return array{name: string, phone: ?string, email: string}
     */
    public function validatedForUpdate(): array
    {
        $validated = $this->validate();

        return [
            'name' => $validated['name'],
            'phone' => $validated['phone'] === '' ? null : $validated['phone'],
            'email' => $validated['email'] === '' ? null : $validated['email'],
        ];
    }
}
