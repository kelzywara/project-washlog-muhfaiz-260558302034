<?php

namespace App\Livewire\Cashier\Forms;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Service;
use Closure;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Form;

class OrderForm extends Form
{
    #[Locked]
    public ?int $orderId = null;

    public ?string $customerId = '';

    /** @var array<int, array{service_id: string, quantity: string}> */
    public array $items = [
        0 => ['service_id' => '', 'quantity' => '1'],
    ];

    public string $notes = '';

    /**
     * @return array<string, array<mixed>>
     */
    protected function rules(): array
    {
        return [
            'customerId' => ['required', 'integer', Rule::exists('customers', 'id')],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['required', 'array:service_id,quantity'],
            'items.*.service_id' => ['bail', 'required', 'integer', function (string $attribute, mixed $value, Closure $fail): void {
                $id = (int) $value;
                $exists = $id > 0
                    ? Service::query()->whereKey($id)->exists()
                    : $id < 0 && $this->orderId !== null && OrderItem::query()
                        ->whereKey(abs($id))->where('order_id', $this->orderId)->whereNull('service_id')->exists();

                if (! $exists) {
                    $fail('Layanan yang dipilih tidak tersedia.');
                }
            }],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'regex:/\A\d{1,7}(?:\.\d{1,3})?\z/'],
            'notes' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'customerId' => 'pelanggan',
            'items.*.service_id' => 'layanan',
            'items.*.quantity' => 'kuantitas',
            'notes' => 'catatan order',
        ];
    }

    public function setOrder(Order $order): void
    {
        $order->loadMissing('items');
        $this->orderId = (int) $order->getKey();
        $this->customerId = (string) $order->customer_id;
        $this->items = $order->items->mapWithKeys(fn ($item, int $index): array => [
            $index => [
                'service_id' => (string) ($item->service_id ?? -$item->id),
                'quantity' => (string) $item->quantity,
            ],
        ])->all();
        $this->notes = $order->notes ?? '';
    }

    /**
     * @return array{customer_id: int, items: array<int, array{service_id: int, quantity: string}>, notes: ?string}
     */
    public function validatedAttributes(): array
    {
        $validated = $this->validate();

        return [
            'customer_id' => (int) $validated['customerId'],
            'items' => array_values(array_map(fn (array $item): array => [
                'service_id' => (int) $item['service_id'],
                'quantity' => (string) $item['quantity'],
            ], $validated['items'])),
            'notes' => $validated['notes'] === '' ? null : $validated['notes'],
        ];
    }
}
