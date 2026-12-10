@props([
    'name' => null,
    'id' => null,
    'rows' => 4,
    'invalid' => false,
])

@php
    $textareaId = $id ?: $name;
    $hasError = $invalid || ($name && $errors->has($name));
    $borderClass = $hasError
        ? 'border-danger-600 focus:border-danger-600'
        : 'border-n-400 focus:border-brand-600 hover:border-n-600';
@endphp

<textarea
    @if($textareaId) id="{{ $textareaId }}" @endif
    @if($name) name="{{ $name }}" @endif
    rows="{{ $rows }}"
    @if($hasError) aria-invalid="true" @if($textareaId) aria-describedby="{{ $textareaId }}-error" @endif @endif
    {{ $attributes->merge([
        'class' => 'w-full rounded-[10px] border-[1.5px] bg-surface px-3.5 py-3 text-base text-n-900 leading-relaxed placeholder:text-n-500 transition-colors duration-150 ease-out disabled:bg-n-50 disabled:text-n-600 disabled:cursor-not-allowed ' . $borderClass
    ]) }}
>{{ $slot }}</textarea>
