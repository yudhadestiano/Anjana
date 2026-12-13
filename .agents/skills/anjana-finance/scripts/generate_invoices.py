#!/usr/bin/env python3
"""Generate tagihan SPP bulanan & Uang Gedung berdasarkan aturan tarif tanpa mengubah tagihan lama."""

import argparse
import csv
import json
from pathlib import Path


def load_rules(path: Path) -> list[dict]:
    data = json.loads(path.read_text(encoding="utf-8"))
    return data if isinstance(data, list) else data.get("rules", [])


def find_matching_rule(rules: list[dict], component: str, academic_year: str, grade_level: str, class_name: str) -> dict | None:
    comp = component.upper()
    # 1. Paling spesifik: academic_year + component + class_name
    for r in rules:
        if (
            r.get("component", "").upper() == comp
            and r.get("academic_year") == academic_year
            and class_name
            and r.get("class_name", "").strip().lower() == class_name.strip().lower()
        ):
            return r

    # 2. Fallback: academic_year + component + grade_level (tanpa class_name spesifik)
    for r in rules:
        if (
            r.get("component", "").upper() == comp
            and r.get("academic_year") == academic_year
            and not r.get("class_name")
            and grade_level
            and r.get("grade_level", "").strip().lower() == grade_level.strip().lower()
        ):
            return r

    return None


def load_discounts(path: Path | None) -> dict[str, float]:
    discounts: dict[str, float] = {}
    if not path or not path.exists():
        return discounts
    with path.open("r", encoding="utf-8-sig", newline="") as f:
        for row in csv.DictReader(f):
            sid = (row.get("student_id") or "").strip()
            comp = (row.get("component") or "SPP").strip().upper()
            amt = float(row.get("discount_amount") or 0)
            if sid:
                key = f"{sid}::{comp}"
                discounts[key] = discounts.get(key, 0.0) + amt
    return discounts


def load_existing_invoices(path: Path) -> tuple[list[dict], set[str]]:
    if not path.exists():
        return [], set()
    existing_rows = []
    seen_keys = set()
    with path.open("r", encoding="utf-8-sig", newline="") as f:
        for row in csv.DictReader(f):
            existing_rows.append(row)
            key = f"{row.get('student_id')}::{row.get('component')}::{row.get('period')}::{row.get('installment_no', '1')}"
            seen_keys.add(key)
    return existing_rows, seen_keys


def main() -> None:
    parser = argparse.ArgumentParser(description="Generate tagihan SPP & Uang Gedung Anjana.")
    parser.add_argument("--rules", required=True, help="Path ke config/fee_rules.json")
    parser.add_argument("--students", required=True, help="Path ke CSV data siswa")
    parser.add_argument("--discounts", default="", help="Path ke CSV diskon/keringanan siswa (opsional)")
    parser.add_argument("--academic-year", required=True, help="Contoh: 2026/2027")
    parser.add_argument("--period", required=True, help="Periode tagihan, mis. 2026-07")
    parser.add_argument("--installment-no", type=int, default=1, help="Termin ke-berapa untuk Uang Gedung")
    parser.add_argument("--output", default="output/invoices.csv", help="File CSV tagihan (append aman)")
    args = parser.parse_args()

    rules = load_rules(Path(args.rules))
    discounts = load_discounts(Path(args.discounts) if args.discounts else None)
    out_path = Path(args.output)
    out_path.parent.mkdir(parents=True, exist_ok=True)

    invoices, seen_keys = load_existing_invoices(out_path)
    newly_added = 0

    with Path(args.students).open("r", encoding="utf-8-sig", newline="") as f:
        for student in csv.DictReader(f):
            status = (student.get("status") or "ACTIVE").strip().upper()
            if status != "ACTIVE":
                continue

            student_id = (student.get("student_id") or "").strip()
            student_name = (student.get("student_name") or "").strip()
            grade_level = (student.get("grade_level") or "").strip()
            class_name = (student.get("class_name") or "").strip()

            for comp in ("SPP", "UANG_GEDUNG"):
                rule = find_matching_rule(rules, comp, args.academic_year, grade_level, class_name)
                if not rule:
                    continue

                cycle = rule.get("billing_cycle", "MONTHLY").upper()
                installments = max(1, int(rule.get("installments", 1)))
                inst_no = args.installment_no if cycle == "INSTALLMENT" else 1

                if cycle == "INSTALLMENT" and inst_no > installments:
                    continue

                dedup_key = f"{student_id}::{comp}::{args.period}::{inst_no}"
                if dedup_key in seen_keys:
                    continue

                raw_amount = float(rule.get("amount", 0))
                if cycle == "INSTALLMENT":
                    gross_amount = round(raw_amount / installments, 2)
                else:
                    gross_amount = raw_amount

                discount = discounts.get(f"{student_id}::{comp}", 0.0)
                net_amount = max(0.0, round(gross_amount - discount, 2))

                invoices.append({
                    "invoice_id": f"INV-{args.period.replace('-', '')}-{student_id}-{comp[:3]}-T{inst_no}",
                    "academic_year": args.academic_year,
                    "period": args.period,
                    "student_id": student_id,
                    "student_name": student_name,
                    "grade_level": grade_level,
                    "class_name": class_name,
                    "component": comp,
                    "billing_cycle": cycle,
                    "installment_no": str(inst_no),
                    "gross_amount": f"{gross_amount:.2f}",
                    "discount_amount": f"{discount:.2f}",
                    "billed_amount": f"{net_amount:.2f}",
                    "status": "UNPAID",
                })
                seen_keys.add(dedup_key)
                newly_added += 1

    fieldnames = [
        "invoice_id",
        "academic_year",
        "period",
        "student_id",
        "student_name",
        "grade_level",
        "class_name",
        "component",
        "billing_cycle",
        "installment_no",
        "gross_amount",
        "discount_amount",
        "billed_amount",
        "status",
    ]

    with out_path.open("w", encoding="utf-8", newline="") as f:
        writer = csv.DictWriter(f, fieldnames=fieldnames)
        writer.writeheader()
        writer.writerows(invoices)

    print(f"Selesai. {newly_added} tagihan baru ditambahkan ke {out_path} (total baris: {len(invoices)}).")


if __name__ == "__main__":
    main()
