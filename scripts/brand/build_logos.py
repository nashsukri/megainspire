"""
Build the Mega Inspire logo files from the traced mark (resources/js/lib/brandMark.js) and Montserrat outlines.

    pip install fonttools brotli
    npm ci                                    # provides the Montserrat font file
    python3 scripts/brand/build_logos.py      # writes public/images/brand/*.svg and public/favicon.svg

Typography measured from docs/brand/original-logo.jpg (source pixels):
  "MEGA INSPIRE"  Montserrat SemiBold, cap height 42 px, letter-spaced, baseline y=603
  pillars line    Montserrat Regular, cap height 16 px, pink bullets, baseline y=645 (order: Events, Entertainment, Education)
The horizontal lock-up places the mark beside the same one-line lettering.
Text is converted to outlines so the files look the same on devices without the font.
"""
import math
import re
from pathlib import Path

from fontTools.pens.boundsPen import BoundsPen
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from fontTools.ttLib import TTFont
from fontTools.varLib.instancer import instantiateVariableFont

ROOT = Path(__file__).resolve().parents[2]
FONT = ROOT / 'node_modules/@fontsource-variable/montserrat/files/montserrat-latin-wght-normal.woff2'
OUT = ROOT / 'public/images/brand'
BLACK, PINK, WHITE, GREY = '#000000', '#FF2B83', '#FFFFFF', '#C8C8CE'

marks = dict(re.findall(r"export const (MARK_\w+) = '([^']+)'", (ROOT / 'resources/js/lib/brandMark.js').read_text()))
INK_D, ACCENT_D = marks['MARK_INK'], marks['MARK_ACCENT']

_fonts = {}


def font(weight):
    if weight not in _fonts:
        f = instantiateVariableFont(TTFont(FONT), {'wght': weight})
        _fonts[weight] = (f.getGlyphSet(), f.getBestCmap(), f['hmtx'], f['head'].unitsPerEm)
    return _fonts[weight]


def layout(text, size, weight, tracking):
    """Glyph origins and the ink extent of `text` set from x=0."""
    gs, cmap, hmtx, upm = font(weight)
    k, x, placed, lo, hi = size / upm, 0.0, [], None, None
    for ch in text:
        name = cmap[ord(ch)]
        bp = BoundsPen(gs)
        gs[name].draw(bp)
        if bp.bounds:
            lo = x + bp.bounds[0] * k if lo is None else lo
            hi = x + bp.bounds[2] * k
        placed.append((name, x))
        x += hmtx[name][0] * k + tracking * size
    return placed, lo, hi


def text_path(text, size, weight, tracking, x, baseline):
    gs, _, _, upm = font(weight)
    k = size / upm
    pen = SVGPathPen(gs)
    for name, gx in layout(text, size, weight, tracking)[0]:
        gs[name].draw(TransformPen(pen, (k, 0, 0, -k, x + gx, baseline)))
    return pen.getCommands()


def fitted(text, size, weight, left, right, baseline):
    """Set `text` so its ink spans exactly left..right (solves the letter spacing)."""
    _, lo0, hi0 = layout(text, size, weight, 0)
    _, lo1, hi1 = layout(text, size, weight, 0.1)
    tracking = 0.1 * ((right - left) - (hi0 - lo0)) / ((hi1 - lo1) - (hi0 - lo0))
    _, lo, _ = layout(text, size, weight, tracking)
    return text_path(text, size, weight, tracking, left - lo, baseline)


def mark(ink, accent, x=0, y=0, scale=1.0):
    return (f'<g transform="translate({x:g} {y:g}) scale({scale:g})">'
            f'<path fill="{ink}" fill-rule="evenodd" d="{INK_D}"/>'
            f'<path fill="{accent}" fill-rule="evenodd" d="{ACCENT_D}"/></g>')


def svg(view, body, title='Mega Inspire'):
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{view}" role="img" aria-label="{title}">'
            f'<title>{title}</title>{body}</svg>\n')


def original(ink, word, accent, pillars_ink=None):
    """The supplied logo: mark, letter-spaced MEGA INSPIRE and (optionally) the pillars line."""
    body = mark(ink, accent, 45, 32, 4.7)
    body += f'<path fill="{word}" d="{fitted("MEGA", 60, 600, 37, 235.5, 603)}"/>'
    body += f'<path fill="{accent}" d="{fitted("INSPIRE", 60, 600, 273, 545.5, 603)}"/>'
    if pillars_ink is None:
        return svg('17 12 548 611', body)
    body += pillars_line(pillars_ink, accent)
    return svg('17 12 548 653', body)


PILLARS = ('Events', 'Entertainment', 'Education')  # order requested by Mega Inspire


def pillars_line(ink, accent, left=61, right=521.5, baseline=645, size=22.5, gap=48.5):
    """Pillar words with pink bullets, spread over the same width as in the original logo."""
    def width(t):
        return sum(layout(w, size, 400, t)[2] - layout(w, size, 400, t)[1] for w in PILLARS) + gap * (len(PILLARS) - 1)

    w0, w1 = width(0), width(0.1)
    tracking = 0.1 * ((right - left) - w0) / (w1 - w0)
    out, x = '', left
    for i, word in enumerate(PILLARS):
        _, lo, hi = layout(word, size, 400, tracking)
        out += f'<path fill="{ink}" d="{text_path(word, size, 400, tracking, x - lo, baseline)}"/>'
        x += hi - lo
        if i < len(PILLARS) - 1:
            out += f'<circle cx="{x + gap / 2:.1f}" cy="637.5" r="2.7" fill="{accent}"/>'
            x += gap
    return out


def horizontal(ink, word, accent):
    """Mark beside the original lettering: letter-spaced MEGA INSPIRE on one line (Montserrat SemiBold)."""
    size, tracking, left, baseline = 30, 0.10, 116, 60.5
    _, lo, hi = layout('MEGA', size, 600, tracking)
    mega = text_path('MEGA', size, 600, tracking, left - lo, baseline)
    gap = 0.63 * size  # word gap measured from the original logo
    x2 = left + (hi - lo) + gap
    _, lo2, hi2 = layout('INSPIRE', size, 600, tracking)
    inspire = text_path('INSPIRE', size, 600, tracking, x2 - lo2, baseline)
    width = x2 + (hi2 - lo2) + 4
    body = mark(ink, accent) + f'<path fill="{word}" d="{mega}"/><path fill="{accent}" d="{inspire}"/>'
    return svg(f'0 0 {width:.0f} 100', body)


def one_mark(ink, accent):
    """InspireONE symbol (100 x 100): the "i" of Inspire is also the 1 of ONE, in an open ring like the Mi mark."""
    def point(angle, r=42):
        return f'{50 + r * math.cos(math.radians(angle)):.2f} {50 + r * math.sin(math.radians(angle)):.2f}'

    return (f'<path fill="none" stroke="{ink}" stroke-width="8" d="M{point(-52)}A42 42 0 1 1 {point(-108)}"/>'
            f'<circle cx="57" cy="13" r="8.8" fill="{accent}"/>'
            f'<path fill="{accent}" d="M65.8 28V79H48.2V53L33 60V45L50 28Z"/>')


def one_horizontal(ink, accent):
    """Symbol beside the name: Inspire in SemiBold, ONE in ExtraBold."""
    size, left, baseline = 46, 116, 66
    _, lo, hi = layout('Inspire', size, 600, 0)
    x2 = left + (hi - lo) + 0.05 * size
    _, lo2, hi2 = layout('ONE', size, 800, 0.01)
    return svg(f'0 0 {x2 + hi2 - lo2 + 4:.0f} 100', one_mark(ink, accent)
               + f'<path fill="{ink}" d="{text_path("Inspire", size, 600, 0, left - lo, baseline)}"/>'
               + f'<path fill="{accent}" d="{text_path("ONE", size, 800, 0.01, x2 - lo2, baseline)}"/>', 'InspireONE')


def one_icon(radius, scale):
    """App icon: the symbol on black. Phones cut their own shape out of the square one."""
    offset = 50 - 50 * scale
    return svg('0 0 100 100', f'<rect width="100" height="100" rx="{radius}" fill="{BLACK}"/>'
               f'<g transform="translate({offset:g} {offset:g}) scale({scale:g})">{one_mark(WHITE, PINK)}</g>', 'InspireONE')


files = {
    'inspireone.svg': one_horizontal(BLACK, PINK),
    'inspireone-reverse.svg': one_horizontal(WHITE, PINK),
    'inspireone-mark.svg': svg('0 0 100 100', one_mark(BLACK, PINK), 'InspireONE'),
    'inspireone-favicon.svg': one_icon(22, 0.8),
    'inspireone-icon.svg': one_icon(0, 0.66),
    'logo-primary.svg': original(BLACK, BLACK, PINK, BLACK),
    'logo-primary-reverse.svg': original(WHITE, WHITE, PINK, GREY),
    'logo-stacked.svg': original(BLACK, BLACK, PINK),
    'logo-stacked-reverse.svg': original(WHITE, WHITE, PINK),
    'logo-horizontal.svg': horizontal(BLACK, BLACK, PINK),
    'logo-horizontal-reverse.svg': horizontal(WHITE, WHITE, PINK),
    'logo-horizontal-pink.svg': horizontal(WHITE, WHITE, WHITE),
    'logo-mark.svg': svg('0 0 100 100', mark(BLACK, PINK)),
    'logo-mark-reverse.svg': svg('0 0 100 100', mark(WHITE, PINK)),
}
OUT.mkdir(parents=True, exist_ok=True)
for name, content in files.items():
    (OUT / name).write_text(content)
    print(f'{name:32} {len(content):>6} bytes')

# Browser / app icon: reverse mark on a black rounded square (legible on light and dark tabs).
icon = ('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><rect width="100" height="100" rx="22" fill="#000000"/>'
        + mark(WHITE, PINK, 9, 9, 0.82) + '</svg>\n')
for target in (ROOT / 'public/favicon.svg', ROOT / 'public/images/logo-mark.svg'):
    target.write_text(icon)
print('favicon.svg, images/logo-mark.svg')
