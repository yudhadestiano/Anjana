<script>
(function () {
    document.querySelectorAll('[data-nip-widget]').forEach(function (widget) {
        var previewUrl   = widget.getAttribute('data-preview-url') || '';
        var checkUrl     = widget.getAttribute('data-check-url') || '';
        var excludeId    = widget.getAttribute('data-exclude-id') || '0';
        var defaultTahun = widget.getAttribute('data-default-tahun') || String(new Date().getFullYear());

        var autoPanel   = widget.querySelector('[data-nip-auto-panel]');
        var manualPanel = widget.querySelector('[data-nip-manual-panel]');
        var kodeInput   = widget.querySelector('[data-nip-kode-sekolah]');
        var tahunInput  = widget.querySelector('[data-nip-tahun]');
        var tipeSelect  = widget.querySelector('[data-nip-tipe]');
        var previewEl   = widget.querySelector('[data-nip-preview]');
        var manualInput = widget.querySelector('[data-nip-manual-input]');
        var feedbackEl  = widget.querySelector('[data-nip-feedback]');

        function setDisabled(el, flag) {
            if (el) el.disabled = !!flag;
        }

        function applyMode(mode) {
            var isManual = mode === 'manual';
            if (autoPanel) autoPanel.style.display = isManual ? 'none' : 'block';
            if (manualPanel) manualPanel.style.display = isManual ? 'block' : 'none';
            setDisabled(kodeInput, isManual);
            setDisabled(tahunInput, isManual);
            setDisabled(tipeSelect, isManual);
            if (manualInput) {
                manualInput.disabled = !isManual;
                manualInput.required = isManual;
            }
            if (!isManual && feedbackEl) {
                feedbackEl.textContent = '';
                feedbackEl.className = 'nip-feedback';
            }
        }

        var checkedRadio = widget.querySelector('input[name="nip_mode"]:checked');
        applyMode(checkedRadio ? checkedRadio.value : 'auto');

        widget.querySelectorAll('input[name="nip_mode"]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                applyMode(radio.value);
                if (radio.value === 'manual' && manualInput) {
                    manualInput.focus();
                } else if (radio.value === 'auto') {
                    refreshPreview();
                }
            });
        });

        var previewTimer = null;
        function refreshPreview() {
            if (!previewUrl || !previewEl) return;
            var kode = kodeInput ? kodeInput.value.trim().toUpperCase() : '';
            var yr   = parseInt((tahunInput && tahunInput.value) || defaultTahun, 10);
            if (isNaN(yr) || yr < 1970 || yr > 2099) {
                yr = parseInt(defaultTahun, 10);
            }
            var tipe = tipeSelect ? tipeSelect.value : '';
            var qs = '?kode_sekolah=' + encodeURIComponent(kode)
                + '&tahun_masuk=' + encodeURIComponent(String(yr))
                + '&kode_tipe=' + encodeURIComponent(tipe)
                + '&exclude_id=' + encodeURIComponent(excludeId);

            fetch(previewUrl + qs, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (data) {
                    if (data && data.ok && data.nip) {
                        previewEl.textContent = data.nip;
                    }
                })
                .catch(function () {});
        }

        function schedulePreview() {
            clearTimeout(previewTimer);
            previewTimer = setTimeout(refreshPreview, 180);
        }

        if (kodeInput) {
            kodeInput.addEventListener('input', schedulePreview);
            kodeInput.addEventListener('change', refreshPreview);
        }
        if (tahunInput) {
            tahunInput.addEventListener('input', schedulePreview);
            tahunInput.addEventListener('change', refreshPreview);
        }
        if (tipeSelect) {
            tipeSelect.addEventListener('change', refreshPreview);
        }

        if (manualInput && feedbackEl && checkUrl) {
            var checkTimer = null;
            function runCheck() {
                var val = (manualInput.value || '').trim();
                if (!val) {
                    feedbackEl.textContent = '';
                    feedbackEl.className = 'nip-feedback';
                    return;
                }
                var qs = '?nip=' + encodeURIComponent(val) + '&exclude_id=' + encodeURIComponent(excludeId);
                fetch(checkUrl + qs, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .then(function (data) {
                        if (!data) return;
                        feedbackEl.textContent = data.message || '';
                        feedbackEl.className = 'nip-feedback ' + (data.available ? 'is-ok' : 'is-err');
                    })
                    .catch(function () {});
            }
            manualInput.addEventListener('input', function () {
                clearTimeout(checkTimer);
                checkTimer = setTimeout(runCheck, 280);
            });
            manualInput.addEventListener('blur', runCheck);
        }
    });
})();
</script>
