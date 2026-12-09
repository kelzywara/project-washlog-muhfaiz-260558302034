<div>
    <x-card class="max-w-2xl p-5 sm:p-7">
        <form wire:submit="save" class="space-y-5">
            <div class="space-y-2">
                <label for="account-current-password" class="block text-sm font-semibold text-slate-700">Password saat ini</label>
                <input
                    id="account-current-password"
                    type="password"
                    wire:model="current_password"
                    required
                    autocomplete="current-password"
                    aria-invalid="{{ $errors->has('current_password') ? 'true' : 'false' }}"
                    @error('current_password') aria-describedby="account-current-password-error" @enderror
                    class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-wash-ink focus:ring-4 focus:ring-wash-blue/10"
                >
                @error('current_password')
                    <p id="account-current-password-error" class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-5 md:grid-cols-2">
                <div class="space-y-2">
                    <label for="account-new-password" class="block text-sm font-semibold text-slate-700">Password baru</label>
                    <input
                        id="account-new-password"
                        type="password"
                        wire:model="password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                        @error('password') aria-describedby="account-new-password-error" @enderror
                        class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-wash-ink focus:ring-4 focus:ring-wash-blue/10"
                    >
                    @error('password')
                        <p id="account-new-password-error" class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-2">
                    <label for="account-new-password-confirmation" class="block text-sm font-semibold text-slate-700">Konfirmasi password baru</label>
                    <input
                        id="account-new-password-confirmation"
                        type="password"
                        wire:model="password_confirmation"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-wash-ink focus:ring-4 focus:ring-wash-blue/10"
                    >
                </div>
            </div>

            <p class="text-xs leading-5 text-slate-500">Gunakan minimal 8 karakter dan pastikan berbeda dari password saat ini.</p>

            <div class="flex justify-end border-t border-slate-100 pt-5">
                <x-button type="submit" class="w-full sm:w-auto" wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.remove wire:target="save">Simpan Password</span>
                    <span wire:loading wire:target="save">Menyimpan…</span>
                </x-button>
            </div>
        </form>
    </x-card>
</div>
