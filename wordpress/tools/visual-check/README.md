# Visual and build checks for the Beaver Builder homepage

Developer tools, not shipped in the zips. They are how homepage 2.0 was checked against the approved site, and how to recheck it after a Beaver Builder, Themer, WordPress or PHP update.

- `mkref.py`: makes `approved-ref.html` from the approved `index.html` (run in the repo root).
- `render.php` + `bb-core.css`: renders the header, home and footer build specs as Beaver Builder markup, with BB's core CSS copied from staging. After a BB update, copy BB's new core CSS from staging into `bb-core.css` and rerun.
- `compare.js`: compares element boxes and key styles between the approved page and the stand-in, e.g. `node compare.js 360 390 834 1000 1100 1280 1440 1920`. Any line other than the page-height line is a difference.
- `sbs.py`: side-by-side crops of the screenshots `compare.js` writes. `menu.js`: the open phone menu. `dbg.js`: inspect one element.
- `run.php`, `build.php`: run the build tool with WordPress and Beaver Builder stubbed, including the "skip edited items" and Remove checks.

Paths: the scripts assume the repo at `/home/user/fig-leaf-concepts`, the stand-in at `/tmp/mock`, and a local server: `cd / && python3 -m http.server 8765 --bind 127.0.0.1`. Edit the constants at the top of each file for another setup.
