<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderWorkflow
{
    public function __construct(
        private readonly OrderPricing $pricing,
        private readonly OrderEditing $editing,
    ) {}

    /**
     * @param  array{customer_id: int, items: array<int, array{service_id: int, quantity: string}>, notes: ?string}  $attributes
     */
    public function create(User $cashier, array $attributes): Order
    {
        abort_unless($cashier->role === 'kasir', 403);

        return DB::transaction(function () use ($cashier, $attributes): Order {
            $serviceIds = $this->serviceIds($attributes['items']);
            $services = Service::query()
                ->whereKey($serviceIds)
                ->where('is_active', true)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lineItems = $this->prepareLineItems($attributes['items'], $services);
            $subtotalCents = array_sum(array_column($lineItems, 'line_total_cents'));

            $order = Order::query()->create([
                'order_number' => 'WASH-'.strtoupper((string) Str::ulid()),
                'customer_id' => $attributes['customer_id'],
                'created_by' => $cashier->id,
                'status' => 'diterima',
                'subtotal' => $this->pricing->formatCents($subtotalCents),
                'discount_amount' => '0.00',
                'total_amount' => $this->pricing->formatCents($subtotalCents),
                'notes' => $attributes['notes'],
            ]);

            $order->statusHistories()->create([
                'changed_by' => $cashier->id,
                'from_status' => null,
                'to_status' => 'diterima',
                'note' => 'Order diterima.',
                'created_at' => now(),
            ]);

            $this->replaceItems($order, $lineItems);

            return $order;
        });
    }

    /**
     * @param  array{customer_id: int, items: array<int, array{service_id: int, quantity: string}>, notes: ?string}  $attributes
     */
    public function update(User $cashier, int $orderId, array $attributes): ?string
    {
        abort_unless($cashier->role === 'kasir', 403);

        return DB::transaction(function () use ($cashier, $orderId, $attributes): ?string {
            $order = Order::query()->whereKey($orderId)->lockForUpdate()->firstOrFail();
            abort_unless($order->created_by === $cashier->id, 404);

            $restriction = $this->editing->restrictionFor($order);

            if ($restriction !== null) {
                return $restriction;
            }

            $existingServiceIds = $order->items()
                ->whereNotNull('service_id')
                ->pluck('service_id')
                ->map(fn (int|string $serviceId): int => (int) $serviceId)
                ->all();
            $serviceIds = $this->serviceIds($attributes['items']);
            $services = Service::query()
                ->whereKey($serviceIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lineItems = $this->prepareLineItems($attributes['items'], $services, $existingServiceIds);
            $subtotalCents = array_sum(array_column($lineItems, 'line_total_cents'));
            $discountCents = $this->pricing->amountCents((string) $order->discount_amount);

            if ($subtotalCents < $discountCents) {
                throw ValidationException::withMessages([
                    'items' => 'Subtotal baru lebih kecil daripada diskon yang tersimpan.',
                ]);
            }

            $order->update([
                'customer_id' => $attributes['customer_id'],
                'notes' => $attributes['notes'],
                'subtotal' => $this->pricing->formatCents($subtotalCents),
                'total_amount' => $this->pricing->formatCents($subtotalCents - $discountCents),
            ]);

            $order->items()->delete();
            $this->replaceItems($order, $lineItems);

            return null;
        });
    }

    /**
     * @param  array<int, array{service_id: int, quantity: string}>  $items
     * @return array<int, int>
     */
    private function serviceIds(array $items): array
    {
        $serviceIds = [];

        foreach ($items as $index => $item) {
            $serviceId = (int) $item['service_id'];

            if (in_array($serviceId, $serviceIds, true)) {
                throw ValidationException::withMessages([
                    "items.$index.service_id" => 'Layanan yang sama hanya dapat ditambahkan satu kali.',
                ]);
            }

            $serviceIds[] = $serviceId;
        }

        return $serviceIds;
    }

    /**
     * @param  array<int, array{service_id: int, quantity: string}>  $items
     * @param  Collection<int, Service>  $services
     * @param  array<int, int>  $existingServiceIds
     * @return array<int, array{service: Service, quantity: string, line_total_cents: int}>
     */
    private function prepareLineItems(array $items, Collection $services, array $existingServiceIds = []): array
    {
        $lineItems = [];
        $subtotalCents = 0;

        foreach ($items as $index => $item) {
            $service = $services->get((int) $item['service_id']);

            if ($service === null) {
                $message = $existingServiceIds === []
                    ? 'Salah satu layanan sudah tidak aktif. Periksa kembali pilihan layanan.'
                    : 'Salah satu layanan tidak lagi tersedia. Periksa kembali pilihan layanan.';

                throw ValidationException::withMessages(["items.$index.service_id" => $message]);
            }

            if (! $service->is_active && ! in_array($service->id, $existingServiceIds, true)) {
                throw ValidationException::withMessages([
                    "items.$index.service_id" => 'Layanan baru harus aktif saat order diperbarui.',
                ]);
            }

            $quantity = (string) $item['quantity'];
            $fraction = explode('.', $quantity, 2)[1] ?? '';

            if ($service->unit !== 'kg' && trim($fraction, '0') !== '') {
                throw ValidationException::withMessages([
                    "items.$index.quantity" => 'Kuantitas layanan item dan paket harus bilangan bulat.',
                ]);
            }

            $lineTotalCents = $this->pricing->lineTotalCents($service->price, $quantity);

            if ($lineTotalCents === null || ! $this->pricing->totalFits($subtotalCents, $lineTotalCents)) {
                throw ValidationException::withMessages([
                    "items.$index.quantity" => 'Total pesanan melebihi batas nominal yang dapat disimpan.',
                ]);
            }

            $subtotalCents += $lineTotalCents;
            $lineItems[] = [
                'service' => $service,
                'quantity' => $quantity,
                'line_total_cents' => $lineTotalCents,
            ];
        }

        return $lineItems;
    }

    /**
     * @param  array<int, array{service: Service, quantity: string, line_total_cents: int}>  $lineItems
     */
    private function replaceItems(Order $order, array $lineItems): void
    {
        foreach ($lineItems as $lineItem) {
            $service = $lineItem['service'];

            $order->items()->create([
                'service_id' => $service->id,
                'service_name' => $service->name,
                'unit' => $service->unit,
                'quantity' => $lineItem['quantity'],
                'unit_price' => $service->price,
                'line_total' => $this->pricing->formatCents($lineItem['line_total_cents']),
            ]);
        }
    }
}
