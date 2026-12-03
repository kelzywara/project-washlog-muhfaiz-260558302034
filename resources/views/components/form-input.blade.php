@props(['name', 'label', 'type' => 'text', 'autocomplete' => null, 'value' => null, 'required' => false])

@php($fieldId = $attributes->get('id', $name))

<div {{ $attributes->only('class')->class(['space-y-2']) }}>
    <label for="{{ $fieldId }}" class="block text-sm font-semibold text-slate-700">{{ $label }}</label>
    <input
        id="{{ $fieldId }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ old($name, $value) }}"
        @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        @required($required)
        aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
        @if ($errors->has($name)) aria-describedby="{{ $fieldId }}-error" @endif
        {{ $attributes->except(['class', 'id'])->class(['min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition duration-150 placeholder:text-slate-500 hover:border-slate-300 focus:border-wash-blue focus:ring-2 focus:ring-wash-blue/20', 'border-rose-500 focus:border-rose-500 focus:ring-rose-500/10' => $errors->has($name)]) }}
    >
    @error($name)
        <p id="{{ $fieldId }}-error" class="text-sm font-medium text-rose-700" role="alert">{{ $message }}</p>
    @enderror
</div>
