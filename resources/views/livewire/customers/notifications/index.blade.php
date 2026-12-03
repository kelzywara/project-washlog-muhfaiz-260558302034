<div>
    @if ($notifications->isEmpty())
        <x-card class="grid min-h-64 place-items-center px-6 py-10 text-center">
            <div class="max-w-md">
                <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-blue-50 text-wash-ink" aria-hidden="true">
                    <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4"/></svg>
                </span>
                <h2 class="mt-4 font-semibold text-wash-navy">Belum ada pembaruan status</h2>
                <p class="mt-2 text-sm leading-6 text-slate-500">Perubahan status pesanan yang terhubung dengan akunmu akan muncul di sini.</p>
                <x-button :href="route('pelanggan.pesanan')" variant="secondary" size="small" class="mt-5" wire:navigate>Lihat Pesanan</x-button>
            </div>
        </x-card>
    @else
        <ol class="grid grid-cols-1 gap-3">
            @foreach ($notifications as $notification)
                <li wire:key="customer-notification-{{ $notification->id }}">
                    <a href="{{ route('pelanggan.pesanan.show', $notification->order) }}" wire:navigate class="block rounded-3xl border border-slate-200/80 bg-white p-5 shadow-[0_2px_5px_rgba(16,28,46,0.035),0_18px_42px_-32px_rgba(16,28,46,0.22)] transition duration-150 hover:border-blue-200 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-wash-blue sm:p-6">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <p class="break-all text-xs font-bold uppercase tracking-[0.14em] text-wash-ink">{{ $notification->order->order_number }}</p>
                                <h2 class="mt-2 text-base font-semibold text-wash-navy">Status pesanan berubah</h2>
                                <div class="mt-2 flex flex-wrap items-center gap-2">
                                    <x-status-badge :status="$notification->from_status" />
                                    <span class="text-sm text-slate-400" aria-hidden="true">→</span>
                                    <x-status-badge :status="$notification->to_status" />
                                </div>
                                @if ($notification->note)
                                    <p class="mt-3 text-sm leading-6 text-slate-600">{{ $notification->note }}</p>
                                @endif
                            </div>
                            <time class="shrink-0 text-xs font-medium text-slate-500">{{ $dates->formatApplicationTimestamp($notification->created_at) }}</time>
                        </div>
                    </a>
                </li>
            @endforeach
        </ol>

        @if ($notifications->hasPages())
            <div class="mt-5">{{ $notifications->links() }}</div>
        @endif
    @endif
</div>
