# SEO: search tags, share images, schema and alt text

Everything search engines and social sites read lives in one file, `seo/seo.json`, and is written
into the pages by a script. The same tags reach WordPress through the theme, so the preview site
and WordPress always match, and no SEO plugin is needed.

| In `seo.json` | Becomes |
|---|---|
| `pages[].title` | the page's `<title>` (search result headline, browser tab) |
| `pages[].description` | `<meta name="description">` (the search result snippet) |
| `pages[].focus_keyword` | not printed on the page; kept for the review and for checking the copy |
| `pages[].og_title`, `og_description`, `og_image` | the Open Graph and Twitter share card (image files are in `assets/og/`, 1200×630) |
| `pages[].service`, `pages[].person` | extra schema: a Service on insurance pages, a Person on team bios |
| `agency` | the InsuranceAgency schema on every page (address, phone, hours, logo) |
| `alt` | photo alt text: `image` is part of the photo's file name, `page` is where it appears |

Each page also gets a canonical link, `og:url`, and breadcrumbs, worked out from its path.

## Changing something

1. Edit `seo/seo.json`.
2. Write it into the pages: `python3 seo/apply.py`
3. Rebuild the WordPress theme: `python3 wordpress/build/convert.py`
4. Commit. Vercel updates the preview site on merge. For WordPress, zip `wordpress/figleaf` as `figleaf.zip`,
   install it with **Replace active with uploaded**, then run **Appearance > Fig Leaf Setup > Save and run**
   with **Replace pages that already exist** ticked.

`apply.py` only touches the title, the SEO tags in the `<head>` and the alt text it is given; the rest of each
page is left as it is. Running it twice changes nothing. It stops with a message if an `alt` entry no longer
matches a photo, so a renamed photo is never missed silently.

## Taking in the client's review

The client reviews titles, descriptions and keywords on `/seo-review/`. Their edits arrive in the review
sheet, and each reviewer can also download them as a CSV.

    python3 seo/import_review.py fig-leaf-seo-review-Name.csv --dry-run   # show what would change
    python3 seo/import_review.py fig-leaf-seo-review-Name.csv             # copy the edits into seo.json
    python3 seo/apply.py && python3 wordpress/build/convert.py

The importer matches rows by URL and copies only the Title, Description and Focus keyword columns, and only
where they changed. Rows copied out of the review sheet work too, as long as the column headings match.

## How addresses work in WordPress

The static pages use full addresses: `https://figleafagency.com/...` for page addresses and
`https://fig-leaf-concepts.vercel.app/assets/...` for share images and the logo. The theme build turns those
into the WordPress site's own address and the theme's own copy of the image, so the tags are right on the
staging address now and on figleafagency.com after launch. WordPress prints the canonical link itself.

If Yoast, Rank Math or All in One SEO is ever installed, the theme's tags switch off so nothing is doubled.

## Before launch

Every static page also has `<meta name="robots" content="noindex">` because it is a preview. That tag is not
carried into WordPress. On WordPress, make sure **Settings > Reading > Discourage search engines** is unticked
on the live site.
