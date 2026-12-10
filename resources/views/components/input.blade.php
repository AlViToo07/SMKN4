@props([
    'name' => null,
    'id' => null,
    'type' => 'text',
    'invalid' => false,
])

@php
    $inputId = $id ?: $name;
    $hasError = $invalid || ($name && $errors->has($name));
    $borderClass = $hasError
        ? 'border-danger-600 focus:border-danger-600'
        : 'border-n-400 focus:border-brand-600 hover:border-n-600';
@endphp

<input
    @if($inputId) id="{{ $inputId }}" @endif
    @if($name) name="{{ $name }}" @endif
    type="{{ $type }}"
    @if($hasError) aria-invalid="true" @if($inputId) aria-describedby="{{ $inputId }}-error" @endif @endif
    {{ $attributes->merge([
        'class' => 'min-h-12 md:min-h-11 w-full rounded-[10px] border-[1.5px] bg-surface px-3.5 py-2.5 text-base text-n-900 placeholder:text-n-500 transition-colors duration-150 ease-out disabled:bg-n-50 disabled:text-n-600 disabled:cursor-not-allowed ' . $borderClass
    ]) }}
>
