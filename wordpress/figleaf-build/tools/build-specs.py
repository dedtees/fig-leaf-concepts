#!/usr/bin/env python3
"""Writes the build specs in build/specs/ from the approved design.

  images.json   every image the build imports, with alt text
  menus.json    main menu and the three footer menus
  header.json   Themer header: utility bar + logo, menu, Get a Quote
  footer.json   Themer footer: brand and contact, three menus, memberships
  home.json     homepage rows; rows with "save_as" also go to the row library

Content comes from the approved homepage (index.html at the repository root).
Links to this site's own pages use {{url:/path/}} so they follow the site the
build runs on. Links that are still "#" in the design are left out until the
agency supplies them (audit item A2): Google Maps, Facebook, policy documents,
the driving course and the review links.

Run: python3 tools/build-specs.py
"""
import json
import pathlib

OUT = pathlib.Path(__file__).resolve().parent.parent / "build" / "specs"
LIVE = "https://figleafagency.com/"


def url(path):
    return "{{url:%s}}" % path


# "#get-a-quote" and "#call" resolve on the live site to the quote page and phone
# in Settings > Fig Leaf Office (Fig Leaf Site), so they are set in one place.
QUOTE = "#get-a-quote"

# ---------------------------------------------------------------- helpers


def row(label, groups, classes, save_as=None, **settings):
    # Spacing comes from the approved styles (child theme), not row padding.
    s = {"width": "full", "content_width": "fixed", "class": classes}
    s.update(settings)
    r = {"label": label, "settings": s, "groups": groups}
    if save_as:
        r["save_as"] = save_as
    return r


def col(*modules, size=None, cls=None):
    c = {"modules": list(modules)}
    if size is not None:
        c["size"] = size
    if cls:
        c["settings"] = {"class": cls}
    return c


def heading(text, tag="h2", cls=None):
    m = {"type": "heading", "settings": {"heading": text, "tag": tag}}
    if cls:
        m["settings"]["class"] = cls
    return m


def text(html, cls=None):
    m = {"type": "rich-text", "settings": {"text": html}}
    if cls:
        m["settings"]["class"] = cls
    return m


def button(label, link, cls=None):
    m = {"type": "button", "settings": {"text": label, "link": link, "link_target": "_self"}}
    if cls:
        m["settings"]["class"] = cls
    return m


def photo(key, link=None, cls=None, caption=None):
    s = {"photo": "{{image:%s}}" % key, "photo_src": "{{image_url:%s}}" % key, "photo_source": "library"}
    if link:
        s.update({"link_type": "url", "link_url": link})
    if cls:
        s["class"] = cls
    if caption:
        s.update({"show_caption": "below", "caption": caption})
    return {"type": "photo", "label": key, "settings": s}


def icon(name):
    """An animated policy icon: an SVG file from the child theme in a Photo
    module. The child theme's script swaps the image for the same SVG inline,
    so the approved animation runs; without the script it shows still."""
    return {"type": "photo", "label": "icon-" + name, "settings": {
        "photo_source": "url", "photo_url": "{{asset:images/icons/%s.svg}}" % name,
        "class": "hs-line__icon fls-anim-icon", "align": "left"}}


def counter(number, suffix, caption, cls=None):
    m = {"type": "numbers", "settings": {
        "layout": "default", "number_type": "standard", "number": str(number),
        "number_suffix": suffix, "after_number_text": caption}}
    if cls:
        m["settings"]["class"] = cls
    return m


def menu(key, layout="horizontal", cls=None):
    s = {"menu": "{{menu:%s}}" % key, "menu_layout": layout}
    if layout == "horizontal":
        s.update({"mobile_toggle": "hamburger", "mobile_breakpoint": "medium-mobile", "menu_align": "right", "submenu_hover_toggle": "arrows"})
    else:
        s.update({"mobile_toggle": "expanded"})
    if cls:
        s["class"] = cls
    return {"type": "menu", "label": key, "settings": s}


# ---------------------------------------------------------------- images

images = {
    "site-icon": {"file": "site-icon.png", "alt": "", "title": "Fig Leaf site icon"},
    "logo": {"file": "figleaf-logo-full.png", "alt": "The Fig Leaf Agency", "title": "Fig Leaf logo"},
    "badge-bni": {"file": "bni-logo.png", "alt": "BNI"},
    "badge-gateway": {"file": "gateway-chamber-logo.png", "alt": "Gateway Chamber of Commerce"},
    "badge-digicert": {"file": "digicert-logo.png", "alt": "DigiCert secured"},
    "hero-car": {"file": "car.jpg", "alt": "A dark sedan driving a winding mountain road at sunset"},
    "hero-home": {"file": "home.jpg", "alt": "A family home with its lights on at dusk"},
    "hero-business": {"file": "business.jpg", "alt": "A red brick corner market on a sunny street"},
    "hero-boat": {"file": "boat.jpg", "alt": "A speedboat cruising on open water at sunset"},
    "about-building": {"file": "old-building-figleaf.jpg", "alt": "Painting of the agency's original office, its sign reading Fig Leaf Agency", "caption": "Where we started"},
    "about-team": {"file": "team-photo.jpg", "alt": "The Fig Leaf Insurance Agency team in their office", "caption": "Our team today"},
    "svc-business": {"file": "business-insurance.jpg", "alt": "A salon owner helping a client at the front desk"},
    "svc-contractor": {"url": LIVE + "wp-content/uploads/contractor-policies.jpg", "alt": "A contractor in a hard hat carrying lumber on a job site"},
    "svc-course": {"url": LIVE + "wp-content/uploads/defensive-driving-course.jpg", "alt": "A driver's view of the highway at sunset"},
    "svc-life": {"file": "life-insurance.jpg", "alt": "A large family holding hands on the beach at sunset"},
    "testimonial-poster": {"file": "testimonial-poster.jpg", "alt": "A client telling his story about The Fig Leaf Agency in a video testimonial"},
}

carriers = [
    ("plymouth-rock", "plymouth_rock", "Plymouth Rock"), ("progressive", "progressive", "Progressive"),
    ("travelers", "travellers", "Travelers"), ("mercury-insurance", "mercury_insurance", "Mercury Insurance"),
    ("foremost", "foremost", "Foremost"), ("cure", "cure", "CURE"),
    ("cumberland-insurance-group", "cumberland_insurance_group", "Cumberland Insurance Group"),
    ("philadelphia-contributionship", "philadelphia_contributionship", "The Philadelphia Contributionship"),
    ("cabrillo-coastal", "cabrillo_coastal", "Cabrillo Coastal"), ("bristol-west", "bristol_west", "Bristol West"),
    ("american-modern", "american_modern", "American Modern"), ("hagerty", "hagerty", "Hagerty"),
    ("cincinnati-insurance", "cincinnati", "Cincinnati Insurance"), ("franklin-mutual", "franklin_mutual", "Franklin Mutual"),
    ("great-bay", "great_bay", "Great Bay"), ("jimcor", "jimcor", "Jimcor"), ("swyfft", "swyfft", "Swyfft"),
    ("foremost-star", "foremost_star", "Foremost STAR"), ("national-general", "national_general", "National General"),
    ("providence-mutual", "providence_mutual", "Providence Mutual"), ("orchid", "orchid", "Orchid"),
    ("american-collectors-insurance", "american_collectors_insurance", "American Collectors Insurance"),
    ("msi", "msi", "MSI"), ("steadily", "steadily", "Steadily"),
]
for slug, file, name in carriers:
    images["carrier-" + slug] = {"url": LIVE + "wp-content/uploads/provider_logo_%s.png" % file, "alt": name}

# Self-hosted images: once a file is in build/images, the build uses it and
# never downloads from the old site. (Fig Leaf Build > "Download the build
# images" exports them from a site that already has them.)
BUNDLE = pathlib.Path(__file__).resolve().parent.parent / "build" / "images"
for key, img in images.items():
    if "url" in img and (BUNDLE / img["url"].rsplit("/", 1)[1]).is_file():
        img["file"] = img.pop("url").rsplit("/", 1)[1]

# ---------------------------------------------------------------- menus

personal = [
    ("Auto Insurance", "/auto-insurance/"), ("Homeowners Insurance", "/homeowners-insurance/"),
    ("Boat Insurance", "/boat-insurance/"), ("Personal Umbrella Insurance", "/personal-umbrella-insurance/"),
    ("Renters Insurance", "/renters-insurance/"), ("Condo Owners Insurance", "/condo-insurance/"),
    ("Health Insurance", "/health-insurance/"), ("Life Insurance", "/life-insurance/"), ("Pet Insurance", "/pet-insurance/"),
]
business = [
    ("Commercial Auto Insurance", "/commercial-auto-insurance/"), ("Workers Comp Insurance", "/workers-comp-insurance/"),
    ("General Liability Insurance", "/general-liability-insurance/"),
    ("Commercial Umbrella", "/commercial-umbrella-insurance/"), ("Employee Benefits", "/employee-benefits/"),
    ("Contractors Policies", "/contractors-policies/"),
]
items = lambda pairs: [{"title": t, "path": p} for t, p in pairs]

menus = {
    "main": {"name": "Fig Leaf main menu", "items": [
        {"title": "Personal Insurance", "label": True, "children": items(personal)},
        {"title": "Business Insurance", "label": True, "children": items(business)},
        {"title": "Carriers", "path": "/carriers/"},
        {"title": "About", "path": "/about/", "children": items([("Meet the Team", "/about/#team"), ("Testimonials", "/about/testimonials/")])},
        {"title": "Contact", "path": "/contact/"},
        # Shown only in the phone and tablet menu, as the approved design's
        # "Get a Quote" button at the foot of the open menu.
        {"title": "Get a Quote", "path": "#get-a-quote", "class": "fls-menu-cta"},
    ]},
    "footer-personal": {"name": "Fig Leaf footer: personal", "items": items(personal)},
    "footer-business": {"name": "Fig Leaf footer: business", "items": items(business)},
    # "Request Policy Documents" has no address yet (audit item A2): it shows
    # as text until an editor gives the menu item a URL.
    "footer-company": {"name": "Fig Leaf footer: company", "items": items([
        ("About Us", "/about/"), ("Meet Our Team", "/about/#team"), ("Testimonials", "/about/testimonials/"),
        ("Carriers", "/carriers/")]) + [{"title": "Request Policy Documents", "label": True}] + items([
        ("Contact", "/contact/"), ("Privacy Policy", "/privacy-policy/"), ("Terms & Conditions", "/terms-conditions/")])},
}

# ---------------------------------------------------------------- header and footer
# The look comes from the child theme (css/site.css), keyed to the class
# names below, which are the approved design's own (hs-footer__..., etc.).

header = {"title": "Fig Leaf header", "rows": [
    row("Utility bar", [[
        col({"type": "figleaf-office-status", "settings": {"show_bell": "yes"}},
            text('<p class="fls-utility__item fls-utility__item--pin">[figleaf_address]</p>'
                 '<p class="fls-utility__item fls-utility__item--phone">[figleaf_phone]</p>', cls="fls-utility__links"),
            text('<p class="fls-translate">[figleaf_translate]</p>', cls="fls-utility__translate"),
            cls="fls-utility__bar"),
    ]], "fls-utility"),
    row("Main bar", [[
        col(photo("logo", url("/"), cls="fls-logo"), size=31, cls="fls-mainbar__brand"),
        col(menu("main"), size=57, cls="fls-mainbar__nav"),
        col(button("Get a Quote", QUOTE, cls="fls-header-cta"),
            text('<p>[figleaf_phone]</p>', cls="fls-header-call"), size=12, cls="fls-mainbar__cta"),
    ]], "fls-mainbar"),
]}

footer_nav = lambda title, key: col(heading(title, "h2", cls="hs-footer__head"), menu(key, "vertical", cls="hs-footer__menu"), cls="hs-footer__col")

footer = {"title": "Fig Leaf footer", "rows": [
    row("Footer", [[
        col(photo("logo", url("/"), cls="hs-footer__logo"),
            text("<p>The Fig Leaf Agency cordially invites you to experience a new level of customer service and hustle that we believe you will find unparalleled in our field.</p>", cls="hs-footer__intro"),
            text("<p>[figleaf_address]</p><p>[figleaf_phone]</p><p>[figleaf_fax]</p><p>[figleaf_email]</p>", cls="hs-footer__contact"),
            cls="hs-footer__brand"),
        footer_nav("Personal Insurance", "footer-personal"),
        footer_nav("Business Insurance", "footer-business"),
        footer_nav("Company", "footer-company"),
        col(heading("Memberships", "h2", cls="hs-footer__head"),
            photo("badge-bni", cls="hs-footer__badge"), photo("badge-gateway", cls="hs-footer__badge"), photo("badge-digicert", cls="hs-footer__badge"),
            text('<p>[figleaf_link to="facebook" class="hs-footer__social"]<span class="visually-hidden">Follow us on Facebook</span>[/figleaf_link]</p>', cls="hs-footer__follow"),
            cls="hs-footer__col hs-footer__members"),
    ]], "hs-footer hs-footer__top"),
    row("Footer bottom", [[
        col(text("<p>&copy; [figleaf_year] The Fig Leaf Insurance Agency. All rights reserved.</p>")),
    ]], "hs-footer hs-footer__bottom"),
]}

# ---------------------------------------------------------------- homepage
# One Beaver Builder row per approved section. Row, column and module
# classes are the approved design's class names, so the approved styles
# (child theme css/home.css) apply to native rows, columns and modules.

hero_items = [
    ("car.", "car", "Auto", "hero-car", "Auto insurance", "Liability, collision and comprehensive, compared across our carriers.", "Start a car insurance quote", QUOTE),
    ("home.", "home", "Home", "hero-home", "Homeowners insurance", "Your house, your belongings and your liability, explained line by line.", "Start a home insurance quote", QUOTE),
    ("business.", "business", "Business", "hero-business", "Business insurance", "Liability, property, commercial auto and workers comp for local businesses.", "See business coverage", ""),
    ("boat.", "boat", "Boat", "hero-boat", "Boat insurance", "Hull, liability and on-the-water coverage for weekends on the bay.", "Ask about boat coverage", "#quote"),
]
hero = {"type": "figleaf-hero-rotator", "settings": {
    "lead": "We cover", "prefix": "your",
    "subhead": "Your car, your home, your business, your boat. We find the right coverage at the best value, then walk you through every line of it, so nothing stays hidden.",
    "scene_label": "A car on a mountain road at sunset, a house lit up at dusk, a brick shopfront and a boat on the water at sunset",
    "items": [{"word": w, "key": k, "label": lab, "photo": "{{image:%s}}" % img, "photo_src": "{{image_url:%s}}" % img,
               "card_title": t, "card_text": d, "link_text": lt, "link": ln} for (w, k, lab, img, t, d, lt, ln) in hero_items],
    "cta_text": "Start My New Quote", "cta_link": QUOTE,
    "call_text": "", "call_link": "#call",
    "animate": "yes", "seconds": "3.6", "resume_after": "2.5"}}


def split(title, body_html, *extra, reveal=True):
    """The approved split heading: title, gold rule, text (header.hs-split)."""
    return col(heading(title, "h2", cls="hs-split__title"), text(body_html, cls="hs-split__text"), *extra,
               cls="hs-split" + (" hs-reveal" if reveal else ""))


def more(link_html):
    return link_html


lines = [
    ("car", "Auto Insurance", "Protect yourself, your passengers and your vehicle from accidents, damage and the unexpected.", "/auto-insurance/", "auto insurance"),
    ("home", "Home Insurance", "Protect your home, belongings and property from damage, theft, accidents and liability.", "/homeowners-insurance/", "home insurance"),
    ("boat", "Boat Insurance", "Protect your boat, passengers and yourself with coverage for damage, accidents, liability and more.", "/boat-insurance/", "boat insurance"),
    ("umbrella", "Personal Umbrella", "Protect your assets and future earnings with extra liability coverage when you need it most.", "/personal-umbrella-insurance/", "personal umbrella insurance"),
]
services = [
    ("svc-business", "Business Insurance", "Protection for New Jersey shops, offices and service businesses, from general liability and commercial auto to workers comp and employee benefits.",
     '[figleaf_link to="business" class="hs-more"]Learn more<span class="visually-hidden"> about business insurance</span>[/figleaf_link]'),
    ("svc-contractor", "Contractor Policies", "Coverage built for trades working across New Jersey, including general liability, tools and equipment, and workers comp all in one place.",
     '<a class="hs-more" href="%s">Learn more<span class="visually-hidden"> about contractor policies</span></a>' % url("/contractors-policies/")),
    ("svc-course", "Defensive Driving Course", "Remove points from your license and earn a discount on your car insurance while taking the course on your own schedule.",
     '[figleaf_link to="course" class="hs-more"]Start the course[/figleaf_link]'),
    ("svc-life", "Life Insurance", "Term and whole life policies that keep your family secure, compared across our carriers and explained before you sign.",
     '<a class="hs-more" href="%s">Learn more<span class="visually-hidden"> about life insurance</span></a>' % url("/life-insurance/")),
]
reviews = [
    ("N", "Natalie Montesino", "“Jarihana genuinely was a big help! She helped me get lower insurance than the one I previously had…”"),
    ("J", "Jaylynn Cabrera", "“Jarihana muy amable, profesional, me contestó mis inquietudes . Hablamos por teléfono siempre dispuesta a ayudar…”"),
]
STARS = '<span class="hs-stars" role="img" aria-label="5 out of 5 stars"></span>'


def review(initial, name, quote):
    return text(
        '<p>%s</p><blockquote class="hs-review__text"><p>%s</p></blockquote>'
        '<p class="hs-review__author"><span class="hs-review__avatar" aria-hidden="true">%s</span><span><strong>%s</strong><span class="hs-review__meta">Google review</span></span></p>'
        '<p>[figleaf_link to="reviews" class="hs-review__more"]Read the full review<span class="visually-hidden"> by %s</span> on Google[/figleaf_link]</p>'
        % (STARS, quote, initial, name, name),
        cls="hs-review vr-slide is-active")


# Carriers, A to Z as on the approved page (the article "The" counts).
carriers_az = sorted(carriers, key=lambda c: c[2].lower())

home_rows = [
    row("Hero", [[col(hero)]], "fls-hero-row", "Hero", content_width="full"),

    row("Every policy you need", [
        [col(counter(20, "+", "Years serving New Jersey families and businesses", cls="hs-stat"),
             counter(1000, "s", "Happy clients across personal and commercial lines", cls="hs-stat"),
             counter(5, "", "Five star rated across 140+ Google reviews", cls="hs-stat hs-stat--stars"),
             cls="hs-stats hs-reveal")],
        [split("Every policy you need",
               '<p>Coverage for the things that matter most, from your home and vehicle to your assets and financial future. '
               'See all [figleaf_link to="personal"]Personal[/figleaf_link] and [figleaf_link to="business"]Business[/figleaf_link] insurance policies.</p>')],
        [col(icon(key),
             heading(t, "h3", cls="hs-line__title"),
             text('<p>%s</p><p><a class="hs-more" href="%s">Learn more<span class="visually-hidden"> about %s</span></a></p>' % (d, url(p), sr), cls="hs-line__body"),
             cls="hs-line hs-reveal") for (key, t, d, p, sr) in lines],
    ], "hs-section hs-coverage fl-grid-host c11-leaves-host", "Coverage with stats", id="coverage"),

    row("Bundle", [[
        split("Bundle your home and car",
              "<p>You can select either Homeowners, Renters, or Condo Owners alone or bundle it with Auto!</p>",
              button("Start My New Quote", QUOTE, cls="hs-btn hs-btn--primary hs-split__action")),
    ]], "hs-section hs-bundle fl-grid-host", "Quote band", id="quote"),

    row("About", [[
        col(photo("about-building", cls="c11-fade__building", caption="Where we started"),
            photo("about-team", cls="c11-fade__team", caption="Our team today"),
            size=50, cls="hs-about__media c11-fade"),
        col(heading("A better way to buy insurance in New Jersey", "h2", cls="hs-heading"),
            text("<p>Fig Leaf Insurance Agency was founded to give New Jersey a better alternative to high insurance costs and impersonal service. "
                 "We take the time to find the best possible coverage and price while making sure every client understands what they're buying and how they're protected.</p>"
                 "<p>Our leadership learned an important lesson while working on the NYSE that applies to every industry: Your word is your bond.</p>", cls="hs-about__text"),
            button("Learn More About Us", url("/about/"), cls="hs-btn hs-btn--outline"),
            size=50, cls="hs-about__body"),
    ]], "hs-section hs-about-section hs-about-row", "About split"),

    row("Beyond home and auto", [
        [split("Beyond home and auto",
               "<p>Beyond your everyday policies, we protect local businesses and families, help contractors stay covered on the job, and help drivers keep their records and premiums down.</p>")],
        [col(photo(img, cls="hs-service__media"), heading(t, "h3", cls="hs-line__title"),
             text("<p>%s</p><p>%s</p>" % (d, link), cls="hs-service__body"),
             cls="hs-service hs-reveal") for (img, t, d, link) in services],
    ], "hs-section hs-services fl-grid-host", "Services cards", id="services"),

    row("Reviews", [
        [split("140+ five-star reviews",
               '<p class="hs-reviews__score"><span class="hs-reviews__num">5.0</span> %s <span>across 140+ reviews</span></p>'
               '<p class="hs-reviews__actions">[figleaf_link to="reviews" class="hs-more"]See all reviews[/figleaf_link] [figleaf_link to="review_google" class="hs-more"]Review us on Google[/figleaf_link]</p>' % STARS)],
        [col(photo("testimonial-poster", "https://youtu.be/tWZyvQFi9bw", cls="vr-video__poster"),
             text('<p><strong>Hear what our clients have to say</strong></p><p><a class="vr-video__more" href="%s">See More<span class="visually-hidden"> testimonials</span></a></p>' % url("/about/testimonials/"), cls="vr-video__cap"),
             size=46.51, cls="vr-video vr-video--wide hs-reveal"),
         col(*[review(*r) for r in reviews],
             text('<p><a class="vr-carousel__more" href="%s">See more<span class="visually-hidden"> Google reviews</span></a></p>' % url("/about/testimonials/#reviews"), cls="vr-carousel__foot"),
             size=53.49, cls="vr-carousel hs-reveal")],
    ], "hs-section hs-reviews", "Reviews"),

    row("Carriers", [
        [split("We shop the carriers",
               '<p>As an independent agency we compare policies from dozens of trusted carriers to find the right fit for you. <a href="%s">See all our carriers</a>.</p>' % url("/carriers/"))],
        [col(*[photo("carrier-" + slug, cls="hs-carrier hs-reveal") for (slug, _, _) in carriers_az], cls="hs-carriers__grid")],
    ], "hs-section hs-carriers", "Carriers grid"),
]

home = {"title": "Home", "slug": "home", "source": "index.html (approved homepage design), checked against bryant30.sg-host.com", "rows": home_rows}

# ---------------------------------------------------------------- write

OUT.mkdir(parents=True, exist_ok=True)
for name, data in (("images", images), ("menus", menus), ("header", header), ("footer", footer), ("home", home)):
    (OUT / (name + ".json")).write_text(json.dumps(data, indent=1, ensure_ascii=False) + "\n", encoding="utf-8")
    print("wrote", name + ".json")
