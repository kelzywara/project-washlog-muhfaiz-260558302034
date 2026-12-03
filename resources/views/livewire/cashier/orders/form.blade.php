@if ($order)
    <x-card class="mb-5 p-4 sm:p-5">
        <p class="text-sm text-slate-500">Nomor order tetap</p>
        <p class="mt-1 break-all font-bold text-wash-navy">{{ $order->order_number }}</p>
        <p class="mt-2 text-sm text-slate-600">Layanan yang dipertahankan memakai tarif awal. Layanan baru memakai tarif katalog saat ini.</p>
    </x-card>
@endif

@if ($editRestriction)
    <div class="mb-5 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900" role="alert">{{ $editRestriction }}</div>
@endif

@if ($customers->isEmpty() && trim($customerSearch) === '')
    <x-card class="mb-5 border-amber-200 bg-amber-50 p-5 text-sm text-amber-900" role="status">
        Belum ada pelanggan. Tambahkan profil pelanggan sebelum membuat order.
        <a href="{{ route('kasir.pelanggan.create') }}" class="ml-1 font-bold underline">Tambah pelanggan</a>
    </x-card>
@endif

@if ($services->where('is_active', true)->isEmpty())
    <x-card class="mb-5 border-amber-200 bg-amber-50 p-5 text-sm text-amber-900" role="status">Belum ada layanan aktif yang dapat dipilih.</x-card>
@endif

<x-card class="p-5 sm:p-7">
    <form wire:submit="save" class="space-y-7">
        <div class="space-y-2">
            <x-form-input name="customerSearch" label="Cari pelanggan" type="search" maxlength="80" wire:model.live.debounce.300ms="customerSearch" />
            <p wire:loading wire:target="customerSearch" role="status" class="text-sm text-slate-600">Mencari pelanggan…</p>
            <p id="customer-choices" class="text-sm text-slate-600">Menampilkan hingga 30 hasil. Persempit pencarian berdasarkan nama atau nomor HP.</p>
            <label for="customer_id" class="block text-sm font-semibold text-slate-700">Pelanggan</label>
            <select id="customer_id" wire:model="form.customerId" required aria-invalid="{{ $errors->has('form.customerId') ? 'true' : 'false' }}" aria-describedby="customer-choices @error('form.customerId') customer-id-error @enderror" class="min-h-12 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900">
                <option value="">{{ $customers->isEmpty() ? 'Pelanggan tidak ditemukan' : 'Pilih pelanggan' }}</option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}">{{ $customer->user?->name ?? $customer->name }} · {{ $customer->user?->phone ?? $customer->phone ?: 'Tanpa nomor HP' }}</option>
                @endforeach
            </select>
            @error('form.customerId')<p id="customer-id-error" class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
        </div>

        <section aria-labelledby="order-items-heading">
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 id="order-items-heading" class="text-lg font-semibold text-wash-navy">Layanan dan kuantitas</h2>
                    <p class="mt-1 text-sm text-slate-500">Harga yang ditampilkan hanya perkiraan. Server menghitung total akhir dari tarif tersimpan.</p>
                </div>
                <button type="button" wire:click="addItem" class="inline-flex min-h-10 items-center justify-center rounded-full border border-slate-200 bg-white px-4 text-sm font-semibold text-wash-ink transition hover:bg-blue-50">Tambah layanan</button>
            </div>

            <div class="space-y-4">
                @foreach ($form->items as $index => $item)
                    @php($selectedServiceId = is_scalar($item['service_id'] ?? null) ? (int) $item['service_id'] : 0)
                    @php($selectedUnit = $snapshots->get($selectedServiceId)?->unit ?? $selectedServices->get($selectedServiceId)?->unit)
                    <div wire:key="order-item-{{ $index }}" class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 sm:p-5">
                        <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_10rem_auto] sm:items-end">
                            <div class="min-w-0 space-y-2">
                                <label for="item-{{ $index }}-service" class="block text-sm font-semibold text-slate-700">Layanan</label>
                                <select id="item-{{ $index }}-service" wire:model.live.debounce.250ms="form.items.{{ $index }}.service_id" required aria-invalid="{{ $errors->has("form.items.$index.service_id") ? 'true' : 'false' }}" aria-describedby="item-{{ $index }}-summary @error("form.items.$index.service_id") item-{{ $index }}-service-error @enderror" class="min-h-12 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900">
                                    <option value="">Pilih layanan aktif</option>
                                    @if ($selectedServiceId < 0 && $snapshots->has($selectedServiceId))
                                        @php($historicalItem = $snapshots->get($selectedServiceId))
                                        <option value="{{ $selectedServiceId }}">{{ $historicalItem->service_name }} · Arsip</option>
                                    @endif
                                    @foreach ($services as $service)
                                        @if ($service->is_active || $selectedServiceId === $service->id)
                                            @php($snapshot = $snapshots->get($service->id))
                                            <option value="{{ $service->id }}">{{ $snapshot?->service_name ?? $service->name }} · {{ app(\App\Services\OrderPricing::class)->formatRupiah($snapshot?->unit_price ?? $service->price) }}/{{ $snapshot?->unit ?? $service->unit }}{{ $service->is_active ? '' : ' (nonaktif)' }}</option>
                                        @endif
                                    @endforeach
                                </select>
                                @error("form.items.$index.service_id")<p id="item-{{ $index }}-service-error" class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
                            </div>
                            <div class="space-y-2">
                                <label for="item-{{ $index }}-quantity" class="block text-sm font-semibold text-slate-700">Kuantitas</label>
                                <input id="item-{{ $index }}-quantity" wire:model.live.debounce.250ms="form.items.{{ $index }}.quantity" type="number" min="{{ $selectedUnit === 'kg' ? '0.001' : '1' }}" max="9999999.999" step="{{ $selectedUnit === 'kg' ? '0.001' : '1' }}" inputmode="decimal" required aria-invalid="{{ $errors->has("form.items.$index.quantity") ? 'true' : 'false' }}" aria-describedby="item-{{ $index }}-summary @error("form.items.$index.quantity") item-{{ $index }}-quantity-error @enderror" class="min-h-12 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900">
                                @error("form.items.$index.quantity")<p id="item-{{ $index }}-quantity-error" class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
                            </div>
                            <button type="button" wire:click="removeItem({{ $index }})" aria-label="Hapus layanan dari order" class="min-h-11 rounded-full border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-600 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-700">Hapus</button>
                        </div>
                        <p id="item-{{ $index }}-summary" class="mt-3 text-sm text-slate-600">{{ $itemSummaries[$index] ?? 'Pilih layanan untuk melihat satuan dan perkiraan total.' }}</p>
                    </div>
                @endforeach
            </div>
            @error('form.items')<p class="mt-3 text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
        </section>

        <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="space-y-2">
                <label for="notes" class="block text-sm font-semibold text-slate-700">Catatan order <span class="font-normal text-slate-600">(opsional)</span></label>
                <textarea id="notes" wire:model="form.notes" rows="3" aria-invalid="{{ $errors->has('form.notes') ? 'true' : 'false' }}" @error('form.notes') aria-describedby="order-notes-error" @enderror class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 placeholder:text-slate-500" placeholder="Catatan untuk order ini"></textarea>
                @error('form.notes')<p id="order-notes-error" class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="rounded-2xl bg-wash-navy p-5 text-white">
                <div class="flex items-center justify-between gap-3"><p class="text-sm font-medium text-blue-100">Subtotal</p><p class="text-lg font-bold tracking-tight">{{ $previewSubtotal }}</p></div>
                <div class="mt-3 flex items-center justify-between gap-3"><p class="text-sm font-medium text-blue-100">Diskon</p><p class="font-semibold">{{ $previewDiscount }}</p></div>
                <div class="mt-3 flex items-center justify-between gap-3 border-t border-white/15 pt-3"><p class="text-sm font-semibold text-wash-gold">Total order</p><p class="text-xl font-bold tracking-tight">{{ $previewTotal }}</p></div>
                <p class="mt-3 text-xs leading-5 text-blue-100">Preview dihitung server dan akan diverifikasi ulang saat penyimpanan.</p>
            </div>
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
            @if ($order)
                <x-button :href="route('kasir.order.show', $order)" variant="outline" class="w-full sm:w-auto">Batal</x-button>
            @else
                <x-button :href="route('kasir.dashboard')" variant="outline" class="w-full sm:w-auto">Batal</x-button>
            @endif
            <button type="submit" wire:loading.attr="disabled" wire:target="save" @disabled($editRestriction) class="inline-flex min-h-11 w-full items-center justify-center rounded-full bg-wash-gold px-6 py-3 text-sm font-bold text-wash-navy shadow-lg shadow-wash-navy/15 transition hover:bg-amber-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-wash-blue disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto">
                @if ($order) Simpan Perubahan @else Simpan Order @endif
            </button>
        </div>
    </form>
</x-card>
