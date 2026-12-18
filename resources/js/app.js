(() => {
    // ---------------------------------------------------------
    // 1. Global Confirmation Modal (Focus Trap, ESC, Legal Mode)
    // ---------------------------------------------------------
    let pendingConfirmForm = null;
    let pendingNoteInput = null;
    let pendingRequireNote = false;
    let lastFocusedElement = null;

    const getModal = () => document.getElementById('confirm-modal');

    const getFocusable = (container) => {
        if (!container) return [];
        return Array.from(
            container.querySelectorAll(
                'a[href], button:not([disabled]), textarea:not([disabled]), input:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])'
            )
        ).filter((el) => el.offsetParent !== null);
    };

    const submitVariantClasses = {
        brand: 'bg-brand-700 hover:bg-brand-800 border-brand-700 text-white',
        ok: 'bg-ok-700 hover:bg-ok-800 border-ok-700 text-white',
        warn: 'bg-warn-700 hover:bg-warn-800 border-warn-700 text-white',
        danger: 'bg-danger-600 hover:bg-danger-700 border-danger-600 text-white',
    };

    window.openConfirmModal = function openConfirmModal({
        formId,
        title = 'Konfirmasi Tindakan',
        message = '',
        summary = '',
        submitLabel = 'Ya, Sahkan',
        showNote = false,
        requireNote = false,
        noteFieldName = 'note',
        noteLabel = 'Catatan',
        notePlaceholder = 'Masukkan catatan bila diperlukan...',
        variant = 'brand',
        legalMode = false,
    }) {
        const modal = getModal();
        const form = document.getElementById(formId);
        if (!modal || !form) return;

        lastFocusedElement = document.activeElement;
        pendingConfirmForm = form;
        pendingRequireNote = Boolean(requireNote);

        const titleEl = document.getElementById('confirm-modal-title');
        const msgEl = document.getElementById('confirm-modal-message');
        const summaryEl = document.getElementById('confirm-modal-summary');
        const legalEl = document.getElementById('confirm-modal-legal');
        const noteWrap = document.getElementById('confirm-modal-note-wrap');
        const noteLabelEl = document.getElementById('confirm-modal-note-label');
        const noteInput = document.getElementById('confirm-modal-note');
        const noteErrEl = document.getElementById('confirm-modal-note-error');
        const submitBtn = document.getElementById('confirm-modal-submit');

        if (titleEl) titleEl.textContent = title;
        if (msgEl) msgEl.textContent = message;

        if (summaryEl) {
            if (summary) {
                summaryEl.textContent = summary;
                summaryEl.classList.remove('hidden');
            } else {
                summaryEl.textContent = '';
                summaryEl.classList.add('hidden');
            }
        }

        if (legalEl) {
            legalEl.classList.toggle('hidden', !legalMode);
        }

        if (noteInput) {
            noteInput.value = '';
            noteInput.placeholder = notePlaceholder;
            noteInput.setAttribute('aria-invalid', 'false');
        }
        if (noteLabelEl) {
            noteLabelEl.textContent = requireNote ? `${noteLabel} (Wajib)` : noteLabel;
        }
        if (noteErrEl) {
            noteErrEl.classList.add('hidden');
            noteErrEl.textContent = '';
        }

        pendingNoteInput = pendingConfirmForm.querySelector(`[name="${noteFieldName}"]`);

        if (noteWrap) {
            noteWrap.classList.toggle('hidden', !showNote);
        }

        if (submitBtn) {
            submitBtn.textContent = submitLabel;
            submitBtn.disabled = false;
            submitBtn.removeAttribute('aria-busy');
            Object.values(submitVariantClasses).forEach((cls) => {
                cls.split(' ').forEach((c) => submitBtn.classList.remove(c));
            });
            const targetCls = submitVariantClasses[variant] || submitVariantClasses.brand;
            targetCls.split(' ').forEach((c) => submitBtn.classList.add(c));
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';

        setTimeout(() => {
            if (showNote && noteInput) {
                noteInput.focus();
            } else if (submitBtn) {
                submitBtn.focus();
            }
        }, 20);
    };

    window.closeConfirmModal = function closeConfirmModal() {
        const modal = getModal();
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = '';
        pendingConfirmForm = null;
        pendingNoteInput = null;
        pendingRequireNote = false;
        if (lastFocusedElement && typeof lastFocusedElement.focus === 'function') {
            lastFocusedElement.focus();
        }
    };

    document.getElementById('confirm-modal-submit')?.addEventListener('click', function () {
        if (!pendingConfirmForm) return;
        const noteInput = document.getElementById('confirm-modal-note');
        const noteErrEl = document.getElementById('confirm-modal-note-error');
        const noteVal = noteInput ? noteInput.value.trim() : '';

        if (pendingRequireNote && noteVal === '') {
            if (noteErrEl) {
                noteErrEl.textContent = 'Catatan wajib diisi sebelum melanjutkan.';
                noteErrEl.classList.remove('hidden');
            }
            if (noteInput) {
                noteInput.setAttribute('aria-invalid', 'true');
                noteInput.focus();
            }
            return;
        }

        if (pendingNoteInput) {
            pendingNoteInput.value = noteVal;
        }

        this.disabled = true;
        this.setAttribute('aria-busy', 'true');
        this.textContent = 'Memproses...';
        pendingConfirmForm.submit();
    });

    getModal()?.addEventListener('click', (e) => {
        if (e.target === getModal()) {
            window.closeConfirmModal();
        }
    });

    document.addEventListener('keydown', (e) => {
        const modal = getModal();
        if (!modal || modal.classList.contains('hidden')) return;

        if (e.key === 'Escape') {
            e.preventDefault();
            window.closeConfirmModal();
            return;
        }

        if (e.key === 'Tab') {
            const focusables = getFocusable(modal);
            if (focusables.length === 0) return;
            const first = focusables[0];
            const last = focusables[focusables.length - 1];
            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        }
    });

    // ---------------------------------------------------------
    // 2A. Collapsible Desktop Sidebar (Persisted in localStorage)
    // ---------------------------------------------------------
    const sidebarToggleBtn = document.getElementById('sidebar-collapse-btn');
    const sidebarToggleLabel = document.getElementById('sidebar-collapse-label');

    const syncSidebarToggleState = () => {
        const collapsed = document.documentElement.classList.contains('sidebar-collapsed');
        if (sidebarToggleBtn) {
            sidebarToggleBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            sidebarToggleBtn.setAttribute('aria-label', collapsed ? 'Buka menu samping' : 'Ciutkan menu samping');
        }
        if (sidebarToggleLabel) {
            sidebarToggleLabel.textContent = collapsed ? 'Buka menu' : 'Ciutkan menu';
        }
        document.querySelectorAll('#desktop-sidebar .sidebar-nav-item').forEach((item) => {
            const tip = item.querySelector('.sidebar-tooltip');
            const labelText = tip ? tip.textContent.trim() : '';
            if (collapsed && labelText) {
                item.setAttribute('title', labelText);
            } else {
                item.removeAttribute('title');
            }
        });
    };

    const toggleSidebarCollapse = () => {
        const nextCollapsed = !document.documentElement.classList.contains('sidebar-collapsed');
        document.documentElement.classList.toggle('sidebar-collapsed', nextCollapsed);
        try {
            localStorage.setItem('simpj_sidebar_collapsed', nextCollapsed ? '1' : '0');
        } catch {}
        syncSidebarToggleState();
    };

    sidebarToggleBtn?.addEventListener('click', toggleSidebarCollapse);
    syncSidebarToggleState();

    document.addEventListener('keydown', (e) => {
        if (!sidebarToggleBtn) return;
        const tag = document.activeElement?.tagName;
        if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || e.ctrlKey || e.metaKey || e.altKey) return;
        if (e.key === '[' && window.innerWidth >= 1024) {
            e.preventDefault();
            toggleSidebarCollapse();
        }
    });

    // ---------------------------------------------------------
    // 2B. Mobile Navigation Drawer (Smooth Slide + Focus Trap + ESC)
    // ---------------------------------------------------------
    const drawer = document.getElementById('mobile-nav-drawer');
    const drawerBackdrop = drawer?.querySelector('.drawer-backdrop');
    const drawerPanel = drawer?.querySelector('.drawer-panel');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let lastDrawerTrigger = null;
    let drawerCloseTimer = null;

    const toggleDrawer = (open) => {
        if (!drawer) return;
        clearTimeout(drawerCloseTimer);
        if (open) {
            lastDrawerTrigger = document.activeElement;
            drawer.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            const reveal = () => {
                drawerBackdrop?.classList.remove('opacity-0');
                drawerPanel?.classList.remove('-translate-x-full');
            };
            if (reducedMotion) {
                reveal();
            } else {
                requestAnimationFrame(() => requestAnimationFrame(reveal));
            }
            const closeBtn = drawer.querySelector('[data-drawer-close]');
            closeBtn?.focus();
        } else {
            drawerBackdrop?.classList.add('opacity-0');
            drawerPanel?.classList.add('-translate-x-full');
            document.body.style.overflow = '';
            const finishClose = () => {
                drawer.classList.add('hidden');
                if (lastDrawerTrigger && typeof lastDrawerTrigger.focus === 'function') {
                    lastDrawerTrigger.focus();
                    lastDrawerTrigger = null;
                }
            };
            if (reducedMotion || !drawerPanel) {
                finishClose();
            } else {
                drawerCloseTimer = setTimeout(finishClose, 200);
            }
        }
        document.querySelectorAll('[data-drawer-open]').forEach((btn) => {
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    };

    document.querySelectorAll('[data-drawer-open]').forEach((btn) => {
        btn.addEventListener('click', () => toggleDrawer(true));
    });
    document.querySelectorAll('[data-drawer-close]').forEach((btn) => {
        btn.addEventListener('click', () => toggleDrawer(false));
    });
    document.addEventListener('keydown', (e) => {
        if (!drawer || drawer.classList.contains('hidden')) return;
        if (e.key === 'Escape') {
            e.preventDefault();
            toggleDrawer(false);
            return;
        }
        if (e.key === 'Tab') {
            const focusables = getFocusable(drawer);
            if (!focusables.length) return;
            const first = focusables[0];
            const last = focusables[focusables.length - 1];
            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        }
    });

    // ---------------------------------------------------------
    // 2C. User Menu Dropdown & Text Scale Option (Normal / Besar)
    // ---------------------------------------------------------
    const userMenuBtn = document.querySelector('[data-user-menu-btn]');
    const userMenuPanel = document.getElementById('user-menu-panel');

    const closeUserMenu = () => {
        if (!userMenuPanel || userMenuPanel.classList.contains('hidden')) return;
        userMenuPanel.classList.add('hidden');
        userMenuBtn?.setAttribute('aria-expanded', 'false');
    };

    userMenuBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        if (!userMenuPanel) return;
        const willOpen = userMenuPanel.classList.contains('hidden');
        userMenuPanel.classList.toggle('hidden', !willOpen);
        userMenuBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    });

    document.addEventListener('click', (e) => {
        if (userMenuPanel && !userMenuPanel.classList.contains('hidden')) {
            if (!userMenuPanel.contains(e.target) && !userMenuBtn?.contains(e.target)) {
                closeUserMenu();
            }
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeUserMenu();
        }
    });

    const syncTextScaleButtons = () => {
        const isLarge = document.documentElement.classList.contains('text-scale-large');
        document.querySelectorAll('[data-text-scale]').forEach((btn) => {
            const target = btn.getAttribute('data-text-scale');
            const active = (target === 'large' && isLarge) || (target === 'normal' && !isLarge);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            btn.classList.toggle('bg-brand-700', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('border-brand-700', active);
            btn.classList.toggle('bg-surface', !active);
            btn.classList.toggle('text-n-800', !active);
            btn.classList.toggle('border-n-300', !active);
        });
    };

    document.querySelectorAll('[data-text-scale]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const scale = btn.getAttribute('data-text-scale');
            const isLarge = scale === 'large';
            document.documentElement.classList.toggle('text-scale-large', isLarge);
            try {
                localStorage.setItem('simpj_text_scale', isLarge ? 'large' : 'normal');
            } catch {}
            syncTextScaleButtons();
        });
    });
    syncTextScaleButtons();

    // ---------------------------------------------------------
    // 2D. Light / Dark Mode Toggle (Navbar Atas, Seluruh Role)
    // ---------------------------------------------------------
    const syncThemeButtons = () => {
        const isDark = document.documentElement.classList.contains('dark');
        document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
            btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
            btn.setAttribute('aria-label', isDark ? 'Beralih ke mode terang' : 'Beralih ke mode gelap');
            const lightIcon = btn.querySelector('[data-theme-icon-light]');
            const darkIcon = btn.querySelector('[data-theme-icon-dark]');
            const label = btn.querySelector('[data-theme-label]');
            if (lightIcon) lightIcon.classList.toggle('hidden', !isDark);
            if (darkIcon) darkIcon.classList.toggle('hidden', isDark);
            if (label) label.textContent = isDark ? 'Terang' : 'Gelap';
        });
    };

    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const nextDark = !document.documentElement.classList.contains('dark');
            document.documentElement.classList.toggle('dark', nextDark);
            try {
                localStorage.setItem('simpj_theme', nextDark ? 'dark' : 'light');
            } catch {}
            syncThemeButtons();
        });
    });
    syncThemeButtons();

    // ---------------------------------------------------------
    // 2E. Login Background Carousel (Otomatis Berganti Tiap 3 Detik)
    // ---------------------------------------------------------
    const loginCarousel = document.querySelector('[data-login-carousel]');
    if (loginCarousel) {
        const slides = Array.from(loginCarousel.querySelectorAll('[data-carousel-slide]'));
        const dots = Array.from(document.querySelectorAll('[data-carousel-dot]'));
        const captionEl = document.querySelector('[data-carousel-caption]');
        const intervalMs = Number(loginCarousel.getAttribute('data-interval')) || 3000;

        if (slides.length > 1) {
            let activeIdx = 0;
            let timerId = null;

            const showSlide = (idx) => {
                activeIdx = (idx + slides.length) % slides.length;
                slides.forEach((slide, i) => {
                    const isActive = i === activeIdx;
                    slide.classList.toggle('opacity-100', isActive);
                    slide.classList.toggle('opacity-0', !isActive);
                });
                dots.forEach((dot, i) => {
                    const isActive = i === activeIdx;
                    dot.setAttribute('aria-current', isActive ? 'true' : 'false');
                    dot.classList.toggle('w-6', isActive);
                    dot.classList.toggle('bg-white', isActive);
                    dot.classList.toggle('w-2.5', !isActive);
                    dot.classList.toggle('bg-white/50', !isActive);
                });
                if (captionEl) {
                    const activeDot = dots[activeIdx];
                    const titleText = activeDot?.getAttribute('data-slide-title') || '';
                    captionEl.textContent = titleText ? `${titleText} (${activeIdx + 1}/${slides.length})` : `Foto ${activeIdx + 1} dari ${slides.length}`;
                }
            };

            const startTimer = () => {
                clearInterval(timerId);
                timerId = setInterval(() => showSlide(activeIdx + 1), intervalMs);
            };

            dots.forEach((dot, idx) => {
                dot.addEventListener('click', () => {
                    showSlide(idx);
                    startTimer();
                });
            });

            startTimer();
        }
    }

    // ---------------------------------------------------------
    // 3. Toast Dismiss (Animasi Halus + Auto-Dismiss Sukses 5.5 Detik)
    // ---------------------------------------------------------
    const dismissToast = (toastEl) => {
        if (!toastEl || toastEl.dataset.closing === '1') return;
        toastEl.dataset.closing = '1';
        if (reducedMotion) {
            toastEl.remove();
            return;
        }
        toastEl.classList.add('toast-leaving');
        setTimeout(() => toastEl.remove(), 190);
    };

    document.querySelectorAll('[data-toast-close]').forEach((btn) => {
        btn.addEventListener('click', () => {
            dismissToast(btn.closest('[data-toast]'));
        });
    });

    document.querySelectorAll('[data-toast][data-toast-autohide]').forEach((toastEl) => {
        let timer = setTimeout(() => dismissToast(toastEl), 5500);
        toastEl.addEventListener('mouseenter', () => clearTimeout(timer));
        toastEl.addEventListener('focusin', () => clearTimeout(timer));
        toastEl.addEventListener('mouseleave', () => {
            timer = setTimeout(() => dismissToast(toastEl), 3000);
        });
    });

    // ---------------------------------------------------------
    // 4. Copy SHA-256 Hash to Clipboard
    // ---------------------------------------------------------
    document.querySelectorAll('[data-copy-hash]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const value = btn.getAttribute('data-copy-hash') || '';
            const labelEl = btn.querySelector('[data-copy-label]');
            const origText = labelEl ? labelEl.textContent : '';
            try {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    await navigator.clipboard.writeText(value);
                } else {
                    const ta = document.createElement('textarea');
                    ta.value = value;
                    ta.style.position = 'fixed';
                    ta.style.opacity = '0';
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy');
                    ta.remove();
                }
                btn.classList.add('text-ok-700', 'bg-ok-50');
                if (labelEl) {
                    labelEl.textContent = 'Tersalin ✓';
                    setTimeout(() => {
                        labelEl.textContent = origText;
                        btn.classList.remove('text-ok-700', 'bg-ok-50');
                    }, 2000);
                }
            } catch {
                // Ignore clipboard errors gracefully
            }
        });
    });

    // ---------------------------------------------------------
    // 5. Show/Hide Password Toggle
    // ---------------------------------------------------------
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-toggle-password');
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            const showIcon = btn.querySelector('[data-eye-show]');
            const hideIcon = btn.querySelector('[data-eye-hide]');
            if (showIcon && hideIcon) {
                showIcon.classList.toggle('hidden', isHidden);
                hideIcon.classList.toggle('hidden', !isHidden);
            }
        });
    });

    // ---------------------------------------------------------
    // 6. Client-Side Sortable Table ([data-sortable-table])
    // ---------------------------------------------------------
    document.querySelectorAll('[data-sortable-table]').forEach((table) => {
        const tbody = table.querySelector('tbody');
        if (!tbody) return;
        const buttons = table.querySelectorAll('[data-sort-col]');
        buttons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const colIdx = Number(btn.getAttribute('data-sort-col'));
                const type = btn.getAttribute('data-sort-type') || 'text';
                const th = btn.closest('th');
                const currentDir = th?.getAttribute('aria-sort') === 'ascending' ? 'ascending' : (th?.getAttribute('aria-sort') === 'descending' ? 'descending' : 'none');
                const nextDir = currentDir === 'ascending' ? 'descending' : 'ascending';

                table.querySelectorAll('thead th').forEach((header) => header.removeAttribute('aria-sort'));
                if (th) th.setAttribute('aria-sort', nextDir);

                const rows = Array.from(tbody.querySelectorAll('tr[data-sort-row]'));
                rows.sort((a, b) => {
                    const aCell = a.children[colIdx];
                    const bCell = b.children[colIdx];
                    const aRaw = aCell?.getAttribute('data-sort-val') ?? aCell?.textContent.trim() ?? '';
                    const bRaw = bCell?.getAttribute('data-sort-val') ?? bCell?.textContent.trim() ?? '';

                    if (type === 'num') {
                        const aNum = aRaw === '' ? -1 : Number(aRaw);
                        const bNum = bRaw === '' ? -1 : Number(bRaw);
                        return nextDir === 'ascending' ? aNum - bNum : bNum - aNum;
                    }
                    return nextDir === 'ascending'
                        ? aRaw.localeCompare(bRaw, 'id')
                        : bRaw.localeCompare(aRaw, 'id');
                });
                rows.forEach((row) => tbody.appendChild(row));
            });
        });
    });

    // ---------------------------------------------------------
    // 7. Journal Form Autosave, Offline Indicator & Workday Hint
    // ---------------------------------------------------------
    const offlineBanner = document.querySelector('[data-offline-banner]');
    if (offlineBanner) {
        const updateNetwork = () => {
            offlineBanner.classList.toggle('hidden', navigator.onLine);
        };
        window.addEventListener('online', updateNetwork);
        window.addEventListener('offline', updateNetwork);
        updateNetwork();
    }

    const journalForm = document.querySelector('[data-journal-form]');
    if (journalForm) {
        const key = 'simpj_draft_' + (journalForm.getAttribute('data-journal-form') || 'default');
        const statusEl = document.querySelector('[data-autosave-status]');
        const fields = ['topic', 'activity', 'room', 'method', 'objective', 'resources', 'notes'];

        if (document.querySelector('[data-clear-autosave]')) {
            try {
                localStorage.removeItem(key);
            } catch {}
        }

        let saveTimer = null;
        const persistDraft = () => {
            const payload = {};
            fields.forEach((name) => {
                const el = journalForm.querySelector(`[name="${name}"]`);
                if (el && !el.disabled && !el.readOnly) {
                    payload[name] = el.value;
                }
            });
            try {
                localStorage.setItem(key, JSON.stringify({ ts: Date.now(), payload }));
                if (statusEl) {
                    const now = new Date();
                    const hh = String(now.getHours()).padStart(2, '0');
                    const mm = String(now.getMinutes()).padStart(2, '0');
                    statusEl.textContent = `Tersimpan di perangkat · ${hh}:${mm}`;
                }
            } catch {}
        };

        fields.forEach((name) => {
            const el = journalForm.querySelector(`[name="${name}"]`);
            if (!el || el.disabled) return;
            el.addEventListener('input', () => {
                clearTimeout(saveTimer);
                saveTimer = setTimeout(persistDraft, 800);
            });
        });

        journalForm.addEventListener('submit', () => {
            try {
                localStorage.removeItem(key);
            } catch {}
        });
    }

    document.querySelectorAll('input[type="date"][data-workday-hint]').forEach((dateInput) => {
        const hintId = dateInput.getAttribute('data-workday-hint');
        const hintEl = hintId ? document.getElementById(hintId) : null;
        if (!hintEl) return;

        let holidays = [];
        try {
            holidays = JSON.parse(dateInput.getAttribute('data-holidays') || '[]');
        } catch {}

        const evaluateDate = () => {
            const val = dateInput.value;
            if (!val) {
                hintEl.classList.add('hidden');
                return;
            }
            const [y, m, d] = val.split('-').map(Number);
            const dt = new Date(y, (m || 1) - 1, d || 1);
            const day = dt.getDay();
            if (day === 0 || day === 6) {
                hintEl.textContent = 'Tanggal jatuh pada akhir pekan (Sabtu/Minggu) dan tidak dihitung sebagai hari efektif KBM reguler.';
                hintEl.classList.remove('hidden');
            } else if (holidays.includes(val)) {
                hintEl.textContent = 'Tanggal ini tercatat sebagai hari non-efektif (libur/ujian/kegiatan) di kalender akademik.';
                hintEl.classList.remove('hidden');
            } else {
                hintEl.classList.add('hidden');
            }
        };

        dateInput.addEventListener('change', evaluateDate);
        evaluateDate();
    });

    // ---------------------------------------------------------
    // 8. Top Progress Bar & Anti-Double-Submit Spinner Guard
    // ---------------------------------------------------------
    const showTopProgress = () => {
        if (document.querySelector('.top-nav-progress')) return;
        const bar = document.createElement('div');
        bar.className = 'top-nav-progress';
        bar.setAttribute('aria-hidden', 'true');
        document.body.appendChild(bar);
    };

    window.addEventListener('pageshow', () => {
        document.querySelectorAll('.top-nav-progress').forEach((el) => el.remove());
        document.querySelectorAll('button[type="submit"][aria-busy="true"]').forEach((btn) => {
            btn.disabled = false;
            btn.removeAttribute('aria-busy');
        });
    });

    document.addEventListener('click', (e) => {
        const link = e.target.closest('a[href]');
        if (!link) return;
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || link.target === '_blank' || link.hasAttribute('download')) return;
        const href = link.getAttribute('href') || '';
        if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('javascript:')) return;
        if (href.includes('/export') || href.includes('/template')) return;
        showTopProgress();
    });

    const spinnerMarkup = '<svg class="ui-spinner size-4 shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2.5" class="opacity-25"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>';

    document.querySelectorAll('form').forEach((form) => {
        const method = (form.getAttribute('method') || 'get').toLowerCase();
        form.addEventListener('submit', (submitEvent) => {
            if (method === 'get') {
                showTopProgress();
                return;
            }
            const submitter = submitEvent.submitter;
            const submitButtons = form.querySelectorAll('button[type="submit"]:not([data-no-lock])');
            submitButtons.forEach((btn) => {
                if (btn.disabled) return;
                setTimeout(() => {
                    btn.disabled = true;
                    btn.setAttribute('aria-busy', 'true');
                    if (submitter === btn || submitButtons.length === 1) {
                        btn.innerHTML = `${spinnerMarkup}<span>Memproses...</span>`;
                    }
                }, 0);
            });
        });
    });
})();
