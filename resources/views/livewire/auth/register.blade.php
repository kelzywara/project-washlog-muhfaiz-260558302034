<div class="mx-auto w-full max-w-lg rounded-[2rem] border border-slate-100 bg-white p-6 shadow-[0_24px_72px_rgba(16,28,46,0.18)] sm:p-9">
    <div class="mb-7">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-wash-ink">Mulai bersama Washlog</p>
        <h1 class="mt-3 text-4xl font-extrabold leading-[1.02] tracking-tight text-wash-navy sm:text-5xl">Buat akun pelanggan</h1>
        <p class="mt-3 text-sm leading-6 text-slate-600">Daftar untuk melihat perjalanan pesanan laundry-mu.</p>
    </div>

    <form wire:submit="register" class="space-y-4">
        <div class="space-y-2">
            <label for="register-name" class="block text-sm font-semibold text-slate-700">Nama lengkap</label>
            <input aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" @error('name') aria-describedby="register-name-error" @enderror id="register-name" type="text" wire:model="name" autocomplete="name" required maxlength="255" placeholder="Nama kamu" class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-wash-ink focus:ring-4 focus:ring-wash-blue/10">
            @error('name')<p id="register-name-error" class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
        </div>
        <div class="space-y-2">
            <label for="register-email" class="block text-sm font-semibold text-slate-700">Email</label>
            <input aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" @error('email') aria-describedby="register-email-error" @enderror id="register-email" type="email" wire:model="email" autocomplete="email" required maxlength="255" placeholder="nama@email.com" class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-wash-ink focus:ring-4 focus:ring-wash-blue/10">
            @error('email')<p id="register-email-error" class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
        </div>
        <div class="space-y-2">
            <label for="register-password" class="block text-sm font-semibold text-slate-700">Password</label>
            <input aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" @error('password') aria-describedby="register-password-error" @enderror id="register-password" type="password" wire:model="password" autocomplete="new-password" required minlength="8" class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-wash-ink focus:ring-4 focus:ring-wash-blue/10">
            @error('password')<p id="register-password-error" class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
        </div>
        <div class="space-y-2">
            <label for="register-password-confirmation" class="block text-sm font-semibold text-slate-700">Ulangi password</label>
            <input id="register-password-confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" required minlength="8" class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-wash-ink focus:ring-4 focus:ring-wash-blue/10">
        </div>
        <p class="text-xs leading-5 text-slate-500">Pendaftaran publik membuat akun pelanggan. Akun owner dan kasir dikelola oleh administrator.</p>
        <x-button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="register">
            <span wire:loading.remove wire:target="register">Buat akun</span>
            <span wire:loading wire:target="register">Membuat akun…</span>
            <svg class="size-4" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </x-button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-600">Sudah punya akun? <a href="{{ route('login') }}" class="font-bold text-wash-ink underline decoration-wash-gold decoration-2 underline-offset-4 hover:text-wash-deep">Masuk</a></p>
</div>
