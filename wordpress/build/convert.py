"""Builds the Fig Leaf theme's pages from the approved static site, unchanged.

Every element of each page becomes one figleaf/el block that prints the same
tag and attributes, so WordPress serves the approved HTML as is while the
text, links and photos stay editable in the block editor.

Run from anywhere:  python3 wordpress/build/convert.py
Writes figleaf/content/*.html, figleaf/content/manifest.json,
figleaf/parts/header.html, figleaf/parts/footer.html, figleaf/templates/*.html,
figleaf/profiles.json and copies the site's assets into figleaf/site/assets.
"""
import json, os, re, shutil
from common import REPO, page_files, page_path, fix_urls, resolve
from htmltree import parse, outer, inner, VOID

THEME = os.path.join(REPO, 'wordpress', 'figleaf')

INLINE = {'a', 'abbr', 'b', 'br', 'cite', 'code', 'em', 'i', 'mark', 'q', 's', 'small', 'span',
          'strong', 'sub', 'sup', 'time', 'u', 'wbr', 'data', 'bdi', 'bdo', 'kbd', 'dfn', 'var', 'del', 'ins'}
RAW = {'svg', 'script', 'style', 'noscript', 'iframe', 'video', 'audio', 'picture', 'select',
       'textarea', 'template', 'object', 'canvas', 'math'}


# The SEO tags in each page (seo/apply.py) carry full addresses: share images on the static
# site and page addresses on figleafagency.com. In WordPress they become the theme's own copy
# of the image and the WordPress site's own address, so they are right on any domain.
SITE_ASSETS = re.compile(r'https://fig-leaf-concepts\.vercel\.app/(assets/[^"\s]*)')
SITE_PAGES = re.compile(r'https://figleafagency\.com(/[^"\s]*)')


def site_tokens(s):
    s = SITE_ASSETS.sub(lambda m: '{{asset:%s}}' % m.group(1), s)
    return SITE_PAGES.sub(lambda m: '{{home:%s}}' % m.group(1), s)


def jattrs(d):
    s = json.dumps(d, ensure_ascii=False, separators=(',', ':'))
    return (s.replace('\\"', '\\u0022').replace('--', '\\u002d\\u002d').replace('<', '\\u003c')
             .replace('>', '\\u003e').replace('&', '\\u0026'))


def block(attrs, children=None):
    if children is None:
        return '<!-- wp:figleaf/el %s /-->' % jattrs(attrs)
    return '<!-- wp:figleaf/el %s -->%s<!-- /wp:figleaf/el -->' % (jattrs(attrs), ''.join(children))


def ws_of(s):
    return '\n' if '\n' in s else ' '


def is_leaf(n):
    for d in n.iter():
        if d is n or d.tag[0] == '#':
            continue
        if d.tag not in INLINE:
            return False
    return True


def el_attrs(n):
    out = {'tag': n.tag}
    if n.attrs:
        out['a'] = {k: ('' if v is None else v) for k, v in n.attrs}
        bare = [k for k, v in n.attrs if v is None]
        if bare:
            out['bare'] = bare
    return out


def convert(n):
    """One element -> block markup (string). Whitespace is handled by the caller."""
    if n.tag in RAW:
        return block({'tag': '#raw', 'html': outer(n)})
    a = el_attrs(n)
    if n.tag in VOID:
        return block(a)
    kids = [c for c in n.children if c.tag != '#comment']
    if is_leaf(n):
        a['text'] = ''.join(outer(c) for c in kids)
        return block(a)
    return block(a, children_blocks(kids, a))


def children_blocks(kids, parent_attrs):
    out = []   # list of [attrs-dict-or-None, markup] so trailing ws can be patched
    items = []
    lead = ''
    for c in kids:
        if c.tag == '#text':
            if c.text.strip() == '':
                if items:
                    items[-1]['ws'] = ws_of(c.text)
                else:
                    lead = ws_of(c.text)
                continue
            items.append({'node': c, 'text': True})
            continue
        items.append({'node': c})
    if lead:
        parent_attrs['lead'] = lead
    for it in items:
        c = it['node']
        if it.get('text'):
            b = {'tag': '#text', 'text': c.text}
            if 'ws' in it:
                b['ws'] = it['ws']
            out.append(block(b))
            continue
        m = convert(c)
        if 'ws' in it:
            # add "ws" to that block's attributes
            m = add_attr(m, 'ws', it['ws'])
        out.append(m)
    return out


def add_attr(markup, key, value):
    m = re.match(r'<!-- wp:figleaf/el (\{.*?\}) (/?)-->', markup, re.S)
    # the first comment is this block's own; its JSON never contains "-->"
    head = markup[:m.end()]
    js = head[len('<!-- wp:figleaf/el '):head.rindex('}') + 1]
    d = json.loads(js)
    d[key] = value
    return '<!-- wp:figleaf/el %s %s-->' % (jattrs(d), m.group(2)) + markup[m.end():]


def page_title(slug, doc_title):
    import html as h
    t = h.unescape(re.sub(r'\s*\|.*$', '', doc_title)).replace('Get a quote · ', '').strip()
    t = re.sub(r' in New Jersey$', '', t)
    t = t.split(',')[0]
    return {'home': 'Home', 'about': 'About', 'crq': 'Get a Quote', 'crq-form': 'Quote Form'}.get(slug, t)


def page_slug(rel):
    p = page_path(rel).strip('/')
    return p or 'home'


def main():
    pages = page_files()
    manifest, profiles, prof_of = [], {}, {}
    sprite_syms, sprite_attrs = {}, None
    header_by_page, footer_by_page, fla = {}, {}, None
    for rel in pages:
        base = page_path(rel)
        root = parse(open(os.path.join(REPO, rel), encoding='utf-8').read())
        fix_urls(root, base)
        html = root.find(lambda n: n.tag == 'html')
        head = root.find(lambda n: n.tag == 'head')
        body = root.find(lambda n: n.tag == 'body')

        # ---- head: shared assets (profile) and this page's own tags
        assets, own, title = [], [], ''
        for c in head.elements():
            if c.tag == 'title':
                title = inner(c).strip()
            elif c.tag == 'meta':
                if c.attr('name') in ('description', 'twitter:card') or (c.attr('property') or '').startswith('og:'):
                    own.append(outer(c))
            elif c.tag == 'link' and c.attr('rel') == 'canonical':
                continue
            elif c.tag == 'script' and c.attr('type') == 'application/ld+json':
                own.append(outer(c))
            else:
                assets.append(outer(c))

        els = body.elements()
        fi = next(i for i, c in enumerate(els) if c.tag == 'footer')
        tail = []
        fla_html = ''
        for c in els[fi + 1:]:
            if c.tag == 'script':
                if 'review/' in (c.attr('src') or '') or 'review-bar__step' in inner(c):
                    continue
                tail.append(outer(c))
            elif 'fla' in c.classes():
                fla = fla or c
                q = c.find(lambda n: 'fla__quote' in n.classes())
                fla_href = q.attr('href') if q else ''
                if not q:
                    fla_html = outer(c)   # this page's floating buttons differ: keep its own
        key = json.dumps([html.attrs, assets, tail])
        if key not in prof_of:
            name = page_slug(rel).split('/')[-1] if page_slug(rel) != 'home' else 'home'
            prof_of[key] = name
            profiles[name] = {'html': {k: v for k, v in html.attrs if k != 'lang'},
                              'head': '\n'.join(assets), 'foot': '\n'.join(tail)}
        profile = prof_of[key]

        # ---- sprite (one shared copy), header and footer
        sprite = els[0]
        sprite_attrs = sprite_attrs or sprite.attrs
        page_sprite = outer(sprite)
        for s in sprite.elements():
            sprite_syms.setdefault(s.attr('id'), outer(s))
        header = next(c for c in els if c.tag == 'header')
        footer = els[fi]
        header_by_page[rel] = header
        footer_by_page[rel] = footer

        # ---- main content
        main_el = next(c for c in els if c.tag == 'main')
        content = convert(main_el)
        slug = page_slug(rel)
        fname = slug.replace('/', '--') + '.html'
        os.makedirs(os.path.join(THEME, 'content'), exist_ok=True)
        open(os.path.join(THEME, 'content', fname), 'w', encoding='utf-8').write(content + '\n')
        cta = header.find(lambda n: 'site-header__cta' in n.classes())
        current = []
        for pname, part in (('header', header), ('footer', footer)):
            seen = {}
            for n in part.iter():
                if n.tag != 'a':
                    continue
                h = n.attr('href')
                k = seen.get(h, 0)
                seen[h] = k + 1
                if n.attr('aria-current') == 'page':
                    current.append('%s|%s|%d' % (pname, h, k))
        manifest.append({
            'path': slug, 'file': fname, 'profile': profile,
            'title': page_title(slug, title),
            'cta': cta.attr('href') if cta else '', 'fla': fla_href, 'fla_html': fla_html, 'sprite': page_sprite, 'current': current,
            'doc_title': title, 'head': site_tokens('\n'.join(own)),
            'quote_anchor': bool(main_el.find(lambda n: n.attr('id') == 'quote')),
        })

    # ---- header and footer parts: from the homepage, current-page marks removed
    def clean(node):
        for n in node.iter():
            if n.tag[0] != '#':
                n.attrs = [(k, v) for k, v in n.attrs if k != 'aria-current']
        return node
    hdr = clean(header_by_page['index.html'])
    ftr = clean(footer_by_page['index.html'])
    os.makedirs(os.path.join(THEME, 'parts'), exist_ok=True)
    open(os.path.join(THEME, 'parts', 'header.html'), 'w').write(convert(hdr) + '\n')
    open(os.path.join(THEME, 'parts', 'footer.html'), 'w').write(convert(ftr) + '\n' + convert(fla) + '\n')

    # ---- templates
    from htmltree import attrs_html
    sprite_html = '<svg%s>%s</svg>' % (attrs_html(sprite_attrs), ''.join(sprite_syms.values()))
    skip = '<a class="skip-link" href="#main">Skip to content</a>'
    tpl = '\n'.join([
        block({'tag': '#sprite', 'lock': {'move': True, 'remove': True}}),
        block({'tag': '#raw', 'html': skip, 'lock': {'move': True, 'remove': True}}),
        '<!-- wp:template-part {"slug":"header","tagName":"div"} /-->',
        '<!-- wp:post-content {"lock":{"move":true,"remove":true}} /-->',
        '<!-- wp:template-part {"slug":"footer","tagName":"div"} /-->',
    ]) + '\n'
    os.makedirs(os.path.join(THEME, 'templates'), exist_ok=True)
    for t in ('page', 'front-page', 'index', 'single', '404'):
        open(os.path.join(THEME, 'templates', t + '.html'), 'w').write(tpl)

    json.dump(profiles, open(os.path.join(THEME, 'profiles.json'), 'w'), indent=1, ensure_ascii=False)
    json.dump(manifest, open(os.path.join(THEME, 'content', 'manifest.json'), 'w'), indent=1, ensure_ascii=False)

    # ---- assets
    dst = os.path.join(THEME, 'site', 'assets')
    if os.path.exists(dst):
        shutil.rmtree(dst)
    shutil.copytree(os.path.join(REPO, 'assets'), dst, ignore=shutil.ignore_patterns('*.md', '.DS_Store'))
    open(os.path.join(THEME, 'site', 'sprite.html'), 'w').write(sprite_html)
    print('pages', len(manifest), 'profiles', sorted(profiles))


if __name__ == '__main__':
    main()
