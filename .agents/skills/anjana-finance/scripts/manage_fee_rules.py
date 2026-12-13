#!/usr/bin/env python3
"""Kelola aturan tarif SPP (naik/turun per tahun ajaran & kelas) dan Uang Gedung."""

import argparse
import json
from datetime import datetime, timezone
from pathlib import Path


def load_rules(path: Path) -> list[dict]:
    if not path.exists():
        return []
    data = json.loads(path.read_text(encoding="utf-8"))
    if isinstance(data, list):
        return data
    return data.get("rules", [])


def save_rules(path: Path, rules: list[dict]) -> None:
    path.parent.mkdir(parents=True, exist_ok=True)
    payload = {
        "updated_at": datetime.now(timezone.utc).isoformat(),
        "rules": rules,
    }
    path.write_text(json.dumps(payload, indent=2, ensure_ascii=False) + "\n", encoding="utf-8")


def add_or_update_rule(args: argparse.Namespace) -> None:
    path = Path(args.output)
    rules = load_rules(path)

    component = args.component.upper()
    cycle = args.billing_cycle.upper()
    installments = max(1, args.installments) if cycle == "INSTALLMENT" else 1

    new_rule = {
        "rule_id": (
            f"{component}_{args.academic_year}_"
            f"{(args.class_name or args.grade_level or 'ALL').replace(' ', '_')}"
        ),
        "component": component,  # SPP atau UANG_GEDUNG
        "academic_year": args.academic_year,  # mis. 2026/2027, 2027/2028
        "grade_level": args.grade_level or "",  # mis. SD, SMP, SMA
        "class_name": args.class_name or "",  # mis. Kelas 7A (prioritas lebih tinggi)
        "amount": float(args.amount),  # nominal tarif dasar / total uang gedung
        "billing_cycle": cycle,  # MONTHLY, ONCE, INSTALLMENT
        "installments": installments,  # jumlah termin jika INSTALLMENT
        "effective_from": args.effective_from or "",
        "effective_to": args.effective_to or "",
        "updated_at": datetime.now(timezone.utc).isoformat(),
    }

    replaced = False
    for idx, existing in enumerate(rules):
        if existing.get("rule_id") == new_rule["rule_id"]:
            rules[idx] = new_rule
            replaced = True
            break

    if not replaced:
        rules.append(new_rule)

    save_rules(path, rules)
    action = "diperbarui" if replaced else "ditambahkan"
    print(f"Aturan tarif ({new_rule['rule_id']}) berhasil {action} di {path}")


def list_rules(args: argparse.Namespace) -> None:
    rules = load_rules(Path(args.input))
    if not rules:
        print("Belum ada aturan tarif.")
        return
    for r in rules:
        print(
            f"- [{r.get('academic_year')}] {r.get('component')} | "
            f"Kelas: {r.get('class_name') or '-'} | Jenjang: {r.get('grade_level') or '-'} | "
            f"Siklus: {r.get('billing_cycle')} (termin: {r.get('installments', 1)}) | "
            f"Nominal: Rp{r.get('amount'):,.0f}"
        )


def main() -> None:
    parser = argparse.ArgumentParser(description="Kelola aturan tarif SPP & Uang Gedung Anjana.")
    subparsers = parser.add_subparsers(dest="command", required=True)

    p_add = subparsers.add_parser("add-rule", help="Tambah atau perbarui aturan tarif")
    p_add.add_argument("--component", required=True, choices=["SPP", "UANG_GEDUNG", "spp", "uang_gedung"])
    p_add.add_argument("--academic-year", required=True, help="Contoh: 2026/2027")
    p_add.add_argument("--grade-level", default="", help="Contoh: SMP")
    p_add.add_argument("--class-name", default="", help="Contoh: Kelas 7A")
    p_add.add_argument("--amount", type=float, required=True, help="Nominal tarif (IDR)")
    p_add.add_argument("--billing-cycle", default="MONTHLY", choices=["MONTHLY", "ONCE", "INSTALLMENT", "monthly", "once", "installment"])
    p_add.add_argument("--installments", type=int, default=1, help="Jumlah termin jika INSTALLMENT")
    p_add.add_argument("--effective-from", default="", help="Periode mulai YYYY-MM (opsional)")
    p_add.add_argument("--effective-to", default="", help="Periode akhir YYYY-MM (opsional)")
    p_add.add_argument("--output", default="config/fee_rules.json")

    p_list = subparsers.add_parser("list-rules", help="Tampilkan daftar aturan tarif")
    p_list.add_argument("--input", default="config/fee_rules.json")

    args = parser.parse_args()
    if args.command == "add-rule":
        add_or_update_rule(args)
    elif args.command == "list-rules":
        list_rules(args)


if __name__ == "__main__":
    main()
