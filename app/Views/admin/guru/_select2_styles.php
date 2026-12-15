<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<style>
select.form-control {
    padding-right: 32px;
    text-overflow: ellipsis;
}
.select2-container {
    width: 100% !important;
}
.select2-container--default .select2-selection--single {
    height: 42px;
    border: 1px solid var(--border, #e2e8f0);
    border-radius: 10px;
    background-color: #ffffff;
    display: flex;
    align-items: center;
    padding: 0 32px 0 12px;
    transition: border-color .18s ease, box-shadow .18s ease;
}
.select2-container--default.select2-container--focus .select2-selection--single,
.select2-container--default.select2-container--open .select2-selection--single {
    border-color: #AB54DB;
    box-shadow: 0 0 0 3px rgba(171, 84, 219, 0.14);
    outline: none;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    padding-left: 0;
    padding-right: 0;
    color: var(--text, #17161e);
    font-size: 13.5px;
    line-height: 40px;
}
.select2-container--default .select2-selection--single .select2-selection__placeholder {
    color: #94a3b8;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 40px;
    right: 8px;
}
.select2-container--default .select2-selection--single .select2-selection__clear {
    margin-right: 6px;
    font-size: 16px;
    color: #94a3b8;
}
.select2-container--open {
    z-index: 99999 !important;
}
.select2-dropdown {
    border: 1px solid #cbd5e1;
    border-radius: 12px;
    box-shadow: 0 16px 36px rgba(15, 23, 42, 0.14);
    overflow: hidden;
}
.select2-search--dropdown {
    padding: 8px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}
.select2-container--default .select2-search--dropdown .select2-search__field {
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 7px 10px;
    font-size: 13px;
    outline: none;
}
.select2-container--default .select2-search--dropdown .select2-search__field:focus {
    border-color: #AB54DB;
}
.select2-results__group {
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #6d28d9;
    background: #f5f3ff;
    padding: 6px 10px;
}
.select2-container--default .select2-results__option--highlighted.select2-results__option--selectable {
    background-color: #AB54DB;
    color: #ffffff;
}
.nip-mode-card {
    background: #F8FAFC;
    border: 1px solid var(--border, #E2E8F0);
    border-radius: 12px;
    padding: 12px 14px;
    margin-bottom: 14px;
}
.nip-mode-header {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 10px;
}
.nip-mode-tabs {
    display: inline-flex;
    background: #E2E8F0;
    border-radius: 9px;
    padding: 3px;
    gap: 3px;
}
.nip-mode-tab {
    position: relative;
    cursor: pointer;
    margin: 0;
}
.nip-mode-tab input {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}
.nip-mode-tab span {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 12px;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 700;
    color: #475569;
    transition: all .18s ease;
}
.nip-mode-tab input:checked + span {
    background: #FFFFFF;
    color: #6D28D9;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
}
.nip-auto-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
}
@media (max-width: 640px) {
    .nip-auto-grid {
        grid-template-columns: 1fr;
    }
}
.nip-preview-pill {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 9px 12px;
    border-radius: 9px;
    background: #FFFFFF;
    border: 1px dashed #AB54DB;
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: 13.5px;
    font-weight: 700;
    color: #5B21B6;
}
.nip-feedback {
    display: block;
    margin-top: 5px;
    font-size: 12px;
    font-weight: 600;
}
.nip-feedback.is-ok { color: #059669; }
.nip-feedback.is-err { color: #DC2626; }
</style>
