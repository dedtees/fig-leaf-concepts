# Releasing a change (staging first, then live)

Staging is https://staging2.javakick.com/. Never use SiteGround's "Push to Live" for the theme or plugins without running this list first.

1. **Back up staging.** SiteGround > Site Tools > Security > Backups > Create backup. Name it with the date and what you're changing.
2. **Install the change on staging.** Theme or plugin zip: Upload > *Replace current with uploaded*. Check the version number it reports.
3. **Clear caches.** Saving Settings > Fig Leaf Office clears them automatically. After a theme or plugin update, also use SiteGround Speed Optimizer > Purge, and in Beaver Builder: Tools > Clear cache.
4. **Look at Tools > Site Health.** Every "Fig Leaf" item should be green. An orange one says what to fix.
5. **Run the layout check** (`tools/visual-check/staging-compare.js`, instructions at the top of the file) at 390, 768, 1000, 1280, 1440 and 1920 px. Every row should say OK.
6. **Click through by hand** (5 minutes): open each menu with the mouse and with Tab + Enter; the office badge and bell; Language; the video; Get a Quote (top, hero, floating button) reaches the quote page; Call links dial the office; one AgencyZoom/AMS360 quote form submission with test data reaches the agency as before.
7. **Accessibility and security**: run `docs/security-checklist.md` after plugin changes; the axe scan in `tools/visual-check/README.md` after theme changes.
8. **Then live**, the same way, during quiet hours, with a fresh backup first. Repeat steps 3 to 6 on live.

Write each release in the changelog below.

## Changelog

### Fig Leaf Site 2.1.2 (staging, 10 December 2026)

- New **Claims page** setting in Settings > Fig Leaf Office. The "Need to file a claim?" link that the office badge and bell show when the office is closed used to be fixed to /carriers/; it now goes wherever this setting says (default /carriers/, so nothing changes until someone edits it). The Quote page and Claims page settings also accept a path typed without its first slash.
- Hero rotator: an item with no headline word no longer causes PHP warnings. It is left out of the rotation until it has a word, and a half-filled item (one missing a label or card text) renders without warnings.
- Checked: PHP syntax, a render test of the hero with empty and half-filled items (no warnings), the claims setting with a path, a path without its slash, a full address and an empty value, and the stand-in layout check at 1280 (unchanged).

### Child theme 2.0.3 (staging, 9 December 2026)

- Inside the Beaver Builder editor, the coverage cards squeezed their text to one letter per line (the front end was fine). While editing, Beaver Builder writes each column's width (50%) into the column itself, which overrode the theme's grid sizing. The theme's column width now wins in the editor too. Reproduced and checked in a throwaway WordPress sandbox with Beaver Builder; the front end is unchanged.

### Child theme 2.0.2 (staging, 9 December 2026)

- Editing the homepage in Beaver Builder no longer changes its look. Beaver Builder 2.12 prints Heading, Text Editor, Photo and Button modules in a newer, shorter markup once they are saved in the editor (the module is the heading itself, with no wrapper). The theme's styles only matched the older markup, so after a save the section titles fell back to plain body text, and the cards and review boxes lost their spacing and layout. The styles now work with both markups, in the homepage sections, header and footer.
- Checked on staging2 after Eric's save (newer markup): the layout check matches the approved page at all six widths. Header and footer converted to the newer markup in the browser: no element moved. Older markup (stand-in): unchanged.

### Fig Leaf Site 2.1.1 (staging, 9 December 2026)

- Fixed a critical error on pages with the Hero rotator: the hero still called the module's old class name after the rename. The local stand-in now loads the real module class, so it reproduces this error with the old code.

### 2.1.0 (staging, December 2026)

Fig Leaf Site 2.1.0, Fig Leaf Build 2.1.0 (new), child theme 2.0.1.

- The build, import and remove tools moved out of Fig Leaf Site into **Fig Leaf Build**, which is installed only while building on staging and then deleted. Each run is checked first and writes nothing if a page would break; the version it replaces is kept and can be restored; pages with unpublished Beaver Builder changes are never touched.
- Menus: keyboard (Tab, Enter, Space, Escape) and screen-reader support; each menu has its own name.
- Office status: the `?office=` preview works only for signed-in staff. New "Office staff" role that can edit Settings > Fig Leaf Office and nothing else.
- Phone and quote page set once in Settings > Fig Leaf Office. Links to `#get-a-quote` and `#call` anywhere on the site use them.
- Saving office settings clears the page cache.
- Holidays repeat every year (fixed date with weekend shift, nth weekday, or last weekday).
- Tools > Site Health checks the menu breakpoint, header and footer menus, homepage section classes, office settings and tested versions.
- Fixed two differences from the approved page found on real staging: the stat numbers were 32 px instead of 44 px (Beaver Builder's default size), and the office bar text was 16 px instead of 13 px on phones and tablets (the theme's button size).
- Without JavaScript, the Language button is hidden and the office badge shows the phone and hours.
- Accessibility scan (axe, WCAG 2.2 AA): no failures.

### 2.0.0 (staging, December 2026)

Homepage, header and footer rebuilt on native Beaver Builder rows and modules from the approved design.
