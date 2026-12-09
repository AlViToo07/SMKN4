@props([
    'name' => null,
    'id' => null,
    'invalid' => false,
])

@php
    $selectId = $id ?: $name;
    $hasError = $invalid || ($name && $errors->has($name));
    $borderClass = $hasError
        ? 'border-danger-600 focus:border-danger-600'
        : 'border-n-400 focus:border-brand-600';
@endphp

<select
    @if($selectId) id="{{ $selectId }}" @endif
    @if($name) name="{{ $name }}" @endif
    @if($hasError) aria-invalid="true" @if($selectId) aria-describedby="{{ $selectId }}-error" @endif @endif
    {{ $attributes->merge([
        'class' => 'min-h-11 w-full rounded-[10px] border bg-surface px-3.5 py-2 text-base md:text-sm text-n-900 transition-colors disabled:bg-n-50 disabled:text-n-600 disabled:cursor-not-allowed ' . $borderClass
    ]) }}
>
    {{ $slot }}
</select>
