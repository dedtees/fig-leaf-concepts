"""Builds the Fig Leaf WordPress theme's patterns from the static site.

Run from the repository root:  python3 wordpress/build/build.py

Hand-written layouts (header, footer, homepage, About, Contact, Get a Quote)
live in this file. The insurance pages and the carrier list are read from the
static site's HTML, so their wording stays identical to the live site.
"""
import html
import os
import re
import shutil
import sys

sys.path.insert(0, os.path.dirname(__file__))
from blocks import *  # noqa: E402,F401,F403

ROOT = os.getcwd()
THEME = os.path.join(ROOT, 'wordpress', 'figleaf')
PATTERNS = os.path.join(THEME, 'patterns')
IMAGES = os.path.join(THEME, 'assets', 'images')

MAPS = 'https://www.google.com/maps/dir/?api=1&amp;destination=1338+State+Route+36%2C+Hazlet%2C+NJ+07730'
REVIEWS = 'https://www.google.com/maps/search/?api=1&amp;query=The+Fig+Leaf+Agency+Hazlet+NJ'
CRQ = 'https://secure.consumerratequotes.com/ConsumerV2?SiteKey=3006535&amp;ref1=Website'
EMAIL = 'quotes@figleafagency.com'

PERSONAL = [
    ('Auto Insurance', 'auto-insurance'), ('Homeowners Insurance', 'homeowners-insurance'),
    ('Boat Insurance', 'boat-insurance'), ('Personal Umbrella Insurance', 'personal-umbrella-insurance'),
    ('Renters Insurance', 'renters-insurance'), ('Condo Owners Insurance', 'condo-insurance'),
    ('Health Insurance', 'health-insurance'), ('Life Insurance', 'life-insurance'),
    ('Pet Insurance', 'pet-insurance'),
]
BUSINESS = [
    ('Commercial Auto Insurance', 'commercial-auto-insurance'), ('Workers Comp Insurance', 'workers-comp-insurance'),
    ('General Liability Insurance', 'general-liability-insurance'), ('Commercial Umbrella', 'commercial-umbrella-insurance'),
    ('Employee Benefits', 'employee-benefits'), ('Contractors Policies', 'contractors-policies'),
]

written = []


def write(name, content):
    os.makedirs(PATTERNS, exist_ok=True)
    with open(os.path.join(PATTERNS, name + '.php'), 'w') as fh:
        fh.write(content)
    written.append(name)


def J(*blocks):
    return '\n'.join(blocks)


def split_head(title, text_blocks, cls='', dark=False):
    """Heading on the left, gold rule, text on the right (the site's section intro)."""
    return columns([
        column([heading(title, cls='fl-split__title')], width='42%'),
        column(text_blocks, width='58%'),
    ], cls=_c('fl-split', cls), valign='center')


def _c(*parts):
    return ' '.join(p for p in parts if p)


def call_link(text='Call ' + PHONE_TEXT, cls='fl-call'):
    return para(a(PHONE, text), cls=cls)


def stars(cls='fl-stars'):
    return '<span class="%s" role="img" aria-label="5 out of 5 stars">★★★★★</span>' % cls

# =============================================================================
# Header and footer
# =============================================================================

def header():
    nav = ('<!-- wp:navigation {"overlayBackgroundColor":"ink","overlayTextColor":"white","className":"fl-nav",'
           '"layout":{"type":"flex","justifyContent":"right","flexWrap":"nowrap"}} /-->')
    logo = '<!-- wp:site-logo {"width":230,"shouldSyncIcon":false,"className":"fl-logo"} /-->'
    body = group([
        row([
            para(a(MAPS, '1338 State Route 36, Hazlet, NJ 07730', new_tab=True), cls='fl-icon fl-icon--pin'),
            para(a(PHONE, '<strong>' + PHONE_TEXT + '</strong>'), cls='fl-icon fl-icon--phone'),
            para('Mon to Fri, 9 AM to 5 PM', cls='fl-icon fl-icon--clock'),
        ], cls='fl-utility', justify='right', align='wide'),
        row([
            logo,
            row([nav, buttons([button('Get a Quote', link('/get-a-quote/'), cls='is-style-outline fl-btn-header')])],
                cls='fl-header__nav', wrap=False, justify='right'),
        ], cls='fl-header__main', justify='space-between', wrap=False, align='wide'),
    ], align='full', cls='fl-header', backgroundColor='ink', textColor='white')
    write('header', pattern_file('header', 'Header', ['header'], body,
                                 block_types='core/template-part/header', inserter=False))


def footer():
    def col(title, items):
        return column([heading(title, level=2, cls='fl-footer__head'),
                       ul([a(link('/%s/' % slug) if not slug.startswith(('http', '#', '<')) else slug, text)
                           for text, slug in items], cls='fl-footer__links')])
    company = [('About Us', 'about'), ('Meet Our Team', link('/about/#team')), ('Carriers', 'carriers'),
               ('Contact', 'contact'), ('Get a Quote', 'get-a-quote')]
    body = group([
        columns([
            column([
                image(img('figleaf-logo-full.png'), 'The Fig Leaf Agency', cls='fl-footer__logo', href=link('/')),
                para('The Fig Leaf Agency cordially invites you to experience a new level of customer service and '
                     'hustle that we believe you will find unparalleled in our field.'),
                para(a(MAPS, '1338 State Route 36, Hazlet, NJ 07730', new_tab=True) + '<br>'
                     + '<strong>' + a(PHONE, PHONE_TEXT) + '</strong><br>Fax (908) 357-2241<br>'
                     + a('mailto:' + EMAIL, EMAIL), cls='fl-footer__contact'),
            ], width='26%', cls='fl-footer__brand'),
            col('Personal Insurance', PERSONAL),
            col('Business Insurance', BUSINESS),
            col('Company', company),
            column([
                heading('Memberships', level=2, cls='fl-footer__head'),
                group([
                    image(img('badges/bni-logo.png'), 'BNI'),
                    image(img('badges/gateway-chamber-logo.png'), 'Gateway Chamber of Commerce'),
                    image(img('badges/digicert-logo.png'), 'DigiCert secured'),
                ], cls='fl-footer__badges', layout={'type': 'flex', 'orientation': 'vertical'}),
                '<!-- wp:social-links {"iconColor":"white","iconColorValue":"#ffffff","className":"is-style-logos-only fl-footer__social"} -->\n'
                '<ul class="wp-block-social-links has-icon-color is-style-logos-only fl-footer__social">'
                '<!-- wp:social-link {"url":"https://www.facebook.com/thefigleafagency/","service":"facebook","label":"Follow us on Facebook"} /-->'
                '</ul>\n<!-- /wp:social-links -->',
            ]),
        ], cls='fl-footer__cols', align='wide'),
        group([para('© [figleaf_year] The Fig Leaf Insurance Agency. All rights reserved.')],
              cls='fl-footer__bottom', align='wide'),
        group([buttons([button('Get a Quote', link('/get-a-quote/'), cls='fl-float__btn')])], cls='fl-float'),
    ], align='full', cls='fl-footer', backgroundColor='ink', textColor='white')
    write('footer', pattern_file('footer', 'Footer', ['footer'], body,
                                 block_types='core/template-part/footer', inserter=False))

# =============================================================================
# Shared sections
# =============================================================================

def page_hero(crumbs, title_html, lead, actions, photo, photo_alt):
    """Dark page header with a tilted photo on the right (insurance pages, Contact)."""
    return group([
        columns([
            column([
                para(crumbs, cls='fl-crumbs'),
                heading(title_html, level=1, cls='fl-page-title', textColor='white'),
                para(lead, cls='fl-lead'),
                actions,
            ], width='58%'),
            column([image(photo, photo_alt, cls='is-style-tilted')], width='42%'),
        ], cls='fl-hero-split', valign='center', align='wide'),
    ], align='full', cls='fl-page-hero fl-grid-bg', backgroundColor='ink', textColor='white')


def quote_band(title, text):
    return group([
        group([
            columns([
                column([heading(title, cls='fl-band__title', textColor='white'), para(text)], width='62%'),
                column([buttons([button('Start My Quote', '#quote')], justify='center'),
                        call_link(cls='fl-call fl-call--center')], width='38%'),
            ], valign='center'),
        ], cls='fl-band', align='wide', backgroundColor='ink', textColor='white'),
    ], align='full', cls='fl-section fl-section--tight')


def crq_card():
    return group([
        para('<strong>Secure quote form</strong> <span>Form not showing? ' + a(link('/get-a-quote/'), 'Open it on its own page') + '</span>',
             cls='fl-quote-card__bar'),
        raw_html('<iframe class="fl-crq-frame" src="%s" title="Fig Leaf Agency quote request form" loading="lazy" '
                 'referrerpolicy="strict-origin-when-cross-origin"></iframe>' % CRQ),
    ], cls='fl-quote-card')


def form_card(intro, topic, group_name, placeholder):
    return group([
        para('<strong>Quote request</strong> <span>Prefer email? ' + a('mailto:' + EMAIL, EMAIL) + '</span>',
             cls='fl-quote-card__bar'),
        para(intro, cls='fl-quote-card__intro'),
        shortcode('[figleaf_form topic="%s" topics="%s" message="%s" button="Send My Request"]'
                  % (topic, group_name, placeholder.replace('"', "'"))),
    ], cls='fl-quote-card fl-quote-card--form')


def talk_card(photo, alt, text):
    return J(
        group([
            image(photo, alt, cls='fl-talk__photo'),
            group([
                heading('Rather talk it through?', level=3, textColor='white'),
                para(text),
                buttons([button(PHONE_TEXT, PHONE, cls='fl-btn-phone')]),
            ], cls='fl-talk__body'),
        ], cls='fl-talk', backgroundColor='forest', textColor='white'),
        para('Quotes are free and there’s no obligation to buy.', cls='fl-icon fl-icon--shield fl-note'),
    )


def quote_section(card, aside):
    return group([
        heading('Get your Free Insurance Quote', cls='fl-quote__title', anchor='quote'),
        columns([column([card], width='62%'), column([aside], width='38%')], cls='fl-quote', align='wide'),
    ], align='full', cls='fl-section')

# =============================================================================
# Homepage
# =============================================================================

HERO_CARDS = [
    ('01', 'Auto', 'hero/car.jpg', 'Auto insurance', 'Liability, collision and comprehensive, compared across our carriers.',
     'Start a car insurance quote', '/get-a-quote/'),
    ('02', 'Home', 'hero/home.jpg', 'Homeowners insurance', 'Your house, your belongings and your liability, explained line by line.',
     'Start a home insurance quote', '/get-a-quote/'),
    ('03', 'Business', 'hero/business.jpg', 'Business insurance', 'Liability, property, commercial auto and workers comp for local businesses.',
     'See business coverage', '/general-liability-insurance/'),
    ('04', 'Boat', 'hero/boat.jpg', 'Boat insurance', 'Hull, liability and on-the-water coverage for weekends on the bay.',
     'Ask about boat coverage', '/boat-insurance/'),
]

COVERAGE = [
    ('coverage-auto.svg', 'Auto Insurance', 'Protect yourself, your passengers and your vehicle from accidents, damage and the unexpected.', 'auto-insurance'),
    ('coverage-home.svg', 'Home Insurance', 'Protect your home, belongings and property from damage, theft, accidents and liability.', 'homeowners-insurance'),
    ('coverage-boat.svg', 'Boat Insurance', 'Protect your boat, passengers and yourself with coverage for damage, accidents, liability and more.', 'boat-insurance'),
    ('coverage-umbrella.svg', 'Personal Umbrella', 'Protect your assets and future earnings with extra liability coverage when you need it most.', 'personal-umbrella-insurance'),
]

SERVICES = [
    (img('business-insurance.jpg'), 'Business Insurance', 'Protection for New Jersey shops, offices and service businesses, from general liability and commercial auto to workers comp and employee benefits.',
     'Learn more', link('/general-liability-insurance/')),
    ('https://figleafagency.com/wp-content/uploads/contractor-policies.jpg', 'Contractor Policies', 'Coverage built for trades working across New Jersey, including general liability, tools and equipment, and workers comp all in one place.',
     'Learn more', link('/contractors-policies/')),
    ('https://figleafagency.com/wp-content/uploads/defensive-driving-course.jpg', 'Defensive Driving Course', 'Remove points from your license and earn a discount on your car insurance while taking the course on your own schedule.',
     'Ask about the course', link('/contact/')),
    (img('life-insurance.jpg'), 'Life Insurance', 'Term and whole life policies that keep your family secure, compared across our carriers and explained before you sign.',
     'Learn more', link('/life-insurance/')),
]

REVIEWS_LIST = [
    ('“Jarihana genuinely was a big help! She helped me get lower insurance than the one I previously had…”', 'Natalie Montesino'),
    ('“Jarihana muy amable, profesional, me contestó mis inquietudes. Hablamos por teléfono siempre dispuesta a ayudar…”', 'Jaylynn Cabrera'),
]


def carrier_names():
    s = open(os.path.join(ROOT, 'index.html')).read()
    return [html.unescape(n) for n in re.findall(r'<span class="hs-carrier__name">(.*?)</span>', s)]


def section_coverage():
    items = []
    for icon, title, text, slug in COVERAGE:
        items.append(row([
            image(img('icons/' + icon), '', cls='fl-coverage__icon'),
            group([heading(title, level=3, textColor='white'), para(text),
                   para(a(link('/%s/' % slug), 'Learn more'), cls='is-style-more-link')],
                  cls='fl-coverage__body'),
        ], cls='fl-coverage__item', wrap=False, align_items='top'))
    return group([
        group([
            columns([
                column([para('<strong>20+</strong>', cls='fl-stat__value'),
                        para('Years serving New Jersey families and businesses', cls='fl-stat__label')]),
                column([para('<strong>1,000s</strong>', cls='fl-stat__value'),
                        para('Happy clients across personal and commercial lines', cls='fl-stat__label')]),
                column([para('<strong>5</strong> ' + stars(), cls='fl-stat__value'),
                        para('Five star rated across 140+ Google reviews', cls='fl-stat__label')]),
            ], cls='fl-stats'),
        ], cls='fl-stats-wrap', align='wide'),
        split_head('Every policy you need', [para(
            'Coverage for the things that matter most, from your home and vehicle to your assets and financial future. '
            'See all ' + a('#coverage', 'Personal') + ' and ' + a('#services', 'Business') + ' insurance policies.')]),
        grid(items, cls='fl-coverage', columns=2, align='wide'),
    ], align='full', cls='fl-section fl-section--coverage fl-leaves fl-grid-bg', backgroundColor='ink', textColor='white',
        anchor='coverage')


def page_home():
    hero_cards = []
    for num, tag, photo, title, text, cta, href in HERO_CARDS:
        hero_cards.append(cover([
            para(tag, cls='fl-card-tag'),
            para(num, cls='fl-card-num'),
            heading(title, level=3, cls='fl-card-title', textColor='white'),
            para(text, cls='fl-card-text'),
            para(a(link(href), cta + ' →'), cls='fl-card-link'),
        ], img(photo), cls='fl-hero-card', dim=30, min_height=420))

    hero = group([
        columns([
            column([
                heading('<span class="fl-hero__eyebrow">We cover</span> your ' + gold('car.'), level=1,
                        cls='fl-hero__title', textColor='white'),
                separator('fl-hero__rule'),
                para('Your car, your home, your business, your boat. We find the right coverage at the best value, '
                     'then walk you through every line of it, so nothing stays hidden.', cls='fl-lead'),
                row([buttons([button('Start My New Quote', link('/get-a-quote/'))]),
                     call_link()], cls='fl-actions', align_items='center'),
            ], width='40%'),
            column([row(hero_cards, cls='fl-hero-cards', wrap=False)], width='60%'),
        ], cls='fl-hero', valign='center', align='wide'),
    ], align='full', cls='fl-home-hero fl-grid-bg', backgroundColor='ink', textColor='white')

    bundle = group([
        group([
            split_head('Bundle your home and car', [
                para('You can select either Homeowners, Renters, or Condo Owners alone or bundle it with Auto!'),
                buttons([button('Start My New Quote', link('/get-a-quote/'))]),
            ], cls='fl-split--tight'),
        ], cls='fl-bundle', align='wide', backgroundColor='ink', textColor='white'),
    ], align='full', cls='fl-section fl-leaves fl-leaves--right fl-grid-bg', backgroundColor='forest', textColor='white',
        anchor='quote')

    about = group([
        columns([
            column([image(img('old-building-figleaf.jpg'),
                          "Painting of the agency's original office, its sign reading Fig Leaf Agency",
                          cls='is-style-gold-offset', caption='Where we started')], width='46%'),
            column([
                heading('A better way to buy insurance in New Jersey'),
                para("Fig Leaf Insurance Agency was founded to give New Jersey a better alternative to high insurance costs "
                     "and impersonal service. We take the time to find the best possible coverage and price while making "
                     "sure every client understands what they're buying and how they're protected."),
                para('Our leadership learned an important lesson while working on the NYSE that applies to every '
                     'industry: Your word is your bond.'),
                buttons([button('Learn More About Us', link('/about/'), cls='is-style-outline')]),
            ], width='54%'),
        ], cls='fl-about', valign='center', align='wide'),
    ], align='full', cls='fl-section')

    services = group([
        split_head('Beyond home and auto', [para(
            'Beyond your everyday policies, we protect local businesses and families, help contractors stay covered on '
            'the job, and help drivers keep their records and premiums down.')]),
        grid([group([
            image(src, '', cls='fl-service__img'),
            group([heading(t, level=3, textColor='white'), para(txt), para(a(href, cta), cls='is-style-more-link')],
                  cls='fl-service__body'),
        ], cls='fl-service', backgroundColor='ink') for src, t, txt, cta, href in SERVICES],
            cls='fl-services', columns=4, align='wide'),
    ], align='full', cls='fl-section fl-leaves fl-grid-bg', backgroundColor='forest', textColor='white', anchor='services')

    review_cards = [group([
        para(stars(), cls='fl-review__stars'),
        para(q, cls='fl-review__quote'),
        para('<strong>%s</strong><br>Google review' % name, cls='fl-review__author'),
        para(a(REVIEWS, 'Read the full review on Google', new_tab=True), cls='fl-review__more'),
    ], cls='is-style-card fl-review') for q, name in REVIEWS_LIST]

    reviews = group([
        split_head('140+ five-star reviews', [
            para('<strong>5.0</strong> ' + stars() + ' across 140+ reviews', cls='fl-score'),
            para(a(REVIEWS, 'See all reviews', new_tab=True) + ' ' + a(REVIEWS, 'Review us on Google', new_tab=True),
                 cls='fl-review-links'),
        ], cls='fl-split--light'),
        columns([
            column([group([
                image(img('testimonial-poster.jpg'), 'Play the video testimonial',
                      href='https://www.youtube-nocookie.com/embed/tWZyvQFi9bw?autoplay=1&amp;rel=0', cls='fl-video__poster'),
                group([para('<strong>Hear what our clients have to say</strong>', cls='fl-video__title'),
                       para(a(REVIEWS, 'See more', new_tab=True), cls='is-style-more-link')], cls='fl-video__cap',
                      backgroundColor='forest', textColor='white'),
            ], cls='fl-video')], width='44%'),
            column([columns([column([c]) for c in review_cards], cls='fl-reviews__cards')], width='56%'),
        ], cls='fl-reviews', align='wide'),
    ], align='full', cls='fl-section', anchor='reviews')

    carriers = group([
        split_head('We shop the carriers', [para(
            'As an independent agency we compare policies from dozens of trusted carriers to find the right fit for '
            'you. ' + a(link('/carriers/'), 'See all our carriers') + '.')], cls='fl-split--light'),
        grid([para(esc(n), cls='fl-logo-cell') for n in carrier_names()], cls='fl-logo-grid', columns=6, align='wide'),
    ], align='full', cls='fl-section fl-section--line')

    body = J(hero, section_coverage(), bundle, about, services, reviews, carriers)
    write('page-home', pattern_file('page-home', 'Home page', ['figleaf-pages'], body,
                                    description='The full Fig Leaf homepage.', post_types='page',
                                    block_types='core/post-content'))
    # Sections on their own, so they can be added to any page
    write('section-coverage', pattern_file('section-coverage', 'Every policy you need (stats and coverage)',
                                           ['figleaf-sections'], section_coverage()))
    write('section-reviews', pattern_file('section-reviews', 'Five-star reviews', ['figleaf-sections', 'testimonials'], reviews))
    write('section-carrier-names', pattern_file('section-carrier-names', 'We shop the carriers', ['figleaf-sections'], carriers))
    write('section-bundle', pattern_file('section-bundle', 'Bundle your home and car', ['figleaf-sections', 'call-to-action'], bundle))
    write('section-services', pattern_file('section-services', 'Beyond home and auto (service cards)', ['figleaf-sections'], services))

# =============================================================================
# Insurance pages (read from the static site)
# =============================================================================

REMOTE_PHOTO_FALLBACK = {}


def asset_src(src):
    """Map a static-site image path to the theme copy, or keep remote URLs."""
    if src.startswith('http'):
        return src
    path = src.replace('../', '')
    name = os.path.basename(path)
    targets = {
        'assets/hero/car.jpg': 'hero/car.jpg', 'assets/hero/home.jpg': 'hero/home.jpg',
        'assets/hero/boat.jpg': 'hero/boat.jpg', 'assets/hero/business.jpg': 'hero/business.jpg',
    }
    if path in targets:
        return img(targets[path])
    dest = os.path.join(IMAGES, name)
    if not os.path.exists(dest):
        shutil.copy(os.path.join(ROOT, path), dest)
    return img(name)


def strip_tags(s):
    return re.sub(r'<[^>]+>', '', s)


def clean_inline(s):
    """Keep only inline markup the editor understands."""
    s = re.sub(r'<svg.*?</svg>', '', s, flags=re.S)
    s = re.sub(r'<span class="visually-hidden">.*?</span>', '', s, flags=re.S)
    s = re.sub(r'</?span[^>]*>', '', s)
    return s.strip()


def icon_name(fragment):
    m = re.search(r'<use href="#i-([a-z0-9-]+)"', fragment)
    return m.group(1) if m else 'shield'


def insurance_page(slug, title, group_name):
    s = open(os.path.join(ROOT, slug, 'index.html')).read()
    main = s[s.find('<main'):s.find('</main>')]

    crumbs = re.findall(r'<li>(?:<a href="[^"]*">)?(?:<span aria-current="page">)?([^<]+)', main[main.find('pg-crumbs'):])[:2]
    crumb_html = a(link('/#coverage') if group_name == 'personal' else link('/#services'), esc(html.unescape(crumbs[0]))) \
        + ' <span>–</span> ' + esc(html.unescape(crumbs[1]))
    h1 = re.search(r'<h1[^>]*>(.*?)</h1>', main, re.S).group(1)
    h1 = re.sub(r'<span>(.*?)</span>', lambda m: gold(m.group(1)), h1)
    lead = re.search(r'<p class="pg-head__lead">(.*?)</p>', main, re.S).group(1)
    primary = re.search(r'<a class="pg-btn pg-btn--primary" href="[^"]*">(.*?)</a>', main, re.S).group(1)
    photo = re.search(r'<figure class="pg-head__photo"><img src="([^"]+)" alt="([^"]*)"', main)

    hero = page_hero(crumb_html, h1, lead,
                     row([buttons([button(clean_inline(primary), '#quote')]), call_link()], cls='fl-actions', align_items='center'),
                     asset_src(photo.group(1)), html.unescape(photo.group(2)))

    # Overview with peril photos
    ov_title = strip_tags(re.search(r'id="pg-overview-title">(.*?)</h2>', main, re.S).group(1))
    ov_text = re.search(r'<p class="pg-overview__text">(.*?)</p>', main, re.S).group(1)
    ov_text = re.sub(r'<em>(.*?)</em>', lambda m: gold(m.group(1)), ov_text)
    perils = []
    for li in re.findall(r'<li class="pg-peril">(.*?)</li>', main, re.S):
        src, alt = re.search(r'<img src="([^"]+)" alt="([^"]*)"', li).groups()
        label = strip_tags(clean_inline(re.search(r'<span class="pg-peril__label">(.*?)</span>\s*$', li, re.S).group(1)))
        perils.append(cover([
            row([image(img('icons/%s.svg' % icon_name(li)), '', cls='fl-peril__icon'),
                 para('<strong>%s</strong>' % esc(html.unescape(label)), cls='fl-peril__label')],
                cls='fl-peril__tag', wrap=False, align_items='center'),
        ], asset_src(src), cls='fl-peril', dim=20, min_height=260, alt=html.unescape(alt)))
    overview = group([
        heading(esc(html.unescape(ov_title)), cls='fl-sec-title'),
        row([group([para(ov_text, cls='fl-overview__text')], cls='fl-overview__lead', backgroundColor='forest', textColor='white')]
            + perils, cls='fl-overview fl-overview--n%d' % len(perils), wrap=False, align_items='stretch', align='wide'),
    ], align='full', cls='fl-section fl-section--top')

    band_title = strip_tags(re.search(r'id="pg-band-title">(.*?)</h2>', main, re.S).group(1))
    band_text = re.search(r'<div class="pg-band__text">.*?<p>(.*?)</p>', main, re.S).group(1)
    band = quote_band(esc(html.unescape(band_title)), band_text)

    # What the policy covers (bento grid)
    cov_title = strip_tags(re.search(r'id="pg-covered-title">(.*?)</h2>', main, re.S).group(1))
    cards = []
    for li in re.findall(r'<li class="pg-cover[^"]*">(.*?)</li>', main, re.S):
        t = strip_tags(re.search(r'<h3 class="pg-cover__title">(.*?)</h3>', li, re.S).group(1))
        pm = re.search(r'<p>(.*?)</p>', li, re.S)
        p = pm.group(1) if pm else ''
        note = re.search(r'<span class="pg-cover__note">(.*?)</span>', p, re.S)
        p = re.sub(r'<span class="pg-cover__note">.*?</span>', '', p, flags=re.S).strip()
        photo_m = re.search(r'<figure class="pg-cover__photo"><img src="([^"]+)"', li)
        inner = []
        if photo_m:
            inner.append(image(asset_src(photo_m.group(1)), '', cls='fl-cover__photo'))
        inner += [image(img('icons/%s.svg' % icon_name(li)), '', cls='fl-cover__icon'),
                  heading(esc(html.unescape(t)), level=3)] + ([para(p)] if p else [])
        if note:
            inner.append(para('<em>%s</em>' % note.group(1), cls='fl-cover__note'))
        cards.append(group(inner, cls='fl-cover-card'))
    related = re.findall(r'<li><a href="\.\./([a-z-]+)/">([^<]+)', main[main.find('pg-related'):])
    covered = group([
        heading(esc(html.unescape(cov_title)), cls='fl-sec-title'),
        group(cards, cls='fl-bento fl-bento--n%d' % len(cards), align='wide', layout={'type': 'default'}),
        row([para('Bundle it with', cls='fl-related__head')]
            + [buttons([button(esc(html.unescape(t)), link('/%s/' % sl), cls='is-style-dark fl-pill') for sl, t in related])],
            cls='fl-related', align='wide', align_items='center'),
    ], align='full', cls='fl-section fl-section--top')

    # Quote: the Consumer Rate Quotes form, or our own request form
    talk_text = re.search(r'<h3 class="pg-close__title">.*?</h3>\s*<p>(.*?)</p>', main, re.S).group(1)
    talk_photo = re.search(r'<div class="pg-close__card">\s*<figure><img src="([^"]+)" alt="([^"]*)"', main)
    aside = talk_card(asset_src(talk_photo.group(1)), html.unescape(talk_photo.group(2)), talk_text)
    if 'pg-crq__frame' in main:
        card = crq_card()
    else:
        intro = re.search(r'<p class="pg-contact__intro">(.*?)</p>', main, re.S).group(1)
        selected = re.search(r'<option selected>([^<]+)</option>', main).group(1)
        placeholder = html.unescape(re.search(r'name="message"[^>]*placeholder="([^"]*)"', main).group(1))
        card = form_card(intro, html.unescape(selected), group_name, placeholder)
    quote = quote_section(card, aside)

    body = J(hero, overview, band, covered, quote)
    write('page-' + slug, pattern_file('page-' + slug, title + ' page', ['figleaf-pages'], body,
                                       post_types='page', block_types='core/post-content', inserter=True))
    return body


def insurance_pages():
    for title, slug in PERSONAL:
        insurance_page(slug, title, 'personal')
    for title, slug in BUSINESS:
        insurance_page(slug, title, 'business')

# =============================================================================
# Carriers
# =============================================================================

def carrier_card(name, claim, pay, phone_href, phone):
    return group([
        group([heading(esc(name), level=3)], cls='fl-carrier__name'),
        buttons([button('Report a Claim', claim, cls='is-style-dark', new_tab=True),
                 button('Pay Online', pay, cls='is-style-outline', new_tab=True)], cls='fl-carrier__actions'),
        para('Customer service <a href="%s">%s</a>' % (phone_href, phone), cls='fl-carrier__phone'),
    ], cls='fl-carrier')


def page_carriers():
    s = open(os.path.join(ROOT, 'carriers', 'index.html')).read()
    cards = []
    for li in re.findall(r'<li class="cr-card">(.*?)</li>', s, re.S):
        name = html.unescape(re.search(r'<h4 class="cr-card__name">(.*?)</h4>', li).group(1))
        links = re.findall(r'<a class="cr-btn[^"]*" href="([^"]+)"', li)
        ph = re.search(r'<a href="(tel:[^"]+)">([^<]+)</a>', li)
        cards.append(carrier_card(name, links[0], links[1], ph.group(1), ph.group(2)))
    hero = group([
        para('Carriers', align='center', cls='is-style-eyebrow'),
        heading('Your carrier, one click away', level=1, align='center', textColor='white', cls='fl-page-title fl-page-title--md'),
        para('Please select your insurance carrier below to file a claim or make a payment.', align='center', cls='fl-lead'),
    ], align='full', cls='fl-page-hero fl-page-hero--center fl-grid-bg', backgroundColor='ink', textColor='white')
    lst = group([
        group(cards, cls='fl-carriers', align='wide', layout={'type': 'grid', 'minimumColumnWidth': '15rem'}),
    ], align='full', cls='fl-section fl-section--top')
    claim = group([
        columns([
            column([heading('Need a hand with a claim?', textColor='white'),
                    para('Call us and we’ll look up your policy, help you report a claim or take a payment question off your hands.')], width='60%'),
            column([buttons([button('Call ' + PHONE_TEXT, PHONE), button('Email us', 'mailto:' + EMAIL, cls='is-style-outline')],
                            justify='right')], width='40%'),
        ], valign='center', align='wide'),
    ], align='full', cls='fl-section fl-section--band', backgroundColor='forest', textColor='white')
    body = J(hero, lst, claim)
    write('page-carriers', pattern_file('page-carriers', 'Carriers page', ['figleaf-pages'], body,
                                        post_types='page', block_types='core/post-content'))
    write('section-carrier-card', pattern_file('section-carrier-card', 'Carrier card (claim and payment links)',
                                               ['figleaf-sections'], carrier_card(
                                                   'Carrier name', 'https://example.com/claims', 'https://example.com/pay',
                                                   'tel:+18005550100', '800-555-0100'),
                                               description='One carrier. Add it inside the carrier grid on the Carriers page.'))

# =============================================================================
# About
# =============================================================================

TEAM = [
    ('Bryan Tomko', 'bryan-tomko-600.jpg', '[Position goes here]', None),
    ('Magdalena Tomko', 'magdalena-600.jpg', '[Position goes here]', None),
    ('Burke', 'burke-600.jpg', '[Position goes here]', 'burke'),
    ('Les Silverman', 'les-silverman-600.jpg', 'Sr. Account Executive', 'les-silverman'),
    ('Danielle Mohr', 'danielle-mohr-600.jpg', 'Business Development Manager', 'danielle-mohr'),
    ('Russell Mardonov', 'russell-mardonov-600.jpg', '[Position goes here]', None),
    ('Chris Oliveira', 'chris-oliveira-600.jpg', 'Account Executive', 'chris-oliveira'),
    ('Jarihana Abreu', 'jarihana-abreu-600.jpg', 'Licensed Insurance Agent', 'jarihana-abreu'),
    ('Juan Rosario', 'juan-rosario-600.jpg', '[Position goes here]', None),
    ('Leidy Sepulveda', 'leidy-sepulveda-600.jpg', 'Customer Service Representative', None),
]


def bio_paragraphs(folder):
    """The bio paragraphs (and off-the-clock line) from a bio page on the static site."""
    s = open(os.path.join(ROOT, 'about', folder, 'index.html')).read()
    s = re.sub(r'<svg.*?</svg>', '', s, flags=re.S)
    m = re.search(r'<article class="ab-bio__text[^"]*">(.*?)</article>', s, re.S)
    paras = [clean_inline(p) for p in re.findall(r'<p>(.*?)</p>', m.group(1), re.S)] if m else []
    off = re.search(r'Off the clock</h3>\s*<p>(.*?)</p>', s, re.S)
    if off:
        paras.append('<em>Off the clock:</em> ' + clean_inline(off.group(1)))
    return [p for p in paras if p and not p.startswith('[')]


def team_card(name, photo, role, bio_folder):
    first = name.split()[0]
    bio = bio_paragraphs(bio_folder) if bio_folder else []
    if not bio:
        bio = ['[Bio goes here: 2 to 3 sentences on %s’s background and what clients can count on them for.]' % first]
    return group([
        image(img('team/' + photo), name, cls='fl-person__photo'),
        heading(esc(name), level=3, cls='fl-person__name'),
        para(esc(role), cls='fl-person__role' + (' fl-placeholder' if role.startswith('[') else '')),
        details('Read bio', [para(p) for p in bio], cls='fl-person__bio'),
    ], cls='fl-person')


def page_about():
    hero = group([
        columns([
            column([
                para(a(link('/'), 'Home') + ' <span>/</span> About', cls='fl-crumbs fl-crumbs--plain'),
                para('About The Fig Leaf Agency', cls='is-style-eyebrow'),
                heading('Insurance, explained by people who keep their word.', level=1,
                        cls='fl-page-title fl-page-title--md', textColor='white'),
                para('Lower insurance costs and personal service, from an independent agency that keeps its word.', cls='fl-lead'),
                row([buttons([button('Get a Quote', link('/get-a-quote/'))]), call_link(PHONE_TEXT)],
                    cls='fl-actions', align_items='center'),
            ], width='50%', cls='fl-about-hero__text', valign='center'),
            column([image(img('team-photo.jpg'), 'The Fig Leaf Insurance Agency team in their office',
                          cls='fl-about-hero__photo')], width='50%'),
        ], cls='fl-about-hero', align='full'),
    ], align='full', cls='fl-about-head fl-grid-bg', backgroundColor='ink', textColor='white')

    glance = group([
        columns([
            column([para('Where', cls='is-style-eyebrow'), para('1338 State Route 36, Hazlet, NJ', cls='fl-glance__value')]),
            column([para('What', cls='is-style-eyebrow'), para('Personal and business insurance', cls='fl-glance__value')]),
            column([para('How', cls='is-style-eyebrow'), para('Independent: we compare carriers for you', cls='fl-glance__value')]),
        ], cls='fl-glance', align='wide'),
    ], align='full', cls='fl-glance-band', backgroundColor='forest', textColor='white')

    story = group([
        para('Our story', cls='is-style-eyebrow fl-eyebrow--ink'),
        heading('From the trading floor to Hazlet'),
        columns([
            column([image(img('old-building-figleaf-900.jpg'), "Painting of the agency's original office, its sign reading Fig Leaf Agency"),
                    para('01', cls='fl-step__num'), heading('Where we started', level=3),
                    para('Fig Leaf was founded to give New Jersey a better alternative to high insurance costs and impersonal service.')],
                   cls='fl-step'),
            column([group([para('“Your word is your bond.”', cls='fl-step__quote')], cls='fl-step__quote-box',
                          backgroundColor='forest', textColor='white'),
                    para('02', cls='fl-step__num'), heading('Your word is your bond', level=3),
                    para('Our leadership learned it while working on the NYSE, and it applies to every industry, insurance included.')],
                   cls='fl-step'),
            column([image(img('team-photo-900.jpg'), 'The Fig Leaf team today'),
                    para('03', cls='fl-step__num'), heading('Where we are today', level=3),
                    para('A team in Hazlet that finds the best coverage and price, and makes sure every client understands it.')],
                   cls='fl-step'),
        ], cls='fl-steps', align='wide'),
    ], align='full', cls='fl-section', anchor='story')

    team = group([
        para('Meet our team', cls='is-style-eyebrow fl-eyebrow--ink'),
        heading('The people behind your policy'),
        para('The people who answer your calls, review your coverage and shop your quotes.'),
        group([team_card(*t) for t in TEAM], cls='fl-team', align='wide',
              layout={'type': 'grid', 'minimumColumnWidth': '13rem'}),
    ], align='full', cls='fl-section fl-section--line', anchor='team')

    body = J(hero, glance, story, team)
    write('page-about', pattern_file('page-about', 'About page', ['figleaf-pages'], body,
                                     post_types='page', block_types='core/post-content'))
    write('section-team-member', pattern_file('section-team-member', 'Team member card', ['figleaf-sections', 'team'],
                                              team_card('New Team Member', 'magdalena-600.jpg', 'Position', None),
                                              description='One person. Add it inside the team grid on the About page, then swap the photo.'))

# =============================================================================
# Contact and Get a Quote
# =============================================================================

def page_contact():
    hero = page_hero(a(link('/'), 'Home') + ' <span>–</span> Contact',
                     'Talk to a real person, ' + gold('right here in Hazlet.'),
                     'Call us, stop by the office on Route 36, or send a message below. An agent will get back to you, usually the same business day.',
                     row([buttons([button('Call ' + PHONE_TEXT, PHONE)]), para(a('#message', 'Send us a message'), cls='fl-call fl-call--arrow')],
                         cls='fl-actions', align_items='center'),
                     img('old-building-figleaf-900.jpg'), 'The Fig Leaf Agency office on State Route 36 in Hazlet')

    def item(icon, label, content):
        return row([image(img('icons/%s.svg' % icon), '', cls='fl-info__icon'),
                    group([para(label, cls='is-style-eyebrow'), content], cls='fl-info__text')],
                   cls='fl-info', wrap=False, align_items='top')

    info = group([
        heading('The Fig Leaf Agency', level=3, textColor='white'),
        item('pin', 'Office', para('1338 State Route 36<br>Hazlet, NJ 07730<br>' + a(MAPS, 'Get directions', new_tab=True))),
        item('phone', 'Phone', para('<strong>' + a(PHONE, PHONE_TEXT) + '</strong><br>Fax (908) 357-2241')),
        item('mail', 'Email', para(a('mailto:' + EMAIL, EMAIL))),
        item('clock', 'Office hours', para('<strong>Monday to Friday</strong> 9 AM to 5 PM<br><strong>Saturday and Sunday</strong> Closed<br>Eastern time')),
    ], cls='fl-info-card', backgroundColor='ink', textColor='white')

    touch = group([
        heading('Get in touch', cls='fl-sec-title', anchor='message'),
        columns([
            column([group([
                para('A question about a policy, a claim or a new quote? Send us a few details and an agent will get back to you.',
                     cls='fl-quote-card__intro'),
                shortcode('[figleaf_form topic="General question" topics="contact" message="How can we help?" button="Send Message"]'),
            ], cls='fl-quote-card fl-quote-card--form fl-quote-card--plain')], width='60%'),
            column([info], width='40%'),
        ], cls='fl-quote', align='wide'),
    ], align='full', cls='fl-section fl-section--top')

    find = group([
        heading('Find the office', cls='fl-sec-title'),
        group([raw_html('<iframe class="fl-map__frame" src="https://maps.google.com/maps?q=1338%20State%20Route%2036%2C%20Hazlet%2C%20NJ%2007730&amp;t=m&amp;z=15&amp;output=embed&amp;iwloc=near" '
                        'title="Map of The Fig Leaf Agency, 1338 State Route 36, Hazlet, NJ" loading="lazy" '
                        'referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>')], cls='fl-map', align='wide'),
        para('1338 State Route 36, Hazlet, NJ 07730 · ' + a(MAPS, 'Get directions', new_tab=True), cls='fl-icon fl-icon--pin fl-note'),
    ], align='full', cls='fl-section fl-section--top')

    body = J(hero, touch, find)
    write('page-contact', pattern_file('page-contact', 'Contact page', ['figleaf-pages'], body,
                                       post_types='page', block_types='core/post-content'))


def page_quote():
    hero = group([
        para('Free, no obligation', align='center', cls='is-style-eyebrow'),
        heading('Get your free insurance quote', level=1, align='center', textColor='white', cls='fl-page-title fl-page-title--md'),
        para('Tell us what you’d like covered. We’ll compare top rated carriers for you and walk you through every line of the policy.',
             align='center', cls='fl-lead'),
    ], align='full', cls='fl-page-hero fl-page-hero--center fl-grid-bg', backgroundColor='ink', textColor='white')
    quote = group([
        columns([column([crq_card()], width='62%'),
                 column([talk_card(img('home-cta.jpg'), 'A laughing little boy riding in a moving box pushed by his dad',
                                   'Prefer a person? Call us and an agent will run the quote with you.')], width='38%')],
                cls='fl-quote', align='wide'),
    ], align='full', cls='fl-section fl-section--top')
    body = J(hero, quote)
    write('page-get-a-quote', pattern_file('page-get-a-quote', 'Get a Quote page', ['figleaf-pages'], body,
                                           post_types='page', block_types='core/post-content'))


def small_sections():
    write('section-quote-band', pattern_file('section-quote-band', 'Quote call-to-action band',
                                             ['figleaf-sections', 'call-to-action'],
                                             quote_band('See what your insurance would cost with us',
                                                        'I’m going to compare top rated carriers for you and then walk you through every line of the policy.')))
    write('section-quote-form', pattern_file('section-quote-form', 'Free quote form with phone card',
                                             ['figleaf-sections', 'call-to-action'],
                                             quote_section(crq_card(), talk_card(img('home-cta.jpg'), 'A father pushing his son in a moving box',
                                                                                 'Call us and an agent will run the quote with you.'))))


if __name__ == '__main__':
    if os.path.isdir(PATTERNS):
        for f in os.listdir(PATTERNS):
            if f.endswith('.php'):
                os.remove(os.path.join(PATTERNS, f))
    header()
    footer()
    page_home()
    insurance_pages()
    page_carriers()
    page_about()
    page_contact()
    page_quote()
    small_sections()
    print('Wrote %d patterns' % len(written))
