# Homepage: populate script (native Beaver Builder)

## Version 1.1: two looks

Tools > Fig Leaf Home Page now asks which look to build:

- **Approved look** (default). The same stock modules as the approved build, each
  carrying the approved design's class names (Advanced > Class). The Fig Leaf child
  theme **2.0.4 or later** styles them, so with the theme on the page matches the
  approved homepage, including the hero's photo panels and rotating word. The hero
  is one HTML module holding the approved hero markup; edit its words there. With
  the theme off, the same modules show in a plain style.
- **Plain**. Version 1.0's layout: stock modules styled with Beaver Builder's own
  settings only. It looks the same with or without the child theme.

You can rebuild as often as you like. The Restore button always puts back the
layout from before the first rebuild.

To see the site without the child theme, without switching themes: Appearance >
Themes > Beaver Builder Theme > **Live Preview**, then close it without
activating.

WP-CLI: add `plain` for the plain look, e.g. `wp eval-file figleaf-home-page.php publish replace plain`.

`figleaf-home-page.php` rebuilds the homepage from the approved design using only
stock Beaver Builder rows, columns and modules: Heading, Text Editor, Button, Photo,
Icon, Number Counter and Box. It uses no Fig Leaf shortcodes, no CSS classes, and
nothing from the Fig Leaf Site plugin or the child theme. It is a one-time tool:
run it, check the page, then delete it. The page stays.

## Run it from WordPress (about 3 minutes)

1. Back up staging (SiteGround > Site Tools > Security > Backups).
2. Plugins > Add New > Upload Plugin: `figleaf-home-page.zip`, then Activate.
3. Tools > Fig Leaf Home Page. Tick **Rebuild the existing homepage** and
   **Publish it**, then press **Build the homepage**.
   - The current homepage layout is kept. A **Restore the previous layout**
     button appears if you want it back.
   - If the site has no homepage page yet, a page called "Home" is created.
     Tick "Make it the site's homepage" to set it in Settings > Reading.
4. Read the log on that screen, then open the homepage.
5. Plugins: deactivate and delete "Fig Leaf Home Page (one-time setup)".

## Or with WP-CLI (SSH)

    wp eval-file figleaf-home-page.php publish replace   # rebuild the homepage
    wp eval-file figleaf-home-page.php restore           # put the old layout back

## Images

Each Photo module looks for its image in the Media Library by file name
(`car.jpg`, `provider_logo_msi.png` and so on). Nine photos are bundled in
`images/` and are added if missing. Anything else missing is fetched once from
figleafagency.com's uploads (read only). The log lists any image it could not
find; that Photo module is left empty, so pick the image in Beaver Builder.

## Links to fill in

These had no real address on the approved site. They are set near the top of the
file, and can also be changed afterwards in Beaver Builder:

| Link | Set to |
| --- | --- |
| "Personal" in "Every policy you need" | /auto-insurance/ |
| "Business" and the Business cards | /commercial-auto-insurance/ |
| "Start the course" | no link yet (plain text) |
| "See all reviews", "Review us on Google", "Read the full review" | /about/testimonials/#reviews |

## Differences from the approved page

- The hero word does not rotate. The headline reads "your car, home, business and
  boat." with the four words in gold, and the four photos sit beside it as tiles
  (two by two on phones, photo and title only).
- The stats count up with Beaver Builder's Number Counter. On a Beaver Builder
  without that module, they are plain text.
- The coverage icons are Font Awesome icons, not the custom line drawings.
- The leaf backgrounds, grid texture, parallax and fade-in effects are left out.
- The About photos sit side by side with a gold offset, not stacked with a fade.
- The review stars are ★ characters, and the reviewer initials are a styled span
  inside a Text Editor.
