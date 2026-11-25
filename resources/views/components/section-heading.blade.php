@props(['eyebrow' => null, 'title', 'description' => null, 'light' => false, 'id' => null])

<div {{ $attributes->class(['max-w-2xl', 'text-white' => $light, 'text-wash-navy' => ! $light]) }}>
    @if ($eyebrow)
        <p class="mb-3 text-xs font-bold uppercase tracking-[0.2em] {{ $light ? 'text-wash-gold' : 'text-wash-blue' }}">{{ $eyebrow }}</p>
    @endif
    <h2 @if ($id) id="{{ $id }}" @endif class="max-w-4xl text-4xl font-extrabold leading-[0.98] tracking-[-0.045em] sm:text-5xl lg:text-6xl">{{ $title }}</h2>
    @if ($description)
        <p class="mt-4 text-base leading-7 {{ $light ? 'text-wash-muted' : 'text-slate-600' }} sm:text-lg">{{ $description }}</p>
    @endif
</div>
