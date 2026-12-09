#!/usr/bin/env python3
"""Writes specs/home.json: the Fig Leaf homepage as Beaver Builder rows,
columns and stock modules (plus the custom hero rotator).

Content is copied from the approved homepage design (index.html at the
repository root). Links point at figleafagency.com so the test page doesn't
link into the site it's tested on. Links that are still "#" in the design
are left out rather than copied (audit item A2).

Run: python3 tools/build-home-spec.py
"""
import json
import pathlib

SITE = "https://figleafagency.com/"
QUOTE = SITE + "crq-form/"

ROW_PAD = {"padding_top": "72", "padding_bottom": "72"}
CREAM = {"bg_type": "color", "bg_color": "F7F5EF"}


def row(label, groups, **settings):
    s = dict(ROW_PAD)
    s.update(settings)
    s["class"] = "flt-row flt-row-" + label.lower().replace(" ", "-")
    return {"label": label, "settings": s, "groups": groups}


def col(*modules, size=None):
    c = {"modules": list(modules)}
    if size is not None:
        c["size"] = size
    return c


def heading(text, tag="h2", label=None):
    m = {"type": "heading", "settings": {"heading": text, "tag": tag}}
    if label:
        m["label"] = label
    return m


def text(html):
    return {"type": "rich-text", "settings": {"text": html}}


def button(label, link):
    return {"type": "button", "settings": {"text": label, "link": link, "link_target": "_self"}}


def photo(key, link=None):
    s = {"photo": "{{image:%s}}" % key, "photo_src": "{{image_url:%s}}" % key, "photo_source": "library"}
    if link:
        s.update({"link_type": "url", "link_url": link})
    return {"type": "photo", "label": key, "settings": s}


def counter(number, suffix, caption):
    return {
        "type": "numbers",
        "settings": {
            "layout": "default",
            "number_type": "standard",
            "number": str(number),
            "number_suffix": suffix,
            "after_number_text": caption,
        },
    }


images = {
    "hero-car": {"file": "car.jpg", "alt": "A dark sedan driving a winding mountain road at sunset"},
    "hero-home": {"file": "home.jpg", "alt": "A family home with its lights on at dusk"},
    "hero-business": {"file": "business.jpg", "alt": "A red brick corner market on a sunny street"},
    "hero-boat": {"file": "boat.jpg", "alt": "A speedboat cruising on open water at sunset"},
    "about-building": {"file": "old-building-figleaf.jpg", "alt": "Painting of the agency's original office, its sign reading Fig Leaf Agency"},
    "about-team": {"file": "team-photo.jpg", "alt": "The Fig Leaf Insurance Agency team in their office"},
    "svc-business": {"file": "business-insurance.jpg", "alt": "A salon owner helping a client at the front desk"},
    "svc-contractor": {"url": SITE + "wp-content/uploads/contractor-policies.jpg", "alt": "A contractor in a hard hat carrying lumber on a job site"},
    "svc-course": {"url": SITE + "wp-content/uploads/defensive-driving-course.jpg", "alt": "A driver's view of the highway at sunset"},
    "svc-life": {"file": "life-insurance.jpg", "alt": "A large family holding hands on the beach at sunset"},
    "testimonial-poster": {"file": "testimonial-poster.jpg", "alt": "A client telling his story about The Fig Leaf Agency in a video testimonial"},
}

carriers = [
    ("plymouth-rock", "plymouth_rock", "Plymouth Rock"),
    ("progressive", "progressive", "Progressive"),
    ("travelers", "travellers", "Travelers"),
    ("mercury-insurance", "mercury_insurance", "Mercury Insurance"),
    ("foremost", "foremost", "Foremost"),
    ("cure", "cure", "CURE"),
    ("cumberland-insurance-group", "cumberland_insurance_group", "Cumberland Insurance Group"),
    ("philadelphia-contributionship", "philadelphia_contributionship", "The Philadelphia Contributionship"),
    ("cabrillo-coastal", "cabrillo_coastal", "Cabrillo Coastal"),
    ("bristol-west", "bristol_west", "Bristol West"),
    ("american-modern", "american_modern", "American Modern"),
    ("hagerty", "hagerty", "Hagerty"),
    ("cincinnati-insurance", "cincinnati", "Cincinnati Insurance"),
    ("franklin-mutual", "franklin_mutual", "Franklin Mutual"),
    ("great-bay", "great_bay", "Great Bay"),
    ("jimcor", "jimcor", "Jimcor"),
    ("swyfft", "swyfft", "Swyfft"),
    ("foremost-star", "foremost_star", "Foremost STAR"),
    ("national-general", "national_general", "National General"),
    ("providence-mutual", "providence_mutual", "Providence Mutual"),
    ("orchid", "orchid", "Orchid"),
    ("american-collectors-insurance", "american_collectors_insurance", "American Collectors Insurance"),
    ("msi", "msi", "MSI"),
    ("steadily", "steadily", "Steadily"),
]
for slug, file, name in carriers:
    images["carrier-" + slug] = {"url": SITE + "wp-content/uploads/provider_logo_%s.png" % file, "alt": name}

hero_items = [
    ("car.", "Auto", "hero-car", "Auto insurance", "Liability, collision and comprehensive, compared across our carriers.", "Start a car insurance quote", QUOTE),
    ("home.", "Home", "hero-home", "Homeowners insurance", "Your house, your belongings and your liability, explained line by line.", "Start a home insurance quote", QUOTE),
    ("business.", "Business", "hero-business", "Business insurance", "Liability, property, commercial auto and workers comp for local businesses.", "See business coverage", SITE + "business-owners-policy/"),
    ("boat.", "Boat", "hero-boat", "Boat insurance", "Hull, liability and on-the-water coverage for weekends on the bay.", "Ask about boat coverage", SITE + "boat-insurance/"),
]

hero = {
    "type": "figleaf-hero-rotator",
    "settings": {
        "lead": "We cover",
        "prefix": "your",
        "subhead": "Your car, your home, your business, your boat. We find the right coverage at the best value, then walk you through every line of it, so nothing stays hidden.",
        "items": [
            {
                "word": w, "label": lab, "photo": "{{image:%s}}" % img, "photo_src": "{{image_url:%s}}" % img,
                "card_title": t, "card_text": d, "link_text": lt, "link": ln,
            }
            for (w, lab, img, t, d, lt, ln) in hero_items
        ],
        "cta_text": "Start My New Quote",
        "cta_link": QUOTE,
        "call_text": "Call (908) 862-3447",
        "call_link": "tel:+19088623447",
        "animate": "yes",
        "seconds": "3.6",
        "resume_after": "2.5",
    },
}

lines = [
    ("Auto Insurance", "Protect yourself, your passengers and your vehicle from accidents, damage and the unexpected.", "auto-insurance/"),
    ("Home Insurance", "Protect your home, belongings and property from damage, theft, accidents and liability.", "homeowners-insurance/"),
    ("Boat Insurance", "Protect your boat, passengers and yourself with coverage for damage, accidents, liability and more.", "boat-insurance/"),
    ("Personal Umbrella", "Protect your assets and future earnings with extra liability coverage when you need it most.", "personal-umbrella-insurance/"),
]

services = [
    ("svc-business", "Business Insurance", "Protection for New Jersey shops, offices and service businesses, from general liability and business owners policies to commercial auto, workers comp and employee benefits.", "business-owners-policy/"),
    ("svc-contractor", "Contractor Policies", "Coverage built for trades working across New Jersey, including general liability, tools and equipment, and workers comp all in one place.", "contractors-policies/"),
    ("svc-course", "Defensive Driving Course", "Remove points from your license and earn a discount on your car insurance while taking the course on your own schedule.", None),
    ("svc-life", "Life Insurance", "Term and whole life policies that keep your family secure, compared across our carriers and explained before you sign.", "life-insurance/"),
]

rows = [
    row("Hero", [[col(hero)]], padding_top="48", padding_bottom="48"),
    row("Coverage", [
        [col(counter(20, "+", "Years serving New Jersey families and businesses")),
         col(counter(1000, "s", "Happy clients across personal and commercial lines")),
         col(counter(5, "★", "Five star rated across 140+ Google reviews"))],
        [col(heading("Every policy you need"), size=40),
         col(text("<p>Coverage for the things that matter most, from your home and vehicle to your assets and financial future. See all Personal and Business insurance policies.</p>"), size=60)],
        [col(heading(t, "h3"), text("<p>%s</p>" % d), button("Learn more", SITE + p)) for (t, d, p) in lines],
    ], **CREAM),
    row("Bundle", [[
        col(heading("Bundle your home and car"), size=50),
        col(text("<p>You can select either Homeowners, Renters, or Condo Owners alone or bundle it with Auto!</p>"), button("Start My New Quote", QUOTE), size=50),
    ]]),
    row("About", [[
        col(photo("about-building"), photo("about-team"), size=50),
        col(
            heading("A better way to buy insurance in New Jersey"),
            text("<p>Fig Leaf Insurance Agency was founded to give New Jersey a better alternative to high insurance costs and impersonal service. We take the time to find the best possible coverage and price while making sure every client understands what they're buying and how they're protected.</p>"),
            text("<p>Our leadership learned an important lesson while working on the NYSE that applies to every industry: Your word is your bond.</p>"),
            button("Learn More About Us", SITE + "about/"),
            size=50,
        ),
    ]], **CREAM),
    row("Services", [
        [col(heading("Beyond home and auto"), size=40),
         col(text("<p>Beyond your everyday policies, we protect local businesses and families, help contractors stay covered on the job, and help drivers keep their records and premiums down.</p>"), size=60)],
        [col(*([photo(img), heading(t, "h3"), text("<p>%s</p>" % d)] + ([button("Learn more", SITE + p)] if p else []))) for (img, t, d, p) in services],
    ]),
    row("Reviews", [
        [col(heading("140+ five-star reviews"), text("<p><strong>5.0</strong> across 140+ reviews</p>"), size=40),
         col(photo("testimonial-poster", SITE + "about/testimonials/"), button("See more testimonials", SITE + "about/testimonials/"), size=60)],
        [col(text("<blockquote><p>“Jarihana genuinely was a big help! She helped me get lower insurance than the one I previously had…”</p></blockquote><p>Natalie Montesino, Google review</p>")),
         col(text("<blockquote><p>“Jarihana muy amable, profesional, me contestó mis inquietudes. Hablamos por teléfono siempre dispuesta a ayudar…”</p></blockquote><p>Jaylynn Cabrera, Google review</p>"))],
    ], **CREAM),
    row("Carriers", [
        [col(heading("We shop the carriers"), size=40),
         col(text('<p>As an independent agency we compare policies from dozens of trusted carriers to find the right fit for you. <a href="%scarriers/">See all our carriers</a>.</p>' % SITE), size=60)],
    ] + [
        [col(photo("carrier-" + slug, SITE + "carriers/#" + slug)) for (slug, _, _) in carriers[i:i + 6]]
        for i in range(0, len(carriers), 6)
    ]),
]

spec = {
    "title": "Fig Leaf homepage test",
    "slug": "fig-leaf-homepage-test",
    "source": "index.html (approved homepage design)",
    "images": images,
    "rows": rows,
}

out = pathlib.Path(__file__).resolve().parent.parent / "specs" / "home.json"
out.write_text(json.dumps(spec, indent=1, ensure_ascii=False) + "\n", encoding="utf-8")
print("wrote", out, "-", len(rows), "rows,", len(images), "images")
