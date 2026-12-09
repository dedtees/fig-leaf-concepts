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


QUOTE = url("/crq-form/")

# ---------------------------------------------------------------- helpers


def row(label, groups, classes, save_as=None, **settings):
    s = {"width": "full", "content_width": "fixed", "padding_top": "72", "padding_bottom": "72", "class": classes}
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


def heading(text, tag="h2"):
    return {"type": "heading", "settings": {"heading": text, "tag": tag}}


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


def photo(key, link=None, cls=None):
    s = {"photo": "{{image:%s}}" % key, "photo_src": "{{image_url:%s}}" % key, "photo_source": "library"}
    if link:
        s.update({"link_type": "url", "link_url": link})
    if cls:
        s["class"] = cls
    return {"type": "photo", "label": key, "settings": s}


def counter(number, suffix, caption):
    return {"type": "numbers", "settings": {
        "layout": "default", "number_type": "standard", "number": str(number),
        "number_suffix": suffix, "after_number_text": caption}}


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
    "about-building": {"file": "old-building-figleaf.jpg", "alt": "Painting of the agency's original office, its sign reading Fig Leaf Agency"},
    "about-team": {"file": "team-photo.jpg", "alt": "The Fig Leaf Insurance Agency team in their office"},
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

# ---------------------------------------------------------------- menus

personal = [
    ("Auto Insurance", "/auto-insurance/"), ("Homeowners Insurance", "/homeowners-insurance/"),
    ("Boat Insurance", "/boat-insurance/"), ("Personal Umbrella Insurance", "/personal-umbrella-insurance/"),
    ("Renters Insurance", "/renters-insurance/"), ("Condo Owners Insurance", "/condo-insurance/"),
    ("Health Insurance", "/health-insurance/"), ("Life Insurance", "/life-insurance/"), ("Pet Insurance", "/pet-insurance/"),
]
business = [
    ("Commercial Auto Insurance", "/commercial-auto-insurance/"), ("Workers Comp Insurance", "/workers-comp-insurance/"),
    ("General Liability Insurance", "/general-liability-insurance/"), ("Business Owners Policy", "/business-owners-policy/"),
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
    ]},
    "footer-personal": {"name": "Fig Leaf footer: personal", "items": items(personal)},
    "footer-business": {"name": "Fig Leaf footer: business", "items": items(business)},
    "footer-company": {"name": "Fig Leaf footer: company", "items": items([
        ("About Us", "/about/"), ("Meet Our Team", "/about/#team"), ("Testimonials", "/about/testimonials/"),
        ("Carriers", "/carriers/"), ("Contact", "/contact/"), ("Privacy Policy", "/privacy-policy/"),
        ("Terms & Conditions", "/terms-conditions/")])},
}

# ---------------------------------------------------------------- header and footer

header = {"title": "Fig Leaf header", "rows": [
    row("Utility bar", [[
        col({"type": "figleaf-office-status", "settings": {"show_bell": "yes"}}, size=45),
        col(text("<p>[figleaf_address]</p><p>[figleaf_phone]</p>", cls="fls-inline"), size=55),
    ]], "fls-utility", padding_top="8", padding_bottom="8"),
    row("Main bar", [[
        col(photo("logo", url("/"), cls="fls-logo"), size=31),
        col(menu("main"), size=57),
        col(button("Get a Quote", QUOTE, cls="fls-header-cta"), size=12),
    ]], "fls-mainbar", padding_top="18", padding_bottom="18"),
]}

footer = {"title": "Fig Leaf footer", "rows": [
    row("Footer", [[
        col(photo("logo", url("/"), cls="fls-logo"),
            text("<p>The Fig Leaf Agency cordially invites you to experience a new level of customer service and hustle that we believe you will find unparalleled in our field.</p>"),
            text("<p>[figleaf_address]</p><p class=\"fls-phone\">[figleaf_phone]</p><p>[figleaf_fax]</p><p>[figleaf_email]</p>"),
            size=28),
        col(heading("Personal Insurance", "h2"), menu("footer-personal", "vertical"), size=18),
        col(heading("Business Insurance", "h2"), menu("footer-business", "vertical"), size=18),
        col(heading("Company", "h2"), menu("footer-company", "vertical"), size=18),
        col(heading("Memberships", "h2"), photo("badge-bni"), photo("badge-gateway"), photo("badge-digicert"), size=18, cls="fls-badges"),
    ]], "fls-footer", padding_top="80", padding_bottom="48"),
    row("Footer bottom", [[
        col(text("<p>&copy; [figleaf_year] The Fig Leaf Insurance Agency. All rights reserved.</p>")),
    ]], "fls-footer-bottom", padding_top="20", padding_bottom="20"),
]}

# ---------------------------------------------------------------- homepage

hero_items = [
    ("car.", "Auto", "hero-car", "Auto insurance", "Liability, collision and comprehensive, compared across our carriers.", "Start a car insurance quote", QUOTE),
    ("home.", "Home", "hero-home", "Homeowners insurance", "Your house, your belongings and your liability, explained line by line.", "Start a home insurance quote", QUOTE),
    ("business.", "Business", "hero-business", "Business insurance", "Liability, property, commercial auto and workers comp for local businesses.", "See business coverage", url("/business-owners-policy/")),
    ("boat.", "Boat", "hero-boat", "Boat insurance", "Hull, liability and on-the-water coverage for weekends on the bay.", "Ask about boat coverage", url("/boat-insurance/")),
]
hero = {"type": "figleaf-hero-rotator", "settings": {
    "lead": "We cover", "prefix": "your",
    "subhead": "Your car, your home, your business, your boat. We find the right coverage at the best value, then walk you through every line of it, so nothing stays hidden.",
    "items": [{"word": w, "label": lab, "photo": "{{image:%s}}" % img, "photo_src": "{{image_url:%s}}" % img,
               "card_title": t, "card_text": d, "link_text": lt, "link": ln} for (w, lab, img, t, d, lt, ln) in hero_items],
    "cta_text": "Start My New Quote", "cta_link": QUOTE,
    "call_text": "Call (908) 862-3447", "call_link": "tel:+19088623447",
    "animate": "yes", "seconds": "3.6", "resume_after": "2.5"}}

lines = [
    ("Auto Insurance", "Protect yourself, your passengers and your vehicle from accidents, damage and the unexpected.", "/auto-insurance/"),
    ("Home Insurance", "Protect your home, belongings and property from damage, theft, accidents and liability.", "/homeowners-insurance/"),
    ("Boat Insurance", "Protect your boat, passengers and yourself with coverage for damage, accidents, liability and more.", "/boat-insurance/"),
    ("Personal Umbrella", "Protect your assets and future earnings with extra liability coverage when you need it most.", "/personal-umbrella-insurance/"),
]
services = [
    ("svc-business", "Business Insurance", "Protection for New Jersey shops, offices and service businesses, from general liability and business owners policies to commercial auto, workers comp and employee benefits.", "/business-owners-policy/"),
    ("svc-contractor", "Contractor Policies", "Coverage built for trades working across New Jersey, including general liability, tools and equipment, and workers comp all in one place.", "/contractors-policies/"),
    ("svc-course", "Defensive Driving Course", "Remove points from your license and earn a discount on your car insurance while taking the course on your own schedule.", None),
    ("svc-life", "Life Insurance", "Term and whole life policies that keep your family secure, compared across our carriers and explained before you sign.", "/life-insurance/"),
]

home_rows = [
    row("Hero", [[col(hero)]], "fls-band--ink fls-leaves", "Hero", padding_top="56", padding_bottom="80"),
    row("Coverage", [
        [col(counter(20, "+", "Years serving New Jersey families and businesses")),
         col(counter(1000, "s", "Happy clients across personal and commercial lines")),
         col(counter(5, "★", "Five star rated across 140+ Google reviews"))],
        [col(heading("Every policy you need"), size=40),
         col(text("<p>Coverage for the things that matter most, from your home and vehicle to your assets and financial future. See all Personal and Business insurance policies.</p>"), size=60)],
        [col(heading(t, "h3"), text("<p>%s</p>" % d), button("Learn more", url(p), cls="fls-more"), cls="fls-line") for (t, d, p) in lines],
    ], "fls-band--ink", "Stats and coverage"),
    row("Bundle", [[
        col(heading("Bundle your home and car"), size=50),
        col(text("<p>You can select either Homeowners, Renters, or Condo Owners alone or bundle it with Auto!</p>"), button("Start My New Quote", QUOTE), size=50),
    ]], "fls-band--forest", "Quote band"),
    row("About", [[
        col(photo("about-building"), photo("about-team"), size=50),
        col(heading("A better way to buy insurance in New Jersey"),
            text("<p>Fig Leaf Insurance Agency was founded to give New Jersey a better alternative to high insurance costs and impersonal service. We take the time to find the best possible coverage and price while making sure every client understands what they're buying and how they're protected.</p>"),
            text("<p>Our leadership learned an important lesson while working on the NYSE that applies to every industry: Your word is your bond.</p>"),
            button("Learn More About Us", url("/about/"), cls="fls-btn--outline"), size=50),
    ]], "fls-band--ivory", "About split"),
    row("Services", [
        [col(heading("Beyond home and auto"), size=40),
         col(text("<p>Beyond your everyday policies, we protect local businesses and families, help contractors stay covered on the job, and help drivers keep their records and premiums down.</p>"), size=60)],
        [col(*([photo(img), heading(t, "h3"), text("<p>%s</p>" % d)] + ([button("Learn more", url(p), cls="fls-more")] if p else [])), cls="fls-card")
         for (img, t, d, p) in services],
    ], "fls-band--forest", "Services cards"),
    row("Reviews", [
        [col(heading("140+ five-star reviews"), text("<p><strong>5.0</strong> across 140+ reviews</p>"), size=40),
         col(photo("testimonial-poster", url("/about/testimonials/")), button("See more testimonials", url("/about/testimonials/"), cls="fls-more"), size=60)],
        [col(text("<blockquote><p>“Jarihana genuinely was a big help! She helped me get lower insurance than the one I previously had…”</p></blockquote><p>Natalie Montesino, Google review</p>")),
         col(text("<blockquote><p>“Jarihana muy amable, profesional, me contestó mis inquietudes. Hablamos por teléfono siempre dispuesta a ayudar…”</p></blockquote><p>Jaylynn Cabrera, Google review</p>"))],
    ], "fls-band--ivory", "Reviews"),
    row("Carriers", [
        [col(heading("We shop the carriers"), size=40),
         col(text('<p>As an independent agency we compare policies from dozens of trusted carriers to find the right fit for you. <a href="%s">See all our carriers</a>.</p>' % url("/carriers/")), size=60)],
    ] + [
        [col(photo("carrier-" + slug, url("/carriers/#" + slug))) for (slug, _, _) in carriers[i:i + 6]]
        for i in range(0, len(carriers), 6)
    ], "fls-band--ivory fls-carriers", "Carriers strip"),
]

home = {"title": "Home", "slug": "home", "source": "index.html (approved homepage design)", "rows": home_rows}

# ---------------------------------------------------------------- write

OUT.mkdir(parents=True, exist_ok=True)
for name, data in (("images", images), ("menus", menus), ("header", header), ("footer", footer), ("home", home)):
    (OUT / (name + ".json")).write_text(json.dumps(data, indent=1, ensure_ascii=False) + "\n", encoding="utf-8")
    print("wrote", name + ".json")
