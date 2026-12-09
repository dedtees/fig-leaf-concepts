# What to change in Beaver Builder, and what lives in the theme

The approved design lives in the child theme (`css/site.css`, `css/home.css`, `js/site.js`), so the look can't be broken from the editor. Everything people change day to day is in Beaver Builder or in Settings.

## Change these in Beaver Builder (editors)

- All text, headings, buttons and links on the page.
- Photos (Photo modules) and their alt text.
- Adding, removing or reordering cards, review quotes and carrier logos (duplicate a module or column).
- New rows and pages built from the saved rows (Fig Leaf – …).
- Row and column spacing, colours and typography **on rows you add yourself**.

## Change these in Settings > Fig Leaf Office (office staff)

Phone, address, quote page, hours, holidays, "closed today", announcements, and the social and review links.

## Set by the theme (developer only)

These follow the approved design at every screen width. The matching Beaver Builder field has no visible effect on the homepage rows that carry a Fig Leaf class (Row > Advanced > Class, e.g. `hs-coverage`):

- Fonts, font sizes and colours of the homepage sections, header and footer.
- Column layout and spacing inside those rows at each screen width (BB's column widths and responsive settings there are overridden, because the approved layout uses grids BB can't express).
- The stat number size (Number Counter modules in the black band): BB's own size field is ignored there.
- Menu breakpoint: 1000 px (Beaver Builder > Global Settings). Site Health warns if it changes.

Removing a row's Fig Leaf class makes that section lose its design. Site Health lists any missing ones.

## Developer changes

Edit the theme files on a copy, bump the version in `style.css` and `functions.php`, then follow `release.md`. Selectors are kept to the Fig Leaf classes, so new rows without those classes use Beaver Builder's own settings in full.
