"""Writes the theme's SVG icons from the static site's inline sprites.

Line icons (i-*) become stroked SVGs in the brand green; the four homepage
coverage illustrations become filled SVGs on the dark background.
Run from the repository root: python3 wordpress/build/icons.py
"""
import glob
import os
import re

OUT = 'wordpress/figleaf/assets/images/icons'
os.makedirs(OUT, exist_ok=True)

syms = {}
for f in glob.glob('**/index.html', recursive=True):
    if f.startswith(('review', 'wordpress', 'checklist')):
        continue
    s = open(f).read()
    for m in re.finditer(r'<symbol id="(i-[a-z0-9-]+)"([^>]*)>(.*?)</symbol>', s, re.S):
        syms.setdefault(m.group(1), (m.group(2), m.group(3)))

for name, (attrs, body) in syms.items():
    vb = re.search(r'viewBox="([^"]+)"', attrs).group(1)
    svg = ('<svg xmlns="http://www.w3.org/2000/svg" viewBox="%s" fill="none" stroke="#17402b" '
           'stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">%s</svg>\n') % (vb, body.strip())
    open(os.path.join(OUT, name[2:] + '.svg'), 'w').write(svg)

# Homepage coverage illustrations (Auto, Home, Boat, Umbrella)
home = open('index.html').read()
shield = ('<g transform="translate(64 46)"><path d="M22 2 42 9.5V25c0 13-9 21.5-20 25C11 46.5 2 38 2 25V9.5Z" '
          'fill="#e8c27e" stroke="#070d0f" stroke-width="4" stroke-linejoin="round"/>'
          '<path d="m12.5 26 7 7 12-13.5" fill="none" stroke="#070d0f" stroke-width="5" '
          'stroke-linecap="round" stroke-linejoin="round"/></g>')
style = ('<style>.hs-ico{fill:#a9c7b4}.hs-ico__cut,.hs-car__tread{fill:#070d0f}'
         '.hs-ico__wave{fill:none;stroke:#a9c7b4;stroke-width:4;stroke-linecap:round}'
         '.hs-home__smoke,.hs-umb__drop{opacity:0}</style>')
names = ['coverage-auto', 'coverage-home', 'coverage-boat', 'coverage-umbrella']
for name, m in zip(names, re.finditer(r'<svg class="hs-line__icon[^"]*"[^>]*viewBox="([^"]+)">(.*?)</svg>', home, re.S)):
    body = re.sub(r'<use href="#hs-shield"[^>]*/>', shield, m.group(2))
    svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="%s">%s%s</svg>\n' % (m.group(1), style, body)
    open(os.path.join(OUT, name + '.svg'), 'w').write(svg)
print(len(syms), 'line icons and', len(names), 'coverage icons written')
