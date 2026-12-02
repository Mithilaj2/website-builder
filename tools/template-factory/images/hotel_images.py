"""Hotel scenes. generate(out_dir, niche, primary, secondary, seed, logo_names) writes:
room-<slug>.svg (1200x900, one per room type), cat-<slug>.svg (1000x1000), amen-<key>.svg (1200x900 amenities),
hero.svg (1600x1000), about-1.svg (1000x850), about-2.svg (800x800), banner.svg (1600x500), cta.svg (1600x700),
host-1..4, guest-1..3 and award-1..4."""
import random
from kit import *  # noqa: F401,F403
from business_images import logos
import real_estate_images as rei
import travel_images as tvi

from hotel_content import NICHES as CONTENT

W, H = 1200, 900
LINEN = '#FBF8F2'
WOOD = '#8A5A3B'
WOOD2 = '#6E4630'


def headboard(x, y, w, h, c, style):
    if style == 'arch':
        return f'<path d="M{x} {y+h} V{y+w/2} a{w/2} {w/2} 0 0 1 {w} 0 V{y+h}Z" fill="{c}"/>'
    if style == 'panel':
        return rect(x, y, w, h, c, 14) + ''.join(rect(x + 20 + i * (w - 40) / 4, y + 20, (w - 40) / 4 - 12, h - 40, mix(c, '#fff', .12), 8) for i in range(4))
    return rect(x, y, w, h, c, 24)


def bed(x, y, w, pal, cover, pillow='#F4F1EC', head=None, style='plain'):
    out = headboard(x - 20, y - 190, w + 40, 230, head or pal.P1, style)
    out += rect(x, y, w, 150, LINEN, 18) + rect(x, y + 70, w, 80, cover, 10) + rect(x - 10, y + 140, w + 20, 40, mix(cover, '#000', .2), 8)
    pw = (w - 60) / 2
    out += rect(x + 20, y - 40, pw, 70, pillow, 26) + rect(x + 40 + pw, y - 40, pw, 70, pillow, 26)
    return out + rect(x + 20, y + 40, w - 40, 26, mix(cover, '#fff', .35), 8)


def lamp(x, y, c):
    return rect(x - 40, y, 80, 90, WOOD2, 8) + f'<path d="M{x-34} {y-90} h68 l-12 54 h-44Z" fill="{c}"/>' + rect(x - 3, y - 36, 6, 36, '#333') + circle(x, y - 60, 70, '#FFD98A', .14)


def window(x, y, w, h, pal, scene='mountains', seed=1):
    inner = tvi.SCENES[scene](int(w), int(h), pal, seed) if scene in tvi.SCENES else ''
    return rect(x - 16, y - 16, w + 32, h + 32, '#FFFFFF') + f'<svg x="{x}" y="{y}" width="{w}" height="{h}" viewBox="0 0 {int(w)} {int(h)}" preserveAspectRatio="xMidYMid slice">{inner}</svg>' + f'<path d="M{x+w/2} {y} V{y+h}" stroke="#fff" stroke-width="10"/>'


def room(style, pal, view='mountains', seed=1):
    wall = {'tent': '#EADCC2', 'dorm': mix(pal.S, '#fff', .75), 'cabin': '#C89A6A', 'cottage': '#E9DCC8'}.get(style, mix(pal.P, '#FFFFFF', .88))
    floor = {'tent': '#C9A97A', 'cabin': WOOD2}.get(style, '#B88A5E')
    b = rect(0, 0, W, H, wall) + rect(0, H * .68, W, H * .32, floor) + rect(0, H * .68 - 6, W, 10, mix(floor, '#000', .2))
    if style == 'tent':
        b += f'<path d="M0 0 L{W/2} 120 L{W} 0Z" fill="#D9C7A4"/>' + ''.join(f'<path d="M{W/2} 120 L{x} {H*.68}" stroke="#C4AE86" stroke-width="6"/>' for x in (0, 300, 900, W))
        b += window(840, 180, 260, 260, pal, view, seed) + bed(260, 500, 460, pal, pal.S, head=WOOD, style='plain') + lamp(170, 560, '#F2D7A0') + f'<ellipse cx="600" cy="840" rx="420" ry="50" fill="{pal.S2}" opacity=".7"/>'
    elif style == 'dorm':
        for i in range(3):
            x = 120 + i * 360
            b += rect(x, 180, 240, 440, WOOD, 8) + rect(x + 14, 230, 212, 80, LINEN, 10) + rect(x + 14, 270, 212, 40, [pal.P, pal.S, pal.P2][i], 6) + rect(x + 14, 470, 212, 80, LINEN, 10) + rect(x + 14, 510, 212, 40, [pal.S, pal.P2, pal.P][i], 6)
            b += rect(x + 220, 160, 10, 470, '#5A3A2A') + ''.join(rect(x + 214, 200 + k * 60, 22, 6, '#5A3A2A') for k in range(7))
        b += ''.join(rect(140 + i * 140, 660, 110, 120, '#5A6B7A', 8) for i in range(7)) + ''.join(circle(195 + i * 140, 700, 8, '#E9C46A') for i in range(7))
    elif style == 'cabin':
        b = rect(0, 0, W, H, '#7A4E2E') + ''.join(f'<path d="M0 {i*60} H{W}" stroke="#5A3820" stroke-width="5"/>' for i in range(16)) + rect(0, H * .72, W, H * .28, '#5A3820')
        b += window(160, 160, 360, 260, pal, view, seed) + bed(520, 520, 440, pal, pal.S, head='#5A3820', style='panel') + lamp(1060, 580, '#F2D7A0')
    elif style == 'suite':
        b += window(80, 120, 420, 340, pal, view, seed) + rect(560, 420, 440, 110, pal.P, 26) + rect(540, 380, 480, 70, pal.P1, 26) + rect(600, 400, 100, 60, pal.S2, 18) + rect(860, 400, 100, 60, pal.S3, 18)
        b += f'<ellipse cx="780" cy="720" rx="260" ry="50" fill="{pal.S3}"/>' + rect(670, 620, 220, 24, WOOD2, 8) + plant(1120, 620, 1.1, pal.S, '#4E8A4C', '#3B6E3A')
        b += rect(620, 110, 320, 200, '#fff') + rect(634, 124, 292, 172, pal.P3) + circle(780, 210, 44, pal.S, .8)
    elif style == 'villa':
        b = tvi.sky_for(W, H, pal, 'day', f'vh{seed}') + rect(0, H * .55, W, H * .45, '#EDE6DA')
        b += rect(0, H * .3, W * .55, H * .32, rei.WALL) + rect(0, H * .28, W * .58, 18, pal.P1) + rect(40, H * .34, 260, 200, rei.GLASS) + rect(340, H * .34, 220, 200, rei.GLASS2)
        b += f'<path d="M620 560 L1180 560 L1180 860 L540 860Z" fill="#6CC4E0"/>' + ''.join(f'<path d="M{660+i*110} {640+(i%2)*80} q40 -14 80 0" stroke="#fff" stroke-width="5" fill="none" opacity=".7"/>' for i in range(5))
        b += rect(80, 640, 180, 34, '#fff', 14) + rect(300, 640, 180, 34, '#fff', 14) + tvi.palm(1140, 560, .9) + tvi.palm(560, 560, .6)
    elif style == 'houseboat':
        b = rect(0, 0, W, H, '#C9A26A') + ''.join(f'<path d="M0 {60+i*50} Q{W/2} {-40+i*50} {W} {60+i*50}" stroke="#A8824A" stroke-width="4" fill="none"/>' for i in range(8))
        b += rect(0, H * .7, W, H * .3, WOOD2) + window(760, 220, 340, 220, pal, 'backwaters', seed) + bed(170, 520, 460, pal, pal.S, head=WOOD, style='plain') + lamp(700, 580, '#F2D7A0')
    else:
        hs = {'twin': 'panel', 'king': 'arch' if seed % 2 else 'panel', 'cottage': 'plain'}.get(style, 'plain')
        b += window(820, 150, 300, 300, pal, view, seed)
        if style == 'twin':
            b += bed(90, 520, 300, pal, pal.S, head=pal.P1, style='plain') + bed(470, 520, 300, pal, pal.S, head=pal.P1, style='plain') + lamp(430, 590, '#F2D7A0')
        else:
            b += bed(200, 510, 480, pal, pal.S if style != 'cottage' else pal.P, head=pal.P1 if style != 'cottage' else WOOD, style=hs) + lamp(110, 580, '#F2D7A0') + lamp(770, 580, '#F2D7A0')
        b += f'<ellipse cx="460" cy="830" rx="420" ry="50" fill="{pal.S3}" opacity=".8"/>'
    return b


def amenity(key, pal, seed):
    if key == 'spa':
        b = rect(0, 0, W, H, mix(pal.S, '#F6EFE6', .75)) + rect(0, H * .7, W, H * .3, '#C9A47E') + rect(200, 520, 800, 90, LINEN, 30) + rect(220, 610, 20, 100, WOOD2) + rect(960, 610, 20, 100, WOOD2)
        b += ''.join(circle(260 + i * 60, 500, 14, ['#F2D7A0', '#E9C46A', '#F28B66'][i % 3]) for i in range(3)) + plant(100, 640, 1.2, pal.S, '#4E8A4C', '#3B6E3A') + plant(1100, 640, 1.2, pal.P, '#4E8A4C', '#3B6E3A')
        b += ''.join(circle(800 + i * 40, 500 - (i % 2) * 6, 22, '#9C9A94') for i in range(4)) + ''.join(rect(560 - 3, 300, 6, 60, '#F6E7C8') + circle(560, 296, 8, '#FFC966') for _ in range(1))
        return b + rect(380, 120, 440, 260, mix(pal.P, '#fff', .6), 200)
    if key == 'pool':
        return rei.room_pool(pal)
    if key == 'dining':
        b = rect(0, 0, W, H, mix(pal.P, '#FFF8EE', .85)) + rect(0, H * .7, W, H * .3, '#B88A5E')
        for i in range(3):
            x = 220 + i * 380
            b += f'<ellipse cx="{x}" cy="640" rx="150" ry="36" fill="{LINEN}"/>' + rect(x - 140, 640, 280, 60, LINEN) + rect(x - 8, 700, 16, 90, WOOD2) + rect(x - 200, 560, 60, 160, pal.P1, 14) + rect(x + 140, 560, 60, 160, pal.P1, 14)
            b += f'<path d="M{x} 0 V200" stroke="#333" stroke-width="3"/><path d="M{x-50} 250 Q{x} 180 {x+50} 250Z" fill="{pal.S}"/>' + circle(x, 256, 70, '#FFD98A', .16)
        return b
    if key == 'yoga':
        b = tvi.sky_for(W, H, pal, 'dawn', f'yg{seed}') + tvi.peaks(W, H * .58, H * .3, mix(pal.P, '#8C8F99', .5), '#F7FAFC', seed, 4) + rect(0, H * .62, W, H * .38, '#C9A47E')
        b += ''.join(rect(120 + i * 260, 700, 200, 40, [pal.S, pal.P2, pal.S2, pal.P][i], 10) for i in range(4))
        return b + ''.join(f'<g transform="translate({220+i*260} 700)"><circle cx="0" cy="-130" r="18" fill="{SKINS[i%6]}"/><path d="M-50 0 L0 -110 L50 0" stroke="{[pal.P, pal.S, pal.P1, pal.S2][i]}" stroke-width="22" fill="none" stroke-linecap="round"/><path d="M-60 -90 L60 -90" stroke="{SKINS[i%6]}" stroke-width="12" stroke-linecap="round"/></g>' for i in range(4))
    if key == 'bonfire':
        return tvi.s_camp(W, H, pal, seed)
    if key == 'lawn':
        b = tvi.sky_for(W, H, pal, 'dusk', f'ln{seed}') + rect(0, H * .55, W, H * .45, '#7DAA5A')
        b += f'<path d="M300 560 L600 330 L900 560Z" fill="#FBF6EC"/>' + rect(320, 560, 560, 180, '#FBF6EC') + ''.join(rect(340 + i * 100, 560, 8, 180, pal.S) for i in range(6))
        return b + ''.join(circle(120 + i * 90, 120 + 30 * (i % 2), 8, '#FFD98A') for i in range(12)) + ''.join(f'<ellipse cx="{180+i*220}" cy="800" rx="90" ry="20" fill="{LINEN}"/>' for i in range(5))
    if key == 'lobby':
        b = rect(0, 0, W, H, mix(pal.P, '#fff', .85)) + rect(0, H * .72, W, H * .28, '#D9CFC2') + ''.join(f'<path d="M{i*120} {H*.72} L{i*120-80} {H}" stroke="#C9BFB2" stroke-width="3"/>' for i in range(12))
        b += rect(380, 440, 440, 180, WOOD2, 10) + rect(360, 420, 480, 30, '#EFE6D8') + text(600, 380, 'RECEPTION', 34, pal.P1, 800, 'middle') + f'<path d="M600 0 V140" stroke="#888" stroke-width="3"/>' + circle(600, 180, 60, '#FFD98A', .3) + circle(600, 170, 30, '#F2D7A0')
        return b + plant(150, 660, 1.4, pal.S, '#4E8A4C', '#3B6E3A') + plant(1050, 660, 1.4, pal.P, '#4E8A4C', '#3B6E3A')
    if key == 'meeting':
        return rei.room_cabin(pal)
    if key == 'cafe':
        return rei.room_kitchen(pal)
    if key in tvi.SCENES:
        return tvi.SCENES[key](W, H, pal, seed)
    return rei.ROOMS[key](pal)


AMEN_LABELS = {'spa': 'The spa', 'pool': 'Swimming pool', 'dining': 'The restaurant', 'yoga': 'Sunrise yoga', 'bonfire': 'Bonfire under the stars', 'lawn': 'Wedding lawn',
               'lobby': 'The lobby', 'meeting': 'Meeting room', 'cafe': 'The café', 'garden': 'The gardens', 'balcony': 'Balcony view', 'bath': 'Bathroom'}


def exterior(c, pal, w, h, seed, gid='ex'):
    scene = c['scene']
    b = tvi.SCENES[scene](w, h, pal, seed)
    kind = c['building']
    if not kind:
        return b
    s = min(h * .5 / rei.SIZE[kind], w * .5 / rei.WIDTH[kind])
    return b + f'<g transform="translate({w*.5:.0f} {h*c.get("base", .8):.0f}) scale({s:.3f})">{rei.BUILDINGS[kind](pal, seed)}</g>'


def generate(out_dir, niche, primary, secondary, seed=1, logo_names=None):
    cv = Canvas(out_dir)
    pal = Palette(primary, secondary)
    c = CONTENT[niche]
    for i, r in enumerate(c['rooms']):
        cv.save(f'room-{r["slug"]}.svg', W, H, room(r['style'], pal, c['view'], seed + i), f'{r["title"]} interior')
    for i, k in enumerate(c['categories']):
        st = next(r['style'] for r in c['rooms'] if r['cat'] == k['slug'])
        cv.save(f'cat-{k["slug"]}.svg', 1000, 1000, f'<svg viewBox="150 0 900 900" width="1000" height="1000" preserveAspectRatio="xMidYMid slice">{room(st, pal, c["view"], seed + 20 + i)}</svg>', k['name'])
    for k in c['amenities']:
        cv.save(f'amen-{k}.svg', W, H, amenity(k, pal, seed), AMEN_LABELS.get(k, tvi.LABELS.get(k, k)))
    cv.save('hero.svg', 1600, 1000, exterior(c, pal, 1600, 1000, seed), c['hero_label'])
    cv.save('about-1.svg', 1000, 850, f'<svg viewBox="100 25 1000 850" width="1000" height="850">{amenity("lobby", pal, seed)}</svg>', 'The lobby')
    cv.save('about-2.svg', 800, 800, f'<svg viewBox="200 0 900 900" width="800" height="800" preserveAspectRatio="xMidYMid slice">{room(c["rooms"][0]["style"], pal, c["view"], seed)}</svg>', 'A guest room')
    cv.save('banner.svg', 1600, 500, exterior(c, pal, 1600, 500, seed + 3), 'Decorative banner')
    cv.save('cta.svg', 1600, 700, tvi.SCENES[c['scene']](1600, 700, pal, seed + 9, 'dusk') if c['scene'] not in ('camp',) else tvi.s_camp(1600, 700, pal, seed), 'Evening view')
    for i in range(4):
        portrait(cv, f'host-{i+1}.svg', pal, SKINS[(i * 2 + seed) % 6], HAIR[i % 5], [pal.P, pal.INK, pal.S, pal.P2][i], ['short', 'bun', 'grey', 'long'][i], i + seed)
    for i in range(3):
        portrait(cv, f'guest-{i+1}.svg', pal, SKINS[(i * 3 + seed) % 6], HAIR[(i + 1) % 5], [pal.S, pal.P2, pal.P][i], ['long', 'short', 'bun'][i], i + 1, 400, 400)
    logos(cv, pal, logo_names or c['awards'])
