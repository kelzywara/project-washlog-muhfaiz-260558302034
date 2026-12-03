<div class="mx-auto w-full max-w-lg rounded-[2rem] border border-slate-100 bg-white p-6 shadow-[0_24px_72px_rgba(16,28,46,0.18)] sm:p-9">
    <div class="mb-8">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-wash-ink">Selamat datang kembali</p>
        <h1 class="mt-3 text-4xl font-extrabold leading-[1.02] tracking-tight text-wash-navy sm:text-5xl">Masuk ke akunmu</h1>
        <p class="mt-3 text-sm leading-6 text-slate-600">Lanjutkan mengelola atau memantau pesanan laundry.</p>
    </div>

    <form wire:submit="authenticate" class="space-y-5">
        <div class="space-y-2">
            <label for="login-email" class="block text-sm font-semibold text-slate-700">Email</label>
            <input aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" @error('email') aria-describedby="login-email-error" @enderror id="login-email" type="email" wire:model="email" autocomplete="username" required autofocus maxlength="255" placeholder="nama@email.com" class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-wash-ink focus:ring-4 focus:ring-wash-blue/10">
            @error('email')<p id="login-email-error" class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
        </div>
        <div class="space-y-2">
            <label for="login-password" class="block text-sm font-semibold text-slate-700">Password</label>
            <input aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" @error('password') aria-describedby="login-password-error" @enderror id="login-password" type="password" wire:model="password" autocomplete="current-password" required class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-wash-ink focus:ring-4 focus:ring-wash-blue/10">
            @error('password')<p id="login-password-error" class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>@enderror
        </div>
        <x-button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="authenticate">
            <span wire:loading.remove wire:target="authenticate">Masuk</span>
            <span wire:loading wire:target="authenticate">Memeriksa akun…</span>
            <svg class="size-4" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </x-button>
    </form>

    <p class="mt-7 text-center text-sm text-slate-600">Belum punya akun? <a href="{{ route('register') }}" class="font-bold text-wash-ink underline decoration-wash-gold decoration-2 underline-offset-4 hover:text-wash-deep">Daftar sebagai pelanggan</a></p>
</div>
