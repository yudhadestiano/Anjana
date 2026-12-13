---
name: anjana-finance
description: >
  Otomasi pengelolaan aturan tarif SPP dan Uang Gedung serta generasi tagihan
  periode sekolah di Anjana (`manage_fee_rules.py` & `generate_invoices.py`).
---

# Anjana Finance Skill

## Struktur Folder
- `scripts/manage_fee_rules.py` — tambah, perbarui, dan tampilkan aturan tarif (`config/fee_rules.json`).
- `scripts/generate_invoices.py` — generate tagihan periode (`output/invoices.csv`) secara idempoten (aman dari duplikasi dan tidak mengubah tagihan lama).

## Aturan Prioritas Tarif
1. Spesifik `academic_year` + `component` + `class_name` (misal `Kelas 7A`).
2. Fallback `academic_year` + `component` + `grade_level` tanpa `class_name` (misal jenjang `SMP`).

## Contoh Perintah
```bash
python scripts/manage_fee_rules.py add-rule --component SPP --academic-year 2026/2027 --grade-level SMP --class-name "Kelas 7A" --amount 500000 --billing-cycle MONTHLY --output config/fee_rules.json
python scripts/manage_fee_rules.py add-rule --component UANG_GEDUNG --academic-year 2026/2027 --grade-level SMP --amount 6000000 --billing-cycle INSTALLMENT --installments 3 --output config/fee_rules.json
python scripts/generate_invoices.py --rules config/fee_rules.json --students data/sample_students_smp.csv --academic-year 2026/2027 --period 2026-07 --installment-no 1 --output output/invoices.csv
```
