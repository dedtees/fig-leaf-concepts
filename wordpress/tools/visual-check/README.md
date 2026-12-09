# Visual and build checks for the Beaver Builder homepage

Developer tools, not shipped in the zips. They are how homepage 2.0 was checked against the approved site, and how to recheck it after a Beaver Builder, Themer, WordPress or PHP update.

- `mkref.py`: makes `approved-ref.html` from the approved `index.html` (run in the repo root).
- `render.php` + `bb-core.css`: renders the header, home and footer build specs as Beaver Builder markup, with BB's core CSS copied from staging. After a BB update, copy BB's new core CSS from staging into `bb-core.css` and rerun.
- `compare.js`: compares element boxes and key styles between the approved page and the stand-in, e.g. `node compare.js 360 390 834 1000 1100 1280 1440 1920`. Any line other than the page-height line is a difference.
- `sbs.py`: side-by-side crops of the screenshots `compare.js` writes. `menu.js`: the open phone menu. `dbg.js`: inspect one element.
- `run.php`, `build.php`: run the build tool with WordPress and Beaver Builder stubbed, including the "skip edited items" and Remove checks.

Paths: the scripts assume the repo at `/home/user/fig-leaf-concepts`, the stand-in at `/tmp/mock`, and a local server: `cd / && python3 -m http.server 8765 --bind 127.0.0.1`. Edit the constants at the top of each file for another setup.

## On real staging (front end only, no sign-in)

- `staging-compare.js`: paste into the browser console on the staging homepage at 390, 768, 1000, 1280, 1440 or 1920 px. It compares page height and the position of key text against `baseline-home.json` (taken from the approved site on 9 Dec 2026) and prints OK or DIFFERENT for each.
- Accessibility: `npm i axe-core` in a scratch folder, then run axe on the rendered stand-in or on staging at 1440 and 390 px, and with reduced motion. As of 2.1: no WCAG 2.2 AA or best-practice failures.

The 9 Dec 2026 run on staging2 found two things the stand-in missed, both now in `bb-core.css` so the stand-in catches them too: Beaver Builder 2.12 prints a 32px number size for every Number Counter, and the BB theme sets every button to 16px below 992px.

Beaver Builder markup: the stand-in renders modules in the older wrapped markup that Fig Leaf Build writes. Staging's homepage now has the newer markup (saved in the editor), so `staging-compare.js` on staging tests that one. To check a CSS change on staging before installing it, load the page, replace the theme's `site.css`/`home.css` with the new text in DevTools (or a `<style>` tag), and run `staging-compare.js`.
