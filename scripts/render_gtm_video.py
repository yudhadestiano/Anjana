#!/usr/bin/env python3
"""Render video marketing Anjana (30-45 detik MP4 H.264 + AAC) dari storyboard & narasi."""

import argparse
import json
import os
import re
import subprocess
import tempfile
import textwrap
import wave
from pathlib import Path
from typing import Dict, List, Tuple

from PIL import Image, ImageDraw, ImageFont


def pick_font(size: int, bold: bool = False) -> ImageFont.FreeTypeFont | ImageFont.ImageFont:
    candidates = (
        [
            r"C:\Windows\Fonts\segoeuib.ttf",
            r"C:\Windows\Fonts\arialbd.ttf",
            r"C:\Windows\Fonts\calibrib.ttf",
            "/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf",
        ]
        if bold
        else [
            r"C:\Windows\Fonts\segoeui.ttf",
            r"C:\Windows\Fonts\arial.ttf",
            r"C:\Windows\Fonts\calibri.ttf",
            "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf",
        ]
    )
    for path in candidates:
        if os.path.isfile(path):
            try:
                return ImageFont.truetype(path, size)
            except Exception:
                continue
    return ImageFont.load_default()


def measure_wav_seconds(wav_path: str) -> float:
    if not wav_path or not os.path.isfile(wav_path):
        return 0.0
    try:
        with wave.open(wav_path, "rb") as wf:
            frames = wf.getnframes()
            rate = wf.getframerate() or 24000
            return round(frames / float(rate), 2)
    except Exception:
        return 0.0


def clean_line(text: str) -> str:
    text = re.sub(r"\[[^\]]+\]", " ", text or "")
    text = re.sub(r"\s+", " ", text).strip()
    return text


def split_narration_chunks(narration: str, count: int = 5) -> List[str]:
    text = clean_line(narration)
    if not text:
        return [""] * count
    sentences = [s.strip() for s in re.split(r"(?<=[.!?])\s+", text) if s.strip()]
    if len(sentences) >= count:
        chunks: List[str] = []
        per = len(sentences) / float(count)
        for idx in range(count):
            start = int(round(idx * per))
            end = int(round((idx + 1) * per)) if idx < count - 1 else len(sentences)
            chunks.append(" ".join(sentences[start:end]))
        return chunks
    words = text.split()
    chunks = []
    step = max(1, (len(words) + count - 1) // count)
    for i in range(0, len(words), step):
        chunks.append(" ".join(words[i : i + step]))
    while len(chunks) < count:
        chunks.append("")
    return chunks[:count]


def extract_hook_and_points(job: Dict[str, str]) -> Tuple[str, List[str]]:
    script = job.get("script_direction") or ""
    hook = ""
    for line in script.splitlines():
        l = line.strip()
        if "HOOK" in l.upper() or "00-03" in l or "0-3" in l or "TEKS LAYAR" in l.upper() or "ON-SCREEN" in l.upper():
            # 1. Prioritaskan teks di dalam tanda kutip
            m = re.search(r'[""\u201c]([^""\u201d]{8,110})[""\u201d]', l)
            if m:
                hook = m.group(1).strip()
                break
            # 2. Jika ada label On-screen text / Teks layar, ambil kalimat intinya saja
            m_ost = re.search(r'(?:On-screen\s+text|Teks\s+(?:di\s+)?layar)\s*:\s*([^\|\n]+)', l, flags=re.I)
            if m_ost:
                ost = re.split(r'\.\s+|Transisi\b|Cut\b|Zoom\b', m_ost.group(1), maxsplit=1, flags=re.I)[0].strip(' *`:-')
                if len(ost) >= 8:
                    hook = ost[:95]
                    break
            # 3. Bersihkan instruksi sutradara bila baris hanya berisi deskripsi visual
            if re.search(r'\b(?:Visual|Transisi|Shot|Kamera)\b', l, flags=re.I):
                continue
            cleaned = re.split(r'\|\s*(?:Audio|Narasi)\s*:', l, maxsplit=1, flags=re.I)[0]
            cleaned = re.sub(r'\*\*|__', '', cleaned)
            cleaned = re.sub(r'^[\-\*\s]*(?:\[[^\]]+\]\s*)?(?:\d+\s*-\s*\d+\s*(?:detik|dtk|s)\s*)?(?:\(?\s*Hook\s*\)?\s*:?\s*)?', '', cleaned, flags=re.I).strip(' :-')
            if len(cleaned) >= 10:
                hook = cleaned[:95]
                break
    if not hook:
        hook = (job.get("topic") or job.get("title") or "Stop Rekap Manual di Sekolah Anda").strip()[:100]

    persona = (job.get("persona") or "UMUM").upper()
    if persona == "YAYASAN":
        p_bullets = [
            "Pantau pemasukan & tunggakan real-time tanpa tunggu akhir bulan",
            "Data tiap sekolah terisolasi aman (Multi-Tenant)",
            "Laporan yayasan konsisten & siap audit kapan saja",
        ]
    elif persona == "KEUANGAN_ADMIN":
        p_bullets = [
            "Stop rekap SPP & bukti transfer manual di Excel / WA",
            "Verifikasi pembayaran daftar ulang PPDB dalam 1 klik",
            "Role Finance & PPDB Admin terpisah lebih rapi",
        ]
    elif persona == "KEPALA_SEKOLAH":
        p_bullets = [
            "Satu sistem untuk PPDB, jadwal, nilai, rapor & keuangan",
            "Orang tua pantau status PPDB lewat link pribadi bertoken",
            "Koordinasi guru, TU, dan yayasan jauh lebih tertib",
        ]
    else:
        p_bullets = [
            "PPDB online + cek status bertoken + bayar daftar ulang",
            "Penagihan SPP & keuangan terintegrasi dengan role Finance",
            "Laporan operasional langsung transparan bagi pengurus yayasan",
        ]
    return hook, p_bullets


def draw_gradient_bg(w: int, h: int, top_rgb: Tuple[int, int, int], bot_rgb: Tuple[int, int, int]) -> Image.Image:
    img = Image.new("RGB", (w, h), top_rgb)
    draw = ImageDraw.Draw(img)
    for y in range(h):
        ratio = y / float(max(1, h - 1))
        r = int(top_rgb[0] + (bot_rgb[0] - top_rgb[0]) * ratio)
        g = int(top_rgb[1] + (bot_rgb[1] - top_rgb[1]) * ratio)
        b = int(top_rgb[2] + (bot_rgb[2] - top_rgb[2]) * ratio)
        draw.line([(0, y), (w, y)], fill=(r, g, b))
    return img


def draw_wrapped(
    draw: ImageDraw.ImageDraw,
    text: str,
    xy: Tuple[int, int],
    font: ImageFont.FreeTypeFont | ImageFont.ImageFont,
    fill: Tuple[int, int, int],
    max_width: int,
    line_spacing: int = 10,
) -> int:
    words = (text or "").split()
    lines: List[str] = []
    cur = ""
    for word in words:
        trial = (cur + " " + word).strip()
        bbox = draw.textbbox((0, 0), trial, font=font)
        if bbox[2] - bbox[0] <= max_width or not cur:
            cur = trial
        else:
            lines.append(cur)
            cur = word
    if cur:
        lines.append(cur)

    x, y = xy
    for ln in lines:
        draw.text((x, y), ln, font=font, fill=fill)
        bbox = draw.textbbox((0, 0), ln, font=font)
        y += (bbox[3] - bbox[1]) + line_spacing
    return y


def paste_logo(canvas: Image.Image, logo_path: str, pos: Tuple[int, int], target_h: int) -> None:
    if not logo_path or not os.path.isfile(logo_path):
        return
    try:
        logo = Image.open(logo_path).convert("RGBA")
        ratio = target_h / float(max(1, logo.height))
        new_w = max(1, int(logo.width * ratio))
        logo = logo.resize((new_w, target_h), Image.Resampling.LANCZOS)
        canvas.paste(logo, pos, logo)
    except Exception:
        pass


def render_slides(job: Dict[str, str], out_dir: Path, is_vertical: bool) -> List[Path]:
    w, h = (720, 1280) if is_vertical else (1280, 720)
    pad = 54 if is_vertical else 72
    f_badge = pick_font(22 if is_vertical else 20, bold=True)
    f_h1 = pick_font(46 if is_vertical else 44, bold=True)
    f_h2 = pick_font(34 if is_vertical else 32, bold=True)
    f_body = pick_font(26 if is_vertical else 24, bold=False)
    f_sub = pick_font(23 if is_vertical else 22, bold=True)
    f_small = pick_font(19, bold=False)

    hook, bullets = extract_hook_and_points(job)
    captions = split_narration_chunks(job.get("narration_text") or "", 5)
    logo_path = job.get("logo_path") or ""
    title = (job.get("title") or "Anjana SaaS Sekolah").strip()
    jenjang = (job.get("jenjang") or "SEMUA").strip()

    slides_cfg = [
        {
            "bg_top": (15, 23, 42),
            "bg_bot": (30, 58, 138),
            "badge": "ANJANA • VIDEO GTM",
            "badge_bg": (249, 115, 22),
            "heading": hook,
            "card_title": "Masih Pakai Excel & WA Terpisah?",
            "items": [
                f"Khusus Sekolah & Yayasan ({jenjang})",
                "Stop Rekap Manual. Satu Sistem Terpadu.",
            ],
            "footer_sub": captions[0],
        },
        {
            "bg_top": (30, 27, 75),
            "bg_bot": (67, 56, 202),
            "badge": "MASALAH DI SEKOLAH",
            "badge_bg": (220, 38, 38),
            "heading": "Rekap Manual Bikin Proses Melambat",
            "card_title": "Kendala yang Sering Terjadi:",
            "items": [
                "• Bukti bayar PPDB & SPP tercecer di chat WA",
                "• Input data berulang di banyak file Excel",
                "• Pengurus yayasan terlambat terima laporan kas",
            ],
            "footer_sub": captions[1],
        },
        {
            "bg_top": (17, 24, 39),
            "bg_bot": (15, 118, 110),
            "badge": "SOLUSI ANJANA SAAS",
            "badge_bg": (37, 99, 235),
            "heading": "Satu Platform untuk Seluruh Sekolah",
            "card_title": title[:60],
            "items": [
                "✓ PPDB Online + Link Cek Status Tanpa Login",
                "✓ Tagihan Daftar Ulang & Role Finance Terpisah",
                "✓ Jadwal Mengajar, Penilaian & Rapor Digital",
            ],
            "footer_sub": captions[2],
        },
        {
            "bg_top": (15, 23, 42),
            "bg_bot": (37, 99, 235),
            "badge": "KEUNGGULAN UTAMA",
            "badge_bg": (16, 185, 129),
            "heading": "Lebih Rapi, Cepat & Transparan",
            "card_title": "Manfaat Langsung di Sekolah Anda:",
            "items": ["✓ " + b for b in bullets],
            "footer_sub": captions[3],
        },
        {
            "bg_top": (15, 23, 42),
            "bg_bot": (124, 45, 18),
            "badge": "COBA GRATIS SEKARANG",
            "badge_bg": (249, 115, 22),
            "heading": "Coba Trial Gratis 14 Hari di anjana.id",
            "card_title": "Tanpa Kartu Kredit • Tanpa Auto-Debit",
            "items": [
                "• Data terisolasi aman per sekolah (Multi-Tenant)",
                "• Dampingi tim sekolah hanya dalam 15 menit demo",
                "• Klik link di bio / WhatsApp tim Anjana sekarang",
            ],
            "footer_sub": captions[4],
        },
    ]

    paths: List[Path] = []
    for idx, sc in enumerate(slides_cfg):
        img = draw_gradient_bg(w, h, sc["bg_top"], sc["bg_bot"])
        draw = ImageDraw.Draw(img)

        # Header brand bar + Anjana logo
        paste_logo(img, logo_path, (pad, 44 if is_vertical else 28), 54 if is_vertical else 46)
        brand_x = pad + 72
        draw.text((brand_x, 46 if is_vertical else 30), "ANJANA", font=f_badge, fill=(255, 255, 255))
        draw.text((brand_x, 74 if is_vertical else 56), "SaaS Manajemen Sekolah", font=f_small, fill=(203, 213, 225))

        # Scene pill badge
        y_cursor = 148 if is_vertical else 108
        b_text = sc["badge"]
        b_box = draw.textbbox((0, 0), b_text, font=f_badge)
        bw = (b_box[2] - b_box[0]) + 34
        bh = (b_box[3] - b_box[1]) + 18
        draw.rounded_rectangle([pad, y_cursor, pad + bw, y_cursor + bh], radius=bh // 2, fill=sc["badge_bg"])
        draw.text((pad + 17, y_cursor + 8), b_text, font=f_badge, fill=(255, 255, 255))
        y_cursor += bh + (26 if is_vertical else 18)

        # Main headline
        y_cursor = draw_wrapped(draw, sc["heading"], (pad, y_cursor), f_h1, (255, 255, 255), w - (pad * 2), 10)
        y_cursor += 28 if is_vertical else 16

        # Glass/Card container
        card_bottom = h - (295 if is_vertical else 175)
        draw.rounded_rectangle(
            [pad, y_cursor, w - pad, max(y_cursor + 180, card_bottom)],
            radius=24,
            fill=(255, 255, 255),
        )
        inner_y = y_cursor + 26
        inner_w = w - (pad * 2) - 48
        inner_y = draw_wrapped(draw, sc["card_title"], (pad + 24, inner_y), f_h2, (30, 58, 138), inner_w, 8)
        inner_y += 14
        for item in sc["items"]:
            inner_y = draw_wrapped(draw, item, (pad + 24, inner_y), f_body, (30, 41, 59), inner_w, 6)
            inner_y += 14 if is_vertical else 8

        # Subtitle box (safe zone friendly: di atas area tombol Reels/TikTok)
        sub_text = (sc["footer_sub"] or "")[:190]
        if sub_text:
            sub_y1 = h - (248 if is_vertical else 142)
            sub_y2 = h - (108 if is_vertical else 28)
            draw.rounded_rectangle([pad, sub_y1, w - pad, sub_y2], radius=16, fill=(15, 23, 42))
            draw_wrapped(draw, sub_text, (pad + 18, sub_y1 + 14), f_sub, (248, 250, 252), w - (pad * 2) - 36, 6)

        slide_file = out_dir / f"slide_{idx:02d}.png"
        img.save(slide_file, format="PNG")
        paths.append(slide_file)

    return paths


def main() -> None:
    parser = argparse.ArgumentParser(description="Render 30-45s Anjana GTM MP4 video.")
    parser.add_argument("--job", required=True, help="Path ke file JSON job render")
    args = parser.parse_args()

    job = json.loads(Path(args.job).read_text(encoding="utf-8"))
    ffmpeg_bin = job["ffmpeg_bin"]
    output_mp4 = Path(job["output_mp4"])
    output_mp4.parent.mkdir(parents=True, exist_ok=True)
    audio_path = job.get("audio_path") or ""

    platform = (job.get("platform") or "").lower()
    is_vertical = "16:9" not in platform and "youtube explainer" not in platform

    audio_dur = measure_wav_seconds(audio_path)
    min_sec = float(job.get("target_min_sec") or 30.0)
    max_sec = float(job.get("target_max_sec") or 45.0)
    if audio_dur > 0:
        total_dur = max(min_sec + 2.0, min(max_sec - 0.5, audio_dur + 2.5))
    else:
        total_dur = 34.0
    total_dur = round(total_dur, 2)

    weights = [0.14, 0.22, 0.24, 0.22, 0.18]
    durations = [round(total_dur * wt, 2) for wt in weights]
    durations[-1] = round(total_dur - sum(durations[:-1]), 2)

    with tempfile.TemporaryDirectory(prefix="anjana_vid_") as tmp_str:
        tmp_dir = Path(tmp_str)
        slide_paths = render_slides(job, tmp_dir, is_vertical)

        cmd: List[str] = [ffmpeg_bin, "-y"]
        for i, sp in enumerate(slide_paths):
            cmd.extend(["-loop", "1", "-t", str(durations[i]), "-i", str(sp)])

        has_audio = bool(audio_path and os.path.isfile(audio_path) and audio_dur > 0)
        if has_audio:
            cmd.extend(["-i", audio_path])

        # Filter graph: concat 5 slides + progress bar oranye di atas footer safe-zone
        w, h = (720, 1280) if is_vertical else (1280, 720)
        bar_y = h - (92 if is_vertical else 18)
        v_concat = "".join(f"[{i}:v]setsar=1[v{i}];" for i in range(len(slide_paths)))
        v_concat += "".join(f"[v{i}]" for i in range(len(slide_paths))) + f"concat=n={len(slide_paths)}:v=1:a=0,"
        v_concat += f"drawbox=x=54:y={bar_y}:w={w - 108}:h=8:color=white@0.25:t=fill,"
        v_concat += f"drawbox=x=54:y={bar_y}:w='({w - 108})*t/{total_dur}':h=8:color=0xF97316:t=fill[vout]"

        if has_audio:
            fade_start = max(1.0, round(total_dur - 1.2, 2))
            a_filter = (
                f";[5:a]aresample=44100,apad=whole_dur={total_dur},"
                f"atrim=0:{total_dur},afade=t=out:st={fade_start}:d=1.0[aout]"
            )
            filter_complex = v_concat + a_filter
            cmd.extend([
                "-filter_complex", filter_complex,
                "-map", "[vout]",
                "-map", "[aout]",
                "-c:v", "libx264", "-preset", "veryfast", "-crf", "23", "-pix_fmt", "yuv420p", "-r", "24",
                "-c:a", "aac", "-b:a", "128k",
                "-t", str(total_dur),
                "-movflags", "+faststart",
                str(output_mp4),
            ])
        else:
            cmd.extend(["-f", "lavfi", "-t", str(total_dur), "-i", "anullsrc=channel_layout=mono:sample_rate=44100"])
            cmd.extend([
                "-filter_complex", v_concat,
                "-map", "[vout]",
                "-map", "5:a",
                "-c:v", "libx264", "-preset", "veryfast", "-crf", "23", "-pix_fmt", "yuv420p", "-r", "24",
                "-c:a", "aac", "-b:a", "96k",
                "-t", str(total_dur),
                "-movflags", "+faststart",
                str(output_mp4),
            ])

        proc = subprocess.run(cmd, capture_output=True, text=True, check=False)
        if proc.returncode != 0 or not output_mp4.is_file():
            raise RuntimeError(f"FFmpeg gagal ({proc.returncode}): {proc.stderr[-800:]}")

    print(json.dumps({
        "ok": True,
        "output_mp4": str(output_mp4),
        "duration_sec": total_dur,
        "audio_duration_sec": audio_dur,
        "bytes": output_mp4.stat().st_size,
    }))


if __name__ == "__main__":
    main()
