<?php

namespace App\Livewire\Cashier;

use App\Livewire\Cashier\Forms\OrderForm;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use App\Services\OrderPricing;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Component;

abstract class OrderFormPage extends Component
{
    public OrderForm $form;

    public function boot(): void
    {
        $this->cashier();
    }

    protected function cashier(): User
    {
        $cashier = auth()->user();
        abort_unless($cashier?->role === 'kasir', 403);

        return $cashier;
    }

    protected function ownedOrder(int $orderId): Order
    {
        $order = Order::query()
            ->with(['customer.user', 'items'])
            ->findOrFail($orderId);
        abort_unless($order->created_by === auth()->id(), 404);

        return $order;
    }

    /**
     * @return array{
     *     order: ?Order,
     *     customers: Collection<int, Customer>,
     *     services: Collection<int, Service>,
     *     selectedServices: Collection<int, Service>,
     *     itemSummaries: array<int, string>,
     *     previewSubtotal: string,
     *     previewDiscount: string,
     *     previewTotal: string,
     *     editRestriction: ?string
     * }
     */
    protected function formViewData(OrderPricing $pricing, ?Order $order = null): array
    {
        $existingServiceIds = $order?->items
            ->pluck('service_id')
            ->filter()
            ->map(fn (int|string $serviceId): int => (int) $serviceId)
            ->all() ?? [];
        $customers = Customer::query()->with('user')->orderBy('name')->get();
        $services = Service::query()
            ->where(fn ($query) => $query->where('is_active', true)->orWhereIn('id', $existingServiceIds))
            ->orderBy('name')
            ->get();
        $selectedServices = $services->keyBy('id');
        $itemSummaries = [];
        $subtotalCents = 0;

        foreach ($this->form->items as $index => $item) {
            $serviceId = is_scalar($item['service_id'] ?? null) ? (int) $item['service_id'] : 0;
            $quantity = is_scalar($item['quantity'] ?? null) ? (string) $item['quantity'] : '';
            $service = $selectedServices->get($serviceId);

            if ($service === null) {
                $itemSummaries[$index] = 'Pilih layanan untuk melihat satuan dan perkiraan total.';

                continue;
            }

            $summary = 'Satuan: '.$service->unit.' · Tarif: '.$pricing->formatRupiah((string) $service->price);
            $lineTotalCents = null;

            if (preg_match('/\A\d{1,7}(?:\.\d{1,3})?\z/', $quantity) === 1 && (float) $quantity > 0) {
                $fraction = explode('.', $quantity, 2)[1] ?? '';

                if ($service->unit === 'kg' || trim($fraction, '0') === '') {
                    $lineTotalCents = $pricing->lineTotalCents((string) $service->price, $quantity);
                }
            }

            if ($lineTotalCents !== null && $pricing->totalFits($subtotalCents, $lineTotalCents)) {
                $subtotalCents += $lineTotalCents;
                $summary .= ' · Perkiraan: '.$pricing->formatRupiah($pricing->formatCents($lineTotalCents));
            }

            $itemSummaries[$index] = $summary;
        }

        $discountCents = $order === null
            ? 0
            : $pricing->amountCents((string) $order->discount_amount);
        $totalCents = max(0, $subtotalCents - $discountCents);

        return [
            'order' => $order,
            'customers' => $customers,
            'services' => $services,
            'selectedServices' => $selectedServices,
            'itemSummaries' => $itemSummaries,
            'previewSubtotal' => $pricing->formatRupiah($pricing->formatCents($subtotalCents)),
            'previewDiscount' => $pricing->formatRupiah($pricing->formatCents($discountCents)),
            'previewTotal' => $pricing->formatRupiah($pricing->formatCents($totalCents)),
            'editRestriction' => null,
        ];
    }
}
