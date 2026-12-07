"""Writes the search tags, share tags, schema and photo alt text from seo/seo.json
into every page of the site.

Run from anywhere:  python3 seo/apply.py
Then rebuild the WordPress theme:  python3 wordpress/build/convert.py

For each page it rewrites, in the <head>:
  <title>, meta description, the Open Graph and Twitter tags, and the JSON-LD schema
and in the <body>: the alt text of the photos listed under "alt".
Everything else in the page is left exactly as it is. Running it twice changes nothing.
"""
import html, json, os, re, sys

REPO = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))
DATA = json.load(open(os.path.join(REPO, 'seo', 'seo.json'), encoding='utf-8'))
SITE = DATA['site'].rstrip('/')
# Share images and the logo are served by whichever site is showing the page. The static site
# points at its own copy; the WordPress build turns this prefix into the theme's asset address.
ASSETS = 'https://fig-leaf-concepts.vercel.app/assets/'
A = DATA['agency']


def esc(s):
    return html.escape(s, quote=True)


def page_file(path):
    return os.path.join(REPO, path.strip('/'), 'index.html') if path != '/' else os.path.join(REPO, 'index.html')


def agency_node():
    return {
        '@type': 'InsuranceAgency', '@id': SITE + '/#agency', 'name': A['name'], 'alternateName': A['alternateName'],
        'url': SITE + '/', 'logo': ASSETS + A['logo'], 'image': ASSETS + A['image'], 'description': A['description'],
        'telephone': A['telephone'], 'faxNumber': A['faxNumber'], 'email': A['email'],
        'address': {'@type': 'PostalAddress', 'streetAddress': A['streetAddress'], 'addressLocality': A['addressLocality'],
                    'addressRegion': A['addressRegion'], 'postalCode': A['postalCode'], 'addressCountry': 'US'},
        'areaServed': {'@type': 'State', 'name': 'New Jersey'},
        'openingHoursSpecification': [{'@type': 'OpeningHoursSpecification', 'dayOfWeek': A['days'],
                                       'opens': A['opens'], 'closes': A['closes']}],
        'sameAs': A['sameAs'],
    }


def breadcrumbs(p):
    trail = [('Home', '/')]
    if p['path'].startswith('/about/') and p['path'] != '/about/':
        trail.append(('About', '/about/'))
    if p['path'] != '/':
        trail.append((p['name'], p['path']))
    else:
        return None
    return {'@type': 'BreadcrumbList', 'itemListElement': [
        {'@type': 'ListItem', 'position': i + 1, 'name': n, 'item': SITE + u} for i, (n, u) in enumerate(trail)]}


def schema(p, body):
    url = SITE + p['path']
    graph = [agency_node()]
    if 'service' in p:
        graph.append({'@type': 'Service', 'name': p['name'] + ' in New Jersey', 'serviceType': p['service'], 'url': url,
                      'areaServed': {'@type': 'State', 'name': 'New Jersey'}, 'provider': {'@id': SITE + '/#agency'}})
    if p['path'] == '/contact/':
        graph.append({'@type': 'ContactPage', 'name': 'Contact ' + A['name'], 'url': url, 'about': {'@id': SITE + '/#agency'}})
    if 'person' in p:
        person = {'@type': 'Person', 'name': p['name'], 'url': url, 'worksFor': {'@id': SITE + '/#agency'}}
        if p['person'].get('jobTitle'):
            person['jobTitle'] = p['person']['jobTitle']
        m = re.search(r'<img[^>]*src="(?:\.\./)+assets/(shared/assets/team/[^"]+)"', body)
        if m:
            person['image'] = ASSETS + m.group(1)
        graph.append(person)
    bc = breadcrumbs(p)
    if bc:
        graph.append(bc)
    return json.dumps({'@context': 'https://schema.org', '@graph': graph}, indent=2, ensure_ascii=False)


def head_block(p, body):
    img = ASSETS + p['og_image']
    lines = [
        '<meta name="description" content="%s">' % esc(p['description']),
        '<link rel="canonical" href="%s">' % (SITE + p['path']),
        '',
        '<meta property="og:type" content="website">',
        '<meta property="og:site_name" content="%s">' % esc(A['name']),
        '<meta property="og:locale" content="en_US">',
        '<meta property="og:title" content="%s">' % esc(p['og_title']),
        '<meta property="og:description" content="%s">' % esc(p['og_description']),
        '<meta property="og:url" content="%s">' % (SITE + p['path']),
        '<meta property="og:image" content="%s">' % img,
        '<meta property="og:image:width" content="1200">',
        '<meta property="og:image:height" content="630">',
        '<meta property="og:image:alt" content="%s">' % esc(p['og_title']),
        '<meta name="twitter:card" content="summary_large_image">',
        '',
        '<script type="application/ld+json">',
    ]
    out = '\n'.join(('  ' + l) if l else '' for l in lines)
    out += '\n' + '\n'.join('  ' + l for l in schema(p, body).split('\n')) + '\n  </script>'
    return out


SEO_TAG = re.compile(
    r'[ \t]*(<meta\s+name="description"[^>]*>|<link\s+rel="canonical"[^>]*>|<meta\s+property="og:[^"]*"[^>]*>|'
    r'<meta\s+name="twitter:[^"]*"[^>]*>|<script\s+type="application/ld\+json">[\s\S]*?</script>)[ \t]*\n?')


def apply_page(p):
    f = page_file(p['path'])
    s = open(f, encoding='utf-8').read()
    head_end = s.index('</head>')
    head, body = s[:head_end], s[head_end:]

    head, n = re.subn(r'<title>[\s\S]*?</title>', '<title>%s</title>' % esc(p['title']), head, count=1)
    if not n:
        sys.exit('no <title> in ' + f)
    # take out the old SEO tags (and the blank lines they leave), then put the new block after <title>
    head = SEO_TAG.sub('', head)
    head = re.sub(r'\n(?:[ \t]*\n){2,}', '\n\n', head)
    head = head.replace('<title>%s</title>' % esc(p['title']),
                        '<title>%s</title>\n%s' % (esc(p['title']), head_block(p, body)), 1)

    for a in DATA['alt']:
        if a['page'] != p['path']:
            continue
        pat = re.compile(r'<img\b[^>]*src="[^"]*%s[^"]*"[^>]*>' % re.escape(a['image']))
        hits = 0

        def put(m):
            nonlocal hits
            hits += 1
            tag = m.group(0)
            if re.search(r'\salt="', tag):
                return re.sub(r'\salt="[^"]*"', ' alt="%s"' % esc(a['alt']), tag, count=1)
            return tag.replace('<img', '<img alt="%s"' % esc(a['alt']), 1)
        body = pat.sub(put, body)
        if not hits:
            sys.exit('alt: no image matching %r on %s' % (a['image'], p['path']))

    out = head + body
    if out != s:
        open(f, 'w', encoding='utf-8').write(out)
        return True
    return False


def main():
    changed = [p['path'] for p in DATA['pages'] if apply_page(p)]
    print('%d pages, %d changed' % (len(DATA['pages']), len(changed)))


if __name__ == '__main__':
    main()
