document.addEventListener('DOMContentLoaded', () => {
    // Sidebar mobile toggle + backdrop + close button
    const sidebar = document.getElementById('sidebar');
    const menuToggle = document.getElementById('menuToggle');
    if (sidebar && menuToggle) {
        let backdrop = document.querySelector('.anjana-sidebar-backdrop');
        if (!backdrop) {
            backdrop = document.createElement('div');
            backdrop.className = 'anjana-sidebar-backdrop';
            document.body.appendChild(backdrop);
        }
        const closeSidebar = () => {
            sidebar.classList.remove('open', 'active');
            backdrop.classList.remove('open');
        };
        menuToggle.addEventListener('click', () => {
            const willOpen = !sidebar.classList.contains('open');
            sidebar.classList.toggle('open', willOpen);
            backdrop.classList.toggle('open', willOpen);
        });
        backdrop.addEventListener('click', closeSidebar);
        document.querySelectorAll('[data-close-sidebar]').forEach((btn) => {
            btn.addEventListener('click', closeSidebar);
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && sidebar.classList.contains('open')) {
                closeSidebar();
            }
        });
    }

    // Dismiss alert banners
    document.querySelectorAll('[data-dismiss="alert"]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const alert = btn.closest('.alert');
            if (alert) alert.remove();
        });
    });

    // Modal open/close helpers
    window.openModal = (modalId) => {
        const el = document.getElementById(modalId);
        if (el) el.classList.add('open');
    };

    window.closeModal = (modalId) => {
        const el = document.getElementById(modalId);
        if (el) el.classList.remove('open');
    };

    document.querySelectorAll('[data-open-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            window.openModal(btn.getAttribute('data-open-modal'));
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            window.closeModal(btn.getAttribute('data-close-modal'));
        });
    });

    document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
        backdrop.addEventListener('click', (e) => {
            if (e.target === backdrop) {
                backdrop.classList.remove('open');
            }
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-backdrop.open').forEach((m) => m.classList.remove('open'));
        }
    });

    // Auto-submit semua .filter-form tanpa tombol Filter
    const focusStateKey = 'simSekolahFilterFocus';
    try {
        const saved = JSON.parse(sessionStorage.getItem(focusStateKey) || 'null');
        if (saved && saved.path === window.location.pathname && saved.name) {
            const target = document.querySelector(`.filter-form input[name="${saved.name}"]`);
            if (target) {
                target.focus();
                const len = target.value.length;
                if (typeof target.setSelectionRange === 'function') {
                    target.setSelectionRange(len, len);
                }
            }
            sessionStorage.removeItem(focusStateKey);
        }
    } catch (_) {
        // Abaikan error storage
    }

    document.querySelectorAll('.filter-form').forEach((form) => {
        let debounceTimer = null;

        form.querySelectorAll('select').forEach((sel) => {
            sel.addEventListener('change', () => {
                form.submit();
            });
        });

        form.querySelectorAll('input[type="text"], input[type="search"]').forEach((inp) => {
            inp.addEventListener('input', () => {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => {
                    try {
                        sessionStorage.setItem(focusStateKey, JSON.stringify({
                            path: window.location.pathname,
                            name: inp.getAttribute('name') || '',
                        }));
                    } catch (_) {}
                    form.submit();
                }, 400);
            });
        });
    });

    // Formatter pemisah ribuan otomatis untuk input nominal Rupiah
    window.formatRupiahDigits = (raw) => {
        const digits = String(raw ?? '').replace(/\D+/g, '');
        if (!digits) return '';
        return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    };

    window.syncRupiahInput = (displayEl) => {
        if (!displayEl) return;
        const targetId = displayEl.getAttribute('data-rupiah-target');
        const hiddenEl = targetId ? document.getElementById(targetId) : null;
        const digits = String(displayEl.value || '').replace(/\D+/g, '').replace(/^0+(?=\d)/, '');
        displayEl.value = window.formatRupiahDigits(digits);
        if (hiddenEl) {
            hiddenEl.value = digits;
        }
        const maxVal = parseFloat(displayEl.getAttribute('data-rupiah-max') || '');
        const numVal = digits ? parseFloat(digits) : 0;
        if (!Number.isNaN(maxVal) && maxVal > 0 && numVal > maxVal) {
            displayEl.setCustomValidity('Nominal tidak boleh melebihi sisa tagihan (Rp ' + window.formatRupiahDigits(Math.round(maxVal)) + ').');
        } else if (displayEl.hasAttribute('required') && numVal <= 0) {
            displayEl.setCustomValidity('Nominal harus lebih dari 0.');
        } else {
            displayEl.setCustomValidity('');
        }
    };

    document.querySelectorAll('[data-rupiah-target]').forEach((el) => {
        window.syncRupiahInput(el);
        el.addEventListener('input', () => window.syncRupiahInput(el));
    });
});
