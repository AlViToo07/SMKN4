@props([
    'id' => 'confirm-modal',
    'title' => 'Konfirmasi Tindakan',
])

<div id="{{ $id }}" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-title"
    class="hidden fixed inset-0 z-50 bg-n-900/60 backdrop-blur-[1px] items-end md:items-center justify-center p-0 md:p-4">
    <div data-modal-panel class="ui-fade-in bg-surface w-full md:max-w-lg rounded-t-[22px] md:rounded-[20px] shadow-[var(--shadow-elevated)] border border-n-200 p-5 sm:p-6 max-h-[90vh] overflow-y-auto">
        {{ $slot }}
    </div>
</div>
