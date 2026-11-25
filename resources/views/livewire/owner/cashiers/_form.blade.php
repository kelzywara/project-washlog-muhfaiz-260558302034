<x-card class="p-5 sm:p-7">
    <form wire:submit="save" class="space-y-6">
        <div class="grid gap-5 md:grid-cols-2">
            <div class="space-y-2">
                <label for="cashier-name" class="block text-sm font-semibold text-slate-700">Nama kasir</label>
                <input id="cashier-name" type="text" wire:model.blur="form.name" required maxlength="255" autocomplete="name" class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-wash-blue focus:ring-4 focus:ring-wash-blue/10">
                @error('form.name')<p class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="space-y-2">
                <label for="cashier-phone" class="block text-sm font-semibold text-slate-700">Nomor HP (opsional)</label>
                <input id="cashier-phone" type="tel" wire:model.blur="form.phone" maxlength="20" inputmode="tel" autocomplete="tel" class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-wash-blue focus:ring-4 focus:ring-wash-blue/10">
                @error('form.phone')<p class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="space-y-2">
                <label for="cashier-email" class="block text-sm font-semibold text-slate-700">Email</label>
                <input id="cashier-email" type="email" wire:model.blur="form.email" required maxlength="255" autocomplete="email" class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-wash-blue focus:ring-4 focus:ring-wash-blue/10">
                @error('form.email')<p class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
            </div>
            @if ($creating)
                <div class="space-y-2">
                    <label for="cashier-password" class="block text-sm font-semibold text-slate-700">Password awal</label>
                    <input id="cashier-password" type="password" wire:model="form.password" required minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter" class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-wash-blue focus:ring-4 focus:ring-wash-blue/10">
                    @error('form.password')<p class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
                </div>
            @endif
        </div>

        @if ($creating)
            <p class="text-sm text-slate-500">Password akan disimpan dengan hashing. Role otomatis diatur sebagai kasir.</p>
        @endif

        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
            <x-button :href="route('owner.kasir.index')" variant="outline" class="w-full sm:w-auto" wire:navigate>Batal</x-button>
            <x-button type="submit" class="w-full sm:w-auto" wire:loading.attr="disabled">{{ $creating ? 'Simpan Kasir' : 'Simpan Perubahan' }}</x-button>
        </div>
    </form>
</x-card>
