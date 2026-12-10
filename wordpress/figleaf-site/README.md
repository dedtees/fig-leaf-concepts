# Fig Leaf Site (plugin)

Site features that must survive a theme change, plus the reproducible build.

- **Settings > Fig Leaf Office**: phone, fax, address, email, quote page, claims page, opening hours, closed dates, temporary overrides and announcements. Everything on the site reads from here.
  Shortcodes: `[figleaf_phone]`, `[figleaf_fax]`, `[figleaf_address]`, `[figleaf_email]`, `[figleaf_year]`.
- **Beaver Builder modules** (under "Fig Leaf" in the module list):
  - *Office status*: open/closed line, holiday notices and the announcements bell. It reads the office settings.
  - *Hero rotator*: the homepage hero with rotating words and photo panels.
- **Tools > Fig Leaf Build**: builds the site's shared parts from the files in `build/specs/`:
  - images, the site icon and row width
  - four menus
  - the Themer header and footer
  - seven saved rows
  - the homepage, set as the front page
  It only changes what it created (marked with `_fls_build_key`). It leaves anything an editor has changed alone unless "Replace even if edited" is ticked. "Remove" deletes only what the build made.
- **Other headers and footers**: the Check section lists any published Themer header or footer the build didn't make, and offers "Set other headers and footers to Draft". It remembers them, so "Restore" (or Remove) publishes them again. Nothing is deleted.
- WP-CLI: `wp figleaf check`, `wp figleaf build [step...] [--force]`, `wp figleaf status`, `wp figleaf remove --yes`, `wp figleaf export <id>`, `wp figleaf others [--yes] [--restore]`.

## Changing the build

Edit `tools/build-specs.py` and run `python3 tools/build-specs.py` to regenerate `build/specs/*.json`. The specs are plain JSON. Rows hold column groups, columns hold modules, and module settings use Beaver Builder's own setting names. These tokens are allowed in the specs: `{{image:key}}`, `{{image_url:key}}`, `{{url:/path/}}` and `{{menu:key}}`.

Most images ship in `build/images/`. The carrier logos and two service photos are copied from figleafagency.com when the build runs. The build only reads them; nothing on that site changes.
