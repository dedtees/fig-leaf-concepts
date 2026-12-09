# Fig Leaf Layout Test

A throwaway plugin that proves the build method in the architecture plan. It turns
`specs/home.json` into a **private** Beaver Builder page made of real rows, columns and
stock modules, plus one custom module (the hero rotator). Nothing on the site's other
pages, menus, templates or settings is touched.

Written for Beaver Builder Pro 2.12 and Beaver Themer 1.6 (the versions on the test site).

## What it adds to a site

| Added | Where | Removed by |
|---|---|---|
| This plugin | Plugins | Deactivate and delete |
| One private page, "Fig Leaf homepage test" | Pages | **Tools > Fig Leaf Layout Test > Remove test content** |
| 35 images, tagged as test images | Media Library | The same button (only tagged images are deleted) |
| A "Hero rotator" module in the builder's Fig Leaf group | Beaver Builder | Deleting the plugin |
| One option, `flt_last_import` | Database | The same button |

## Using it

1. Upload `figleaf-layout-test.zip` under **Plugins > Add New > Upload Plugin** and activate it.
2. Open **Tools > Fig Leaf Layout Test**. Section 1 checks the spec against this Beaver
   Builder version before anything is created. Every setting name the site doesn't
   recognise is listed.
3. Press **Import homepage test**. It imports the images and creates the private page.
4. Open the page in Beaver Builder, check it, and press **Publish** once. That lets Beaver
   Builder write its own plain-text copy of the page and its CSS.
5. When finished, press **Remove test content**, then deactivate and delete the plugin.

WP-CLI does the same: `wp figleaf-test check`, `wp figleaf-test import`,
`wp figleaf-test remove`, `wp figleaf-test export <page-id>`.

## How it works

- `tools/build-home-spec.py` writes `specs/home.json` from the approved homepage design.
  Each row lists column groups, each column lists modules with only the settings that
  differ from Beaver Builder's defaults.
- `includes/class-flt-importer.php` merges those settings over Beaver Builder's own
  defaults for each row, column and module, builds the node list Beaver Builder stores,
  and saves it with `FLBuilderModel::update_layout_data()` as both published and draft.
- Images are written as `{{image:key}}` (attachment ID) and `{{image_url:key}}` (URL)
  and resolved after import.
- **Inspect a hand-built page** (section 3 on the screen) downloads any page's stored
  layout, so a row built by hand can be compared with what the importer writes.

## What this test proves, and what it doesn't

Proves: a layout written by a script opens and edits in Beaver Builder like a hand-built
one; stock modules carry the content; the custom module has real settings; images live
in the Media Library.

Does not prove: Themer header and footer, saved and global rows, the Team and Carrier
records, or the brand styling. Those are part of the MVP build.
