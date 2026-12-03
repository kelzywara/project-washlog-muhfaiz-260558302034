<form wire:submit="save" class="space-y-6">
    <div class="grid gap-5 md:grid-cols-2">
        <div class="space-y-2">
            <label for="service-name" class="block text-sm font-semibold text-slate-700">Nama layanan</label>
            <input id="service-name" type="text" wire:model="form.name" maxlength="120" placeholder="Contoh: Cuci Kiloan" required aria-invalid="{{ $errors->has('form.name') ? 'true' : 'false' }}" @error('form.name') aria-describedby="service-name-error" @enderror class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition placeholder:text-slate-500 focus:border-wash-ink focus:ring-4 focus:ring-wash-blue/10 @error('form.name') border-rose-500 focus:border-rose-500 focus:ring-rose-500/10 @enderror">
            @error('form.name')
                <p id="service-name-error" class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-2">
            <label for="service-price" class="block text-sm font-semibold text-slate-700">Harga (Rp)</label>
            <input id="service-price" type="number" wire:model="form.price" placeholder="7000" min="0.01" max="9999999999.99" step="0.01" inputmode="decimal" required aria-invalid="{{ $errors->has('form.price') ? 'true' : 'false' }}" @error('form.price') aria-describedby="service-price-error" @enderror class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition placeholder:text-slate-500 focus:border-wash-ink focus:ring-4 focus:ring-wash-blue/10 @error('form.price') border-rose-500 focus:border-rose-500 focus:ring-rose-500/10 @enderror">
            @error('form.price')
                <p id="service-price-error" class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-2">
            <label for="service-unit" class="block text-sm font-semibold text-slate-700">Satuan</label>
            <select id="service-unit" wire:model="form.unit" required aria-invalid="{{ $errors->has('form.unit') ? 'true' : 'false' }}" @error('form.unit') aria-describedby="service-unit-error" @enderror class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-wash-ink focus:ring-4 focus:ring-wash-blue/10 @error('form.unit') border-rose-500 focus:border-rose-500 focus:ring-rose-500/10 @enderror">
                <option value="kg">Kilogram (kg)</option>
                <option value="item">Item</option>
                <option value="package">Paket</option>
            </select>
            @error('form.unit')
                <p id="service-unit-error" class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-2">
            <label for="service-duration" class="block text-sm font-semibold text-slate-700">Estimasi pengerjaan (jam)</label>
            <input id="service-duration" type="number" wire:model="form.estimatedDurationHours" placeholder="Opsional" min="1" max="65535" step="1" inputmode="numeric" aria-invalid="{{ $errors->has('form.estimatedDurationHours') ? 'true' : 'false' }}" @error('form.estimatedDurationHours') aria-describedby="service-duration-error" @enderror class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition placeholder:text-slate-500 focus:border-wash-ink focus:ring-4 focus:ring-wash-blue/10 @error('form.estimatedDurationHours') border-rose-500 focus:border-rose-500 focus:ring-rose-500/10 @enderror">
            @error('form.estimatedDurationHours')
                <p id="service-duration-error" class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="space-y-2">
        <label for="service-description" class="block text-sm font-semibold text-slate-700">Deskripsi <span class="font-normal text-slate-600">(opsional)</span></label>
        <textarea id="service-description" wire:model="form.description" rows="4" aria-invalid="{{ $errors->has('form.description') ? 'true' : 'false' }}" @error('form.description') aria-describedby="service-description-error" @enderror class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition placeholder:text-slate-500 focus:border-wash-ink focus:ring-4 focus:ring-wash-blue/10 @error('form.description') border-rose-500 focus:border-rose-500 focus:ring-rose-500/10 @enderror" placeholder="Jelaskan layanan secara singkat"></textarea>
        @error('form.description')
            <p id="service-description-error" class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
        <label for="service-active" class="flex cursor-pointer items-start gap-3">
            <input id="service-active" type="checkbox" wire:model="form.isActive" class="mt-1 size-4 rounded border-slate-300 text-wash-ink focus:ring-wash-blue">
            <span>
                <span class="block text-sm font-semibold text-slate-800">Layanan aktif</span>
                <span class="mt-1 block text-sm leading-5 text-slate-500">Layanan aktif dapat dipilih untuk pesanan baru.</span>
            </span>
        </label>
        @error('form.isActive')
            <p class="mt-2 text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
        <x-button :href="route('owner.layanan.index')" variant="outline" class="w-full sm:w-auto" wire:navigate>Batal</x-button>
        <x-button type="submit" class="w-full sm:w-auto" wire:loading.attr="disabled" wire:target="save">
            <span wire:loading.remove wire:target="save">{{ $submitLabel }}</span>
            <span wire:loading wire:target="save">Menyimpan…</span>
        </x-button>
    </div>
</form>
