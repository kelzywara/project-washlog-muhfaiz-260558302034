<?php

namespace App\Livewire\Cashier;

use App\Models\Order;
use App\Models\User;
use App\Services\OrderEditing;
use App\Services\OrderPaymentManager;
use App\Services\OrderPricing;
use App\Services\OrderStatusManager;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Layout('layouts::dashboard', [
    'pageTitle' => 'Detail Pesanan',
    'pageDescription' => 'Ringkasan order dan snapshot harga saat order dibuat atau diperbarui.',
])]
#[Title('Detail Order | Washlog')]
class OrderShow extends Component
{
    #[Locked]
    public int $orderId;

    #[Locked]
    public string $paymentSubmissionKey;

    public string $paymentAmount = '';

    public string $paymentMethod = 'tunai';

    public string $paymentReference = '';

    public string $paymentNotes = '';

    public function boot(): void
    {
        $this->cashier();
    }

    public function mount(Order $order): void
    {
        $this->cashier();
        $this->authorizeOrder($order);
        $this->orderId = (int) $order->getKey();
        $this->paymentSubmissionKey = (string) Str::uuid();
    }

    public function updateStatus(OrderStatusManager $statuses, string $status, ?string $note = null): void
    {
        $cashier = $this->cashier();
        $this->authorizedOrder($this->orderId);

        $validated = Validator::make([
            'status' => $status,
            'note' => $note,
        ], [
            'status' => ['required', 'string', 'in:diterima,diproses,siap_diambil,selesai,dibatalkan'],
            'note' => ['nullable', 'string', 'max:500'],
        ])->validate();

        $error = $statuses->transition(
            $cashier,
            $this->orderId,
            $validated['status'],
            $validated['note'] ?? null,
        );

        if ($error !== null) {
            $this->dispatch('washlog-alert', type: 'error', message: $error);

            return;
        }

        $this->dispatch('washlog-alert', type: 'success', message: 'Status pesanan berhasil diperbarui.');
    }

    public function recordPayment(OrderPaymentManager $payments): void
    {
        $cashier = $this->cashier();
        $this->authorizedOrder($this->orderId);

        try {
            $validated = Validator::make([
                'paymentAmount' => $this->paymentAmount,
                'paymentMethod' => $this->paymentMethod,
                'paymentReference' => $this->paymentReference,
                'paymentNotes' => $this->paymentNotes,
            ], [
                'paymentAmount' => ['required', 'string', 'regex:/\A\d{1,10}(?:\.\d{1,2})?\z/'],
                'paymentMethod' => ['required', 'string', 'in:tunai,transfer,qris,lainnya'],
                'paymentReference' => ['nullable', 'string', 'max:100'],
                'paymentNotes' => ['nullable', 'string', 'max:5000'],
            ], [
                'paymentAmount.required' => 'Nominal pembayaran wajib diisi.',
                'paymentAmount.regex' => 'Nominal harus berupa angka dengan maksimal dua angka desimal.',
                'paymentMethod.in' => 'Metode pembayaran tidak valid.',
                'paymentReference.max' => 'Nomor referensi maksimal 100 karakter.',
            ], [
                'paymentAmount' => 'nominal pembayaran',
                'paymentMethod' => 'metode pembayaran',
                'paymentReference' => 'nomor referensi',
                'paymentNotes' => 'catatan pembayaran',
            ])->validate();
        } catch (ValidationException $exception) {
            $this->showPaymentErrors($exception);

            return;
        }

        $submissionCacheKey = 'washlog:payment-attempt:'.$this->paymentSubmissionKey;

        if (! Cache::add($submissionCacheKey, true, now()->addDay())) {
            $this->dispatch('washlog-alert', type: 'warning', message: 'Permintaan pembayaran ini sudah diproses.');

            return;
        }

        try {
            $payments->record(
                $cashier,
                $this->orderId,
                app(OrderPricing::class)->amountCents($validated['paymentAmount']),
                $validated['paymentMethod'],
                $validated['paymentReference'] === '' ? null : $validated['paymentReference'],
                $validated['paymentNotes'] === '' ? null : $validated['paymentNotes'],
            );
        } catch (ValidationException $exception) {
            Cache::forget($submissionCacheKey);
            $this->showPaymentErrors($exception);

            return;
        } catch (Throwable $exception) {
            Cache::forget($submissionCacheKey);

            throw $exception;
        }

        $this->paymentAmount = '';
        $this->paymentMethod = 'tunai';
        $this->paymentReference = '';
        $this->paymentNotes = '';
        $this->paymentSubmissionKey = (string) Str::uuid();
        $this->resetValidation();
        $this->dispatch('washlog-alert', type: 'success', message: 'Pembayaran berhasil dicatat.');
    }

    public function render(OrderEditing $editing, OrderPaymentManager $payments): View
    {
        $order = Order::query()
            ->with([
                'customer.user',
                'items',
                'statusHistories' => fn ($query) => $query->orderBy('created_at'),
            ])
            ->findOrFail($this->orderId);
        $this->authorizeOrder($order);

        $availableStatusTransitions = match ($order->status) {
            'diterima' => ['diproses' => 'Diproses'],
            'diproses' => ['siap_diambil' => 'Siap diambil'],
            'siap_diambil' => ['selesai' => 'Selesai'],
            default => [],
        };
        $canCancel = ! in_array($order->status, ['selesai', 'dibatalkan'], true)
            && ! $order->payments()->withTrashed()->exists();

        if ($canCancel) {
            $availableStatusTransitions['dibatalkan'] = 'Batalkan pesanan';
        }

        $editRestriction = $editing->restrictionFor($order);
        $paymentSummary = $payments->summary($order);

        return view('livewire.cashier.order-show', [
            'order' => $order,
            'availableStatusTransitions' => $availableStatusTransitions,
            'canEdit' => $editRestriction === null,
            'editRestriction' => $editRestriction,
            'paymentSummary' => $paymentSummary,
            'paymentMethods' => [
                'tunai' => 'Tunai',
                'transfer' => 'Transfer',
                'qris' => 'QRIS',
                'lainnya' => 'Lainnya',
            ],
            'paymentManager' => $payments,
            'pricing' => app(OrderPricing::class),
        ]);
    }

    private function cashier(): User
    {
        $cashier = auth()->user();
        abort_unless($cashier instanceof User && $cashier->role === 'kasir', 403);

        return $cashier;
    }

    private function authorizedOrder(int $orderId): Order
    {
        $order = Order::query()->findOrFail($orderId);
        $this->authorizeOrder($order);

        return $order;
    }

    private function authorizeOrder(Order $order): void
    {
        abort_unless($order->created_by === auth()->id(), 404);
    }

    private function showPaymentErrors(ValidationException $exception): void
    {
        foreach ($exception->errors() as $field => $messages) {
            $this->addError($field, $messages[0]);
        }

        $this->dispatch('washlog-alert', type: 'error', message: collect($exception->errors())->flatten()->first());
    }
}
