@php
    $selectedIds = array_values(array_unique(array_map('intval', $selectedIds ?? [])));
    $homeroomIds = array_values(array_unique(array_map('intval', $homeroomIds ?? [])));
    $fieldLabel = $label ?? 'Rombel Peserta yang Didampingi';
    $selectedMap = $classGroups->whereIn('id', $selectedIds)->keyBy('id');
@endphp

<div class="space-y-3" id="cocur-cg-picker-root">
    <x-field
        :label="$fieldLabel"
        for="cocur-cg-picker"
        name="class_group_ids"
        :required="true"
        hint="Pilih rombel dari seluruh data master rombel yang diinput Admin (fleksibel lintas kelas/jurusan). Anda dapat memilih lebih dari satu rombel.">
        @if ($classGroups->isEmpty())
            <x-alert variant="warn" icon="alert-triangle" title="Belum Ada Data Master Rombel Aktif">
                Hubungi Admin untuk menambahkan atau mengaktifkan data master rombel terlebih dahulu.
            </x-alert>
        @else
            <x-select id="cocur-cg-picker" name="fallback_class_group_id" aria-describedby="cocur-cg-summary">
                <option value="">-- Pilih Rombel dari Data Master --</option>
                @foreach ($classGroups as $cg)
                    @php
                        $isSelected = in_array((int) $cg->id, $selectedIds, true);
                        $isHomeroom = in_array((int) $cg->id, $homeroomIds, true);
                        $programCode = $cg->program?->code ?? '-';
                        $yearLabel = $cg->academicYear?->name;
                    @endphp
                    <option
                        value="{{ $cg->id }}"
                        data-name="{{ $cg->name }}"
                        data-program="{{ $programCode }}"
                        data-year="{{ $yearLabel ?? '' }}"
                        data-homeroom="{{ $isHomeroom ? '1' : '0' }}"
                        @disabled($isSelected)>
                        {{ $cg->name }} — {{ $programCode }}@if ($yearLabel) ({{ $yearLabel }})@endif{{ $isHomeroom ? ' ★ Kelas Perwalian Anda' : '' }}{{ $isSelected ? ' [Sudah dipilih]' : '' }}
                    </option>
                @endforeach
            </x-select>
        @endif
    </x-field>

    @error('class_group_ids.*')
        <p class="text-sm font-semibold text-danger-700" role="alert">{{ $message }}</p>
    @enderror

    <div class="rounded-[12px] border border-n-200 bg-n-50 p-3.5 space-y-2.5">
        <div class="flex items-center justify-between gap-2">
            <span id="cocur-cg-summary" class="text-sm font-semibold text-n-700">
                Rombel Terpilih (<span id="cocur-cg-count">{{ $selectedMap->count() }}</span>)
            </span>
            <span class="text-xs text-n-500">Klik × Hapus untuk membatalkan pilihan</span>
        </div>

        <p id="cocur-cg-empty" class="{{ $selectedMap->isNotEmpty() ? 'hidden' : '' }} rounded-lg border border-dashed border-n-300 bg-surface px-3.5 py-3 text-sm text-n-600">
            Belum ada rombel dipilih. Silakan pilih satu atau lebih rombel melalui dropdown di atas.
        </p>

        <div id="cocur-cg-chips" class="flex flex-wrap gap-2">
            @foreach ($selectedIds as $cgId)
                @php($cg = $selectedMap->get($cgId))
                @if ($cg)
                    @php($isHomeroom = in_array((int) $cg->id, $homeroomIds, true))
                    <div class="cocur-cg-chip inline-flex items-center gap-2 rounded-lg border border-brand-700/25 bg-surface pl-3 pr-1.5 py-1.5 shadow-2xs"
                        data-cg-id="{{ $cg->id }}"
                        data-homeroom="{{ $isHomeroom ? '1' : '0' }}">
                        <input type="hidden" name="class_group_ids[]" value="{{ $cg->id }}">
                        <div class="min-w-0">
                            <div class="text-sm font-semibold text-n-900 leading-tight">
                                {{ $cg->name }} <span class="font-normal text-n-600">({{ $cg->program?->code ?? '-' }})</span>
                            </div>
                            @if ($cg->academicYear || $isHomeroom)
                                <div class="text-xs text-n-500">
                                    {{ $cg->academicYear?->name ?? '' }}{{ $cg->academicYear && $isHomeroom ? ' · ' : '' }}{{ $isHomeroom ? 'Kelas Perwalian' : '' }}
                                </div>
                            @endif
                        </div>
                        <button
                            type="button"
                            class="cocur-cg-remove inline-flex min-h-11 min-w-11 items-center justify-center rounded-md text-n-600 hover:bg-danger-50 hover:text-danger-700 focus-visible:outline-2 focus-visible:outline-brand-700 transition"
                            aria-label="Hapus rombel {{ $cg->name }}">
                            <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                            </svg>
                        </button>
                    </div>
                @endif
            @endforeach
        </div>

        <p id="cocur-role-auto-hint" class="hidden rounded-lg border border-info-600/30 bg-info-50 px-3 py-2 text-xs font-medium text-info-800">
            Peran disesuaikan otomatis ke <strong>Pendamping / Fasilitator</strong> karena rombel yang dipilih bukan kelas perwalian Anda. Anda tetap dapat menyesuaikannya pada kolom Peran di atas.
        </p>
    </div>
</div>

<script>
    (function () {
        const picker = document.getElementById('cocur-cg-picker');
        const chipsBox = document.getElementById('cocur-cg-chips');
        const emptyBox = document.getElementById('cocur-cg-empty');
        const countEl = document.getElementById('cocur-cg-count');
        const roleSelect = document.getElementById('facilitator_role');
        const roleHint = document.getElementById('cocur-role-auto-hint');
        if (!picker || !chipsBox) return;

        let roleManuallyChanged = false;
        roleSelect?.addEventListener('change', () => {
            roleManuallyChanged = true;
            roleHint?.classList.add('hidden');
        });

        function syncState(allowAutoRole = false) {
            const chips = Array.from(chipsBox.querySelectorAll('.cocur-cg-chip'));
            if (countEl) countEl.textContent = String(chips.length);
            if (emptyBox) emptyBox.classList.toggle('hidden', chips.length > 0);

            if (allowAutoRole && roleSelect && !roleManuallyChanged && chips.length > 0) {
                const hasHomeroom = chips.some((c) => c.dataset.homeroom === '1');
                if (!hasHomeroom && roleSelect.value === 'wali_kelas') {
                    roleSelect.value = 'pendamping';
                    roleHint?.classList.remove('hidden');
                } else if (hasHomeroom) {
                    roleHint?.classList.add('hidden');
                }
            }
        }

        function setOptionDisabled(cgId, disabled) {
            const opt = Array.from(picker.options).find((o) => o.value === String(cgId));
            if (!opt) return;
            opt.disabled = disabled;
            const baseText = opt.textContent.replace(/\s*\[Sudah dipilih\]$/, '');
            opt.textContent = disabled ? `${baseText} [Sudah dipilih]` : baseText;
        }

        function createChipElement(opt) {
            const id = opt.value;
            const name = opt.dataset.name || opt.textContent;
            const program = opt.dataset.program || '-';
            const year = opt.dataset.year || '';
            const homeroom = opt.dataset.homeroom || '0';

            const chip = document.createElement('div');
            chip.className = 'ui-fade-in cocur-cg-chip inline-flex items-center gap-2 rounded-lg border border-brand-700/25 bg-surface pl-3 pr-1.5 py-1.5 shadow-2xs';
            chip.dataset.cgId = id;
            chip.dataset.homeroom = homeroom;

            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'class_group_ids[]';
            hidden.value = id;

            const textWrap = document.createElement('div');
            textWrap.className = 'min-w-0';

            const titleLine = document.createElement('div');
            titleLine.className = 'text-sm font-semibold text-n-900 leading-tight';
            titleLine.textContent = `${name} `;
            const progSpan = document.createElement('span');
            progSpan.className = 'font-normal text-n-600';
            progSpan.textContent = `(${program})`;
            titleLine.appendChild(progSpan);
            textWrap.appendChild(titleLine);

            if (year || homeroom === '1') {
                const metaLine = document.createElement('div');
                metaLine.className = 'text-xs text-n-500';
                metaLine.textContent = [year, homeroom === '1' ? 'Kelas Perwalian' : ''].filter(Boolean).join(' · ');
                textWrap.appendChild(metaLine);
            }

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'cocur-cg-remove inline-flex min-h-11 min-w-11 items-center justify-center rounded-md text-n-600 hover:bg-danger-50 hover:text-danger-700 focus-visible:outline-2 focus-visible:outline-brand-700 transition';
            btn.setAttribute('aria-label', `Hapus rombel ${name}`);
            btn.innerHTML = '<svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" /></svg>';

            chip.appendChild(hidden);
            chip.appendChild(textWrap);
            chip.appendChild(btn);
            return chip;
        }

        picker.addEventListener('change', () => {
            const val = picker.value;
            if (!val) return;
            const opt = picker.options[picker.selectedIndex];
            if (!opt) return;

            const exists = chipsBox.querySelector(`.cocur-cg-chip[data-cg-id="${CSS.escape(val)}"]`);
            if (!exists) {
                chipsBox.appendChild(createChipElement(opt));
                setOptionDisabled(val, true);
            }
            picker.value = '';
            syncState(true);
        });

        chipsBox.addEventListener('click', (e) => {
            const btn = e.target.closest('.cocur-cg-remove');
            if (!btn) return;
            const chip = btn.closest('.cocur-cg-chip');
            if (!chip) return;
            const id = chip.dataset.cgId;
            chip.remove();
            if (id) setOptionDisabled(id, false);
            syncState(true);
        });

        syncState(false);
    })();
</script>
