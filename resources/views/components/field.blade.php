@props([
    'label' => null,
    'for' => null,
    'name' => null,
    'required' => false,
    'optional' => false,
    'hint' => null,
])

@php
    $fieldId = $for ?: $name;
    $hasError = $name && $errors->has($name);
@endphp

<div {{ $attributes->merge(['class' => 'space-y-2']) }}>
    @if ($label)
        <label @if($fieldId) for="{{ $fieldId }}" @endif class="flex flex-wrap items-center gap-1.5 text-[0.9375rem] font-semibold text-n-800 leading-snug">
            <span>{{ $label }}</span>
            @if ($required)
                <span class="text-danger-600 font-bold" aria-hidden="true">*</span>
                <span class="sr-only">(wajib diisi)</span>
            @elseif ($optional)
                <span class="text-sm font-normal text-n-600">(opsional)</span>
            @endif
        </label>
    @endif

    {{ $slot }}

    @if ($hint && ! $hasError)
        <p class="text-sm text-n-600 leading-relaxed">{{ $hint }}</p>
    @endif

    @if ($hasError)
        <p id="{{ $fieldId ? $fieldId . '-error' : '' }}" role="alert" class="flex items-start gap-1.5 text-sm font-semibold text-danger-700 leading-snug">
            <x-icon name="x-circle" class="size-4 mt-0.5 shrink-0" />
            <span>{{ $errors->first($name) }}</span>
        </p>
    @endif
</div>
