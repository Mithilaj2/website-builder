"""Portfolio scenes. generate(out_dir, niche, primary, secondary, seed, logo_names) writes:
work-<slug>.svg, work-<slug>-2.svg, work-<slug>-3.svg (1200x900, cover and two details per project), cat-<slug>.svg (1000x1000),
hero.svg (1600x1000), about-1.svg (1000x850), about-2.svg (800x800), banner.svg (1600x500), cta.svg (1600x700),
team-1..4, client-1..3 (portraits) and logo-1..5 (client marks).

Drawings: photographs (travel scenes with people), buildings and floor plans, interiors, app and web mockups, user flows,
design-system sheets, code editors, posters, picture books, packaging, murals, film stills, brand boards, signage and ceramics."""
import random
from kit import *  # noqa: F401,F403
from business_images import logos
import real_estate_images as rei
import travel_images as tvi
import hotel_images as hti

from portfolio_content import NICHES as CONTENT

W, H = 1200, 900
PAPER = '#F6F3EE'
DARK = '#1C1D22'


def nest(body, vb, w, h):
    return f'<svg viewBox="{vb}" width="{w}" height="{h}" preserveAspectRatio="xMidYMid slice">{body}</svg>'


def shadow(cx, cy, rx, ry=26, op=.18):
    return f'<ellipse cx="{cx}" cy="{cy}" rx="{rx}" ry="{ry}" fill="#000" opacity="{op}"/>'


# ----------------------------------------------------------------------------- photographs

def couple(x, base, s, pal):
    return tvi.person(x - 30 * s, base, s, pal.P, SKINS[0], HAIR[0]) + tvi.person(x + 30 * s, base, s * .94, pal.S, SKINS[2], HAIR[1])


def family(x, base, s, pal):
    return ''.join(tvi.person(x + dx * s, base, s * k, c, SKINS[i % 6], HAIR[i % 5]) for i, (dx, k, c) in enumerate([(-120, 1, pal.P), (-40, .95, pal.S), (40, .62, pal.P2), (110, .5, pal.S2)]))


def photo(scene, subject, pal, seed, w=W, h=H):
    if scene == 'garden':
        body = rei.ROOMS['garden'](pal)
        if (w, h) != (W, H):
            body = nest(body, f'0 0 {W} {H}', w, h)
    else:
        body = tvi.SCENES[scene](w, h, pal, seed)
    base = h * .9
    if subject == 'couple':
        body += couple(w * .5, base, h / 300, pal)
    elif subject == 'family':
        body += family(w * .5, base, h / 330, pal)
    elif subject == 'portrait':
        body += figure(w * .5, h + 10, h / 560, SKINS[seed % 6], HAIR[seed % 5], pal.P, 'long')
    gid = f'vg{seed}{w}'
    return body + f'<defs><radialGradient id="{gid}" cx=".5" cy=".5" r=".75"><stop offset=".6" stop-color="#000" stop-opacity="0"/><stop offset="1" stop-color="#000" stop-opacity=".35"/></radialGradient></defs>' + rect(0, 0, w, h, f'url(#{gid})')


# ----------------------------------------------------------------------------- architecture

def arch(kind, mood, pal, seed):
    return rei.exterior(pal, kind, W, H, seed, dusk=(mood == 'dusk'), gid=f'ar{seed}{kind}')


def plan(n, pal, seed):
    rnd = random.Random(seed * 7 + n)
    ink = mix(pal.P, '#1B2A3A', .6)
    b = rect(0, 0, W, H, '#F4F1E8') + ''.join(f'<path d="M{x} 0 V{H}" stroke="{pal.P}" stroke-opacity=".07"/>' for x in range(0, W, 30)) + ''.join(f'<path d="M0 {y} H{W}" stroke="{pal.P}" stroke-opacity=".07"/>' for y in range(0, H, 30))
    x0, y0, pw, ph = 170, 140, 860, 600
    b += rect(x0, y0, pw, ph, 'none', 0, extra=f' stroke="{ink}" stroke-width="14"')
    cols = [x0 + pw * t for t in sorted(rnd.sample([.3, .38, .45, .55, .62, .7], 2))]
    rows = [y0 + ph * t for t in sorted(rnd.sample([.35, .45, .55, .65], 1))]
    for cx in cols:
        b += f'<path d="M{cx:.0f} {y0} V{y0+ph}" stroke="{ink}" stroke-width="8"/>'
    for ry in rows:
        b += f'<path d="M{x0} {ry:.0f} H{cols[0]:.0f} M{cols[1]:.0f} {ry:.0f} H{x0+pw}" stroke="{ink}" stroke-width="8"/>'
    court = (cols[0] + 40, y0 + 60, cols[1] - cols[0] - 80, ph - 120)
    b += rect(*court, mix(pal.S, '#fff', .7), 8) + tree(court[0] + court[2] / 2, court[1] + court[3] * .65, 1.1, mix(pal.S, '#4E7A4A', .5), '#3E6A3A')
    for (dx, dy) in [(x0 + 60, y0 + ph - 8), (cols[1] + 80, y0 - 6), (x0 + pw - 140, rows[0] - 4)]:
        b += rect(dx, dy - 4, 70, 16, '#F4F1E8') + f'<path d="M{dx} {dy+4} a70 70 0 0 1 70 -70" stroke="{ink}" stroke-width="2" fill="none"/>'
    for i, (lx, ly, t) in enumerate([(x0 + 40, y0 + 50, 'LIVING'), (cols[1] + 30, y0 + 50, 'KITCHEN'), (cols[1] + 30, rows[0] + 50, 'BEDROOM'), (court[0] + 20, court[1] + 40, 'COURT')]):
        b += text(lx, ly, t, 20, ink, 700)
    b += text(x0, y0 + ph + 70, f'GROUND FLOOR PLAN · SHEET A-0{n}', 22, ink, 700) + f'<path d="M{x0+pw-140} {y0+ph+60} h120" stroke="{ink}" stroke-width="4"/>' + text(x0 + pw - 140, y0 + ph + 90, '0   5   10 m', 16, ink, 600)
    b += circle(x0 + pw + 70, y0 + 40, 30, 'none') + f'<path d="M{x0+pw+70} {y0+10} l-14 40 h28Z" fill="{pal.S}"/>' + text(x0 + pw + 62, y0 + 100, 'N', 22, ink, 800)
    return b


def interior(key, pal, seed):
    if key in rei.ROOMS:
        return rei.ROOMS[key](pal)
    return hti.room(key, pal, 'beach', seed)


# ----------------------------------------------------------------------------- screens

def ui_rows(x, y, w, n, pal, gap=64, seed=1):
    rnd = random.Random(seed)
    out = ''
    for i in range(n):
        yy = y + i * gap
        out += circle(x + 24, yy + 24, 20, [pal.P3, pal.S3, pal.P4][i % 3]) + rect(x + 58, yy + 10, w * rnd.uniform(.35, .6), 12, '#2B2D33', 6, .8) + rect(x + 58, yy + 32, w * rnd.uniform(.2, .4), 10, '#9AA0A8', 5)
        out += rect(x + w - 70, yy + 14, 60, 18, pal.S if i == 0 else '#E6E8EC', 9)
    return out


def phone(x, y, s, pal, kind, seed, rot=0):
    w, h = 300 * s, 620 * s
    sc = f'<g transform="translate({x} {y}) rotate({rot}) scale({s})">'
    b = rect(-12, -12, 324, 644, '#16171B', 48) + rect(0, 0, 300, 620, '#FFFFFF', 38) + rect(110, 12, 80, 18, '#16171B', 9)
    if kind == 1:  # investing / chart
        b += rect(20, 50, 260, 150, pal.P, 22) + text(40, 100, '₹24,580', 34, '#fff', 800) + text(40, 130, '+12.4% this year', 15, '#fff', 600, op=.8)
        b += f'<path d="M40 180 L90 160 L130 170 L180 130 L220 140 L260 100" stroke="{pal.S}" stroke-width="5" fill="none" stroke-linecap="round"/>'
        b += ui_rows(20, 230, 260, 4, pal, 70, seed) + rect(20, 540, 260, 54, pal.S, 27) + text(150, 575, 'Start investing', 18, '#fff', 700, 'middle')
    elif kind == 2:  # health timeline
        b += text(24, 80, 'Today', 30, '#1B1C20', 800) + ''.join(rect(24, 110 + i * 110, 252, 92, [pal.P4, pal.S3, pal.P4, pal.S3][i], 18) + circle(60, 156 + i * 110, 20, [pal.P, pal.S, pal.P2, pal.S][i]) + rect(94, 138 + i * 110, 150, 12, '#2B2D33', 6, .8) + rect(94, 160 + i * 110, 100, 10, '#7C828C', 5) for i in range(4))
        b += rect(110, 560, 80, 40, pal.P, 20)
    elif kind == 3:  # jobs / voice
        b += rect(20, 50, 260, 60, '#F0F1F4', 30) + circle(250, 80, 22, pal.S) + text(44, 86, 'Search jobs…', 18, '#8A9099', 600)
        b += ''.join(rect(20, 140 + i * 120, 260, 104, '#FFFFFF', 18, extra=' stroke="#E3E5EA" stroke-width="2"') + rect(40, 160 + i * 120, 140, 14, '#2B2D33', 7, .85) + rect(40, 186 + i * 120, 90, 10, '#8A9099', 5) + rect(40, 210 + i * 120, 70, 22, pal.P4, 11) + rect(200, 196 + i * 120, 64, 32, pal.P, 16) for i in range(3))
        b += circle(150, 560, 38, pal.P) + rect(141, 538, 18, 30, '#fff', 9) + f'<path d="M134 560 a16 16 0 0 0 32 0" stroke="#fff" stroke-width="4" fill="none"/>'
    else:  # map / trips
        b += rect(0, 40, 300, 360, mix(pal.P4, '#E9EEF2', .5)) + ''.join(f'<path d="M{-20+i*70} 40 L{60+i*70} 400" stroke="#fff" stroke-width="10"/>' for i in range(6))
        b += f'<path d="M60 340 C120 260 160 300 230 120" stroke="{pal.P}" stroke-width="8" fill="none" stroke-linecap="round"/>' + circle(60, 340, 14, pal.S) + circle(230, 120, 14, pal.P)
        b += rect(0, 380, 300, 240, '#FFFFFF', 30) + ui_rows(20, 410, 260, 2, pal, 70, seed) + rect(20, 550, 260, 50, pal.P, 25)
    return sc + b + '</g>', (w, h)


def app(n, pal, seed):
    b = rect(0, 0, W, H, [pal.P4, pal.S3, mix(pal.P, '#fff', .82), PAPER][n % 4]) + circle(980, 160, 260, pal.P3, .5) + circle(160, 800, 220, pal.S3, .7)
    k = [(n - 1) % 4 + 1, n % 4 + 1, (n + 1) % 4 + 1]
    b += shadow(600, 830, 330, 30, .12)
    b += phone(250, 190, .95, pal, k[1], seed + 1, -6)[0] + phone(810, 190, .95, pal, k[2], seed + 2, 6)[0] + phone(450, 100, 1.08, pal, k[0], seed)[0]
    return b


def browser(x, y, w, h, pal, kind, seed, dark=False):
    bg = '#FFFFFF' if not dark else '#202229'
    b = rect(x, y, w, h, bg, 16, extra=' stroke="#D9DCE2" stroke-width="2"') + rect(x, y, w, 44, '#EEF0F3' if not dark else '#2B2E36', 16) + rect(x, y + 28, w, 16, '#EEF0F3' if not dark else '#2B2E36')
    b += ''.join(circle(x + 26 + i * 22, y + 22, 7, c) for i, c in enumerate(['#FF6159', '#FFBD2E', '#28C941'])) + rect(x + 110, y + 12, w * .45, 20, bg, 10)
    cx, cy, cw = x + 30, y + 70, w - 60
    rnd = random.Random(seed)
    if kind == 1:  # dashboard
        b += rect(x, y + 44, 170, h - 44, pal.P1 if not dark else '#17181D') + ''.join(rect(x + 24, y + 90 + i * 46, 120, 14, '#fff', 7, .5 if i else .95) for i in range(6))
        gx = x + 200
        b += ''.join(rect(gx + i * ((w - 230) / 3), y + 70, (w - 230) / 3 - 20, 90, [pal.P4, pal.S3, pal.P4][i], 14) + text(gx + 20 + i * ((w - 230) / 3), y + 130, ['1,248', '86%', '3.2h'][i], 30, '#1B1C20', 800) for i in range(3))
        b += rect(gx, y + 180, (w - 230) * .62, h - 220, '#F6F7F9', 14) + ''.join(rect(gx + 30 + i * 46, y + h - 60 - hh, 28, hh, pal.P if i % 3 else pal.S, 6) for i, hh in enumerate(rnd.sample(range(60, 220), 9)))
        b += rect(gx + (w - 230) * .64, y + 180, (w - 230) * .36 - 20, h - 220, '#F6F7F9', 14) + ui_rows(gx + (w - 230) * .64 + 14, y + 200, (w - 230) * .36 - 50, 4, pal, 62, seed)
    elif kind == 2:  # marketing
        b += rect(cx, cy, cw, 36, '#fff', 0) + rect(cx, cy + 8, 110, 20, pal.P, 10) + ''.join(rect(cx + cw - 360 + i * 80, cy + 12, 56, 12, '#9AA0A8', 6) for i in range(4))
        b += rect(cx, cy + 60, cw * .5, 34, '#1B1C20', 8, .9) + rect(cx, cy + 104, cw * .42, 34, '#1B1C20', 8, .9) + rect(cx, cy + 160, cw * .38, 14, '#8A9099', 7) + rect(cx, cy + 184, cw * .3, 14, '#8A9099', 7) + rect(cx, cy + 226, 160, 46, pal.S, 23)
        b += nest(tvi.SCENES[['city', 'beach', 'temple', 'lake'][seed % 4]](600, 450, Palette(pal.P, pal.S), seed), '0 0 600 450', cw * .42, h * .5).replace('<svg ', f'<svg x="{cx + cw * .56:.0f}" y="{cy + 56:.0f}" ', 1)
        b += ''.join(rect(cx + i * (cw / 3), cy + h * .62, cw / 3 - 20, h - (cy - y) - h * .62 - 30, [pal.P4, pal.S3, pal.P4][i], 14) for i in range(3))
    else:  # shop
        b += rect(cx, cy, cw, 36, '#fff') + rect(cx, cy + 8, 120, 20, pal.P, 10) + circle(cx + cw - 20, cy + 18, 14, pal.S)
        cols = 4
        tw = (cw - (cols - 1) * 20) / cols
        for i in range(cols * 2):
            tx, ty = cx + (i % cols) * (tw + 20), cy + 60 + (i // cols) * ((h - 150) / 2)
            th = (h - 150) / 2 - 20
            b += rect(tx, ty, tw, th * .66, [pal.P4, pal.S3, mix(pal.P, '#fff', .8), PAPER][i % 4], 12) + circle(tx + tw / 2, ty + th * .33, th * .18, [pal.P, pal.S, pal.P2, pal.S2][i % 4], .85)
            b += rect(tx, ty + th * .72, tw * .7, 12, '#2B2D33', 6, .85) + rect(tx, ty + th * .72 + 22, tw * .35, 12, pal.S, 6)
    return b


def web(n, pal, seed):
    b = rect(0, 0, W, H, [PAPER, pal.P4, pal.S3][n % 3]) + dots(60, 60, 300, 200, pal.P2, 24, 3, .4)
    b += shadow(600, 820, 470, 30, .12) + browser(110, 110, 980, 680, pal, n, seed)
    if n != 1:
        b += phone(940, 420, .62, pal, (n % 4) + 1, seed)[0]
    return b


def flow(n, pal, seed):
    b = rect(0, 0, W, H, '#F3F4F6') + ''.join(f'<circle cx="{x}" cy="{y}" r="2" fill="#C9CDD4"/>' for x in range(30, W, 40) for y in range(30, H, 40))
    xs = [120, 440, 760]
    for i, x in enumerate(xs):
        b += phone(x, 170 + (i % 2) * 60, .62, pal, (i + n) % 4 + 1, seed + i)[0]
        if i < 2:
            b += f'<path d="M{x+210} {370+(i%2)*60} C{x+260} {370} {x+280} {420} {x+310} {400-(i%2)*20}" stroke="{pal.S}" stroke-width="5" fill="none" stroke-dasharray="12 10"/>' + circle(x + 314, 400 - (i % 2) * 20, 10, pal.S)
    b += rect(120, 70, 300, 50, pal.P, 25) + text(270, 103, f'Flow {n} · Onboarding', 20, '#fff', 700, 'middle')
    return b + rect(820, 760, 260, 70, '#FFF6C9', 6) + text(840, 802, 'Move KYC after step 2', 18, '#5A4A10', 700)


def system(n, pal, seed):
    b = rect(0, 0, W, H, '#FFFFFF' if n == 1 else '#F5F6F8')
    b += text(70, 110, 'Components', 46, '#1B1C20', 800)
    for i, c in enumerate([pal.P, pal.P2, pal.P3, pal.S, pal.S2, '#1B1C20']):
        b += rect(70 + i * 120, 150, 100, 100, c, 16) + text(70 + i * 120, 280, ['500', '300', '100', 'Accent', 'Soft', 'Ink'][i], 16, '#5A606A', 700)
    b += rect(70, 330, 200, 56, pal.P, 28) + text(170, 366, 'Primary', 20, '#fff', 700, 'middle') + rect(290, 330, 200, 56, '#fff', 28, extra=f' stroke="{pal.P}" stroke-width="3"') + text(390, 366, 'Secondary', 20, pal.P, 700, 'middle')
    b += rect(510, 330, 56, 56, pal.S3, 28) + text(538, 368, '+', 30, pal.S, 800, 'middle')
    b += rect(70, 420, 420, 60, '#fff', 12, extra=' stroke="#D5D9E0" stroke-width="2"') + text(92, 458, 'Email address', 18, '#8A9099', 600) + rect(70, 500, 420, 60, '#fff', 12, extra=f' stroke="{pal.P}" stroke-width="3"') + text(92, 538, 'Phone number', 18, '#2B2D33', 600)
    b += rect(70, 590, 90, 48, pal.P, 24) + circle(136, 614, 18, '#fff') + rect(180, 590, 90, 48, '#D5D9E0', 24) + circle(204, 614, 18, '#fff')
    b += rect(300, 590, 34, 34, pal.P, 8) + f'<path d="M308 606 l8 8 l14 -16" stroke="#fff" stroke-width="4" fill="none"/>' + rect(350, 590, 34, 34, '#fff', 8, extra=' stroke="#C3C8D0" stroke-width="3"')
    b += rect(650, 150, 480, 560, '#fff', 20, extra=' stroke="#E3E6EB" stroke-width="2"') + ''.join(text(690, 230 + i * 92, t, sz, '#1B1C20', wt) for i, (t, sz, wt) in enumerate([('Display 48', 48, 800), ('Heading 32', 32, 800), ('Title 24', 24, 700), ('Body 18 — clear and kind', 18, 500), ('Caption 14', 14, 600)]))
    return b + ui_rows(70, 680, 520, 2, pal, 70, seed)


def code(n, pal, seed):
    rnd = random.Random(seed + n)
    b = rect(0, 0, W, H, [pal.P1, DARK, mix(pal.P, '#0E1014', .7)][n % 3]) + dots(40, 40, 400, 300, '#fff', 30, 2, .08)
    x, y, w, h = 120, 110, 900, 600
    b += rect(x, y, w, h, '#1E2028', 16) + rect(x, y, w, 44, '#2A2D37', 16) + rect(x, y + 28, w, 16, '#2A2D37') + ''.join(circle(x + 26 + i * 22, y + 22, 7, c) for i, c in enumerate(['#FF6159', '#FFBD2E', '#28C941']))
    b += rect(x, y + 44, 190, h - 44, '#191B22') + ''.join(rect(x + 24, y + 80 + i * 34, rnd.randint(70, 140), 12, '#8C93A3', 6, .45 if i != 3 else .9) for i in range(12))
    colors = [pal.S2, '#7FD1B9', '#F2C46D', '#9DB4FF', '#E88AA6', '#C9CDD6']
    for i in range(15):
        ind = rnd.choice([0, 0, 1, 1, 2])
        lx = x + 230 + ind * 30
        b += text(x + 205, y + 92 + i * 34, str(i + 1), 13, '#5C6272', 600)
        xx = lx
        for _ in range(rnd.randint(1, 4)):
            ww = rnd.randint(40, 150)
            b += rect(xx, y + 80 + i * 34, ww, 13, rnd.choice(colors), 6, .85)
            xx += ww + 12
    b += rect(x + 520, y + h - 170, 420, 210, '#0F1014', 14, extra=' stroke="#2F333E" stroke-width="2"') + text(x + 545, y + h - 125, '$ npm run build', 18, '#7FD1B9', 700) + text(x + 545, y + h - 90, '✓ built in 2.4s', 18, '#C9CDD6', 600) + text(x + 545, y + h - 55, '✓ 142 tests passed', 18, '#C9CDD6', 600) + rect(x + 545, y + h - 30, 14, 22, '#C9CDD6')
    return b


# ----------------------------------------------------------------------------- print, paint and objects

def poster_art(n, pal, w, h, seed):
    rnd = random.Random(seed * 3 + n)
    if n == 1:  # sunrise hills
        b = rect(0, 0, w, h, pal.S3) + circle(w * .5, h * .42, w * .26, pal.S) + ''.join(f'<path d="M0 {h*(.55+i*.1)} Q{w*.3} {h*(.45+i*.1)} {w*.6} {h*(.56+i*.1)} T{w} {h*(.52+i*.1)} V{h} H0Z" fill="{[pal.P2, pal.P, pal.P1][i]}"/>' for i in range(3))
    elif n == 2:  # street to the sea
        b = rect(0, 0, w, h, pal.P3) + rect(0, h * .62, w, h * .38, pal.P) + ''.join(rect(i * w / 6, h * (.25 + rnd.random() * .15), w / 6 - 6, h * .45, [pal.S, pal.S2, '#fff', pal.P2][i % 4]) for i in range(6))
        b += ''.join(rect(i * w / 6 + 14, h * .4 + k * 50, w / 6 - 34, 26, pal.P1, 4, .7) for i in range(6) for k in range(2)) + circle(w * .8, h * .14, w * .08, '#fff')
    elif n == 3:  # bold shapes
        b = rect(0, 0, w, h, pal.P) + circle(w * .35, h * .35, w * .3, pal.S) + rect(w * .45, h * .45, w * .45, h * .4, pal.P3) + f'<path d="M0 {h} L{w*.5} {h*.55} L{w} {h}Z" fill="{pal.P1}"/>'
    else:  # pattern
        b = rect(0, 0, w, h, PAPER) + ''.join(circle(x, y, 22, [pal.P, pal.S, pal.P2][(x // 70 + y // 70) % 3], .9) for x in range(35, int(w), 70) for y in range(35, int(h * .7), 70))
        b += rect(0, h * .72, w, h * .28, pal.P1)
    return b


def poster(n, pal, seed):
    wall = [PAPER, '#EDE7DD', mix(pal.P, '#fff', .85), '#F1EFEA'][n % 4]
    b = rect(0, 0, W, H, wall) + rect(0, H * .82, W, H * .18, mix(wall, '#000', .08))
    pw, ph = 420, 580
    x, y = (W - pw) / 2, 80
    b += rect(x - 18, y - 18, pw + 36, ph + 36, '#1E1E1E') + rect(x - 4, y - 4, pw + 8, ph + 8, '#fff')
    b += f'<svg x="{x}" y="{y}" width="{pw}" height="{ph}">{poster_art(n, pal, pw, ph, seed)}' + rect(30, ph - 110, pw - 60, 26, '#fff', 4, .9) + rect(30, ph - 70, pw * .4, 18, '#fff', 4, .7) + '</svg>'
    b += plant(160, H * .86, 1.5, pal.S, '#4E8A4C', '#3B6E3A') + rect(860, H * .62, 200, 14, '#7A5A3E') + rect(880, H * .62 - 90, 40, 90, pal.S2, 6) + rect(930, H * .62 - 70, 30, 70, pal.P2, 6)
    return b


def book(n, pal, seed):
    b = rect(0, 0, W, H, mix(pal.S, '#fff', .82)) + rect(0, H * .78, W, H * .22, '#C9A47E')
    if n == 1:  # open spread
        b += shadow(600, 760, 470, 30, .2) + f'<path d="M120 160 Q360 130 600 170 V760 Q360 720 120 750Z" fill="#FFFDF8"/><path d="M600 170 Q840 130 1080 160 V750 Q840 720 600 760Z" fill="#FFFDF8"/>'
        b += f'<svg x="140" y="180" width="440" height="540">{poster_art(1, pal, 440, 540, seed)}</svg>' + f'<svg x="620" y="180" width="440" height="540">{poster_art(4, pal, 440, 540, seed)}</svg>'
        b += f'<g transform="translate(300 600) scale(1.1)"><ellipse cx="0" cy="0" rx="70" ry="50" fill="#9AA3B2"/><circle cx="-60" cy="-30" r="34" fill="#9AA3B2"/><path d="M-90 -20 q-30 40 -10 60" stroke="#9AA3B2" stroke-width="14" fill="none"/><circle cx="-66" cy="-36" r="5" fill="#222"/></g>'
        b += ''.join(f'<path d="M{700+i*40} {120+i*30} v24" stroke="{pal.P}" stroke-width="4" opacity=".6"/>' for i in range(8))
    else:  # standing covers
        for i, (x, c) in enumerate([(220, pal.P), (500, pal.S), (780, pal.P1)]):
            b += shadow(x + 110, 720, 140, 18, .2) + rect(x, 200 + i * 20, 220, 500 - i * 20, c, 6) + rect(x, 200 + i * 20, 18, 500 - i * 20, mix(c, '#000', .25), 4)
            b += f'<svg x="{x+30}" y="{240+i*20}" width="170" height="220">{poster_art((i + n) % 4 + 1, pal, 170, 220, seed + i)}</svg>' + rect(x + 30, 490 + i * 10, 150, 16, '#fff', 4, .9) + rect(x + 30, 520 + i * 10, 100, 12, '#fff', 4, .7)
    return b


def logo_mark(x, y, s, c, kind):
    if kind == 0:
        return circle(x, y, 60 * s, c) + circle(x, y, 26 * s, '#fff')
    if kind == 1:
        return f'<path d="M{x-60*s} {y+50*s} L{x} {y-60*s} L{x+60*s} {y+50*s}Z" fill="{c}"/>'
    return rect(x - 55 * s, y - 55 * s, 110 * s, 110 * s, c, 30 * s) + f'<path d="M{x-25*s} {y} h50" stroke="#fff" stroke-width="{12*s:.1f}" stroke-linecap="round"/>'


def pack_item(kind, x, base, s, pal, i=0):
    c, c2 = [(pal.P, pal.S), (pal.S, pal.P), (pal.P1, pal.S2), (pal.P2, pal.P1)][i % 4]
    if kind == 'box':
        w, h = 260 * s, 300 * s
        return shadow(x, base, w * .6, 16 * s) + rect(x - w / 2, base - h, w, h, c, 6) + f'<path d="M{x-w/2} {base-h} l{40*s} {-40*s} h{w} l{-40*s} {40*s}Z" fill="{mix(c, "#fff", .25)}"/><path d="M{x+w/2} {base-h} l{40*s} {-40*s} v{h} l{-40*s} {40*s}Z" fill="{mix(c, "#000", .2)}"/>' \
            + ''.join(circle(x - w / 2 + 40 * s + k * 60 * s, base - h + 70 * s + (k % 2) * 40 * s, 18 * s, c2, .8) for k in range(4)) + rect(x - w * .35, base - h * .42, w * .7, 50 * s, '#fff', 8, .95) + rect(x - w * .25, base - h * .42 + 18 * s, w * .5, 14 * s, c, 4)
    if kind == 'jar':
        w, h = 200 * s, 260 * s
        return shadow(x, base, w * .6, 14 * s) + rect(x - w / 2, base - h, w, h, '#E0A23A', 40 * s, .92) + rect(x - w / 2 - 6 * s, base - h - 50 * s, w + 12 * s, 60 * s, c, 12 * s) + rect(x - w * .4, base - h * .7, w * .8, h * .45, '#FFF8EA', 10 * s) + logo_mark(x, base - h * .5, .35 * s, c, 0)
    if kind == 'bag':
        w, h = 240 * s, 340 * s
        return shadow(x, base, w * .6, 14 * s) + f'<path d="M{x-w/2} {base} L{x-w/2+10*s} {base-h} H{x+w/2-10*s} L{x+w/2} {base}Z" fill="{c}"/>' + rect(x - w / 2 + 10 * s, base - h, w - 20 * s, 30 * s, mix(c, '#000', .15)) + circle(x, base - h * .5, 70 * s, c2) + text(x, base - h * .5 + 12 * s, 'MASA' if i % 2 == 0 else 'CHAI', 34 * s, '#fff', 800, 'middle')
    if kind == 'bottle':
        w, h = 140 * s, 360 * s
        return shadow(x, base, w * .7, 12 * s) + rect(x - w / 2, base - h, w, h, c, 30 * s) + rect(x - w * .2, base - h - 70 * s, w * .4, 80 * s, '#222', 8 * s) + rect(x - w * .4, base - h * .6, w * .8, h * .3, '#fff', 8 * s, .95) + rect(x - w * .25, base - h * .5, w * .5, 10 * s, c, 4)
    if kind == 'cup':
        w, h = 180 * s, 230 * s
        return shadow(x, base, w * .6, 12 * s) + f'<path d="M{x-w/2} {base-h} L{x-w*.38} {base} H{x+w*.38} L{x+w/2} {base-h}Z" fill="{c}"/>' + rect(x - w / 2 - 6 * s, base - h - 26 * s, w + 12 * s, 30 * s, '#fff', 8 * s) + circle(x, base - h * .5, 40 * s, '#fff') + logo_mark(x, base - h * .5, .3 * s, c2, 1)
    return ''


def pack(kind, pal, seed):
    b = rect(0, 0, W, H, mix(pal.P, '#fff', .86)) + rect(0, H * .74, W, H * .26, mix(pal.P, '#fff', .72)) + circle(1000, 160, 200, pal.S3, .7)
    if kind == 'set':
        b += pack_item('box', 300, 720, 1, pal, 0) + pack_item('bottle', 560, 720, 1, pal, 1) + pack_item('jar', 760, 720, 1, pal, 2) + pack_item('cup', 960, 720, 1, pal, 3)
    else:
        b += pack_item(kind, 380, 730, 1.3, pal, 0) + pack_item(kind, 760, 730, 1.15, pal, 1) + (pack_item(kind, 1030, 730, .8, pal, 2) if kind != 'box' else '')
    return b


def mural(n, pal, seed):
    b = rect(0, 0, W, H, '#C9B9A6') + rect(0, H * .8, W, H * .2, '#8E8A84') + ''.join(rect(0, y, W, 2, '#000', 0, .05) for y in range(0, int(H * .8), 40))
    mw, mh = W - 120, H * .66
    art = poster_art(1 if n == 1 else 3, pal, mw, mh, seed)
    if n == 1:
        art += ''.join(f'<g transform="translate({120+i*190} {mh*.75})"><ellipse rx="60" ry="26" fill="{[pal.S, "#fff", pal.P2, pal.S2, "#fff"][i]}"/><path d="M50 0 l40 -24 v48Z" fill="{[pal.S, "#fff", pal.P2, pal.S2, "#fff"][i]}"/><circle cx="-30" cy="-6" r="6" fill="#222"/></g>' for i in range(5))
    b += f'<svg x="60" y="50" width="{mw}" height="{mh}">{art}</svg>'
    b += f'<g stroke="#6B4B2E" stroke-width="10"><path d="M880 {H*.82} L940 {H*.36}"/><path d="M980 {H*.82} L1020 {H*.36}"/></g>' + ''.join(f'<path d="M{884+k*8} {H*.78-k*60} H{984+k*5}" stroke="#6B4B2E" stroke-width="8"/>' for k in range(7))
    b += tvi.person(780, H * .84, 1.6, pal.S, SKINS[3], HAIR[1]) + rect(700, H * .82, 60, 40, pal.P, 6)
    return b


def film(scene, pal, seed):
    b = tvi.SCENES[scene](W, H, pal, seed, 'dusk') if scene not in ('camp',) else tvi.s_camp(W, H, pal, seed)
    b += rect(0, 0, W, 110, '#000') + rect(0, H - 110, W, 110, '#000')
    b += circle(600, 450, 64, '#000', .45) + f'<path d="M580 415 L640 450 L580 485Z" fill="#fff"/>'
    b += circle(70, 55, 10, '#FF3B30') + text(92, 63, 'REC', 22, '#fff', 800) + text(W - 60, H - 45, f'00:0{seed % 9}:{12 + seed % 40:02d}:08', 24, '#fff', 700, 'end')
    return b + ''.join(rect(40 + i * 24, H - 62, 14, 22, '#fff', 2, .5) for i in range(8))


def brand(n, pal, seed):
    b = rect(0, 0, W, H, '#ECE9E4')
    g = 24
    cells = [(g, g, 560, 520), (g * 2 + 560, g, 592, 250), (g * 2 + 560, g * 2 + 250, 290, 246), (g * 3 + 850, g * 2 + 250, 278, 246), (g, g * 2 + 520, 560, 310), (g * 2 + 560, g * 3 + 496, 592, 334)]
    fills = [pal.P, '#FFFFFF', pal.S, '#1C1D22', PAPER, pal.P3]
    for (x, y, w, h), f in zip(cells, fills):
        b += rect(x, y, w, h, f, 18)
    x, y, w, h = cells[0]
    b += logo_mark(x + w / 2, y + h / 2 - 30, 1.4, '#fff', n % 3) + rect(x + w / 2 - 120, y + h / 2 + 90, 240, 22, '#fff', 6)
    x, y, w, h = cells[1]
    b += text(x + 40, y + 160, 'Aa', 120, '#1C1D22', 800) + ''.join(rect(x + 260, y + 70 + i * 40, 280 - i * 60, 16, '#1C1D22', 6, .8 - i * .2) for i in range(4))
    x, y, w, h = cells[2]
    b += ''.join(circle(x + 60 + (i % 3) * 85, y + 70 + (i // 3) * 100, 30, ['#fff', pal.P, pal.S2][i % 3], .9) for i in range(6))
    x, y, w, h = cells[3]
    b += logo_mark(x + w / 2, y + h / 2, .9, pal.S, n % 3)
    x, y, w, h = cells[4]
    b += rect(x + 60, y + 60, 300, 180, '#fff', 10) + logo_mark(x + 120, y + 120, .4, pal.P, n % 3) + rect(x + 170, y + 110, 150, 14, '#1C1D22', 6) + rect(x + 90, y + 190, 200, 10, '#8A9099', 5) + rect(x + 260, y + 90, 200, 120, pal.P, 10, .9)
    x, y, w, h = cells[5]
    b += ''.join(f'<path d="M{x+i*50} {y+h} L{x+i*50+120} {y}" stroke="{pal.P}" stroke-width="16" opacity=".35"/>' for i in range(14) if x + i * 50 + 120 < x + w + 60)
    return b


def sign(n, pal, seed):
    b = rect(0, 0, W, H, '#F2EEE7') + rect(0, H * .8, W, H * .2, '#B9AFA2') + rect(140, 220, 920, 500, '#FFFFFF') + rect(140, 220, 920, 110, pal.P)
    b += logo_mark(240, 275, .4, '#fff', 2) + text(300, 292, 'PINNACLE', 46, '#fff', 800) + rect(190, 380, 380, 300, rei.GLASS, 4) + rect(630, 380, 380, 300, rei.GLASS2, 4)
    b += rect(820, 470, 120, 210, pal.S) + text(880, 600, '→', 50, '#fff', 800, 'middle') + plant(120, H * .82, 1.3, pal.S, '#4E8A4C', '#3B6E3A')
    return b


def vase(x, base, s, shape, glaze):
    shades = {'tall': f'M{x-40*s} {base} Q{x-90*s} {base-180*s} {x-30*s} {base-300*s} V{base-340*s} H{x+30*s} V{base-300*s} Q{x+90*s} {base-180*s} {x+40*s} {base}Z',
              'round': f'M{x-50*s} {base} Q{x-150*s} {base-120*s} {x-40*s} {base-220*s} H{x+40*s} Q{x+150*s} {base-120*s} {x+50*s} {base}Z',
              'bowl': f'M{x-130*s} {base-90*s} Q{x} {base+30*s} {x+130*s} {base-90*s}Z',
              'cup': f'M{x-55*s} {base-130*s} L{x-45*s} {base} H{x+45*s} L{x+55*s} {base-130*s}Z',
              'plate': f'M{x-170*s} {base-24*s} Q{x} {base+12*s} {x+170*s} {base-24*s} Q{x} {base-40*s} {x-170*s} {base-24*s}Z'}
    out = shadow(x, base + 4, 120 * s, 14 * s, .16) + f'<path d="{shades[shape]}" fill="{glaze}"/>'
    if shape in ('tall', 'round'):
        out += f'<path d="M{x-20*s} {base-40*s} q{-30*s} {-90*s} {-6*s} {-170*s}" stroke="#fff" stroke-width="{8*s:.1f}" opacity=".25" fill="none"/>'
    if shape == 'cup':
        out += f'<path d="M{x+52*s} {base-100*s} q{50*s} {10*s} {0*s} {70*s}" stroke="{glaze}" stroke-width="{14*s:.1f}" fill="none"/>'
    return out


def ceramic(n, pal, seed):
    glazes = [mix('#8FB9A8', pal.P, .2), '#5B3A29', '#B9A98A', '#F1EEE6', '#C47F55', mix(pal.S, '#8FB9A8', .4)]
    rnd = random.Random(seed + n)
    if n == 1:  # tableware on a table
        b = rect(0, 0, W, H, '#E9E3D8') + rect(0, H * .5, W, H * .5, '#B58A62') + rect(0, H * .5, W, 10, '#9A714E') + vase(980, 450, 1.1, 'tall', glazes[4])
        b += vase(330, 700, 2.1, 'plate', glazes[0]) + vase(330, 650, 1.35, 'bowl', glazes[3]) + vase(700, 760, 1.7, 'cup', glazes[1]) + vase(960, 800, 1.5, 'bowl', glazes[0]) + vase(560, 840, 1.2, 'cup', glazes[2])
    elif n == 2:  # vessels on plinths
        b = rect(0, 0, W, H, '#EFEBE4') + ''.join(rect(160 + i * 330, 560, 220, 340, ['#CFC6B8', '#C4BAAA', '#CFC6B8'][i]) for i in range(3))
        b += vase(270, 560, 1.2, 'tall', glazes[3]) + vase(600, 560, 1.1, 'round', glazes[0]) + vase(930, 560, 1.3, 'tall', glazes[4])
    elif n == 3:  # gallery forms
        b = rect(0, 0, W, H, '#2A2724') + circle(600, 180, 380, '#FFE2B0', .08) + rect(0, H * .78, W, H * .22, '#3A3531')
        for i in range(5):
            x = 180 + i * 210
            b += vase(x, 720, .9 + rnd.random() * .7, 'tall' if i % 2 == 0 else 'round', glazes[[2, 1, 4, 2, 1][i]])
    else:  # studio shelf
        b = rect(0, 0, W, H, '#DCD3C5') + ''.join(rect(80, y, 1040, 22, '#8A6446') for y in (300, 560, 820))
        for row, y in enumerate((300, 560, 820)):
            for k in range(5):
                b += vase(170 + k * 210 + (row % 2) * 40, y, .55 + rnd.random() * .3, rnd.choice(['tall', 'round', 'cup', 'bowl']), rnd.choice(glazes))
    return b


# ----------------------------------------------------------------------------- dispatch

def draw(art, pal, seed):
    kind, arg = art[0], art[1] if len(art) > 1 else None
    if kind == 'photo':
        return photo(arg, art[2], pal, seed)
    return {'arch': lambda: arch(arg, art[2], pal, seed), 'plan': lambda: plan(arg, pal, seed), 'interior': lambda: interior(arg, pal, seed),
            'app': lambda: app(arg, pal, seed), 'web': lambda: web(arg, pal, seed), 'flow': lambda: flow(arg, pal, seed), 'system': lambda: system(arg, pal, seed),
            'code': lambda: code(arg, pal, seed), 'poster': lambda: poster(arg, pal, seed), 'book': lambda: book(arg, pal, seed), 'pack': lambda: pack(arg, pal, seed),
            'mural': lambda: mural(arg, pal, seed), 'film': lambda: film(arg, pal, seed), 'brand': lambda: brand(arg, pal, seed), 'sign': lambda: sign(arg, pal, seed),
            'ceramic': lambda: ceramic(arg, pal, seed)}[kind]()


LABELS = {'photo': 'Photograph', 'arch': 'Building', 'plan': 'Floor plan', 'interior': 'Interior', 'app': 'App screens', 'web': 'Website', 'flow': 'User flow',
          'system': 'Design system components', 'code': 'Code editor', 'poster': 'Poster', 'book': 'Picture book', 'pack': 'Packaging', 'mural': 'Mural',
          'film': 'Film still', 'brand': 'Brand identity board', 'sign': 'Signage', 'ceramic': 'Ceramics'}


def banner(pal, seed):
    b = rect(0, 0, 1600, 500, pal.INK) + ''.join(f'<path d="M{i*80} 0 V500" stroke="#fff" stroke-opacity=".05"/>' for i in range(21))
    return b + circle(1360, 110, 240, pal.P, .55) + circle(220, 540, 230, pal.S, .4) + rect(980, 300, 260, 260, pal.S, 40, .35)


def generate(out_dir, niche, primary, secondary, seed=1, logo_names=None):
    cv = Canvas(out_dir)
    pal = Palette(primary, secondary)
    c = CONTENT[niche]
    for i, p in enumerate(c['projects']):
        label = f'{p["title"]} — {LABELS[p["art"][0]].lower()}'
        cv.save(f'work-{p["slug"]}.svg', W, H, draw(p['art'], pal, seed + i), label)
        for k, d in enumerate(p['details']):
            cv.save(f'work-{p["slug"]}-{k+2}.svg', W, H, draw(d, pal, seed + i + 10 * (k + 1)), f'{p["title"]} — {LABELS[d[0]].lower()}')
    for i, k in enumerate(c['categories']):
        cv.save(f'cat-{k["slug"]}.svg', 1000, 1000, nest(draw(k['art'], pal, seed + 30 + i), '150 0 900 900', 1000, 1000), k['name'])
    cv.save('hero.svg', 1600, 1000, nest(draw(c['hero_art'], pal, seed), '0 75 1200 750', 1600, 1000), c['hero']['heading'])
    cv.save('about-1.svg', 1000, 850, nest(draw(c['studio_art'], pal, seed + 3), '100 25 1000 850', 1000, 850), 'Inside the studio')
    cv.save('about-2.svg', 800, 800, nest(draw(c['projects'][1]['art'], pal, seed + 1), '150 0 900 900', 800, 800), c['projects'][1]['title'])
    cv.save('banner.svg', 1600, 500, banner(pal, seed), 'Decorative banner')
    cv.save('cta.svg', 1600, 700, nest(draw(c['projects'][0]['art'], pal, seed + 7), '0 140 1200 525', 1600, 700), 'Recent work')
    for i in range(4):
        portrait(cv, f'team-{i+1}.svg', pal, SKINS[(i * 2 + seed) % 6], HAIR[i % 5], [pal.P, pal.INK, pal.S, pal.P2][i], ['short', 'bun', 'grey', 'long'][i], i + seed)
    for i in range(3):
        portrait(cv, f'client-{i+1}.svg', pal, SKINS[(i * 3 + seed) % 6], HAIR[(i + 1) % 5], [pal.S, pal.P2, pal.P][i], ['long', 'short', 'bun'][i], i + 1, 400, 400)
    logos(cv, pal, logo_names or c['clients'])
