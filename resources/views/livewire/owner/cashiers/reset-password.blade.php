<div>
    <x-card class="mb-5 p-5 sm:p-7">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-wash-navy">Password sementara otomatis</h2>
                <p class="mt-1 text-sm text-slate-600">Buat password acak secara otomatis. Password hanya ditampilkan satu kali dan tidak disimpan di sistem.</p>
            </div>
            <x-button
                type="button"
                variant="secondary"
                class="w-full shrink-0 sm:w-auto"
                wire:click="generateTemporaryPassword"
                wire:confirm="Buat password sementara baru untuk akun kasir ini?"
                wire:loading.attr="disabled"
                wire:target="generateTemporaryPassword"
            >
                <span wire:loading.remove wire:target="generateTemporaryPassword">Buat Password Sementara</span>
                <span wire:loading wire:target="generateTemporaryPassword">Membuat…</span>
            </x-button>
        </div>

        @if ($temporaryPassword !== null)
            <div class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-amber-950" role="status" data-temporary-password>
                <p class="text-xs font-bold uppercase tracking-wide">Password sementara (ditampilkan satu kali saja)</p>
                <p class="mt-2 select-all break-all rounded-xl bg-white px-4 py-3 font-mono text-base font-bold text-wash-navy">{{ $temporaryPassword }}</p>
                <p class="mt-2 text-xs leading-5 text-amber-900">Segera salin dan berikan ke kasir. Setelah halaman dimuat ulang, password ini tidak dapat dilihat lagi.</p>
            </div>
        @endif
    </x-card>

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
