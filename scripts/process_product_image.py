#!/usr/bin/env python3
"""
Extracts product foreground cleanly with edge-aware checkerboard/backdrop pre-strip +
rembg (isnet-general-use), removes stray noise/shadow fringes via connected components,
and outputs a dead-centered 800x800 transparent PNG (RGBA) with uniform 85% visual fill.

Usage:
  Single image: python process_product_image.py <input_path> [<output_png_path>]
  Batch dir:    python process_product_image.py --batch-dir <dir_path> [--force-png-ext] [--zip <zip_out_path>]
"""
import argparse
import os
import sys
import zipfile
from io import BytesIO

import cv2
import numpy as np
from PIL import Image, ImageOps
from rembg import new_session, remove

CANVAS_SIZE = 800
TARGET_RATIO = 0.85  # Centered subject fills ~85% (680x680) of the 800x800 frame
MAX_SUBJECT = int(round(CANVAS_SIZE * TARGET_RATIO))  # 680px


def strip_border_neutral_checkerboard(orig_rgba: np.ndarray) -> tuple[np.ndarray, bool]:
    """
    Detects baked-in neutral checkerboard / studio light-grey backdrops connected to image edges
    (common in downloaded product PNGs saved as opaque white/grey squares) and clears them safely
    while stopping at real product edges via Canny + chroma checks.
    """
    h, w = orig_rgba.shape[:2]
    rgb = orig_rgba[:, :, :3].astype(np.int16)
    alpha = orig_rgba[:, :, 3]

    # Sample 4px border frame
    border_pixels = np.concatenate([
        rgb[0:4, :, :].reshape(-1, 3),
        rgb[h - 4:h, :, :].reshape(-1, 3),
        rgb[:, 0:4, :].reshape(-1, 3),
        rgb[:, w - 4:w, :].reshape(-1, 3),
    ], axis=0)

    border_chroma = border_pixels.max(axis=1) - border_pixels.min(axis=1)
    border_luma = border_pixels.min(axis=1)

    # Check if >= 80% of border pixels are bright neutral grey/white (luma >= 220, chroma <= 16)
    if float(np.mean((border_luma >= 220) & (border_chroma <= 16))) < 0.78:
        return orig_rgba, False

    chroma_map = (rgb.max(axis=2) - rgb.min(axis=2))
    luma_map = rgb.min(axis=2)

    # Edge-connected bright neutral backdrop / checkerboard (e.g. 243..255 low-chroma tiles)
    # Stops cleanly at subtle jar/bucket lid shadows (luma <= 239 or chroma > 6) without eating white lids.
    bg_candidate = ((luma_map >= 240) & (chroma_map <= 6) & (alpha >= 128)).astype(np.uint8)

    # Connected components touching the outer image border
    num_l, labels, _, _ = cv2.connectedComponentsWithStats(bg_candidate, connectivity=4)
    border_labels = set(np.unique(np.concatenate([
        labels[0, :], labels[h - 1, :], labels[:, 0], labels[:, w - 1]
    ]))) - {0}

    if not border_labels:
        return orig_rgba, False

    strip_mask = np.isin(labels, list(border_labels))
    strip_ratio = float(np.mean(strip_mask))

    # Only apply if border strip covers between 10% and 90% of the canvas
    if strip_ratio < 0.10 or strip_ratio > 0.90:
        return orig_rgba, False

    out = orig_rgba.copy()
    out[strip_mask, 3] = 0
    return out, True


def clean_foreground_alpha(rgba_np: np.ndarray) -> tuple[np.ndarray, tuple[int, int, int, int]]:
    """
    Remove isolated speckles and faint background halos using connected components on solid alpha,
    keeping bucket handles & anti-aliased edges smooth while computing a tight true bounding box.
    """
    h, w = rgba_np.shape[:2]
    alpha = rgba_np[:, :, 3]

    solid = (alpha >= 95).astype(np.uint8)
    num_labels, labels, stats, _ = cv2.connectedComponentsWithStats(solid, connectivity=8)

    if num_labels <= 1:
        return rgba_np, (0, 0, w, h)

    areas = stats[1:, cv2.CC_STAT_AREA]
    max_area = int(areas.max()) if len(areas) > 0 else 0
    min_keep = max(120, int(max_area * 0.012))

    keep_mask = np.zeros((h, w), dtype=np.uint8)
    for lbl in range(1, num_labels):
        if int(stats[lbl, cv2.CC_STAT_AREA]) >= min_keep:
            keep_mask[labels == lbl] = 255

    if not np.any(keep_mask):
        return rgba_np, (0, 0, w, h)

    kernel = cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (9, 9))
    keep_halo = cv2.dilate(keep_mask, kernel, iterations=1)

    cleaned = rgba_np.copy()
    cleaned[:, :, 3] = np.where(keep_halo > 0, alpha, 0)

    ys, xs = np.where(keep_mask > 0)
    x1 = max(0, int(xs.min()) - 2)
    y1 = max(0, int(ys.min()) - 2)
    x2 = min(w, int(xs.max()) + 3)
    y2 = min(h, int(ys.max()) + 3)

    return cleaned, (x1, y1, x2, y2)


def is_text_infographic(orig_rgba: np.ndarray, alpha_fg: np.ndarray) -> bool:
    orig_alpha = orig_rgba[:, :, 3]
    already_has_trans = float(np.mean(orig_alpha < 20)) > 0.12
    gray = cv2.cvtColor(orig_rgba[:, :, :3], cv2.COLOR_RGB2GRAY)
    dark = ((gray < 175) & (orig_alpha >= 128)).astype(np.uint8)
    num_l, _, stats, _ = cv2.connectedComponentsWithStats(dark, connectivity=8)
    # Infographics / feature charts already on transparent/white backgrounds with many scattered small glyphs
    if already_has_trans and num_l > 30:
        max_dark = int(stats[1:, cv2.CC_STAT_AREA].max()) if num_l > 1 else 0
        if max_dark < (orig_rgba.shape[0] * orig_rgba.shape[1] * 0.08):
            return True
    if not already_has_trans and float(np.mean(alpha_fg >= 95)) < 0.04:
        return True
    return False


def process_single(in_path: str, out_path: str | None, session) -> str:
    if not os.path.isfile(in_path) or os.path.getsize(in_path) < 256:
        return "skipped_tiny"

    if out_path is None:
        out_path = in_path

    try:
        with open(in_path, "rb") as f:
            raw = f.read()
        with Image.open(BytesIO(raw)) as probe:
            orig_rgba_img = ImageOps.exif_transpose(probe).convert("RGBA")
    except Exception:
        return "unreadable"

    orig_np = np.array(orig_rgba_img, dtype=np.uint8)
    orig_alpha = orig_np[:, :, 3]
    already_has_transparency = float(np.mean(orig_alpha < 20)) > 0.12

    is_chart = is_text_infographic(orig_np, orig_alpha)
    if is_chart:
        fg_np = orig_np.copy()
    elif already_has_transparency:
        fg_np = orig_np
    else:
        try:
            buf = BytesIO()
            orig_rgba_img.convert("RGB").save(buf, format="PNG")
            fg_bytes = remove(buf.getvalue(), session=session, post_process_mask=True)
            rembg_np = np.array(Image.open(BytesIO(fg_bytes)).convert("RGBA"), dtype=np.uint8)
        except Exception:
            rembg_np = orig_np

        if is_text_infographic(orig_np, rembg_np[:, :, 3]):
            is_chart = True
            fg_np = orig_np.copy()
            gray = cv2.cvtColor(orig_np[:, :, :3], cv2.COLOR_RGB2GRAY)
            fg_np[:, :, 3] = np.where((gray >= 248) & (orig_alpha >= 128), 0, orig_alpha)
        else:
            fg_np = rembg_np

    if is_chart:
        a = fg_np[:, :, 3]
        ys, xs = np.where(a >= 40)
        if len(xs) == 0:
            return "skipped_empty"
        x1, y1, x2, y2 = int(xs.min()), int(ys.min()), int(xs.max()) + 1, int(ys.max()) + 1
        cleaned_np = fg_np
    else:
        cleaned_np, bbox = clean_foreground_alpha(fg_np)
        x1, y1, x2, y2 = bbox

    cw, ch = x2 - x1, y2 - y1
    if cw <= 0 or ch <= 0:
        return "skipped_empty"

    cropped = Image.fromarray(cleaned_np, "RGBA").crop((x1, y1, x2, y2))
    scale = min(MAX_SUBJECT / cw, MAX_SUBJECT / ch)
    nw = max(1, int(round(cw * scale)))
    nh = max(1, int(round(ch * scale)))
    resized = cropped.resize((nw, nh), Image.Resampling.LANCZOS)

    canvas = Image.new("RGBA", (CANVAS_SIZE, CANVAS_SIZE), (0, 0, 0, 0))
    paste_x = (CANVAS_SIZE - nw) // 2
    paste_y = (CANVAS_SIZE - nh) // 2
    canvas.paste(resized, (paste_x, paste_y), resized)

    tmp_path = out_path + ".tmp.png"
    canvas.save(tmp_path, format="PNG", optimize=True)
    os.replace(tmp_path, out_path)
    return "processed"


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("input_path", nargs="?", help="Single image path to process")
    parser.add_argument("output_path", nargs="?", help="Optional explicit output PNG path")
    parser.add_argument("--batch-dir", help="Process all images inside directory")
    parser.add_argument("--out-dir", help="Optional separate output directory for batch")
    parser.add_argument("--force-png-ext", action="store_true", help="Write .png extension for non-.png inputs")
    parser.add_argument("--zip", help="Optional output ZIP archive path after batch processing")
    parser.add_argument("--model", default="isnet-general-use", help="rembg ONNX model name")
    args = parser.parse_args()

    session = new_session(args.model)

    if args.input_path:
        status = process_single(args.input_path, args.output_path, session)
        print(f"STATUS={status}")
        sys.exit(0 if status == "processed" else 1)

    if args.batch_dir:
        out_dir = args.out_dir or args.batch_dir
        os.makedirs(out_dir, exist_ok=True)
        stats = {"processed": 0, "skipped_tiny": 0, "unreadable": 0, "skipped_empty": 0}
        files = sorted(os.listdir(args.batch_dir))
        total = len(files)
        for idx, name in enumerate(files, 1):
            in_full = os.path.join(args.batch_dir, name)
            if not os.path.isfile(in_full):
                continue
            target_name = (os.path.splitext(name)[0] + ".png") if args.force_png_ext else name
            out_full = os.path.join(out_dir, target_name)
            res = process_single(in_full, out_full, session)
            stats[res] = stats.get(res, 0) + 1
            if args.force_png_ext and res == "processed" and out_full != in_full and os.path.exists(in_full):
                os.remove(in_full)
            if idx % 25 == 0 or idx == total:
                print(f"Progress: {idx}/{total} -> {stats}", flush=True)

        if args.zip:
            with zipfile.ZipFile(args.zip, "w", compression=zipfile.ZIP_DEFLATED) as zf:
                for name in sorted(os.listdir(out_dir)):
                    full = os.path.join(out_dir, name)
                    if os.path.isfile(full) and os.path.getsize(full) >= 256:
                        zf.write(full, arcname=name)
            zip_mb = os.path.getsize(args.zip) / (1024 * 1024)
            print(f"ZIP_CREATED={args.zip} ZIP_MB={zip_mb:.2f}", flush=True)

        print(f"FINAL_STATS={stats}", flush=True)
        sys.exit(0)

    parser.print_help()
    sys.exit(2)


if __name__ == "__main__":
    main()
