<?php

namespace App\Livewire\Owner\Services\Forms;

use App\Models\Service;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportFormObjects\Form;

class ServiceForm extends Form
{
    #[Locked]
    public ?Service $service = null;

    public string $name = '';

    public string $description = '';

    public string $unit = 'kg';

    public string $price = '';

    public ?string $estimatedDurationHours = '';

    public bool $isActive = true;

    /**
     * @return array<string, array<mixed>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('services', 'name')->ignore($this->service?->getKey())],
            'description' => ['nullable', 'string'],
            'unit' => ['required', Rule::in(['kg', 'item', 'package'])],
            'price' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:9999999999.99'],
            'estimatedDurationHours' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'isActive' => ['required', 'boolean'],
        ];
    }

    public function setService(Service $service): void
    {
        $this->service = $service;
        $this->name = $service->name;
        $this->description = $service->description ?? '';
        $this->unit = $service->unit;
        $this->price = $service->price;
        $this->estimatedDurationHours = $service->estimated_duration_hours === null
            ? ''
            : (string) $service->estimated_duration_hours;
        $this->isActive = $service->is_active;
    }

    /**
     * @return array{name: string, description: ?string, unit: string, price: string, estimated_duration_hours: ?string, is_active: bool}
     */
    public function validatedAttributes(): array
    {
        if ($this->estimatedDurationHours === '') {
            $this->estimatedDurationHours = null;
        }

        $validated = $this->validate();

        return [
            'name' => $validated['name'],
            'description' => $validated['description'] === '' ? null : $validated['description'],
            'unit' => $validated['unit'],
            'price' => $validated['price'],
            'estimated_duration_hours' => $validated['estimatedDurationHours'],
            'is_active' => (bool) $validated['isActive'],
        ];
    }
}
