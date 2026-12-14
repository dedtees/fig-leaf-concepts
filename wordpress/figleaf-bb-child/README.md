# Fig Leaf (Beaver Builder child theme)

The Fig Leaf look on top of the Beaver Builder Theme. It needs the parent theme (`bb-theme`) installed; it does not need to be active.

What it holds:

- `css/fonts.css` and `fonts/`: Gelasio (headings), Source Sans 3 (body), Montserrat (menu and small labels) and Lato (footer), self-hosted. No requests go to Google.
- `css/site.css`: the approved header (utility bar, logo, menu, Get a Quote, phone/menu buttons under 1000 px), the footer and the floating "Get a Quote" / "Back to top" buttons. Brand colours and icon shapes are CSS variables at the top.
- `css/home.css`: the approved homepage sections. Each section is a normal Beaver Builder row, column or module carrying the approved class (for example `hs-coverage`, `hs-line`, `hs-stats`, `hs-about__media`, `hs-service`, `vr-video`, `hs-carriers__grid`). The comment at the top of the file lists every class and where it goes.
- `css/hero.css` and `js/hero.js` (2.0.4): the approved homepage hero (photo panels and rotating word), copied unchanged from the Fig Leaf Site plugin's hero module. The Fig Leaf Home Page setup plugin puts the hero markup in a stock HTML module, so the hero works with the Fig Leaf Site plugin off.
- `js/site.js`: plain JavaScript (no jQuery) for the animated coverage icons, background grid lines and leaves, parallax, the about-photo fade, the video poster and player, scroll reveal, the translate panel and the floating buttons. Editors never see or paste code.
- `images/fig-leaf-silhouette.png`: the leaf shape used by the decorative leaves.
- `functions.php`: loads the CSS and script after Beaver Builder's own, preloads the two main fonts, and gives the editors the brand colour palette.

Put a class on a row, column or module in Beaver Builder under **Advanced > HTML Element > Class**.

Brand colours: ink #070d0f, forest #17402b, deep forest #0f2a1d, leaf #3f8a5a, sage #a9c7b4, gold #e8c27e, gold text #94702c, body text #4a524c.

What editors can change safely in Beaver Builder: all text, headings, links, buttons, photos, the coverage icons (photo modules pointing at the animated SVGs in this theme's `images/icons`; swap the file to change an icon), review cards, carrier logos and menu items. Keep the class names under Advanced > Class, since the approved look hangs off them. Layout, spacing, colours and animation live in the files above, so a theme update to `bb-theme` doesn't touch them.
