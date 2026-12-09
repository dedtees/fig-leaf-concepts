# Fig Leaf (Beaver Builder child theme)

The Fig Leaf look on top of the Beaver Builder Theme. It needs the parent theme (`bb-theme`) installed; it does not need to be active.

What it holds:

- `css/fonts.css` and `fonts/`: Gelasio (headings), Source Sans 3 (body), Montserrat (menu and small labels) and Lato (footer), self-hosted. No requests go to Google.
- `css/brand.css`: colours, type scale, buttons, and the classes the layouts use:
  - Row bands: `fls-band--ink`, `fls-band--forest`, `fls-band--ivory`, `fls-leaves`
  - Buttons: `fls-btn--outline`, `fls-more`
  - Header and footer: `fls-utility`, `fls-inline`, `fls-mainbar`, `fls-header-cta`, `fls-footer`, `fls-footer-bottom`, `fls-logo`, `fls-badges`, `fls-phone`
  - Cards and strips: `fls-card`, `fls-carriers`, `fls-line`
- `functions.php`: loads the CSS after Beaver Builder's own, preloads the two main fonts, and gives the editors the brand colour palette.

Put a class on a row, column or module in Beaver Builder under **Advanced > HTML Element > Class**.

Brand colours: ink #070d0f, forest #17402b, deep forest #0f2a1d, leaf #3f8a5a, sage #a9c7b4, gold #e8c27e, gold text #94702c, body text #4a524c.
