"""Services scenes. generate(out_dir, niche, primary, secondary, seed, logo_names) writes:
svc-<slug>.svg (1200x900, one per service), cat-<slug>.svg (1000x1000), hero.svg (1600x1000), about-1.svg (1000x850), about-2.svg (800x800),
banner.svg (1600x500), cta.svg (1600x700), team-1..4, client-1..3 (portraits) and logo-1..5 (client marks).

Each scene is a background (a clean studio wall, a room, a garage, a lawn, a salon or a spa) with a few objects arranged on it:
tools, appliances, vehicles, pets, salon and spa furniture, IT equipment, party décor, moving boxes and marketing screens."""
import random
from kit import *  # noqa: F401,F403
from kit import truck as kit_truck, crate as kit_crate
from business_images import logos
import real_estate_images as rei
import travel_images as tvi
import hotel_images as hti
import portfolio_images as pfi

from services_content import NICHES as CONTENT

W, H = 1200, 900
INK = '#24252B'
STEEL = '#9AA3AE'
WOOD = '#A47149'


def sh(cx, cy, rx, ry=18, op=.16):
    return f'<ellipse cx="{cx:.0f}" cy="{cy:.0f}" rx="{rx:.0f}" ry="{ry:.0f}" fill="#000" opacity="{op}"/>'


def g(x, y, s, body):
    return f'<g transform="translate({x:.1f} {y:.1f}) scale({s:.3f})">{body}</g>'


# ----------------------------------------------------------------------------- backgrounds

def bg_studio(pal, seed):
    wall = mix(pal.P, '#FFFFFF', .88)
    return rect(0, 0, W, H, wall) + circle(W * .5, H * .48, 330, mix(pal.S if lum(pal.S) > .35 else pal.P, '#FFFFFF', .72)) + rect(0, H * .8, W, H * .2, mix(pal.P, '#FFFFFF', .74)) + rect(0, H * .8, W, 6, mix(pal.P, '#FFFFFF', .6)) + dots(70, 70, 240, 160, pal.P2, 26, 3, .35)


def bg_garage(pal, seed):
    b = rect(0, 0, W, H, '#D9DCE0') + rect(80, 90, 1040, 520, '#C3C8CE') + ''.join(rect(80, 90 + i * 40, 1040, 3, '#AEB4BB') for i in range(13))
    return b + rect(0, H * .72, W, H * .28, '#9EA4AA') + ''.join(f'<path d="M{x} {H*.72} l-60 {H*.28}" stroke="#F2C230" stroke-width="16"/>' for x in (180, 1020)) + rect(500, 40, 200, 34, pal.P, 6) + text(600, 64, 'SERVICE BAY', 18, '#fff', 800, 'middle')


def bg_salon(pal, seed):
    b = rect(0, 0, W, H, mix(pal.S, '#FFF8F2', .82)) + rect(0, H * .78, W, H * .22, '#D9C3AE') + ''.join(rect(i * 120, H * .78, 2, H * .22, '#C8B29C') for i in range(11))
    return b + rect(120, 170, 260, 14, WOOD) + ''.join(rect(140 + i * 50, 120, 30, 50, [pal.P, pal.S, '#fff', pal.P2][i % 4], 6) for i in range(4)) + plant(1100, H * .8, 1.3, pal.P, '#4E8A4C', '#3B6E3A')


def bg_spa(pal, seed):
    b = rect(0, 0, W, H, mix(pal.S, '#F6EFE6', .78)) + rect(0, H * .74, W, H * .26, '#C9A47E') + ''.join(rect(160 + i * 300, 0, 6, H * .74, '#000', 0, .04) for i in range(4))
    return b + plant(90, H * .78, 1.4, pal.S, '#4E8A4C', '#3B6E3A') + rect(860, 160, 220, 300, '#F4E9DA', 110) + rect(880, 180, 180, 260, mix(pal.P, '#fff', .7), 90)


def bg_lawn(pal, seed):
    return tvi.sky_for(W, H, pal, 'dusk' if seed % 2 else 'day', f'lw{seed}') + rect(0, H * .62, W, H * .38, '#7FA36A') + rect(0, H * .62, W, 10, '#6C8F58') \
        + tree(90, H * .64, 1.6, '#5E8A52', '#476F3D') + tree(1120, H * .64, 1.4, '#5E8A52', '#476F3D')


BG = {'studio': bg_studio, 'garage': bg_garage, 'salon': bg_salon, 'spa': bg_spa, 'lawn': bg_lawn}
FLOOR = {'studio': .86, 'garage': .9, 'salon': .9, 'spa': .88, 'lawn': .86}


def background(key, pal, seed):
    if key in BG:
        return BG[key](pal, seed), FLOOR[key]
    return rei.ROOMS[key](pal) + rect(0, 0, W, H, '#FFFFFF', 0, .12), .95


# ----------------------------------------------------------------------------- objects (drawn with the base at y=0, centred on x=0)

def o_vacuum(p):
    return sh(0, 0, 90) + rect(-70, -70, 120, 70, p.P, 30) + circle(-40, -6, 16, INK) + circle(30, -6, 16, INK) + f'<path d="M30 -60 L120 -300" stroke="{STEEL}" stroke-width="12"/>' + rect(100, -330, 50, 30, INK, 8)


def o_spray(p):
    return sh(0, 0, 40, 10) + rect(-34, -150, 68, 150, p.S, 18) + rect(-22, -190, 44, 44, '#fff', 6) + f'<path d="M-22 -180 h-40 v14 h40" fill="{INK}"/>' + rect(-26, -110, 52, 50, '#fff', 6, .85)


def o_sparkle(p):
    st = lambda x, y, r: f'<path d="M{x} {y-r} Q{x} {y} {x+r} {y} Q{x} {y} {x} {y+r} Q{x} {y} {x-r} {y} Q{x} {y} {x} {y-r}Z" fill="#FFD54A"/>'
    return st(0, -260, 40) + st(70, -180, 22) + st(-60, -150, 16)


def o_bucket(p):
    return sh(0, 0, 70) + f'<path d="M-60 -120 L-48 0 H48 L60 -120Z" fill="{p.P}"/>' + rect(-64, -128, 128, 16, mix(p.P, '#000', .2), 8) + f'<path d="M-56 -124 Q0 -210 56 -124" stroke="{INK}" stroke-width="6" fill="none"/>' + circle(-20, -134, 14, '#BFE6FF') + circle(10, -138, 18, '#D7F0FF')


def o_mop(p):
    return f'<path d="M0 -380 L20 -40" stroke="{WOOD}" stroke-width="12"/>' + f'<path d="M-40 0 Q20 -60 80 0Z" fill="#E8E2D6"/>' + ''.join(f'<path d="M{-30+i*14} -6 v20" stroke="#D6CFC1" stroke-width="6"/>' for i in range(8))


def o_sprayer(p):
    return sh(0, 0, 60) + rect(-50, -200, 100, 200, '#3E8E5A', 30) + rect(-20, -230, 40, 34, INK, 6) + f'<path d="M50 -150 C140 -170 150 -60 120 -40" stroke="{INK}" stroke-width="8" fill="none"/>' + f'<path d="M110 -40 l40 -40" stroke="{STEEL}" stroke-width="10"/>' + rect(-36, -150, 72, 60, '#fff', 8, .85)


def o_shield(p):
    return f'<path d="M0 -300 L110 -260 V-170 C110 -100 60 -60 0 -30 C-60 -60 -110 -100 -110 -170 V-260Z" fill="{p.P}"/>' + f'<path d="M-45 -165 L-12 -130 L50 -200" stroke="#fff" stroke-width="18" fill="none" stroke-linecap="round"/>'


def o_sofa(p):
    c = p.S
    return sh(0, 0, 230) + rect(-220, -170, 440, 110, mix(c, '#000', .1), 30) + rect(-240, -110, 480, 90, c, 24) + rect(-250, -150, 60, 130, mix(c, '#000', .15), 24) + rect(190, -150, 60, 130, mix(c, '#000', .15), 24) + rect(-200, -20, 16, 20, INK) + rect(184, -20, 16, 20, INK)


def o_salon_chair(p):
    return sh(0, 0, 110) + rect(-12, -150, 24, 150, STEEL) + rect(-90, -16, 180, 16, STEEL, 8) + rect(-90, -300, 180, 150, INK, 40) + rect(-110, -200, 220, 60, INK, 24) + rect(-70, -400, 140, 120, INK, 40)


def o_mirror(p):
    return rect(-150, -560, 300, 400, '#F7F2EA', 150) + rect(-130, -540, 260, 360, '#CFE3EE', 130) + f'<path d="M-60 -480 l80 -40 M-80 -420 l120 -60" stroke="#fff" stroke-width="12" opacity=".7"/>' + rect(-160, -150, 320, 16, WOOD, 6)


def o_hairdryer(p):
    return rect(-80, -260, 140, 70, p.P, 35) + circle(60, -225, 36, mix(p.P, '#000', .2)) + rect(-40, -200, 40, 110, p.P, 14) + f'<path d="M-20 -90 Q-30 -40 10 0" stroke="{INK}" stroke-width="6" fill="none"/>'


def o_colour_bowl(p):
    return f'<path d="M-80 -60 Q0 30 80 -60Z" fill="{INK}"/>' + rect(-84, -70, 168, 14, INK, 7) + rect(-70, -76, 140, 10, p.S2, 5) + f'<path d="M40 -150 L90 -60" stroke="{INK}" stroke-width="10"/>' + rect(20, -170, 30, 30, '#fff', 6)


def o_nail_set(p):
    return sh(0, 0, 130) + rect(-130, -30, 260, 30, '#F4EDE4', 10) + ''.join(rect(-110 + i * 50, -130, 34, 100, c, 10) + rect(-104 + i * 50, -160, 22, 34, INK, 6) for i, c in enumerate([p.S, p.P, '#E86A8A', p.P2, '#C9A0DC']))


def o_towels(p):
    return sh(0, 0, 110) + ''.join(rect(-100 + i * 6, -40 - i * 40, 200 - i * 12, 40, c, 20) for i, c in enumerate(['#FFFFFF', mix(p.S, '#fff', .5), '#F4EDE4', mix(p.P, '#fff', .6)])) + circle(70, -190, 16, '#E86A8A')


def o_candles(p):
    out = ''
    for i, (x, h) in enumerate([(-60, 90), (0, 130), (60, 70)]):
        out += rect(x - 22, -h, 44, h, '#F5ECD9', 6) + f'<path d="M{x} {-h-34} q14 18 0 30 q-14 -12 0 -30Z" fill="#F7B733"/>' + circle(x, -h - 14, 30, '#FFD27A', .25)
    return sh(0, 0, 100, 12) + out


def o_massage_bed(p):
    return sh(0, 0, 300, 22) + rect(-300, -200, 600, 70, '#F4EDE4', 30) + rect(-300, -140, 600, 20, WOOD) + rect(-270, -120, 24, 120, WOOD) + rect(246, -120, 24, 120, WOOD) + rect(-290, -240, 140, 46, '#FFFFFF', 22) + rect(-120, -214, 300, 20, mix(p.S, '#fff', .4), 10)


def o_stones(p):
    return sh(0, 0, 90, 12) + ''.join(f'<ellipse cx="{x}" cy="{y}" rx="{rx}" ry="{ry}" fill="{c}"/>' for x, y, rx, ry, c in [(0, -30, 80, 30, '#3E3B39'), (0, -80, 62, 24, '#55504C'), (0, -120, 44, 18, '#3E3B39')]) + rect(-40, -170, 80, 20, '#F2D7A0', 10)


def o_makeup(p):
    return sh(0, 0, 120, 12) + rect(-120, -60, 120, 60, p.S, 10) + ''.join(circle(-95 + i * 30, -30, 10, c) for i, c in enumerate(['#E8A0A0', '#C97070', '#F2C6B4'])) + rect(30, -160, 26, 160, INK, 6) + rect(30, -210, 26, 54, '#C0392B', 8) + rect(80, -120, 40, 120, '#F4EDE4', 8)


def o_plant(p):
    return plant(0, 0, 1.4, p.P, '#4E8A4C', '#3B6E3A')


def o_toolbox(p):
    return sh(0, 0, 130) + rect(-120, -120, 240, 120, '#D9462E', 12) + rect(-120, -120, 240, 30, '#B53620', 12) + f'<path d="M-50 -120 V-160 H50 V-120" stroke="{INK}" stroke-width="12" fill="none"/>' + rect(-20, -80, 40, 20, STEEL, 4)


def o_drill(p):
    return rect(-80, -260, 170, 70, '#F2B233', 20) + rect(90, -240, 70, 24, STEEL, 6) + rect(-50, -200, 60, 140, '#F2B233', 16) + rect(-60, -70, 80, 60, INK, 12)


def o_wrench(p):
    return f'<g transform="rotate(-35)"><rect x="-14" y="-300" width="28" height="240" rx="12" fill="{STEEL}"/><circle cx="0" cy="-310" r="44" fill="{STEEL}"/><rect x="-16" y="-370" width="32" height="70" fill="#fff" opacity=".0"/><path d="M-16 -360 h32 v40 h-32z" fill="{mix(p.P, "#fff", .85)}"/></g>'


def o_ladder(p):
    return f'<g stroke="{STEEL}" stroke-width="14"><path d="M-70 0 L-20 -460"/><path d="M70 0 L20 -460"/></g>' + ''.join(f'<path d="M{-62+k*5} {-60-k*70} H{62-k*5}" stroke="{STEEL}" stroke-width="10"/>' for k in range(6))


def o_tap(p):
    return rect(-160, -120, 320, 60, '#FFFFFF', 30) + f'<path d="M-40 -150 V-260 H60 V-220" stroke="{STEEL}" stroke-width="26" fill="none" stroke-linejoin="round"/>' + rect(-70, -170, 60, 30, STEEL, 8) + ''.join(circle(60, -190 + k * 34, 9, '#7CC8F2') for k in range(3))


def o_plunger(p):
    return f'<path d="M0 -360 V-90" stroke="{WOOD}" stroke-width="14"/>' + f'<path d="M-70 0 Q-70 -100 0 -100 Q70 -100 70 0Z" fill="#C0392B"/>'


def o_tank(p):
    return sh(0, 0, 150) + rect(-140, -300, 280, 300, '#2F2F33', 60) + ''.join(rect(-140, -260 + i * 70, 280, 8, '#45454B') for i in range(4)) + rect(-50, -330, 100, 40, '#2F2F33', 10)


def o_switchboard(p):
    return rect(-150, -460, 300, 160, '#FFFFFF', 14, extra=' stroke="#D5D9DE" stroke-width="4"') + ''.join(rect(-120 + i * 62, -430, 40, 60, '#E8EBEE', 6) + rect(-110 + i * 62, -420, 20, 26, INK if i % 2 else STEEL, 4) for i in range(4)) + ''.join(circle(-80 + i * 80, -340, 18, '#E8EBEE') for i in range(3))


def o_fan(p):
    return f'<path d="M0 -700 V-560" stroke="{STEEL}" stroke-width="10"/>' + circle(0, -550, 30, INK) + ''.join(f'<ellipse cx="{x}" cy="-548" rx="160" ry="16" fill="{mix(p.P, "#fff", .3)}"/>' for x in (-170, 170))


def o_bulb(p):
    return circle(0, -520, 110, '#FFE38A', .35) + circle(0, -520, 60, '#FFE38A') + rect(-26, -470, 52, 40, STEEL, 6) + f'<path d="M0 -700 V-580" stroke="{INK}" stroke-width="6"/>'


def o_ac_unit(p):
    return rect(-230, -620, 460, 150, '#FAFBFC', 26, extra=' stroke="#D5D9DE" stroke-width="4"') + rect(-200, -510, 400, 14, '#E2E6EA', 7) + rect(150, -600, 50, 20, '#7FD1B9', 6) + ''.join(f'<path d="M{-160+k*80} -470 q20 50 0 100" stroke="#BFE6FF" stroke-width="10" fill="none"/>' for k in range(5))


def o_purifier(p):
    return sh(0, 0, 90) + rect(-90, -330, 180, 330, '#F5F7FA', 20, extra=' stroke="#D5D9DE" stroke-width="4"') + rect(-60, -300, 120, 60, p.P, 10) + text(0, -260, 'TDS 72', 22, '#fff', 800, 'middle') + rect(-20, -150, 40, 50, STEEL, 6) + circle(0, -60, 20, '#7CC8F2')


def o_washer(p):
    return sh(0, 0, 150) + rect(-140, -320, 280, 320, '#F5F7FA', 18, extra=' stroke="#D5D9DE" stroke-width="4"') + rect(-140, -320, 280, 60, '#E8EBEE', 18) + circle(0, -150, 90, STEEL) + circle(0, -150, 70, '#BFE6FF') + circle(90, -290, 12, p.P)


def o_server_rack(p):
    return sh(0, 0, 130) + rect(-120, -480, 240, 480, INK, 12) + ''.join(rect(-100, -460 + i * 64, 200, 50, '#33363F', 6) + circle(70, -435 + i * 64, 6, ['#7FD1B9', '#F2C46D', '#7FD1B9'][i % 3]) + circle(50, -435 + i * 64, 6, '#7FD1B9') for i in range(7))


def o_laptop(p):
    return sh(0, 0, 180) + f'<path d="M-160 -230 H160 V-30 H-160Z" fill="{INK}"/>' + rect(-145, -215, 290, 170, mix(p.P, '#fff', .82)) + rect(-130, -200, 120, 14, p.P, 6) + ''.join(rect(-130, -170 + k * 30, 260 - k * 40, 12, '#9AA0A8', 6) for k in range(3)) + rect(-200, -30, 400, 30, '#C7CCD3', 8)


def o_laptop_chart(p):
    return o_laptop(p) + ''.join(rect(-110 + i * 40, -60 - hh, 26, hh, p.S if i % 2 else p.P, 4) for i, hh in enumerate([40, 70, 60, 100, 120, 90]))


def o_headset(p):
    return f'<path d="M-90 -300 A90 90 0 0 1 90 -300" stroke="{INK}" stroke-width="18" fill="none"/>' + rect(-110, -320, 44, 80, p.P, 18) + rect(66, -320, 44, 80, p.P, 18) + f'<path d="M-90 -250 Q-80 -200 -20 -200" stroke="{INK}" stroke-width="8" fill="none"/>'


def o_printer(p):
    return sh(0, 0, 150) + rect(-140, -200, 280, 160, '#E8EBEE', 18) + rect(-100, -260, 200, 70, '#FFFFFF', 6) + rect(-120, -60, 240, 60, '#D5D9DE', 12) + rect(-80, -40, 160, 60, '#FFFFFF') + circle(100, -160, 10, '#7FD1B9')


def o_cloud(p):
    return f'<g fill="{mix(p.P, "#fff", .25)}"><circle cx="-80" cy="-520" r="70"/><circle cx="10" cy="-570" r="100"/><circle cx="100" cy="-520" r="70"/><rect x="-150" y="-520" width="320" height="70" rx="35"/></g>' + f'<path d="M10 -470 V-560 M-20 -530 L10 -560 L40 -530" stroke="#fff" stroke-width="14" fill="none"/>'


def o_mail(p):
    return rect(-110, -480, 220, 150, '#FFFFFF', 12, extra=f' stroke="{p.S}" stroke-width="6"') + f'<path d="M-110 -470 L0 -390 L110 -470" stroke="{p.S}" stroke-width="6" fill="none"/>'


def o_router(p):
    return sh(0, 0, 130) + rect(-120, -70, 240, 70, INK, 18) + ''.join(circle(-80 + i * 30, -36, 6, '#7FD1B9') for i in range(4)) + f'<path d="M-90 -70 L-110 -200 M90 -70 L110 -200" stroke="{INK}" stroke-width="12"/>' + ''.join(f'<path d="M{-60-k*30} {-250-k*30} A{70+k*40} {70+k*40} 0 0 1 {60+k*30} {-250-k*30}" stroke="{p.P}" stroke-width="12" fill="none" opacity="{.9-k*.25}"/>' for k in range(3))


def o_cctv(p):
    return rect(-20, -620, 40, 80, STEEL) + f'<g transform="rotate(12 0 -540)">' + rect(-140, -560, 220, 80, '#F5F7FA', 30, extra=' stroke="#D5D9DE" stroke-width="4"') + circle(-110, -520, 26, INK) + '</g>'


def o_phone_map(p):
    return sh(0, 0, 120) + g(-110, -480, .74, pfi.phone(0, 0, 1, p, 4, 3)[0])


def o_phone_chat(p):
    body = rect(-12, -12, 324, 644, '#16171B', 48) + rect(0, 0, 300, 620, '#ECE5DD', 38) + rect(0, 0, 300, 80, '#128C7E', 38) + rect(0, 40, 300, 40, '#128C7E')
    body += ''.join(rect(20 if k % 2 else 110, 110 + k * 90, 170, 60, '#FFFFFF' if k % 2 else '#DCF8C6', 14) for k in range(5))
    return sh(0, 0, 120) + g(-110, -480, .74, body)


def o_pin(p):
    return f'<path d="M0 -380 C-80 -470 -80 -580 0 -580 C80 -580 80 -470 0 -380Z" fill="{p.S}"/>' + circle(0, -515, 28, '#fff')


def o_stars(p):
    star = lambda x: f'<path d="M{x} -640 l12 26 28 4 -20 20 5 28 -25 -13 -25 13 5 -28 -20 -20 28 -4z" fill="#F5B301"/>'
    return rect(-170, -670, 340, 70, '#FFFFFF', 35, .95) + ''.join(star(-120 + i * 60) for i in range(5))


def o_megaphone(p):
    return f'<path d="M-100 -260 L60 -340 V-120 L-100 -200Z" fill="{p.S}"/>' + rect(-140, -262, 50, 64, mix(p.S, '#000', .2), 10) + f'<path d="M-110 -200 L-80 -120" stroke="{INK}" stroke-width="16"/>' + ''.join(f'<path d="M{90+k*30} {-290+k*0} q30 60 0 120" stroke="{p.P}" stroke-width="10" fill="none"/>' for k in range(2))


def o_bubbles(p):
    return ''.join(circle(x, y, r, '#E3F4FF', .85) + circle(x - r * .35, y - r * .35, r * .25, '#fff') for x, y, r in [(-80, -360, 40), (30, -420, 56), (110, -330, 30), (-10, -300, 24)])


def o_camera(p):
    return sh(0, 0, 70, 10) + f'<path d="M-60 0 L0 -200 L60 0 M0 -200 V0" stroke="{INK}" stroke-width="10"/>' + rect(-110, -320, 220, 130, INK, 18) + circle(10, -255, 50, '#3A3D46') + circle(10, -255, 30, mix(p.P, '#000', .3)) + rect(-90, -345, 60, 30, INK, 6)


def o_light_stand(p):
    return f'<path d="M-50 0 L0 -60 L50 0 M0 -60 V-420" stroke="{INK}" stroke-width="10"/>' + rect(-90, -520, 180, 120, '#FFFFFF', 16, extra=f' stroke="{INK}" stroke-width="8"') + circle(0, -460, 90, '#FFF3C4', .3)


def o_car(p, c=None):
    c = c or p.P
    return sh(0, 0, 300, 20) + f'<path d="M-300 -60 Q-300 -130 -230 -140 L-150 -150 Q-90 -240 0 -240 H90 Q150 -240 210 -150 L280 -140 Q320 -130 320 -60 Z" fill="{c}"/>' \
        + f'<path d="M-130 -150 Q-80 -220 -10 -220 V-150Z M20 -220 H90 Q140 -220 180 -150 H20Z" fill="#CFE3EE"/>' + ''.join(circle(x, -50, 58, INK) + circle(x, -50, 26, STEEL) for x in (-190, 200)) + rect(270, -120, 40, 20, '#FFE38A', 6)


def o_car_lift(p):
    return rect(-360, -30, 720, 30, STEEL) + rect(-330, -260, 30, 230, '#3B3F46') + rect(300, -260, 30, 230, '#3B3F46') + rect(-340, -270, 680, 26, '#F2C230', 6) + g(0, -280, .9, o_car(p))


def o_oil(p):
    return sh(0, 0, 60, 10) + rect(-55, -180, 110, 180, '#F2B233', 16) + rect(-20, -220, 40, 40, INK, 6) + rect(-40, -130, 80, 70, '#fff', 6, .9) + text(0, -86, '5W30', 20, INK, 800, 'middle')


def o_umbrella(p):
    return f'<path d="M-140 -360 Q0 -500 140 -360 Q100 -380 70 -360 Q35 -380 0 -360 Q-35 -380 -70 -360 Q-100 -380 -140 -360Z" fill="{p.S}"/>' + f'<path d="M0 -360 V-60 q0 30 -30 30" stroke="{INK}" stroke-width="10" fill="none"/>'


def o_snowflake(p):
    return circle(0, -520, 90, '#E3F4FF', .9) + ''.join(f'<path d="M0 -520 L{70*__import__("math").cos(a):.1f} {-520+70*__import__("math").sin(a):.1f}" stroke="#4BA3E3" stroke-width="12" stroke-linecap="round"/>' for a in [k * 1.047 for k in range(6)])


def o_tyre(p):
    return sh(0, 0, 120) + circle(0, -120, 120, INK) + circle(0, -120, 64, STEEL) + circle(0, -120, 20, INK) + ''.join(f'<path d="M{-110+k*20} -200 l10 10" stroke="#3A3D46" stroke-width="6"/>' for k in range(10))


def o_battery(p):
    return sh(0, 0, 110) + rect(-110, -180, 220, 180, INK, 12) + rect(-80, -205, 40, 25, '#C0392B', 4) + rect(40, -205, 40, 25, STEEL, 4) + rect(-80, -120, 160, 50, p.S, 8)


def o_mandap(p):
    c = p.S
    out = ''.join(rect(x - 14, -520, 28, 520, '#F4E9DA') for x in (-280, 280)) + f'<path d="M-330 -520 Q0 -700 330 -520Z" fill="{c}"/>' + rect(-320, -40, 640, 40, mix(c, '#000', .2), 6)
    out += ''.join(circle(-280 + k * 40, -500 + abs(k - 7) * 6, 14, ['#F7B733', '#F28B30', '#E94F37'][k % 3]) for k in range(15))
    out += ''.join(f'<path d="M{x} -500 V-200" stroke="#F7B733" stroke-width="12" stroke-dasharray="14 8"/>' for x in (-250, -220, 220, 250))
    return out + circle(0, -90, 40, '#F28B30', .9) + f'<path d="M0 -160 q20 30 0 50 q-20 -20 0 -50Z" fill="#F7B733"/>'


def o_lights(p):
    return ''.join(f'<path d="M{-560+k*280} -760 Q{-420+k*280} -660 {-280+k*280} -760" stroke="{INK}" stroke-width="3" fill="none"/>' for k in range(4)) \
        + ''.join(circle(-540 + k * 50, -740 + 70 * abs(__import__('math').sin(k * .56)), 10, '#FFE38A') for k in range(22))


def o_table_set(p):
    return sh(0, 0, 220) + f'<path d="M-200 -170 H200 L180 0 H-180Z" fill="#FFFFFF"/>' + rect(-210, -180, 420, 20, mix(p.S, '#fff', .5), 6) + ''.join(rect(-150 + i * 100, -230, 12, 50, '#E8E2D6') + circle(-144 + i * 100, -236, 16, '#F7B733') for i in range(4)) + plant(0, -180, .7, p.P, '#4E8A4C', '#3B6E3A')


def o_garland(p):
    return ''.join(circle(-500 + k * 40, -700 + 60 * __import__('math').sin(k * .32), 16, ['#F7B733', '#F28B30', '#E94F37'][k % 3]) for k in range(26)) + ''.join(f'<path d="M{-500+k*200} -690 V-560" stroke="#F7B733" stroke-width="12" stroke-dasharray="14 8"/>' for k in range(6))


def o_balloons(p):
    cols = [p.P, p.S, p.P2, p.S2, '#FFFFFF']
    return ''.join(f'<path d="M{x} {y+60} Q{x+20} {y+200} 0 0" stroke="{INK}" stroke-width="2" fill="none"/><ellipse cx="{x}" cy="{y}" rx="50" ry="62" fill="{cols[i % 5]}"/>' for i, (x, y) in enumerate([(-90, -420), (0, -480), (90, -410), (-40, -340), (50, -330)])) + rect(-20, -20, 40, 20, INK, 4)


def o_cake(p):
    return sh(0, 0, 140) + rect(-150, -20, 300, 20, '#E8E2D6', 10) + rect(-120, -140, 240, 120, '#F7E2C6', 14) + rect(-80, -230, 160, 90, '#FFFFFF', 14) + f'<path d="M-120 -120 q30 30 60 0 q30 30 60 0 q30 30 60 0 q30 30 60 0" stroke="{p.S}" stroke-width="12" fill="none"/>' + ''.join(rect(-40 + k * 40, -280, 10, 50, p.P) + f'<path d="M{-35+k*40} -300 q8 10 0 18 q-8 -8 0 -18Z" fill="#F7B733"/>' for k in range(3))


def o_stage(p):
    body = rect(-420, -120, 840, 120, INK, 6) + rect(-400, -620, 800, 500, p.P, 10) + rect(-360, -580, 720, 340, mix(p.P, '#000', .35), 6) \
        + text(0, -420, 'WELCOME', 64, '#fff', 800, 'middle') + rect(-300, -380, 600, 8, p.S, 4) + rect(-60, -230, 120, 110, '#3A3D46', 6) + ''.join(circle(-380 + k * 190, -660, 26, '#FFE38A') for k in range(5))
    return sh(0, 0, 300, 18) + g(0, 0, .72, body)


def o_truck(p):
    return sh(0, 0, 360, 22) + rect(-360, -340, 500, 300, p.P, 10) + rect(-340, -320, 460, 260, mix(p.P, '#fff', .12), 6) + text(-110, -180, 'MOVING', 52, '#fff', 800, 'middle') \
        + f'<path d="M150 -280 H260 L330 -170 V-40 H150Z" fill="{p.S}"/>' + f'<path d="M175 -260 H250 L300 -180 H175Z" fill="#CFE3EE"/>' + ''.join(circle(x, -40, 48, INK) + circle(x, -40, 20, STEEL) for x in (-260, -150, 250))


def o_boxes(p):
    box = lambda x, y, w, h: rect(x, y, w, h, '#C99B67', 4) + rect(x + w / 2 - 12, y, 24, h, '#E8D2B0') + f'<path d="M{x} {y+20} H{x+w}" stroke="#B98A57" stroke-width="3"/>'
    return sh(0, 0, 200) + box(-200, -150, 180, 150) + box(-10, -180, 200, 180) + box(-150, -290, 170, 140) + box(40, -320, 130, 140) + text(-110, -60, 'FRAGILE', 20, '#C0392B', 800, 'middle')


def o_crate(p):
    return sh(0, 0, 160) + rect(-150, -240, 300, 240, '#B98A57') + ''.join(rect(-150, -240 + k * 60, 300, 8, '#9C7246') for k in range(5)) + f'<path d="M-150 -240 L150 0 M150 -240 L-150 0" stroke="#9C7246" stroke-width="14"/>'


def o_sofa_wrap(p):
    return o_sofa(p) + rect(-250, -175, 500, 160, '#DDE8F0', 30, .7) + ''.join(f'<path d="M{-240+k*50} -170 v150" stroke="#fff" stroke-width="4" opacity=".7"/>' for k in range(10))


def o_tape(p):
    return circle(0, -60, 60, '#C99B67') + circle(0, -60, 28, '#F6F1E7') + rect(40, -40, 120, 20, '#C99B67', 4, .8)


def o_globe(p):
    return circle(0, -500, 120, '#7CC8F2') + f'<path d="M-60 -580 q40 30 20 70 q-40 20 -30 60 M30 -600 q50 40 40 100 q-30 40 10 90" stroke="#4E9A5A" stroke-width="40" fill="none" stroke-linecap="round"/>' + f'<path d="M0 -380 V-300 M-60 -300 H60" stroke="{INK}" stroke-width="12"/>'


def o_car_carrier(p):
    return sh(0, 0, 440, 22) + rect(-440, -110, 720, 30, STEEL) + rect(-440, -330, 720, 20, STEEL) + ''.join(rect(-440 + k * 120, -330, 10, 220, '#7E8792') for k in range(7)) \
        + g(-260, -110, .5, o_car(p, p.S)) + g(60, -110, .5, o_car(p, '#FFFFFF')) + g(-180, -330, .5, o_car(p, p.P2)) + g(140, -330, .5, o_car(p)) \
        + f'<path d="M290 -260 H380 L440 -160 V-40 H290Z" fill="{p.P}"/>' + ''.join(circle(x, -40, 40, INK) for x in (-380, -260, 360))


def o_scooter(p):
    return sh(0, 0, 160) + circle(-120, -60, 60, INK) + circle(120, -60, 60, INK) + f'<path d="M-170 -110 H40 L80 -300 H130" stroke="{p.S}" stroke-width="30" fill="none" stroke-linejoin="round"/>' + rect(-170, -170, 160, 60, p.S, 20) + rect(-150, -200, 120, 30, INK, 12)


def o_dog(p, c='#C98B4F'):
    return sh(0, 0, 150) + f'<ellipse cx="0" cy="-150" rx="130" ry="70" fill="{c}"/>' + ''.join(rect(x, -110, 30, 110, c, 12) for x in (-110, -60, 50, 90)) \
        + circle(130, -230, 70, c) + f'<ellipse cx="185" cy="-205" rx="40" ry="28" fill="{mix(c, "#fff", .3)}"/>' + circle(220, -212, 12, INK) + circle(150, -250, 10, INK) \
        + f'<path d="M90 -280 Q70 -330 110 -300Z" fill="{mix(c, "#000", .3)}"/><ellipse cx="95" cy="-240" rx="22" ry="50" fill="{mix(c, "#000", .3)}" transform="rotate(20 95 -240)"/>' \
        + f'<path d="M-130 -170 Q-200 -240 -170 -280" stroke="{c}" stroke-width="22" fill="none" stroke-linecap="round"/>' + rect(80, -190, 80, 16, p.S, 8)


def o_dog2(p):
    return g(0, 0, .75, o_dog(p, '#3B2A22'))


def o_cat(p):
    c = '#8A8F98'
    return sh(0, 0, 90) + f'<ellipse cx="0" cy="-90" rx="80" ry="90" fill="{c}"/>' + circle(0, -220, 64, c) + f'<path d="M-55 -260 L-40 -320 L-10 -275Z M55 -260 L40 -320 L10 -275Z" fill="{c}"/>' \
        + circle(-24, -228, 9, INK) + circle(24, -228, 9, INK) + f'<path d="M-6 -205 h12 l-6 8z" fill="#E86A8A"/>' + f'<path d="M70 -40 Q170 -40 150 -160" stroke="{c}" stroke-width="20" fill="none" stroke-linecap="round"/>'


def o_tub(p):
    return sh(0, 0, 200) + f'<path d="M-200 -170 H200 L170 -20 H-170Z" fill="#FFFFFF" stroke="#D5D9DE" stroke-width="6"/>' + rect(-210, -186, 420, 24, '#E8EBEE', 12) + rect(-160, -20, 20, 20, STEEL) + rect(140, -20, 20, 20, STEEL) + o_bubbles(p)


def o_kennel(p):
    return sh(0, 0, 160) + f'<path d="M-150 0 V-200 L0 -320 L150 -200 V0Z" fill="{p.S}"/>' + f'<path d="M-170 -190 L0 -340 L170 -190" stroke="{mix(p.S, "#000", .3)}" stroke-width="26" fill="none"/>' + f'<path d="M-60 0 V-100 A60 60 0 0 1 60 -100 V0Z" fill="{INK}"/>'


def o_ball(p):
    return sh(0, 0, 40, 8) + circle(0, -40, 40, '#C9E04B') + f'<path d="M-36 -60 Q0 -30 36 -60 M-36 -20 Q0 -50 36 -20" stroke="#fff" stroke-width="5" fill="none"/>'


def o_bowl(p):
    return sh(0, 0, 70, 8) + f'<path d="M-70 -50 L-56 0 H56 L70 -50Z" fill="{p.P}"/>' + rect(-74, -56, 148, 12, mix(p.P, '#000', .2), 6) + ''.join(circle(-40 + k * 20, -60, 10, '#8A5A2B') for k in range(5))


def o_leash(p):
    return f'<path d="M-200 -400 Q-120 -120 60 -190" stroke="{p.S}" stroke-width="10" fill="none"/>' + rect(-230, -440, 60, 50, p.S, 20)


def o_brush(p):
    return rect(-90, -70, 180, 50, WOOD, 20) + ''.join(f'<path d="M{-70+k*20} -20 v30" stroke="{INK}" stroke-width="5"/>' for k in range(8)) + rect(80, -60, 120, 26, WOOD, 13)


def o_hurdle(p):
    return f'<g stroke="{STEEL}" stroke-width="12"><path d="M-150 0 V-200"/><path d="M150 0 V-200"/></g>' + rect(-150, -170, 300, 20, p.S, 6) + rect(-150, -100, 300, 20, '#FFFFFF', 6)


OBJ = {k[2:]: v for k, v in globals().items() if k.startswith('o_')}
WIDTH = {'vacuum': 240, 'spray': 120, 'bucket': 160, 'mop': 140, 'sprayer': 260, 'sofa': 520, 'salon_chair': 240, 'hairdryer': 200, 'colour_bowl': 200, 'nail_set': 280, 'towels': 230,
         'candles': 200, 'massage_bed': 620, 'stones': 190, 'makeup': 260, 'plant': 160, 'toolbox': 260, 'drill': 260, 'wrench': 220, 'ladder': 180, 'tap': 340, 'plunger': 160,
         'tank': 300, 'purifier': 200, 'washer': 300, 'server_rack': 260, 'laptop': 400, 'laptop_chart': 400, 'headset': 240, 'printer': 300, 'router': 260, 'phone_map': 260,
         'phone_chat': 260, 'megaphone': 300, 'camera': 240, 'light_stand': 200, 'car': 640, 'car_lift': 740, 'oil': 130, 'umbrella': 300, 'tyre': 250, 'battery': 240, 'mandap': 900,
         'table_set': 440, 'balloons': 260, 'cake': 300, 'stage': 780, 'truck': 720, 'boxes': 420, 'crate': 320, 'sofa_wrap': 520, 'tape': 200, 'car_carrier': 900, 'scooter': 360,
         'dog': 420, 'dog2': 320, 'cat': 260, 'tub': 420, 'kennel': 340, 'ball': 100, 'bowl': 150, 'leash': 200, 'brush': 300, 'hurdle': 320}
AIR = {'sparkle', 'shield', 'mirror', 'switchboard', 'fan', 'bulb', 'ac_unit', 'cloud', 'mail', 'cctv', 'pin', 'stars', 'bubbles', 'snowflake', 'lights', 'garland', 'globe'}


def scene(bg, objs, pal, seed, floor_scale=1.0):
    body, fy = background(bg, pal, seed)
    floor = [o for o in objs if o not in AIR]
    air = [o for o in objs if o in AIR]
    total = sum(WIDTH.get(o, 240) for o in floor) + 40 * max(0, len(floor) - 1)
    s = min(1.5, 980 / total) * floor_scale if floor else 1
    x = W / 2 - total * s / 2
    base = H * fy
    out = ''
    for o in floor:
        w = WIDTH.get(o, 240) * s
        out += g(x + w / 2, base, s, OBJ[o](pal))
        x += w + 40 * s
    spots = [W * .5, W * .78, W * .24] if not floor else [W * .76, W * .26, W * .5]
    for i, o in enumerate(air):
        ax = W * .5 if o in ('lights', 'garland', 'fan', 'bulb', 'cloud') else spots[i % 3]
        out += g(ax, base, 1, OBJ[o](pal))
    return body + out


def draw(art, pal, seed):
    if art[0] == 'pf':
        return pfi.draw(art[1:], pal, seed)
    return scene(art[1], art[2], pal, seed)


def banner(pal, seed):
    b = rect(0, 0, 1600, 500, pal.INK) + ''.join(f'<path d="M0 {40+i*60} H1600" stroke="#fff" stroke-opacity=".05"/>' for i in range(8))
    return b + circle(1380, 120, 230, pal.P, .55) + circle(160, 520, 240, pal.S, .4) + rect(1100, 300, 200, 200, pal.S, 100, .3)


def generate(out_dir, niche, primary, secondary, seed=1, logo_names=None):
    cv = Canvas(out_dir)
    pal = Palette(primary, secondary)
    c = CONTENT[niche]
    for i, sv in enumerate(c['services']):
        cv.save(f'svc-{sv["slug"]}.svg', W, H, draw(sv['art'], pal, seed + i), sv['title'])
    for i, k in enumerate(c['categories']):
        cv.save(f'cat-{k["slug"]}.svg', 1000, 1000, pfi.nest(draw(k['art'], pal, seed + 20 + i), '150 0 900 900', 1000, 1000), k['name'])
    cv.save('hero.svg', 1600, 1000, pfi.nest(draw(c['hero_art'], pal, seed), '0 75 1200 750' if c['hero_art'][0] == 'pf' else '0 150 1200 750', 1600, 1000), c['hero']['heading'])
    cv.save('about-1.svg', 1000, 850, pfi.nest(draw(c['about_art'], pal, seed + 3), '100 25 1000 850', 1000, 850), f'At {c["name"]}')
    cv.save('about-2.svg', 800, 800, pfi.nest(draw(c['services'][1]['art'], pal, seed + 1), '150 0 900 900', 800, 800), c['services'][1]['title'])
    cv.save('banner.svg', 1600, 500, banner(pal, seed), 'Decorative banner')
    cv.save('cta.svg', 1600, 700, pfi.nest(draw(c['services'][0]['art'], pal, seed + 7), '0 140 1200 525', 1600, 700), c['services'][0]['title'])
    for i in range(4):
        portrait(cv, f'team-{i+1}.svg', pal, SKINS[(i * 2 + seed) % 6], HAIR[i % 5], [pal.P, pal.INK, pal.S, pal.P2][i], ['short', 'bun', 'grey', 'long'][i], i + seed)
    for i in range(3):
        portrait(cv, f'client-{i+1}.svg', pal, SKINS[(i * 3 + seed) % 6], HAIR[(i + 1) % 5], [pal.S, pal.P2, pal.P][i], ['long', 'short', 'bun'][i], i + 1, 400, 400)
    logos(cv, pal, logo_names or c['clients'])
