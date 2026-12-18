@if (session('success') || session('warning') || $errors->any())
    <div class="space-y-3 mb-5" data-toast-stack>
        @if (session('success'))
            <div role="status" data-toast data-toast-autohide data-clear-autosave class="ui-fade-in rounded-[var(--radius-card)] border border-ok-700/25 bg-ok-50 px-4 py-3.5 text-[0.9375rem] text-ok-800 flex items-start justify-between gap-3 shadow-[var(--shadow-card)]">
                <div class="flex items-start gap-2.5">
                    <x-icon name="check-circle" class="size-5 shrink-0 mt-0.5 text-ok-700" />
                    <span class="font-semibold leading-relaxed">{{ session('success') }}</span>
                </div>
                <button type="button" data-toast-close aria-label="Tutup pemberitahuan" class="min-h-11 min-w-11 inline-flex items-center justify-center rounded-lg text-ok-800 hover:bg-ok-100 cursor-pointer shrink-0">
                    <x-icon name="x" class="size-4.5" />
                </button>
            </div>
        @endif

        @if (session('warning'))
            <div role="alert" data-toast class="ui-fade-in rounded-[var(--radius-card)] border border-warn-600/35 bg-warn-50 px-4 py-3.5 text-[0.9375rem] text-warn-800 flex items-start justify-between gap-3 shadow-[var(--shadow-card)]">
                <div class="flex items-start gap-2.5">
                    <x-icon name="warn" class="size-5 shrink-0 mt-0.5 text-warn-700" />
                    <span class="font-semibold leading-relaxed">{{ session('warning') }}</span>
                </div>
                <button type="button" data-toast-close aria-label="Tutup peringatan" class="min-h-11 min-w-11 inline-flex items-center justify-center rounded-lg text-warn-800 hover:bg-warn-100 cursor-pointer shrink-0">
                    <x-icon name="x" class="size-4.5" />
                </button>
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" data-toast class="ui-fade-in rounded-[var(--radius-card)] border border-danger-600/30 bg-danger-50 px-4 py-3.5 text-[0.9375rem] text-danger-800 flex items-start justify-between gap-3 shadow-[var(--shadow-card)]">
                <div class="flex items-start gap-2.5">
                    <x-icon name="x-circle" class="size-5 shrink-0 mt-0.5 text-danger-700" />
                    <div>
                        <div class="font-semibold">Mohon periksa isian berikut:</div>
                        <ul class="mt-1 list-disc pl-5 space-y-1 text-sm leading-relaxed">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                <button type="button" data-toast-close aria-label="Tutup daftar galat" class="min-h-11 min-w-11 inline-flex items-center justify-center rounded-lg text-danger-800 hover:bg-danger-100 cursor-pointer shrink-0">
                    <x-icon name="x" class="size-4.5" />
                </button>
            </div>
        @endif
    </div>
@endif
