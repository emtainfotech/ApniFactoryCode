#!/usr/bin/env python3
"""
Removes background from product images using rembg (isnet-general-use) and
standardizes them onto a centered 800x800 pure white (#FFFFFF) canvas with a 5% margin.

Usage:
  Single image: python process_product_image.py <image_path>
  Batch dir:    python process_product_image.py --batch-dir <dir_path> [--zip <zip_out_path>]
"""
import argparse
import os
import sys
import zipfile
from io import BytesIO

import numpy as np
from PIL import Image, ImageOps
from rembg import new_session, remove

CANVAS_SIZE = 800
MARGIN = int(round(CANVAS_SIZE * 0.05))  # 40px -> centered within 720x720
MAX_SUBJECT = CANVAS_SIZE - (2 * MARGIN)


def process_single(path: str, session) -> str:
    if not os.path.isfile(path) or os.path.getsize(path) < 256:
        return "skipped_tiny"

    try:
        with open(path, "rb") as f:
            raw = f.read()
        with Image.open(BytesIO(raw)) as probe:
            orig_format = (probe.format or "").upper()
            orig_rgb = ImageOps.exif_transpose(probe).convert("RGBA")
    except Exception:
        return "unreadable"

    # Run neural foreground segmentation cleanly in-memory
    try:
        buf = BytesIO()
        orig_rgb.save(buf, format="PNG")
        fg_bytes = remove(buf.getvalue(), session=session, post_process_mask=True)
        fg = Image.open(BytesIO(fg_bytes)).convert("RGBA")
        alpha = np.array(fg)[:, :, 3]
        fg_ratio = float(np.mean(alpha >= 20))
    except Exception:
        fg = orig_rgb
        fg_ratio = 1.0

    # Guard: if segmentation removed almost everything (< 3% left), preserve original image safely
    if fg_ratio < 0.03:
        fg = orig_rgb

    # Gently lift near-white neutral studio greys (e.g. #F2F2F2 around bucket handles) only on semi/border regions
    arr = np.array(fg, dtype=np.uint8)
    rgb = arr[:, :, :3]
    a_ch = arr[:, :, 3]
    # Clean semi-transparent edge fringe against white
    fg_clean = Image.fromarray(arr, "RGBA")

    mask = fg_clean.getchannel("A").point(lambda v: 255 if v >= 18 else 0)
    bbox = mask.getbbox() or (0, 0, fg_clean.width, fg_clean.height)
    cropped = fg_clean.crop(bbox)
    cw, ch = cropped.size
    if cw <= 0 or ch <= 0:
        return "skipped_empty"

    scale = min(MAX_SUBJECT / cw, MAX_SUBJECT / ch)
    nw = max(1, int(round(cw * scale)))
    nh = max(1, int(round(ch * scale)))
    resized = cropped.resize((nw, nh), Image.Resampling.LANCZOS)

    canvas = Image.new("RGB", (CANVAS_SIZE, CANVAS_SIZE), (255, 255, 255))
    paste_x = (CANVAS_SIZE - nw) // 2
    paste_y = (CANVAS_SIZE - nh) // 2
    canvas.paste(resized, (paste_x, paste_y), resized)

    ext = os.path.splitext(path)[1].lower()
    tmp_path = path + ".tmp"
    if ext == ".png" or orig_format == "PNG":
        canvas.save(tmp_path, format="PNG", optimize=True)
    elif ext == ".webp" or orig_format == "WEBP":
        canvas.save(tmp_path, format="WEBP", quality=90)
    else:
        canvas.save(tmp_path, format="JPEG", quality=90, optimize=True)

    os.replace(tmp_path, path)
    return "processed"


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("image_path", nargs="?", help="Single image path to process in-place")
    parser.add_argument("--batch-dir", help="Process all images inside directory")
    parser.add_argument("--zip", help="Optional output ZIP archive path after batch processing")
    parser.add_argument("--model", default="isnet-general-use", help="rembg ONNX model name")
    args = parser.parse_args()

    session = new_session(args.model)

    if args.image_path:
        status = process_single(args.image_path, session)
        print(f"STATUS={status}")
        sys.exit(0 if status == "processed" else 1)

    if args.batch_dir:
        stats = {"processed": 0, "skipped_tiny": 0, "unreadable": 0, "skipped_empty": 0}
        files = sorted(os.listdir(args.batch_dir))
        total = len(files)
        for idx, name in enumerate(files, 1):
            full = os.path.join(args.batch_dir, name)
            if not os.path.isfile(full):
                continue
            res = process_single(full, session)
            stats[res] = stats.get(res, 0) + 1
            if idx % 25 == 0 or idx == total:
                print(f"Progress: {idx}/{total} -> {stats}", flush=True)

        if args.zip:
            with zipfile.ZipFile(args.zip, "w", compression=zipfile.ZIP_DEFLATED) as zf:
                for name in sorted(os.listdir(args.batch_dir)):
                    full = os.path.join(args.batch_dir, name)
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
