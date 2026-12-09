# Beaver Builder, Themer, WordPress and PHP update checklist

Run on staging after updating any of them, before updating live. About 15 minutes.

Last tested: Beaver Builder 2.12, Beaver Themer 1.6, BB Theme 1.7, WordPress 7.0, PHP 7.4 to 8.4 (code scan).

1. Back up staging, then update one thing at a time.
2. Tools > Site Health: all "Fig Leaf" items green. The "tested versions" item turns orange after an update until this list is done.
3. Beaver Builder > Tools > Clear cache; SiteGround > Purge.
4. Layout check (`tools/visual-check/staging-compare.js`) at the six widths: all OK.
5. Open the homepage in Beaver Builder: rows and modules open, the Hero rotator and Office status modules show their settings, Save draft and Discard work.
6. Header and footer (Themer layouts) still show on every page, and on a 404 page.
7. Menus: hover and keyboard on desktop; the menu button below 1000 px; Escape closes.
8. Office badge, bell, Language, video, floating Get a Quote, and the quote form.
9. Tools > Fig Leaf Build (staging only, if installed) > 1. Check: no problems.
10. If all good: update `FLS_Health::TESTED` in Fig Leaf Site (`includes/class-fls-health.php`) and the "Last tested" line above, and note it in `release.md`.

If something breaks, roll back (`rollback.md`) and send the layout-check table and a screenshot.

What is most likely to break, and where to look:
- Beaver Builder changes a module's markup or default CSS: `css/home.css` and `css/site.css` target BB classes (`.fl-col`, `.fl-number-*`, `.fl-menu`, `.fl-photo`). The layout check shows which section moved.
- BB changes default sizes (as with the 32 px number size in 2.12): the layout check catches it.
- Themer changes header or footer locations: Site Health "header and footer menus" item.
