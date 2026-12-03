<div>
    <x-card class="p-5 sm:p-7">
        <form wire:submit="save" class="space-y-5">
            <div class="space-y-2">
                <label for="owner-current-password" class="block text-sm font-semibold text-slate-700">Password owner saat ini</label>
                <input aria-invalid="{{ $errors->has('form.current_password') ? 'true' : 'false' }}" @error('form.current_password') aria-describedby="owner-current-password-error" @enderror id="owner-current-password" type="password" wire:model="form.current_password" required autocomplete="current-password" class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-wash-ink focus:ring-4 focus:ring-wash-blue/10">
                @error('form.current_password')<p id="owner-current-password-error" class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
            </div>

            <div class="grid gap-5 md:grid-cols-2">
                <div class="space-y-2">
                    <label for="cashier-new-password" class="block text-sm font-semibold text-slate-700">Password baru kasir</label>
                    <input aria-invalid="{{ $errors->has('form.password') ? 'true' : 'false' }}" @error('form.password') aria-describedby="cashier-new-password-error" @enderror id="cashier-new-password" type="password" wire:model="form.password" required minlength="8" autocomplete="new-password" class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-wash-ink focus:ring-4 focus:ring-wash-blue/10">
                    @error('form.password')<p id="cashier-new-password-error" class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
                </div>
                <div class="space-y-2">
                    <label for="cashier-new-password-confirmation" class="block text-sm font-semibold text-slate-700">Ulangi password baru</label>
                    <input id="cashier-new-password-confirmation" type="password" wire:model="form.password_confirmation" required minlength="8" autocomplete="new-password" class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-wash-ink focus:ring-4 focus:ring-wash-blue/10">
                </div>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                <x-button :href="route('owner.kasir.index')" variant="outline" class="w-full sm:w-auto" wire:navigate>Batal</x-button>
                <x-button type="submit" class="w-full sm:w-auto" wire:loading.attr="disabled">Atur Ulang Password</x-button>
            </div>
        </form>
    </x-card>
</div>
