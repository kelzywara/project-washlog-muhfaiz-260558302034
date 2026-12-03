<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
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
    public function create(User $cashier, array $attributes, ?string $submissionKey = null): Order
    {
        abort_unless($cashier->role === 'kasir', 403);

        return DB::transaction(function () use ($cashier, $attributes, $submissionKey): Order {
            $activeCashier = User::query()->whereKey($cashier->id)->lockForUpdate()->first();
            abort_unless($activeCashier?->role === 'kasir', 403);
            $submissionHash = $submissionKey === null ? null : hash('sha256', json_encode($attributes, JSON_THROW_ON_ERROR));

            if ($submissionKey !== null) {
                $existing = Order::withTrashed()->where('created_by', $cashier->id)
                    ->where('submission_key', $submissionKey)->lockForUpdate()->first();

                if ($existing !== null) {
                    if ($existing->submission_hash !== $submissionHash || $existing->trashed()) {
                        throw ValidationException::withMessages(['items' => 'Pengiriman ini sudah digunakan. Buka formulir order baru untuk membuat pesanan lain.']);
                    }

                    return $existing;
                }
            }

            $serviceIds = $this->serviceIds($attributes['items']);
            $services = Service::query()
                ->whereKey($serviceIds)
                ->where('is_active', true)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lineItems = $this->prepareLineItems($attributes['items'], $services);
            $subtotalCents = array_sum(array_column($lineItems, 'line_total_cents'));

            $order = new Order([
                'order_number' => 'WASH-'.strtoupper((string) Str::ulid()),
                'customer_id' => $attributes['customer_id'],
                'created_by' => $cashier->id,
                'status' => 'diterima',
                'subtotal' => $this->pricing->formatCents($subtotalCents),
                'discount_amount' => '0.00',
                'total_amount' => $this->pricing->formatCents($subtotalCents),
                'notes' => $attributes['notes'],
            ]);
            $order->forceFill(['submission_key' => $submissionKey, 'submission_hash' => $submissionHash])->save();

            $order->statusHistories()->create([
                'changed_by' => $cashier->id,
                'from_status' => null,
                'to_status' => 'diterima',
                'note' => 'Order diterima.',
                'created_at' => now(),
            ]);

            $this->replaceItems($order, $lineItems);

            return $order;
        }, attempts: 3);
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

            $snapshots = $order->items()->get()
                ->keyBy(fn (OrderItem $item): int => $item->service_id ?? -$item->id);
            $serviceIds = $this->serviceIds($attributes['items']);
            $services = Service::query()
                ->whereKey(array_diff($serviceIds, $snapshots->keys()->all()))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lineItems = $this->prepareLineItems($attributes['items'], $services, $snapshots);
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
        }, attempts: 3);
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
     * @param  Collection<int, OrderItem>|null  $snapshots
     * @return array<int, array{service_id: ?int, service_name: string, unit: string, quantity: string, unit_price: string, line_total_cents: int, notes: ?string}>
     */
    private function prepareLineItems(array $items, Collection $services, ?Collection $snapshots = null): array
    {
        $lineItems = [];
        $subtotalCents = 0;

        foreach ($items as $index => $item) {
            $serviceId = $item['service_id'];
            $snapshot = $snapshots?->get($serviceId);
            $service = $services->get($serviceId);

            if ($snapshot === null && ! $service?->is_active) {
                throw ValidationException::withMessages([
                    "items.$index.service_id" => 'Pilih layanan yang masih aktif.',
                ]);
            }

            $quantity = (string) $item['quantity'];
            $unit = $snapshot?->unit ?? $service->unit;
            $unitPrice = $snapshot?->unit_price ?? $service->price;
            $fraction = explode('.', $quantity, 2)[1] ?? '';

            if ($unit !== 'kg' && trim($fraction, '0') !== '') {
                throw ValidationException::withMessages([
                    "items.$index.quantity" => 'Kuantitas layanan item dan paket harus bilangan bulat.',
                ]);
            }

            $lineTotalCents = $this->pricing->lineTotalCents($unitPrice, $quantity);

            if ($lineTotalCents === null || ! $this->pricing->totalFits($subtotalCents, $lineTotalCents)) {
                throw ValidationException::withMessages([
                    "items.$index.quantity" => 'Total pesanan melebihi batas nominal yang dapat disimpan.',
                ]);
            }

            $subtotalCents += $lineTotalCents;
            $lineItems[] = [
                'service_id' => $serviceId > 0 ? $serviceId : null,
                'service_name' => $snapshot?->service_name ?? $service->name,
                'unit' => $unit,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total_cents' => $lineTotalCents,
                'notes' => $snapshot?->notes,
            ];
        }

        return $lineItems;
    }

    /**
     * @param  array<int, array{service_id: ?int, service_name: string, unit: string, quantity: string, unit_price: string, line_total_cents: int, notes: ?string}>  $lineItems
     */
    private function replaceItems(Order $order, array $lineItems): void
    {
        foreach ($lineItems as $lineItem) {
            $lineItem['line_total'] = $this->pricing->formatCents($lineItem['line_total_cents']);
            unset($lineItem['line_total_cents']);
            $order->items()->create($lineItem);
        }
    }
}
