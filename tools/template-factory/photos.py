#!/usr/bin/env python3
"""Template photos — swap a template's drawn images (SVG) for photos.

A photo sits next to the drawing it replaces, as WebP: assets/images/hero.webp beside hero.svg.
The template's demo content, sections, partials, layouts and CSS are pointed at the photo. The
drawing stays in the folder, so websites already created from the template keep working.

  # 1. Import photos (named <template_code>/<image>.jpg, in any folder tree, plus an optional sources.csv)
  python3 tools/template-factory/photos.py import "/path/to/Template images"

  # 2. Point templates at their photos (import does this too; the factory runs it after each build)
  python3 tools/template-factory/photos.py apply            # every template
  python3 tools/template-factory/photos.py apply templates/travel/travel_template_10

Photos are resized to the largest size the template shows them at (never enlarged) and saved as
WebP, quality 75. Each template keeps the credits of its photos in assets/images/photo-credits.csv.
"""
import csv
import glob
import io
import os
import re
import sys

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '..'))
TEMPLATES = os.path.join(ROOT, 'templates')
QUALITY = 75
CREDITS = 'photo-credits.csv'
CREDIT_COLS = ['File', 'Source', 'Photo page', 'Photographer', 'License']

# Largest width an image of each kind is shown at (full-width bands, columns, cards, portraits)
def max_width(name: str) -> int:
    if re.match(r'(hero|banner|cta)(-|$)', name):
        return 1920
    if name.startswith('about'):
        return 1400
    if re.match(r'(team|doctor|chef|guide|agent|host|faculty)-\d+$', name):
        return 800
    return 1200


def template_dirs():
    return sorted(d for d in glob.glob(os.path.join(TEMPLATES, '*', '*')) if os.path.isfile(os.path.join(d, 'manifest.json')))


def find_template(code: str):
    hits = glob.glob(os.path.join(TEMPLATES, '*', code))
    return hits[0] if hits else None


def to_webp(src: str, dest: str, width: int) -> int:
    from PIL import Image, ImageOps
    im = ImageOps.exif_transpose(Image.open(src)).convert('RGB')
    if im.width > width:
        im = im.resize((width, round(im.height * width / im.width)), Image.LANCZOS)
    buf = io.BytesIO()
    im.save(buf, 'WEBP', quality=QUALITY, method=6)  # no EXIF/GPS carried over
    with open(dest, 'wb') as fh:
        fh.write(buf.getvalue())
    return buf.tell()


def read_sources(folder: str) -> dict:
    """sources.csv (Send as, Source, Photo page, Photographer, License) → {'code/name.jpg': row}"""
    out = {}
    for path in glob.glob(os.path.join(folder, '**', 'sources.csv'), recursive=True):
        with open(path, newline='', encoding='utf-8-sig') as fh:
            for row in csv.DictReader(fh):
                key = (row.get('Send as') or '').strip()
                if key:
                    out[key] = row
    return out


def import_photos(folder: str) -> None:
    sources = read_sources(folder)
    done, skipped, total = {}, [], 0
    for src in sorted(glob.glob(os.path.join(folder, '**', '*.*'), recursive=True)):
        ext = os.path.splitext(src)[1].lower()
        if ext not in ('.jpg', '.jpeg', '.png', '.webp'):
            continue
        code = os.path.basename(os.path.dirname(src))
        name = os.path.splitext(os.path.basename(src))[0]
        tdir = find_template(code)
        if not tdir or not os.path.isfile(os.path.join(tdir, 'assets', 'images', name + '.svg')):
            skipped.append(os.path.relpath(src, folder))
            continue
        total += to_webp(src, os.path.join(tdir, 'assets', 'images', name + '.webp'), max_width(name))
        done.setdefault(tdir, []).append((name, sources.get(f'{code}/{os.path.basename(src)}', {})))
    for tdir, items in done.items():
        path = os.path.join(tdir, 'assets', 'images', CREDITS)
        existing = {}
        if os.path.isfile(path):
            with open(path, newline='', encoding='utf-8') as fh:
                existing = {r['File']: r for r in csv.DictReader(fh)}
        for name, row in items:
            existing[name + '.webp'] = {'File': name + '.webp', **{k: (row.get(k) or '').strip() for k in CREDIT_COLS[1:]}}
        with open(path, 'w', newline='', encoding='utf-8') as fh:
            w = csv.DictWriter(fh, CREDIT_COLS)
            w.writeheader()
            for k in sorted(existing):
                w.writerow(existing[k])
        apply(tdir)
    print(f'Imported {sum(len(v) for v in done.values())} photos into {len(done)} templates ({total / 1e6:.0f} MB as WebP).')
    if skipped:
        print(f'Skipped {len(skipped)} file(s) with no matching template image, e.g. {skipped[:5]}')


def apply(tdir: str) -> int:
    """Point every reference to images/<name>.svg at <name>.webp where that photo exists."""
    img = os.path.join(tdir, 'assets', 'images')
    names = [os.path.splitext(os.path.basename(p))[0] for p in glob.glob(os.path.join(img, '*.webp'))]
    names = [n for n in names if os.path.isfile(os.path.join(img, n + '.svg'))]
    if not names:
        return 0
    pattern = re.compile(r'(images/)(' + '|'.join(re.escape(n) for n in sorted(names, key=len, reverse=True)) + r')\.svg\b')
    files = [os.path.join(tdir, 'demo.json')]
    for sub in ('layouts', 'partials', 'sections'):
        files += glob.glob(os.path.join(tdir, sub, '*.php'))
    files += glob.glob(os.path.join(tdir, 'assets', 'css', '*.css'))
    changed = 0
    for f in files:
        if not os.path.isfile(f):
            continue
        with open(f, encoding='utf-8') as fh:
            text = fh.read()
        new, n = pattern.subn(r'\1\2.webp', text)
        if n:
            with open(f, 'w', encoding='utf-8') as fh:
                fh.write(new)
            changed += n
    return changed


def main(argv):
    if len(argv) >= 2 and argv[0] == 'import':
        import_photos(argv[1])
    elif argv and argv[0] == 'apply':
        dirs = [os.path.abspath(a) for a in argv[1:]] or template_dirs()
        n = sum(apply(d) for d in dirs)
        print(f'{n} reference(s) pointed at photos in {len(dirs)} template(s).')
    else:
        print(__doc__)
        return 1
    return 0


if __name__ == '__main__':
    sys.exit(main(sys.argv[1:]))
