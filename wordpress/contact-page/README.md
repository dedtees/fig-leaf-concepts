# Contact page: populate script (native Beaver Builder)

`figleaf-contact-page/figleaf-contact-page.php` creates the Contact page at `/contact/`
from the approved design (`contact/index.html`), using only stock Beaver Builder
modules: Heading, Text Editor, Button, Photo, Icon, Box and HTML (for the Google map).
No Fig Leaf shortcodes, CSS classes or custom code. It is a one-time tool: run it,
check the page, then delete it. The page stays.

## Run it from WordPress (about 3 minutes)

1. Back up staging (SiteGround > Site Tools > Security > Backups).
2. Plugins > Add New > Upload Plugin: `figleaf-contact-page.zip`, then Activate.
3. Tools > Fig Leaf Contact Page. Tick "Publish it" (or leave it as a Draft), then
   press **Create the Contact page**.
   - If a page at /contact/ already exists, nothing changes unless you tick
     "Rebuild the existing Contact page". Its old layout is kept, and a
     **Restore the previous layout** button appears.
4. Open the page from the link in the log.
5. Plugins: deactivate and delete "Fig Leaf Contact Page".

## Or with WP-CLI (SSH)

    wp eval-file figleaf-contact-page.php              # Draft
    wp eval-file figleaf-contact-page.php publish      # Published
    wp eval-file figleaf-contact-page.php replace      # rebuild an existing /contact/
    wp eval-file figleaf-contact-page.php restore      # put the old layout back

## The contact form slot

The white card under "Get in touch" holds a Text Editor module labelled
**CONTACT FORM SLOT: replace this module with the form**. Only signed-in users see it.
Drag the form plugin's Beaver Builder module (or a Text Editor with its shortcode)
into that card, below the intro text, and delete the placeholder.

## Differences from the approved page

- The live "Open now / Closed" line in Office hours is left out (it came from the
  Fig Leaf Site plugin). The hours are plain text.
- The office photo has a gold offset shadow instead of the tilted gold frame.
- The gold half of the headline is a `<span>` with a colour inside the Heading text.
- The form itself is the plugin you add.
