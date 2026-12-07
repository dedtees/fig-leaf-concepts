import glob, os, posixpath, re
from htmltree import parse, outer, inner, Node

REPO = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '..'))

def page_files():
    out = []
    for p in sorted(glob.glob(os.path.join(REPO, '**/index.html'), recursive=True)):
        rel = os.path.relpath(p, REPO)
        if rel.startswith(('review', 'seo-review', 'checklist', 'wordpress', 'node_modules')):
            continue
        out.append(rel)
    out.remove('index.html')
    return ['index.html'] + out

def page_path(rel):
    """index.html -> '/', auto-insurance/index.html -> '/auto-insurance/'"""
    d = posixpath.dirname(rel)
    return '/' + (d + '/' if d else '')

PAGES = None

def resolve(url, base):
    """Turn a link from a page at `base` ('/auto-insurance/') into a site token or kept URL."""
    if url is None:
        return url
    u = url.strip()
    if u == '' or u.startswith(('#', 'mailto:', 'tel:', 'http:', 'https:', '//', 'data:', 'javascript:')):
        return url
    frag = ''
    if '#' in u:
        u, frag = u.split('#', 1)
        frag = '#' + frag
    q = ''
    if '?' in u:
        u, q = u.split('?', 1)
        q = '?' + q
    path = posixpath.normpath(posixpath.join(base, u))
    if u.endswith('/') or u in ('', '.', './'):
        path = path.rstrip('/') + '/'
    if path.startswith('/assets/'):
        return '{{asset:%s}}%s%s' % (path[1:], q, frag)
    if path == '//':
        path = '/'
    return '{{home:%s}}%s%s' % (path, q, frag)

URL_ATTRS = {'href', 'src', 'poster', 'action', 'data-src'}

def srcset(v, base):
    parts = []
    for item in v.split(','):
        bits = item.strip().split()
        if bits:
            bits[0] = resolve(bits[0], base)
        parts.append(' '.join(bits))
    return ', '.join(parts)

def fix_urls(node, base):
    """Rewrite every URL attribute in a subtree to tokens."""
    for n in node.iter():
        if n.tag[0] == '#':
            continue
        new = []
        for k, v in n.attrs:
            if v is not None and k in URL_ATTRS:
                v = resolve(v, base)
            elif v is not None and k in ('srcset', 'imagesrcset'):
                v = srcset(v, base)
            elif v is not None and k == 'style' and 'url(' in v:
                v = re.sub(r'url\((["\']?)([^)"\']+)\1\)', lambda m: 'url(%s%s%s)' % (m.group(1), resolve(m.group(2), base), m.group(1)), v)
            new.append((k, v))
        n.attrs = new
