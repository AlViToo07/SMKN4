@props([
    'name' => null,
    'id' => null,
    'rows' => 3,
    'invalid' => false,
])

@php
    $textareaId = $id ?: $name;
    $hasError = $invalid || ($name && $errors->has($name));
    $borderClass = $hasError
        ? 'border-danger-600 focus:border-danger-600'
        : 'border-n-400 focus:border-brand-600';
@endphp

<textarea
    @if($textareaId) id="{{ $textareaId }}" @endif
    @if($name) name="{{ $name }}" @endif
    rows="{{ $rows }}"
    @if($hasError) aria-invalid="true" @if($textareaId) aria-describedby="{{ $textareaId }}-error" @endif @endif
    {{ $attributes->merge([
        'class' => 'w-full rounded-[10px] border bg-surface px-3.5 py-2.5 text-base md:text-sm text-n-900 placeholder:text-n-500 transition-colors disabled:bg-n-50 disabled:text-n-600 disabled:cursor-not-allowed ' . $borderClass
    ]) }}
>{{ $slot }}</textarea>
