"""Tiny helpers that write WordPress block markup (the comment delimiters plus
the exact HTML each core block saves), so the generated patterns open in the
block editor without "This block contains unexpected content" warnings.

Only the attributes this theme uses are handled. Everything returns strings.
"""
import html
import json

# --- PHP placeholders, resolved when WordPress loads the pattern file -------

def img(path):
    """URL of an image inside the theme's assets/images folder."""
    return "<?php echo esc_url( get_theme_file_uri( 'assets/images/%s' ) ); ?>" % path


def link(path):
    """URL of a page on this site, e.g. link('/contact/')."""
    return "<?php echo esc_url( home_url( '%s' ) ); ?>" % path


PHONE = 'tel:+19088623447'
PHONE_TEXT = '(908) 862-3447'

# --- internals --------------------------------------------------------------

def _json(attrs):
    if not attrs:
        return ''
    s = json.dumps(attrs, separators=(',', ':'), ensure_ascii=False)
    # Same escaping WordPress uses inside block comments
    s = s.replace('--', '\\u002d\\u002d').replace('<!', '\\u003c!')
    return ' ' + s


def _css_value(v):
    if isinstance(v, str) and v.startswith('var:preset|'):
        _, kind, slug = v.split('|')
        return 'var(--wp--preset--%s--%s)' % (kind, slug)
    return v


def _style(attrs):
    st = attrs.get('style', {})
    out = []
    for side_key, prop in (('padding', 'padding'), ('margin', 'margin')):
        sp = st.get('spacing', {}).get(side_key)
        if sp:
            for side in ('top', 'right', 'bottom', 'left'):
                if side in sp:
                    out.append('%s-%s:%s' % (prop, side, _css_value(sp[side])))
    ty = st.get('typography', {})
    for k, prop in (('fontSize', 'font-size'), ('fontStyle', 'font-style'), ('fontWeight', 'font-weight'),
                    ('letterSpacing', 'letter-spacing'), ('lineHeight', 'line-height'),
                    ('textTransform', 'text-transform')):
        if k in ty:
            out.append('%s:%s' % (prop, ty[k]))
    dim = st.get('dimensions', {})
    if 'minHeight' in dim:
        out.append('min-height:%s' % dim['minHeight'])
    return ';'.join(out)


def _classes(*parts):
    return ' '.join(p for p in parts if p)


def _color_classes(a):
    c = []
    if a.get('textColor'):
        c += ['has-%s-color' % a['textColor'], 'has-text-color']
    if a.get('backgroundColor'):
        c += ['has-%s-background-color' % a['backgroundColor'], 'has-background']
    if a.get('style', {}).get('elements', {}).get('link'):
        c.append('has-link-color')
    return c


def _type_classes(a):
    c = []
    if a.get('fontSize'):
        c.append('has-%s-font-size' % a['fontSize'])
    if a.get('fontFamily'):
        c.append('has-%s-font-family' % a['fontFamily'])
    return c


def _attr_str(classes, style='', anchor=None):
    s = ''
    if anchor:
        s += ' id="%s"' % anchor
    if classes:
        s += ' class="%s"' % classes
    if style:
        s += ' style="%s"' % style
    return s


def esc(text):
    """Escape plain text for use inside block HTML."""
    return html.escape(text, quote=False)

# --- blocks -----------------------------------------------------------------

def group(children, tag='div', align=None, cls=None, **a):
    attrs = {}
    if tag != 'div':
        attrs['tagName'] = tag
    if align:
        attrs['align'] = align
    if cls:
        attrs['className'] = cls
    attrs.update(a)
    attrs.setdefault('layout', {'type': 'constrained'})
    classes = _classes('wp-block-group', 'align' + align if align else '', cls,
                       *_color_classes(attrs), *_type_classes(attrs))
    return '<!-- wp:group%s -->\n<%s%s>%s</%s>\n<!-- /wp:group -->' % (
        _json(attrs), tag, _attr_str(classes, _style(attrs), attrs.get('anchor')), ''.join('\n' + c for c in children) + '\n', tag)


def row(children, cls=None, justify=None, wrap=True, align_items=None, **a):
    layout = {'type': 'flex'}
    if not wrap:
        layout['flexWrap'] = 'nowrap'
    if justify:
        layout['justifyContent'] = justify
    if align_items:
        layout['verticalAlignment'] = align_items
    return group(children, cls=cls, layout=layout, **a)


def stack(children, cls=None, **a):
    return group(children, cls=cls, layout={'type': 'flex', 'orientation': 'vertical'}, **a)


def grid(children, cls=None, columns=None, min_width=None, **a):
    layout = {'type': 'grid'}
    if columns:
        layout['columnCount'] = columns
    if min_width:
        layout['minimumColumnWidth'] = min_width
    return group(children, cls=cls, layout=layout, **a)


def heading(text, level=2, cls=None, align=None, **a):
    attrs = {}
    if align:
        attrs['textAlign'] = align
    if level != 2:
        attrs['level'] = level
    if cls:
        attrs['className'] = cls
    attrs.update(a)
    classes = _classes('wp-block-heading', 'has-text-align-' + align if align else '',
                       *_color_classes(attrs), *_type_classes(attrs), cls)
    return '<!-- wp:heading%s -->\n<h%d%s>%s</h%d>\n<!-- /wp:heading -->' % (
        _json(attrs), level, _attr_str(classes, _style(attrs), attrs.get('anchor')), text, level)


def para(text, cls=None, align=None, **a):
    attrs = {}
    if align:
        attrs['align'] = align
    if cls:
        attrs['className'] = cls
    attrs.update(a)
    classes = _classes('has-text-align-' + align if align else '', *_color_classes(attrs),
                       *_type_classes(attrs), cls)
    return '<!-- wp:paragraph%s -->\n<p%s>%s</p>\n<!-- /wp:paragraph -->' % (
        _json(attrs), _attr_str(classes, _style(attrs)), text)


def a(href, text, new_tab=False):
    extra = ' target="_blank" rel="noreferrer noopener"' if new_tab else ''
    return '<a href="%s"%s>%s</a>' % (href, extra, text)


def gold(text):
    """Text in the gold highlight colour, the way the editor's Highlight tool saves it."""
    return ('<mark style="background-color:rgba(0, 0, 0, 0)" class="has-inline-color has-gold-color">%s</mark>'
            % text)


def button(text, href, cls=None, new_tab=False, **a):
    attrs = {}
    if cls:
        attrs['className'] = cls
    attrs.update(a)
    if new_tab:
        attrs['linkTarget'] = '_blank'
        attrs['rel'] = 'noreferrer noopener'
    link_classes = _classes('wp-block-button__link', *_color_classes(attrs), 'wp-element-button')
    extra = ' target="_blank" rel="noreferrer noopener"' if new_tab else ''
    return ('<!-- wp:button%s -->\n<div class="%s"><a class="%s" href="%s"%s>%s</a></div>\n<!-- /wp:button -->'
            % (_json(attrs), _classes('wp-block-button', cls), link_classes, href, extra, text))


def buttons(children, cls=None, justify=None):
    attrs = {}
    if cls:
        attrs['className'] = cls
    if justify:
        attrs['layout'] = {'type': 'flex', 'justifyContent': justify}
    return '<!-- wp:buttons%s -->\n<div class="%s">%s\n</div>\n<!-- /wp:buttons -->' % (
        _json(attrs), _classes('wp-block-buttons', cls), ''.join('\n' + c for c in children))


def columns(children, cls=None, valign=None, stack_mobile=True, align=None, **a):
    attrs = {}
    if valign:
        attrs['verticalAlignment'] = valign
    if not stack_mobile:
        attrs['isStackedOnMobile'] = False
    if align:
        attrs['align'] = align
    if cls:
        attrs['className'] = cls
    attrs.update(a)
    classes = _classes('wp-block-columns', 'align' + align if align else '',
                       'are-vertically-aligned-' + valign if valign else '',
                       '' if stack_mobile else 'is-not-stacked-on-mobile', *_color_classes(attrs), cls)
    return '<!-- wp:columns%s -->\n<div%s>%s\n</div>\n<!-- /wp:columns -->' % (
        _json(attrs), _attr_str(classes, _style(attrs)), ''.join('\n' + c for c in children))


def column(children, width=None, cls=None, valign=None, **a):
    attrs = {}
    if valign:
        attrs['verticalAlignment'] = valign
    if width:
        attrs['width'] = width
    if cls:
        attrs['className'] = cls
    attrs.update(a)
    style = _style(attrs)
    if width:
        style = 'flex-basis:%s' % width + (';' + style if style else '')
    classes = _classes('wp-block-column', 'is-vertically-aligned-' + valign if valign else '',
                       *_color_classes(attrs), cls)
    return '<!-- wp:column%s -->\n<div%s>%s\n</div>\n<!-- /wp:column -->' % (
        _json(attrs), _attr_str(classes, style), ''.join('\n' + c for c in children))


def image(src, alt='', cls=None, href=None, caption=None, size='full', new_tab=False):
    attrs = {'sizeSlug': size, 'linkDestination': 'custom' if href else 'none'}
    if cls:
        attrs['className'] = cls
    if href and new_tab:
        attrs['linkTarget'] = '_blank'
    img_tag = '<img src="%s" alt="%s"/>' % (src, html.escape(alt))
    if href:
        img_tag = '<a href="%s"%s>%s</a>' % (href, ' target="_blank" rel="noreferrer noopener"' if new_tab else '', img_tag)
    cap = '<figcaption class="wp-element-caption">%s</figcaption>' % caption if caption else ''
    return '<!-- wp:image%s -->\n<figure class="%s">%s%s</figure>\n<!-- /wp:image -->' % (
        _json(attrs), _classes('wp-block-image', 'size-' + size, cls), img_tag, cap)


def cover(children, src, cls=None, dim=40, overlay='ink', min_height=None, align=None, alt=''):
    attrs = {'url': src}
    if alt:
        attrs['alt'] = alt
    attrs['dimRatio'] = dim
    attrs['overlayColor'] = overlay
    attrs['isUserOverlayColor'] = True
    if min_height:
        attrs['minHeight'] = min_height
        attrs['minHeightUnit'] = 'px'
    if align:
        attrs['align'] = align
    if cls:
        attrs['className'] = cls
    attrs['layout'] = {'type': 'constrained'}
    dim_class = 'has-background-dim-%d' % (round(dim / 10) * 10) if dim else ''
    style = ' style="min-height:%dpx"' % min_height if min_height else ''
    return ('<!-- wp:cover%s -->\n<div class="%s"%s><span aria-hidden="true" class="%s"></span>'
            '<img class="wp-block-cover__image-background" alt="%s" src="%s" data-object-fit="cover"/>'
            '<div class="wp-block-cover__inner-container">%s\n</div></div>\n<!-- /wp:cover -->') % (
        _json(attrs), _classes('wp-block-cover', 'align' + align if align else '', cls), style,
        _classes('wp-block-cover__background', 'has-%s-background-color' % overlay, dim_class, 'has-background-dim'),
        html.escape(alt), src, ''.join('\n' + c for c in children))


def ul(items, cls=None):
    attrs = {'className': cls} if cls else {}
    lis = ''.join('\n<!-- wp:list-item -->\n<li>%s</li>\n<!-- /wp:list-item -->' % i for i in items)
    return '<!-- wp:list%s -->\n<ul class="%s">%s\n</ul>\n<!-- /wp:list -->' % (
        _json(attrs), _classes('wp-block-list', cls), lis)


def details(summary, children, cls=None):
    attrs = {'className': cls} if cls else {}
    return '<!-- wp:details%s -->\n<details class="%s"><summary>%s</summary>%s\n</details>\n<!-- /wp:details -->' % (
        _json(attrs), _classes('wp-block-details', cls), summary, ''.join('\n' + c for c in children))


def raw_html(content):
    return '<!-- wp:html -->\n%s\n<!-- /wp:html -->' % content


def shortcode(code):
    return '<!-- wp:shortcode -->\n%s\n<!-- /wp:shortcode -->' % code


def separator(cls=None):
    attrs = {'className': cls} if cls else {}
    return '<!-- wp:separator%s -->\n<hr class="%s"/>\n<!-- /wp:separator -->' % (
        _json(attrs), _classes('wp-block-separator', 'has-alpha-channel-opacity', cls))


def spacer(height):
    return ('<!-- wp:spacer {"height":"%s"} -->\n<div style="height:%s" aria-hidden="true" class="wp-block-spacer"></div>\n'
            '<!-- /wp:spacer -->') % (height, height)


def pattern_file(slug, title, categories, body, description=None, block_types=None, post_types=None,
                 inserter=True, keywords=None, viewport=1400):
    head = ['<?php', '/**', ' * Title: %s' % title, ' * Slug: figleaf/%s' % slug,
            ' * Categories: %s' % ', '.join(categories)]
    if description:
        head.append(' * Description: %s' % description)
    if keywords:
        head.append(' * Keywords: %s' % ', '.join(keywords))
    if block_types:
        head.append(' * Block Types: %s' % block_types)
    if post_types:
        head.append(' * Post Types: %s' % post_types)
    head.append(' * Viewport Width: %d' % viewport)
    if not inserter:
        head.append(' * Inserter: no')
    head += [' *', ' * Generated by wordpress/build/build.py from the static site.', ' */', '?>']
    return '\n'.join(head) + '\n' + body + '\n'
