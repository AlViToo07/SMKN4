{{-- Modal Lightbox Pratinjau Gambar Lampiran Kokurikuler --}}
<div id="cocur-lightbox" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="cocur-lightbox-title">
    <div class="fixed inset-0 bg-n-900/75" data-lightbox-close></div>
    <div class="relative z-10 max-w-3xl w-full rounded-[var(--radius-card)] bg-surface border border-n-200 shadow-[var(--shadow-elevated)] overflow-hidden">
        <div class="px-4 py-3 border-b border-n-200 flex items-center justify-between gap-3 bg-n-50">
            <h3 id="cocur-lightbox-title" class="text-sm sm:text-base font-bold text-n-900 truncate">Pratinjau Gambar</h3>
            <button type="button" data-lightbox-close aria-label="Tutup pratinjau"
                class="min-h-10 min-w-10 inline-flex items-center justify-center rounded-lg text-n-700 hover:bg-n-200/70 cursor-pointer">
                <x-icon name="x" class="size-5" />
            </button>
        </div>
        <div class="p-4 bg-n-900/5 flex items-center justify-center max-h-[75vh] overflow-auto">
            <img id="cocur-lightbox-img" src="" alt="" class="max-h-[68vh] w-auto rounded-lg object-contain">
        </div>
    </div>
</div>

<script>
    (function () {
        if (window.__simpjCocurPreviewInitialized) return;
        window.__simpjCocurPreviewInitialized = true;

        const lightbox = document.getElementById('cocur-lightbox');
        const lbImg = document.getElementById('cocur-lightbox-img');
        const lbTitle = document.getElementById('cocur-lightbox-title');

        window.openCocurLightbox = function (src, title) {
            if (!lightbox || !lbImg) return;
            lbImg.src = src;
            lbImg.alt = title || 'Pratinjau lampiran';
            if (lbTitle) lbTitle.textContent = title || 'Pratinjau Gambar';
            lightbox.classList.remove('hidden');
        };

        lightbox?.querySelectorAll('[data-lightbox-close]').forEach((el) => {
            el.addEventListener('click', () => lightbox.classList.add('hidden'));
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && lightbox && !lightbox.classList.contains('hidden')) {
                lightbox.classList.add('hidden');
            }
        });

        document.addEventListener('click', (e) => {
            const trigger = e.target.closest('[data-preview-src]');
            if (!trigger) return;
            window.openCocurLightbox(trigger.dataset.previewSrc, trigger.dataset.previewTitle);
        });

        function formatBytes(bytes) {
            if (bytes >= 1048576) return (bytes / 1048576).toFixed(1) + ' MB';
            return Math.max(1, Math.round(bytes / 1024)) + ' KB';
        }

        window.bindCocurAttachmentPreview = function (inputId, gridId, wrapId, clearBtnId) {
            const input = document.getElementById(inputId);
            const grid = document.getElementById(gridId);
            const wrap = document.getElementById(wrapId);
            const clearBtn = clearBtnId ? document.getElementById(clearBtnId) : null;
            if (!input || !grid || !wrap) return;

            let objectUrls = [];

            function clearPreviews() {
                objectUrls.forEach((url) => URL.revokeObjectURL(url));
                objectUrls = [];
                grid.innerHTML = '';
                wrap.classList.add('hidden');
            }

            input.addEventListener('change', () => {
                clearPreviews();
                const files = Array.from(input.files || []);
                if (files.length === 0) return;

                wrap.classList.remove('hidden');

                files.forEach((file) => {
                    const card = document.createElement('div');
                    card.className = 'rounded-[10px] border border-n-200 bg-surface overflow-hidden flex flex-col shadow-xs';

                    if (file.type && file.type.startsWith('image/')) {
                        const url = URL.createObjectURL(file);
                        objectUrls.push(url);

                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.dataset.previewSrc = url;
                        btn.dataset.previewTitle = file.name;
                        btn.className = 'group relative block w-full h-32 bg-n-100 overflow-hidden cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-700';

                        const img = document.createElement('img');
                        img.src = url;
                        img.alt = 'Pratinjau ' + file.name;
                        img.className = 'w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-150';

                        const badge = document.createElement('span');
                        badge.className = 'absolute bottom-1.5 right-1.5 rounded bg-slate-900/85 px-2 py-0.5 text-[11px] font-semibold text-white shadow-sm';
                        badge.textContent = 'Perbesar';

                        btn.appendChild(img);
                        btn.appendChild(badge);
                        card.appendChild(btn);
                    } else {
                        const pdfBox = document.createElement('div');
                        pdfBox.className = 'h-32 bg-n-100 flex flex-col items-center justify-center gap-1.5 text-n-700 px-3 text-center';
                        pdfBox.innerHTML = '<span class="rounded-md bg-brand-50 border border-brand-200 px-2.5 py-1 text-xs font-bold text-brand-800">PDF</span><span class="text-xs text-n-600">Dokumen siap diunggah</span>';
                        card.appendChild(pdfBox);
                    }

                    const meta = document.createElement('div');
                    meta.className = 'p-2.5 space-y-0.5 border-t border-n-200';
                    const nameEl = document.createElement('div');
                    nameEl.className = 'text-xs font-semibold text-n-900 truncate';
                    nameEl.textContent = file.name;
                    const sizeEl = document.createElement('div');
                    sizeEl.className = 'text-xs text-n-600 num-tabular';
                    sizeEl.textContent = formatBytes(file.size);

                    meta.appendChild(nameEl);
                    meta.appendChild(sizeEl);
                    card.appendChild(meta);
                    grid.appendChild(card);
                });
            });

            clearBtn?.addEventListener('click', () => {
                input.value = '';
                clearPreviews();
            });
        };
    })();
</script>
