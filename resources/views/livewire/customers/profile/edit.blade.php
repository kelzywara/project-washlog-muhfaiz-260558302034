<div>
    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_18rem]">
        <x-card class="p-5 sm:p-7">
            <form wire:submit="save" class="space-y-5">
                <div class="space-y-2">
                    <label for="profile-name" class="block text-sm font-semibold text-slate-700">Nama lengkap</label>
                    <input id="profile-name" type="text" wire:model.blur="name" required maxlength="255" autocomplete="name" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" @error('name') aria-describedby="profile-name-error" @enderror class="min-h-12 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900">
                    @error('name')<p id="profile-name-error" class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
                </div>

                <div class="space-y-2">
                    <label for="profile-email" class="block text-sm font-semibold text-slate-700">Email untuk masuk</label>
                    <input id="profile-email" type="email" wire:model.blur="email" required maxlength="255" autocomplete="email" inputmode="email" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" aria-describedby="profile-email-help @error('email') profile-email-error @enderror" class="min-h-12 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900">
                    @error('email')<p id="profile-email-error" class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
                    <p id="profile-email-help" class="text-xs leading-5 text-slate-600">Gunakan alamat email yang valid dan belum dipakai akun lain.</p>
                </div>

                <div class="space-y-2">
                    <label for="profile-phone" class="block text-sm font-semibold text-slate-700">Nomor HP <span class="font-normal text-slate-600">(opsional)</span></label>
                    <input id="profile-phone" type="tel" wire:model.blur="phone" maxlength="20" inputmode="tel" autocomplete="tel" aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}" @error('phone') aria-describedby="profile-phone-error" @enderror class="min-h-12 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900">
                    @error('phone')<p id="profile-phone-error" class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs leading-5 text-slate-500">Perubahan email akan digunakan untuk masuk berikutnya.</p>
                    <x-button type="submit" class="w-full sm:w-auto" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.remove wire:target="save">Simpan Profil</span>
                        <span wire:loading wire:target="save">Menyimpan…</span>
                    </x-button>
                </div>
            </form>
        </x-card>

        <aside class="h-fit rounded-3xl border border-white/10 bg-wash-navy p-5 text-white shadow-sm shadow-slate-900/5 sm:p-6">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-wash-gold">Akun pelanggan</p>
            <p class="mt-3 break-words text-lg font-semibold">{{ $user->name }}</p>
            <p class="mt-1 break-all text-sm text-blue-100">{{ $user->email }}</p>
            <div class="mt-5 border-t border-white/15 pt-4">
                <p class="text-xs text-blue-100">Bergabung sejak</p>
                <p class="mt-1 text-sm font-semibold">{{ $user->created_at->locale('id')->translatedFormat('d F Y') }}</p>
            </div>
            <div class="mt-5 border-t border-white/15 pt-4">
                <x-button :href="route('account.password.edit')" variant="light" size="small" class="w-full">Ubah Password</x-button>
            </div>
        </aside>
    </div>
</div>
