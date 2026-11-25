<div>
    <x-card class="p-5 sm:p-7">
        <form wire:submit="save" class="space-y-6">
            <div class="grid gap-5 md:grid-cols-2">
                <div class="space-y-2">
                    <label for="customer-name" class="block text-sm font-semibold text-slate-700">Nama pelanggan</label>
                    <input id="customer-name" type="text" wire:model.blur="form.name" required maxlength="255" @readonly($customer?->user_id !== null) class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-wash-blue focus:ring-4 focus:ring-wash-blue/10 read-only:bg-slate-50 read-only:text-slate-500">
                    @error('form.name')<p class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
                </div>
                <div class="space-y-2">
                    <label for="customer-phone" class="block text-sm font-semibold text-slate-700">Nomor HP <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input id="customer-phone" type="tel" wire:model.blur="form.phone" maxlength="20" inputmode="tel" autocomplete="tel" @readonly($customer?->user_id !== null) class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-wash-blue focus:ring-4 focus:ring-wash-blue/10 read-only:bg-slate-50 read-only:text-slate-500">
                    @error('form.phone')<p class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
                </div>
            </div>

            @if ($customer?->user_id !== null)
                <p class="text-sm text-wash-blue">Nama dan nomor HP berasal dari akun login. Form ini hanya mengubah detail profil.</p>
            @else
                <p class="text-sm text-slate-500">Profil tidak ditautkan otomatis ke akun login berdasarkan nomor HP atau email.</p>
            @endif

            <div class="space-y-5">
                <div class="space-y-2">
                    <label for="customer-address" class="block text-sm font-semibold text-slate-700">Alamat <span class="font-normal text-slate-400">(opsional)</span></label>
                    <textarea id="customer-address" wire:model.blur="form.address" rows="3" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-wash-blue focus:ring-4 focus:ring-wash-blue/10"></textarea>
                    @error('form.address')<p class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
                </div>
                <div class="space-y-2">
                    <label for="customer-notes" class="block text-sm font-semibold text-slate-700">Catatan <span class="font-normal text-slate-400">(opsional)</span></label>
                    <textarea id="customer-notes" wire:model.blur="form.notes" rows="3" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-wash-blue focus:ring-4 focus:ring-wash-blue/10"></textarea>
                    @error('form.notes')<p class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                <x-button :href="route(auth()->user()->role.'.pelanggan.index')" variant="outline" class="w-full sm:w-auto" wire:navigate>Batal</x-button>
                <x-button type="submit" class="w-full sm:w-auto" wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.remove wire:target="save">Simpan Pelanggan</span>
                    <span wire:loading wire:target="save">Menyimpan…</span>
                </x-button>
            </div>
        </form>
    </x-card>
</div>
