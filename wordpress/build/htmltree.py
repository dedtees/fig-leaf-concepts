"""A small HTML tree that keeps attribute order and raw text (entities untouched)."""
from html.parser import HTMLParser

VOID = {'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr'}
RAWTEXT = {'script', 'style'}


class Node:
    def __init__(self, tag, attrs=None, parent=None):
        self.tag = tag            # '#text', '#comment', '#doctype' or an element name
        self.attrs = attrs or []  # list of (name, value or None)
        self.children = []
        self.parent = parent
        self.text = ''
        self.selfclose = False

    def attr(self, name, default=None):
        for k, v in self.attrs:
            if k == name:
                return v
        return default

    def classes(self):
        return (self.attr('class') or '').split()

    def elements(self):
        return [c for c in self.children if c.tag[0] != '#']

    def iter(self):
        yield self
        for c in self.children:
            yield from c.iter()

    def find(self, pred):
        for n in self.iter():
            if n.tag[0] != '#' and pred(n):
                return n
        return None


def esc_attr(v):
    return v.replace('&', '&amp;').replace('"', '&quot;').replace('<', '&lt;').replace('>', '&gt;')


def attrs_html(attrs):
    out = ''
    for k, v in attrs:
        out += ' ' + k if v is None else ' %s="%s"' % (k, esc_attr(v))
    return out


def outer(n):
    if n.tag == '#text':
        return n.text
    if n.tag == '#comment':
        return '<!--%s-->' % n.text
    if n.tag == '#doctype':
        return '<!%s>' % n.text
    if n.tag in VOID:
        return '<%s%s>' % (n.tag, attrs_html(n.attrs))
    if n.selfclose:
        return '<%s%s/>' % (n.tag, attrs_html(n.attrs))
    return '<%s%s>%s</%s>' % (n.tag, attrs_html(n.attrs), inner(n), n.tag)


def inner(n):
    return ''.join(outer(c) for c in n.children)


class _Builder(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=False)
        self.root = Node('#root')
        self.cur = self.root
        self.svg_depth = 0

    def handle_starttag(self, tag, attrs):
        n = Node(tag, attrs, self.cur)
        self.cur.children.append(n)
        if tag not in VOID:
            self.cur = n
        if tag == 'svg':
            self.svg_depth += 1

    def handle_startendtag(self, tag, attrs):
        n = Node(tag, attrs, self.cur)
        n.selfclose = tag not in VOID
        self.cur.children.append(n)

    def handle_endtag(self, tag):
        if tag in VOID:
            return
        n = self.cur
        while n is not self.root and n.tag != tag:
            n = n.parent
        if n is self.root:
            return  # stray end tag
        self.cur = n.parent
        if tag == 'svg':
            self.svg_depth -= 1

    def _text(self, s):
        if self.cur.children and self.cur.children[-1].tag == '#text':
            self.cur.children[-1].text += s
        else:
            t = Node('#text', parent=self.cur)
            t.text = s
            self.cur.children.append(t)

    def handle_data(self, data):
        self._text(data)

    def handle_entityref(self, name):
        self._text('&%s;' % name)

    def handle_charref(self, name):
        self._text('&#%s;' % name)

    def handle_comment(self, data):
        c = Node('#comment', parent=self.cur)
        c.text = data
        self.cur.children.append(c)

    def handle_decl(self, decl):
        c = Node('#doctype', parent=self.cur)
        c.text = decl
        self.cur.children.append(c)


def parse(html):
    b = _Builder()
    b.feed(html)
    b.close()
    return b.root
