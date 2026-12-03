<div class="grid items-start gap-4 sm:gap-5 lg:grid-cols-[minmax(0,1fr)_19rem] xl:grid-cols-[minmax(0,1fr)_20rem]">
    <section class="flex min-h-[30rem] flex-col overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm shadow-slate-900/5 lg:sticky lg:top-24 lg:h-[min(70dvh,46rem)] lg:min-h-[34rem]" aria-label="Chat dengan Asisten Washlog">
        <header class="flex shrink-0 items-center gap-3 border-b border-slate-100 px-4 py-4 sm:px-6">
            <span class="grid size-10 shrink-0 place-items-center rounded-2xl bg-blue-50 text-wash-ink" aria-hidden="true">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5m-1 7-4-3H6a3 3 0 0 1-3-3V6a3 3 0 0 1 3-3h12a3 3 0 0 1 3 3v9a3 3 0 0 1-3 3h-4l-3 3Z"/></svg>
            </span>
            <div class="min-w-0">
                <h2 class="truncate text-sm font-semibold text-wash-navy sm:text-base">Asisten Washlog</h2>
                <p class="mt-0.5 truncate text-xs text-slate-500">Info layanan laundry, harga, dan estimasi</p>
            </div>
            <span class="ml-auto inline-flex shrink-0 items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1.5 text-[11px] font-semibold text-wash-navy sm:px-3 sm:text-xs">
                <span class="size-1.5 rounded-full bg-wash-gold" aria-hidden="true"></span> Siap membantu
            </span>
        </header>

        <div x-data x-ref="chat" x-init="$nextTick(() => $refs.chat.scrollTop = $refs.chat.scrollHeight)" x-on:chat-updated.window="$nextTick(() => $refs.chat.scrollTop = $refs.chat.scrollHeight)" class="flex min-h-72 max-h-[55dvh] flex-1 flex-col gap-4 overflow-y-auto bg-slate-50/70 px-4 py-5 sm:px-6 sm:py-6 lg:max-h-none" aria-live="polite" aria-label="Percakapan chatbot">
            <div class="flex max-w-[92%] items-start gap-2.5 self-start sm:max-w-[82%]">
                <span class="mt-0.5 grid size-8 shrink-0 place-items-center rounded-full bg-wash-ink text-[10px] font-bold text-white" aria-hidden="true">W</span>
                <div class="rounded-2xl rounded-tl-md border border-slate-200 bg-white px-4 py-3 text-sm leading-6 text-slate-700 shadow-sm">
                    Halo! Saya bisa membantu mencari info layanan, harga, satuan, dan estimasi pengerjaan laundry.
                </div>
            </div>

            @foreach ($messages as $index => $entry)
                <div wire:key="chat-message-{{ $index }}" class="flex max-w-[92%] items-start gap-2.5 sm:max-w-[82%] {{ $entry['role'] === 'user' ? 'self-end flex-row-reverse' : 'self-start' }}">
                    <span class="mt-0.5 grid size-8 shrink-0 place-items-center rounded-full {{ $entry['role'] === 'user' ? 'bg-amber-100 text-amber-900' : 'bg-wash-ink text-white' }} text-[10px] font-bold" aria-hidden="true">{{ $entry['role'] === 'user' ? 'S' : 'W' }}</span>
                    <div class="whitespace-pre-line break-words rounded-2xl px-4 py-3 text-sm leading-6 {{ $entry['role'] === 'user' ? 'rounded-tr-md bg-wash-ink text-white' : 'rounded-tl-md border border-slate-200 bg-white text-slate-700 shadow-sm' }}">{{ $entry['content'] }}</div>
                </div>
            @endforeach

            <div wire:loading.flex wire:target="sendMessage,askQuickQuestion" class="items-center gap-2 self-start rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-500 shadow-sm" role="status">
                <span class="flex gap-1" aria-hidden="true"><span class="size-1.5 animate-bounce rounded-full bg-wash-blue [animation-delay:-0.2s]"></span><span class="size-1.5 animate-bounce rounded-full bg-wash-blue [animation-delay:-0.1s]"></span><span class="size-1.5 animate-bounce rounded-full bg-wash-blue"></span></span>
                Mencari informasi…
            </div>
        </div>

        <div class="sticky bottom-0 shrink-0 border-t border-slate-100 bg-white/95 px-4 py-3 backdrop-blur sm:px-6 sm:py-4">
            <form wire:submit="sendMessage" class="flex items-end gap-2">
                <div class="min-w-0 flex-1">
                    <label for="chatbot-message" class="sr-only">Tulis pertanyaan</label>
                    <textarea id="chatbot-message" wire:model="message" rows="1" maxlength="300" placeholder="Tulis pertanyaan…" aria-invalid="{{ $errors->has('message') ? 'true' : 'false' }}" aria-describedby="chatbot-privacy @error('message') chatbot-message-error @enderror" class="max-h-28 min-h-12 w-full resize-y rounded-2xl border border-slate-300 bg-white px-4 py-3 text-sm leading-5 text-slate-800 placeholder:text-slate-500 focus:border-wash-blue focus:ring-2 focus:ring-wash-blue/15"></textarea>
                    @error('message') <p id="chatbot-message-error" role="alert" class="mt-1 px-1 text-xs font-medium text-rose-700">{{ $message }}</p> @enderror
                </div>
                <button type="submit" aria-label="Kirim pesan" wire:loading.attr="disabled" wire:target="sendMessage,askQuickQuestion" class="inline-flex size-12 shrink-0 items-center justify-center rounded-2xl bg-wash-ink text-white shadow-sm transition hover:bg-wash-deep focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-wash-gold disabled:cursor-wait disabled:opacity-60">
                    <svg wire:loading.remove wire:target="sendMessage,askQuickQuestion" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m21 3-7.5 18-3.75-7.5L2.25 9.75 21 3Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 3 9.75 13.5"/></svg>
                    <svg wire:loading wire:target="sendMessage,askQuickQuestion" class="size-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V1C5.9 1 1 5.9 1 12h3Z"/></svg>
                </button>
            </form>
            <p id="chatbot-privacy" class="mt-2 text-xs leading-5 text-slate-600">Washlog menjawab dari katalog. Jika perlu, kata kunci laundry dapat dikirim ke Groq. Jangan masukkan data pribadi atau nomor pesanan.</p>
        </div>
    </section>

    <aside class="grid gap-3 sm:gap-4">
        <section class="rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-900/5 sm:p-5" aria-labelledby="quick-questions-title">
            <div class="flex items-baseline justify-between gap-3">
                <h2 id="quick-questions-title" class="text-sm font-semibold text-wash-navy">Pertanyaan cepat</h2>
            </div>
            <div class="mt-3 flex flex-wrap gap-2 lg:grid">
                @foreach ($quickQuestions as $question)
                    <button type="button" wire:click="askQuickQuestion(@js($question))" wire:loading.attr="disabled" wire:target="sendMessage,askQuickQuestion" class="max-w-full rounded-full border border-slate-200 bg-slate-50 px-3 py-2 text-left text-xs font-medium leading-5 text-slate-600 transition hover:border-blue-200 hover:bg-blue-50 hover:text-wash-ink disabled:opacity-50 lg:w-full lg:rounded-xl">{{ $question }}</button>
                @endforeach
            </div>
        </section>

        <section class="rounded-3xl border border-amber-200/80 bg-amber-50/70 px-4 py-3.5 sm:px-5" aria-labelledby="official-info-title">
            <div class="flex items-start gap-2.5">
                <span class="mt-0.5 grid size-7 shrink-0 place-items-center rounded-full bg-white text-amber-700" aria-hidden="true">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 11v5m0-8h.01"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 id="official-info-title" class="text-xs font-semibold text-wash-navy">Informasi resmi</h2>
                    <p class="mt-0.5 text-xs leading-5 text-slate-600">Harga dan ketersediaan mengikuti data Washlog. Perlu bantuan? Hubungi kasir.</p>
                </div>
            </div>
        </section>
    </aside>
</div>
