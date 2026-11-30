#!/usr/bin/env python3
"""
Builds the WordPress.org banner and icon for MetrixWire APM from the brand logo
(apps/web/public/logo.svg), in the same look as the site's OG image
(apps/web/public/og-image.png): ink background, faint 48px grid, Geist type.

Geist isn't a system font, so point FONT_DIR at a folder holding
Geist-Regular.ttf and Geist-SemiBold.ttf (both on Google Fonts). Without it the
script falls back to Arial.

Run from anywhere: FONT_DIR=/path/to/geist python3 wporg-assets/build.py
"""
import io
import os
from pathlib import Path

import cairosvg
from PIL import Image, ImageDraw, ImageFont

OUT = Path(__file__).parent

# Brand colours, from apps/web/src/components/ui/Logo.svelte and the OG image.
INK = "#0b1220"
GRID = "#171e2b"
DOT = "#5b78ff"
ACCENT = "#8ea2ff"

# The pulse mark from apps/web/public/logo.svg, kept in sync by hand.
MARK_PATH = "M9 21h4.2l2.6-7.5 4.6 14 3.3-10 1.9 3.5H31"


def logo(tile: str, line: str) -> str:
    """The logo's inner markup (40×40 units): a tile, the pulse, the dot."""
    return (
        f'<rect width="40" height="40" rx="10" fill="{tile}" />'
        f'<path d="{MARK_PATH}" fill="none" stroke="{line}" stroke-width="2.4" '
        f'stroke-linecap="round" stroke-linejoin="round" />'
        f'<circle cx="31" cy="21" r="2.6" fill="{DOT}" />'
    )


# The icon sits on WordPress.org's white pages, so it is the dark tile, exactly
# as logo.svg; the banner is dark, so it carries the light tile like the OG image.
LOGO_SVG = f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40" width="40" height="40">
  {logo(INK, "#ffffff")}
</svg>'''

W, H, CELL = 1544, 500, 48
grid = "".join(f'<path d="M{x} 0V{H}" />' for x in range(0, W, CELL)) + "".join(
    f'<path d="M0 {y}H{W}" />' for y in range(0, H, CELL)
)
BANNER_SVG = f'''<svg xmlns="http://www.w3.org/2000/svg" width="{W}" height="{H}" viewBox="0 0 {W} {H}">
  <rect width="{W}" height="{H}" fill="{INK}"/>
  <g stroke="{GRID}" stroke-width="1">{grid}</g>
  <g transform="translate(96,170) scale(4)">{logo("#ffffff", INK)}</g>
</svg>'''


def font(bold: bool, size: int) -> ImageFont.FreeTypeFont:
    font_dir = os.environ.get("FONT_DIR")
    if font_dir:
        return ImageFont.truetype(str(Path(font_dir) / ("Geist-SemiBold.ttf" if bold else "Geist-Regular.ttf")), size)
    name = "Arial Bold.ttf" if bold else "Arial.ttf"
    return ImageFont.truetype(f"/System/Library/Fonts/Supplemental/{name}", size)


def render(svg: str, width: int, height: int) -> Image.Image:
    png = cairosvg.svg2png(bytestring=svg.encode(), output_width=width, output_height=height)
    return Image.open(io.BytesIO(png)).convert("RGBA")


def save(image: Image.Image, name: str, alpha: bool = False) -> None:
    # Icons keep their transparency so the rounded tile doesn't sit in black
    # corners on WordPress.org's white pages; the banner is opaque anyway.
    (image if alpha else image.convert("RGB")).save(OUT / name)
    print(name, image.size)


# --- Icons: the logo, straight from the brand SVG -----------------------------
(OUT / "icon.svg").write_text(LOGO_SVG + "\n")
print("icon.svg")
for size in (128, 256):
    save(render(LOGO_SVG, size, size), f"icon-{size}x{size}.png", alpha=True)

# --- Banner: brand background at 2x, wordmark drawn on top --------------------
banner = render(BANNER_SVG, W, H)
draw = ImageDraw.Draw(banner)
draw.text((304, 262), "MetrixWire APM", font=font(True, 88), fill="#ffffff", anchor="ls")
draw.text((304, 326), "Zero-config APM for WordPress", font=font(False, 40), fill=ACCENT, anchor="ls")

save(banner, "banner-1544x500.png")
save(banner.resize((772, 250), Image.LANCZOS), "banner-772x250.png")
