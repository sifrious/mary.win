#!/usr/bin/env python3
"""Generate original, simplified US state (plus DC) license-plate background SVGs.

These are evocations of typical colors and a calm flat motif, not traces of
official plate artwork, seals, or trademarked logos. The center is left clear
so game letters can sit on top. No rasters, no external fonts.
"""

from __future__ import annotations

import json
from pathlib import Path
from xml.etree import ElementTree as ET

ROOT = Path(__file__).resolve().parents[1]
OUT = ROOT / "resources" / "plates"
FONT = "system-ui, -apple-system, 'Segoe UI', Helvetica, Arial, sans-serif"


def name_style(name: str) -> tuple[int, int]:
    n = len(name)
    if n >= 18:
        return 42, 8
    if n >= 14:
        return 52, 10
    if n >= 11:
        return 58, 12
    return 68, 16


def band(y: int, h: int, color: str) -> str:
    return f'<rect x="0" y="{y}" width="1200" height="{h}" fill="{color}"/>'


def sun(cx: int, cy: int, r: int, color: str) -> str:
    return f'<circle cx="{cx}" cy="{cy}" r="{r}" fill="{color}"/>'


def mountains(points: str, color: str) -> str:
    return f'<polygon points="{points}" fill="{color}"/>'


def line_horizon(y: int, color: str, width: int = 8) -> str:
    return f'<rect x="0" y="{y}" width="1200" height="{width}" fill="{color}"/>'


def pine(x: int, y: int, color: str, s: float = 1.0) -> str:
    # Original simple stacked-triangle tree, far from any official mark.
    w1, w2, w3, h = 36 * s, 28 * s, 18 * s, 28 * s
    return (
        f'<g fill="{color}">'
        f'<polygon points="{x},{y - 3*h} {x - w3},{y - 2*h} {x + w3},{y - 2*h}"/>'
        f'<polygon points="{x},{y - 2*h - 8} {x - w2},{y - h} {x + w2},{y - h}"/>'
        f'<polygon points="{x},{y - h - 8} {x - w1},{y} {x + w1},{y}"/>'
        f'<rect x="{x - 6*s}" y="{y}" width="{12*s}" height="{22*s}"/>'
        f"</g>"
    )


def fleur(x: int, y: int, color: str) -> str:
    # Original three-petal mark, not a state seal.
    return (
        f'<g fill="{color}" transform="translate({x},{y})">'
        f'<circle cx="0" cy="-16" r="10"/>'
        f'<circle cx="-14" cy="2" r="10"/>'
        f'<circle cx="14" cy="2" r="10"/>'
        f'<rect x="-5" y="8" width="10" height="16"/>'
        f'<rect x="-16" y="20" width="32" height="5"/>'
        f"</g>"
    )


def cactus(x: int, y: int, color: str) -> str:
    return (
        f'<g fill="{color}">'
        f'<rect x="{x}" y="{y - 70}" width="16" height="70" rx="8"/>'
        f'<rect x="{x - 22}" y="{y - 48}" width="22" height="12" rx="6"/>'
        f'<rect x="{x - 22}" y="{y - 48}" width="12" height="28" rx="6"/>'
        f'<rect x="{x + 16}" y="{y - 40}" width="20" height="12" rx="6"/>'
        f'<rect x="{x + 24}" y="{y - 40}" width="12" height="22" rx="6"/>'
        f"</g>"
    )


def wheat(x: int, y: int, color: str) -> str:
    stalks = []
    for i, dx in enumerate((-18, 0, 18)):
        stalks.append(
            f'<line x1="{x + dx}" y1="{y}" x2="{x + dx}" y2="{y - 50}" '
            f'stroke="{color}" stroke-width="3"/>'
        )
        for k in range(4):
            yy = y - 50 + k * 8
            stalks.append(
                f'<line x1="{x + dx}" y1="{yy}" x2="{x + dx + 10}" y2="{yy - 6}" '
                f'stroke="{color}" stroke-width="2"/>'
            )
            stalks.append(
                f'<line x1="{x + dx}" y1="{yy}" x2="{x + dx - 10}" y2="{yy - 6}" '
                f'stroke="{color}" stroke-width="2"/>'
            )
    return "<g>" + "".join(stalks) + "</g>"


def mesa(x: int, y: int, w: int, h: int, color: str) -> str:
    mid = w * 0.7
    return (
        f'<polygon fill="{color}" points="'
        f'{x},{y} {x + 12},{y - h} {x + mid},{y - h} {x + w},{y}"/>'
    )


def star(cx: int, cy: int, r: int, color: str) -> str:
    # Simple 5-point star, generic, not a official plate graphic.
    import math

    pts = []
    for i in range(5):
        a = math.radians(-90 + i * 144)
        pts.append(f"{cx + r * math.cos(a):.1f},{cy + r * math.sin(a):.1f}")
    return f'<polygon points="{" ".join(pts)}" fill="{color}"/>'


def wave(y: int, color: str) -> str:
    return (
        f'<path fill="{color}" d="M0 {y} C 150 {y - 18}, 250 {y + 18}, 400 {y} '
        f'S 650 {y + 18}, 800 {y} S 1050 {y + 18}, 1200 {y} L 1200 600 L 0 600 Z"/>'
    )


# The game's letters sit in this band. Motifs must stay outside it, or behind
# a calm solid backing of the field color (see render()).
LETTER_BAND_TOP = 170
LETTER_BAND_BOTTOM = 470


def rainbow_stripes() -> str:
    # A visible rainbow at the very top, ending well above the Hawaii name
    # (baseline y=112, cap tops around y=58 for a 68px name). Leave at least
    # 10 units of clear field, and stay above the letter band (y=170).
    colors = ["#c41e3a", "#e07a2f", "#f0c14d", "#2d6a4f", "#1d4e89", "#5b2c6f"]
    h = 7
    return "".join(band(i * h, h, c) for i, c in enumerate(colors))


def diamond(cx: int, cy: int, s: int, color: str) -> str:
    return (
        f'<polygon fill="none" stroke="{color}" stroke-width="5" points="'
        f'{cx},{cy - s} {cx + s},{cy} {cx},{cy + s} {cx - s},{cy}"/>'
    )


# code, name, ink, field, text, defs, motifs
# Motifs stay out of the calm center band (y ≈ 160–440, x ≈ 160–1040).
PLATES: list[dict] = []


def add(**kwargs):
    PLATES.append(kwargs)


add(
    code="AL", name="Alabama", ink="dark", field="#f4f1ea", text="#1a365d",
    motifs=band(0, 36, "#9b2335") + band(564, 36, "#9b2335"),
)
add(
    code="AK", name="Alaska", ink="dark", field="#c9a227", text="#1b3a4b",
    motifs=mountains("0,600 0,545 180,505 320,550 480,500 640,545 820,508 980,550 1200,520 1200,600", "#1b3a4b"),
)
add(
    code="AZ", name="Arizona", ink="dark", field="#f3e3c5", text="#7a1f2a",
    motifs=band(0, 28, "#2a9d8f") + cactus(70, 595, "#2d6a4f") + cactus(1100, 595, "#2d6a4f"),
)
add(
    code="AR", name="Arkansas", ink="dark", field="#f7f4ef", text="#1e3a5f",
    motifs=band(0, 16, "#c41e3a") + band(16, 16, "#1e3a5f") + band(568, 16, "#1e3a5f")
    + band(584, 16, "#c41e3a") + diamond(70, 80, 22, "#1e3a5f") + diamond(1130, 80, 22, "#1e3a5f"),
)
add(
    code="CA", name="California", ink="light", field="#1a365d", text="#d4a017",
    motifs=band(118, 6, "#d4a017"),
)
add(
    code="CO", name="Colorado", ink="dark", field="#eef6f0", text="#1b4332",
    motifs=mountains("0,600 0,545 200,505 360,550 520,500 700,545 880,508 1040,550 1200,520 1200,600", "#2d6a4f")
    + mountains("200,600 360,520 520,600", "#dce8e0"),
)
add(
    code="CT", name="Connecticut", ink="dark", field="#f6f3ec", text="#0b1f3a",
    motifs=band(118, 6, "#c9a227") + band(574, 26, "#0b1f3a"),
)
add(
    code="DE", name="Delaware", ink="dark", field="#d4a017", text="#0b1f3a",
    motifs=band(0, 20, "#0b1f3a") + band(580, 20, "#0b1f3a"),
)
add(
    code="FL", name="Florida", ink="dark", field="#fff8f0", text="#1b5e3b",
    defs='<linearGradient id="fl-top" x1="0" y1="0" x2="0" y2="1">'
         '<stop offset="0" stop-color="#e07a2f"/><stop offset="1" stop-color="#fff8f0"/></linearGradient>',
    motifs='<rect x="0" y="0" width="1200" height="90" fill="url(#fl-top)"/>'
    + sun(90, 48, 28, "#f0c14d"),
)
add(
    code="GA", name="Georgia", ink="dark", field="#f3d5b5", text="#1a1a1a",
    motifs=band(0, 18, "#1a1a1a") + band(582, 18, "#1a1a1a"),
)
add(
    code="HI", name="Hawaii", ink="dark", field="#f7fbff", text="#1e3a5f",
    name_y=112,
    motifs=rainbow_stripes(),
)
add(
    code="ID", name="Idaho", ink="dark", field="#f7f4ef", text="#1b4332",
    motifs=band(0, 32, "#b22222")
    + mountains("0,600 0,545 220,510 400,550 620,500 860,545 1200,520 1200,600", "#1b4332"),
)
add(
    code="IL", name="Illinois", ink="dark", field="#ffffff", text="#0b1f3a",
    motifs=band(0, 14, "#0b1f3a") + band(586, 14, "#0b1f3a") + band(118, 5, "#0b1f3a"),
)
add(
    code="IN", name="Indiana", ink="dark", field="#f7f4ef", text="#0b1f3a",
    motifs=band(118, 6, "#c9a227") + band(574, 26, "#0b1f3a"),
)
add(
    code="IA", name="Iowa", ink="dark", field="#f7fbff", text="#0b1f3a",
    motifs=band(520, 14, "#2d6a4f") + band(534, 66, "#c4ddb7"),
)
add(
    code="KS", name="Kansas", ink="dark", field="#fffaf0", text="#0b1f3a",
    motifs=wheat(80, 575, "#c9a227") + wheat(1120, 575, "#c9a227") + band(582, 18, "#c9a227"),
)
add(
    code="KY", name="Kentucky", ink="dark", field="#f7f4ef", text="#0b1f3a",
    motifs=band(118, 6, "#c9a227") + band(574, 26, "#0b1f3a"),
)
add(
    code="LA", name="Louisiana", ink="dark", field="#f8f1dc", text="#0b1f3a",
    motifs=band(0, 24, "#c9a227") + fleur(70, 530, "#c9a227"),
)
add(
    code="ME", name="Maine", ink="dark", field="#f7fbff", text="#0b1f3a",
    motifs=pine(70, 592, "#1b4332", 0.75) + band(574, 26, "#1b4332"),
)
add(
    code="MD", name="Maryland", ink="dark", field="#f2d44a", text="#1a1a1a",
    motifs=band(0, 28, "#c41e3a") + band(572, 28, "#1a1a1a"),
)
add(
    code="MA", name="Massachusetts", ink="dark", field="#ffffff", text="#0b1f3a",
    motifs=band(118, 6, "#9b2335") + band(580, 20, "#0b1f3a"),
)
add(
    code="MI", name="Michigan", ink="dark", field="#f4f8fb", text="#0b1f3a",
    motifs=wave(540, "#9ec5e0"),
)
add(
    code="MN", name="Minnesota", ink="dark", field="#eef5fb", text="#0b1f3a",
    motifs=wave(536, "#7eabcb") + wave(560, "#c5dcec"),
)
add(
    code="MS", name="Mississippi", ink="dark", field="#ffffff", text="#0b1f3a",
    motifs=band(118, 6, "#c9a227") + band(580, 20, "#0b1f3a"),
)
add(
    code="MO", name="Missouri", ink="dark", field="#f7f4ef", text="#0b1f3a",
    motifs=band(0, 12, "#9b2335") + band(12, 12, "#0b1f3a") + band(576, 12, "#0b1f3a") + band(588, 12, "#9b2335"),
)
add(
    code="MT", name="Montana", ink="dark", field="#b8d9ee", text="#0b1f3a",
    defs='<linearGradient id="mt-bg" x1="0" y1="0" x2="0" y2="1">'
         '<stop offset="0" stop-color="#8ec6e8"/><stop offset="1" stop-color="#d5eaf6"/></linearGradient>',
    field_fill="url(#mt-bg)",
    motifs=mountains("0,600 0,545 160,510 300,550 480,500 660,545 840,508 1020,550 1200,520 1200,600", "#3d5a73"),
)
add(
    code="NE", name="Nebraska", ink="dark", field="#f7f4ef", text="#0b1f3a",
    motifs=band(118, 6, "#c9a227")
    + '<path fill="#c4ddb7" d="M0 600 L0 555 C 300 530, 700 560, 1200 540 L 1200 600 Z"/>',
)
add(
    code="NV", name="Nevada", ink="light", field="#1a2f5a", text="#e8eef6",
    motifs=band(118, 5, "#c0c8d4") + band(575, 25, "#0e1c38"),
)
add(
    code="NH", name="New Hampshire", ink="dark", field="#f4f7f4", text="#1b4332",
    motifs=band(0, 28, "#1b4332") + band(572, 28, "#1b4332"),
)
add(
    code="NJ", name="New Jersey", ink="dark", field="#e6c35c", text="#1a1a1a",
    motifs=band(0, 16, "#1a1a1a") + band(584, 16, "#1a1a1a"),
)
add(
    code="NM", name="New Mexico", ink="dark", field="#f0d84a", text="#b91c1c",
    motifs='<path fill="none" stroke="#b91c1c" stroke-width="8" d="M 60 30 A 70 40 0 0 1 200 30"/>',
)
add(
    code="NY", name="New York", ink="dark", field="#e8893a", text="#0b1f3a",
    defs='<linearGradient id="ny-bg" x1="0" y1="0" x2="0" y2="1">'
         '<stop offset="0" stop-color="#f0c14d"/><stop offset="1" stop-color="#d96b2b"/></linearGradient>',
    field_fill="url(#ny-bg)",
    motifs=band(118, 5, "#0b1f3a"),
)
add(
    code="NC", name="North Carolina", ink="dark", field="#ffffff", text="#0b1f3a",
    motifs=band(0, 16, "#0b1f3a") + band(568, 32, "#9b2335"),
)
add(
    code="ND", name="North Dakota", ink="dark", field="#e8f2fa", text="#0b1f3a",
    motifs=band(0, 16, "#0b1f3a")
    + '<path fill="#c4ddb7" d="M0 600 L0 555 C 400 535, 800 565, 1200 545 L 1200 600 Z"/>',
)
add(
    code="OH", name="Ohio", ink="dark", field="#fff8f4", text="#0b1f3a",
    motifs=sun(70, 70, 36, "#c41e3a") + band(580, 20, "#0b1f3a"),
)
add(
    code="OK", name="Oklahoma", ink="dark", field="#fff5eb", text="#0b1f3a",
    defs='<linearGradient id="ok-top" x1="0" y1="0" x2="0" y2="1">'
         '<stop offset="0" stop-color="#e07a2f"/><stop offset="1" stop-color="#fff5eb"/></linearGradient>',
    motifs='<rect x="0" y="0" width="1200" height="80" fill="url(#ok-top)"/>',
)
add(
    code="OR", name="Oregon", ink="dark", field="#e8d48b", text="#1b4332",
    motifs=pine(70, 592, "#1b4332", 0.8) + band(580, 20, "#1b4332"),
)
add(
    code="PA", name="Pennsylvania", ink="dark", field="#f0c14d", text="#0b1f3a",
    motifs=band(0, 18, "#0b1f3a") + band(582, 18, "#0b1f3a"),
)
add(
    code="RI", name="Rhode Island", ink="dark", field="#ffffff", text="#0b1f3a",
    motifs=band(118, 6, "#c9a227") + band(580, 20, "#0b1f3a"),
)
add(
    code="SC", name="South Carolina", ink="dark", field="#ffffff", text="#0b1f3a",
    motifs=band(0, 16, "#1b4332") + band(572, 28, "#1b4332"),
)
add(
    code="SD", name="South Dakota", ink="dark", field="#f6edd4", text="#0b1f3a",
    motifs='<path fill="#cbb98a" d="M0 600 L0 550 C 260 530, 520 565, 780 540 C 960 525, 1100 555, 1200 545 L 1200 600 Z"/>',
)
add(
    code="TN", name="Tennessee", ink="dark", field="#ffffff", text="#0b1f3a",
    motifs=band(0, 18, "#9b2335") + band(582, 18, "#0b1f3a"),
)
add(
    code="TX", name="Texas", ink="dark", field="#ffffff", text="#0b1f3a",
    motifs=star(70, 70, 22, "#0b1f3a") + band(572, 28, "#9b2335"),
)
add(
    code="UT", name="Utah", ink="dark", field="#f4d3b0", text="#4a2c12",
    motifs=mesa(40, 600, 220, 50, "#c26a3a") + mesa(200, 600, 260, 62, "#a85a2e")
    + mesa(900, 600, 280, 55, "#c26a3a"),
)
add(
    code="VT", name="Vermont", ink="dark", field="#f4f7f4", text="#1b4332",
    motifs=band(0, 28, "#1b4332") + band(572, 28, "#1b4332") + pine(1130, 592, "#1b4332", 0.75),
)
add(
    code="VA", name="Virginia", ink="dark", field="#ffffff", text="#0b1f3a",
    motifs=band(118, 5, "#9b2335") + band(580, 20, "#0b1f3a"),
)
add(
    code="WA", name="Washington", ink="dark", field="#eef6fb", text="#1b4332",
    motifs=mountains("80,600 300,515 520,600", "#c5d6e4")
    + mountains("700,600 900,510 1100,600", "#b7cdda"),
)
add(
    code="WV", name="West Virginia", ink="dark", field="#f7f4ef", text="#0b1f3a",
    motifs=band(118, 6, "#c9a227")
    + mountains("0,600 0,545 200,510 400,550 600,500 800,545 1000,515 1200,545 1200,600", "#5a6a4a"),
)
add(
    code="WI", name="Wisconsin", ink="dark", field="#ffffff", text="#b22222",
    motifs=band(0, 16, "#b22222") + band(584, 16, "#b22222"),
)
add(
    code="WY", name="Wyoming", ink="dark", field="#e8c547", text="#0b1f3a",
    motifs=mountains("0,600 0,545 180,510 340,550 500,500 700,545 900,508 1100,550 1200,525 1200,600", "#0b1f3a"),
)
add(
    code="DC", name="District of Columbia", ink="dark", field="#ffffff", text="#b22222",
    motifs=band(0, 22, "#b22222") + band(578, 22, "#b22222"),
)


def render(plate: dict) -> str:
    code = plate["code"]
    name = plate["name"]
    field = plate["field"]
    text = plate["text"]
    defs = plate.get("defs", "")
    fill = plate.get("field_fill", field)
    motifs = plate.get("motifs", "")
    fs, ls = name_style(name.upper())
    name_y = plate.get("name_y", 96)
    title = name
    label = f"{name} license plate background"
    clip = f"clip-{code.lower()}"
    defs_block = f"<defs><clipPath id=\"{clip}\"><rect x=\"0\" y=\"0\" width=\"1200\" height=\"600\" rx=\"48\" ry=\"48\"/></clipPath>{defs}</defs>"
    return f'''<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="600" viewBox="0 0 1200 600" role="img" aria-label="{label}">
  <title>{title}</title>
  {defs_block}
  <g clip-path="url(#{clip})">
    <rect x="0" y="0" width="1200" height="600" fill="{fill}"/>
    {motifs}
    <rect x="0" y="{LETTER_BAND_TOP}" width="1200" height="{LETTER_BAND_BOTTOM - LETTER_BAND_TOP}" fill="{field}" data-letter-band="true"/>
    <text x="600" y="{name_y}" text-anchor="middle" font-family="{FONT}" font-size="{fs}" font-weight="700" letter-spacing="{ls}" fill="{text}">{name.upper()}</text>
  </g>
  <rect x="10" y="10" width="1180" height="580" rx="40" ry="40" fill="none" stroke="rgba(0,0,0,0.22)" stroke-width="6"/>
  <rect x="22" y="22" width="1156" height="556" rx="32" ry="32" fill="none" stroke="rgba(255,255,255,0.35)" stroke-width="3"/>
</svg>
'''


def generic_svg() -> str:
    return f'''<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="600" viewBox="0 0 1200 600" role="img" aria-label="Plain license plate background">
  <title>License plate</title>
  <rect x="0" y="0" width="1200" height="600" rx="48" ry="48" fill="#d9d4c8"/>
  <rect x="0" y="170" width="1200" height="300" fill="#d9d4c8" data-letter-band="true"/>
  <rect x="10" y="10" width="1180" height="580" rx="40" ry="40" fill="none" stroke="rgba(0,0,0,0.22)" stroke-width="6"/>
  <rect x="22" y="22" width="1156" height="556" rx="32" ry="32" fill="none" stroke="rgba(255,255,255,0.4)" stroke-width="3"/>
</svg>
'''


def php_manifest() -> str:
    lines = [
        "<?php",
        "",
        "declare(strict_types=1);",
        "",
        "/*",
        " * Presentation-only catalog of plate backgrounds (50 states + DC).",
        " * ink: 'dark' letters on a light field, or 'light' letters on a dark field.",
        " * field: the calm center color, used as a CSS fallback behind the SVG.",
        " */",
        "",
        "return [",
    ]
    for p in PLATES:
        code, name, ink, field = p["code"], p["name"], p["ink"], p["field"]
        lines.append(
            f"    '{code}' => ['name' => '{name}', 'ink' => '{ink}', 'field' => '{field}'],"
        )
    lines.append("];")
    lines.append("")
    return "\n".join(lines)


def validate(path: Path) -> None:
    tree = ET.parse(path)
    root = tree.getroot()
    assert root.tag.endswith("svg"), path
    vb = root.attrib.get("viewBox", "")
    assert vb == "0 0 1200 600", (path, vb)
    xml = path.read_text()
    assert "<image" not in xml
    assert "xlink:href" not in xml
    assert "@font-face" not in xml
    assert "http://fonts" not in xml
    assert "https://fonts" not in xml


def main() -> None:
    OUT.mkdir(parents=True, exist_ok=True)
    written = []
    for p in PLATES:
        path = OUT / f"{p['code'].lower()}.svg"
        path.write_text(render(p), encoding="utf-8")
        validate(path)
        written.append(p["code"])
    generic = OUT / "generic.svg"
    generic.write_text(generic_svg(), encoding="utf-8")
    validate(generic)
    manifest = ROOT / "resources" / "plate-backgrounds.php"
    manifest.write_text(php_manifest(), encoding="utf-8")
    codes = [p["code"] for p in PLATES]
    assert len(codes) == 51, len(codes)
    assert len(set(codes)) == 51
    assert "DC" in codes
    print(f"wrote {len(written)} state/DC plates + generic.svg + manifest")
    print("codes:", " ".join(codes))


if __name__ == "__main__":
    main()
