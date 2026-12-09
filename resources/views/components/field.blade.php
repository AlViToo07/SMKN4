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

<div {{ $attributes->merge(['class' => 'space-y-1.5']) }}>
    @if ($label)
        <label @if($fieldId) for="{{ $fieldId }}" @endif class="flex items-center gap-1.5 text-xs font-semibold text-n-700">
            <span>{{ $label }}</span>
            @if ($required)
                <span class="text-danger-600" aria-hidden="true">*</span>
                <span class="sr-only">(wajib diisi)</span>
            @elseif ($optional)
                <span class="font-normal text-n-500">(opsional)</span>
            @endif
        </label>
    @endif

    {{ $slot }}

    @if ($hint && ! $hasError)
        <p class="text-xs text-n-500 leading-relaxed">{{ $hint }}</p>
    @endif

    @if ($hasError)
        <p id="{{ $fieldId ? $fieldId . '-error' : '' }}" role="alert" class="flex items-start gap-1.5 text-xs font-medium text-danger-700">
            <x-icon name="x-circle" class="size-3.5 mt-0.5 shrink-0" />
            <span>{{ $errors->first($name) }}</span>
        </p>
    @endif
</div>
