<?php

namespace App\Livewire\Cashier;

use App\Livewire\Cashier\Forms\OrderForm;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Service;
use App\Models\User;
use App\Services\OrderPricing;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Component;

abstract class OrderFormPage extends Component
{
    public OrderForm $form;

    public string $customerSearch = '';

    public function boot(): void
    {
        $this->cashier();
    }

    protected function cashier(): User
    {
        $cashier = auth()->user();
        $allowedRoles = $this instanceof OrderCreate ? ['kasir'] : ['kasir', 'owner'];
        abort_unless($cashier instanceof User && ! $cashier->trashed() && in_array($cashier->role, $allowedRoles, true), 403);

        return $cashier;
    }

    protected function ownedOrder(int $orderId): Order
    {
        return Order::query()
            ->with(['customer.user', 'items'])
            ->findOrFail($orderId);
    }

    /**
     * @return array{
     *     order: ?Order,
     *     customers: Collection<int, Customer>,
     *     services: Collection<int, Service>,
     *     selectedServices: Collection<int, Service>,
     *     snapshots: Collection<int, OrderItem>,
     *     itemSummaries: array<int, string>,
     *     previewSubtotal: string,
     *     previewDiscount: string,
     *     previewTotal: string,
     *     editRestriction: ?string
     * }
     */
    protected function formViewData(OrderPricing $pricing, ?Order $order = null): array
    {
        $snapshots = $order?->items->keyBy(fn (OrderItem $item): int => $item->service_id ?? -$item->id) ?? new Collection;
        $search = mb_substr(trim($this->customerSearch), 0, 80);
        $customers = Customer::query()->with('user:id,name,phone')
            ->whereNull('history_user_id')
            ->when($search !== '', fn ($query) => $query->where(fn ($matches) => $matches
                ->whereLike('name', '%'.$search.'%')
                ->orWhereLike('phone', '%'.$search.'%')
                ->orWhereHas('user', fn ($user) => $user->whereLike('name', '%'.$search.'%')->orWhereLike('phone', '%'.$search.'%'))))
            ->orderBy('name')->orderBy('id')->limit(30)->get();

        $selectedCustomerId = (int) $this->form->customerId;
        if ($selectedCustomerId > 0 && ! $customers->contains($selectedCustomerId)) {
            $selectedCustomer = Customer::query()->with('user:id,name,phone')->find($selectedCustomerId);
            if ($selectedCustomer !== null) {
                $customers->prepend($selectedCustomer);
            }
        }
        $services = Service::query()
            ->where(fn ($query) => $query->where('is_active', true)->orWhereIn('id', $snapshots->keys()->all()))
            ->orderBy('name')
            ->get();
        $selectedServices = $services->keyBy('id');
        $itemSummaries = [];
        $subtotalCents = 0;

        foreach ($this->form->items as $index => $item) {
            $serviceId = is_scalar($item['service_id'] ?? null) ? (int) $item['service_id'] : 0;
            $quantity = is_scalar($item['quantity'] ?? null) ? (string) $item['quantity'] : '';
            $service = $selectedServices->get($serviceId);
            $snapshot = $snapshots->get($serviceId);

            if ($service === null && $snapshot === null) {
                $itemSummaries[$index] = 'Pilih layanan untuk melihat satuan dan perkiraan total.';

                continue;
            }

            $unit = $snapshot?->unit ?? $service->unit;
            $unitPrice = $snapshot?->unit_price ?? $service->price;
            $summary = 'Satuan: '.$unit.' · Tarif: '.$pricing->formatRupiah($unitPrice);
            $lineTotalCents = null;

            if (preg_match('/\A\d{1,7}(?:\.\d{1,3})?\z/', $quantity) === 1 && (float) $quantity > 0) {
                $fraction = explode('.', $quantity, 2)[1] ?? '';

                if ($unit === 'kg' || trim($fraction, '0') === '') {
                    $lineTotalCents = $pricing->lineTotalCents($unitPrice, $quantity);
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
            'snapshots' => $snapshots,
            'itemSummaries' => $itemSummaries,
            'previewSubtotal' => $pricing->formatRupiah($pricing->formatCents($subtotalCents)),
            'previewDiscount' => $pricing->formatRupiah($pricing->formatCents($discountCents)),
            'previewTotal' => $pricing->formatRupiah($pricing->formatCents($totalCents)),
            'editRestriction' => null,
        ];
    }
}
