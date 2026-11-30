# Fig Leaf WordPress theme: setup and editing guide

The theme is `figleaf.zip`. It is a block theme, so every page, the header, the footer and the menu can be edited in WordPress's own editor. You don't need a page builder plugin or any code.

It needs WordPress 6.6 or newer. It was built for 6.7 to 6.9.

## 1. Install (about 5 minutes)

1. In WordPress, go to **Appearance > Themes > Add New Theme > Upload Theme**. Choose `figleaf.zip`, then click **Install Now** and **Activate**.
2. A blue notice appears at the top of the dashboard. Click **Open Fig Leaf Setup**, or go to **Appearance > Fig Leaf Setup**.
3. On the setup screen:
   - **Where form messages go:** enter the email address that should receive quote requests and contact messages. It starts as quotes@figleafagency.com.
   - Leave both boxes ticked and click **Save and run**.

Setup does the following:

- Creates 20 pages: Home, all 15 insurance pages, Carriers, About, Contact and Get a Quote.
- Copies the theme photos into the **Media Library**, so they can be swapped like any other image.
- Builds the main menu, sets the logo, makes Home the front page and turns on pretty links such as `/auto-insurance/`.
- Never overwrites anything. If a page with the same address already exists, setup skips that page. It is safe to run on a site that already has content.

4. **Make the form emails reliable.** Install a free SMTP plugin such as **WP Mail SMTP** and connect it to the agency's email account. Without one, many hosts send form emails to spam or don't send them at all.

## 2. Editing day to day

| To change… | Go to |
|---|---|
| Text, photos or buttons on a page | **Pages**, open the page, click the item and type or replace it |
| The top menu | **Appearance > Editor > Navigation** |
| The header (phone number, logo, Get a Quote button) | **Appearance > Editor > Patterns > Header** |
| The footer (address, links, badges) | **Appearance > Editor > Patterns > Footer** |
| Colors and fonts across the whole site | **Appearance > Editor > Styles** |
| Where form messages go | **Appearance > Fig Leaf Setup** |

Tips:

- **Swapping a photo:** click the image, choose **Replace**, then pick from the Media Library or upload a new one.
- **Adding a section:** click the **+** button, open the **Patterns** tab and pick **Fig Leaf: sections**. You'll find the reviews strip, the coverage grid, the "Bundle it with" pills, a quote band, a quote form, a carrier card and a team member card.
- **A new insurance page:** create a page, choose the **Full-width page (no title)** template in the sidebar, then insert one of the **Fig Leaf: full pages** patterns and change the text.
- **Undoing a mistake:** every page keeps its revision history. In the page sidebar, open **Revisions** to restore an earlier version.

### The quote and contact form

The form is a **Shortcode** block, for example:

```
[figleaf_form topic="Auto Insurance" topics="personal" button="Send My Request"]
```

- `topic` is the insurance type picked when the page opens.
- `topics` is the list shown in the dropdown: `personal`, `business` or `contact`.
- When someone picks Boat Insurance, extra fields appear for the boat's year, make and model.
- The form has hidden spam protection, so it doesn't need a CAPTCHA.

### Carriers page

The A–C / D–H / I–O / P–Z buttons filter the carrier cards automatically.

- **To add a carrier:** duplicate an existing card in the right letter group and edit it.
- **To remove a carrier:** delete its card.

### Homepage hero cards

The four hero cards (Auto, Home, Business, Boat) expand when clicked and change the word in "We cover your ___." Each card's title, text, photo and link can be edited directly.

### Stats counter and drifting leaves

- **The stats under the hero** ("20+", "1,000s", "5") count up from zero when they scroll into view. To change a number, type over it like any other text. The counter reads whatever number you type and keeps the "+" or "s" after it.
- **The fig leaf outlines** drift as visitors scroll. They appear on any section that has the class `fl-leaves`. To add them to another dark section, select the section, open **Advanced** in the sidebar and add `fl-leaves` under **Additional CSS class(es)**. Remove the class to turn them off.
- Visitors who have turned on "reduce motion" on their device see the final numbers and still leaves.

**If the animations don't show:**
1. Check **Appearance > Themes**. The Fig Leaf theme should say version 1.1.0 or newer. If it doesn't, upload the zip again and choose **Replace active with uploaded**.
2. If the site uses a caching plugin (WP Rocket, LiteSpeed Cache, W3 Total Cache and similar) or host caching, clear the cache. Then reload the page with Ctrl+Shift+R (Cmd+Shift+R on a Mac).
3. Check that "reduce motion" is off on the computer you're testing on. On Windows it's Settings > Accessibility > Visual effects > Animation effects. On a Mac it's System Settings > Accessibility > Display > Reduce motion.
4. The animations run only on the live page, not inside the editor.

## 3. Things to know

- **Some photos still load from outside the site.** These are the stock photos on the insurance pages (the peril photos and "Rather talk it through?") and two images from figleafagency.com. They work, but if any of those links stop working, replace those images from the Media Library.
- **The quote form on insurance pages** is the same embedded secure quote form that the current site uses. Pages that use the contact form on the current site use `[figleaf_form]` here.
- **Team bios.** The separate bio pages are folded into the About page as "Read bio" drop-downs. Several bios and job titles still contain the placeholder text from the current site, for example "[Position goes here]". Fill them in on the About page.
- **Review links.** "See all reviews" and "Review us on Google" go to a Google Maps search for the agency. Swap in the agency's direct Google review link when you have it.
- **Not carried over:** the Language switcher and the live open/closed status in the header. A translation plugin such as TranslatePress or Polylang can add language support later.

## What's in the box

- `figleaf/theme.json`: colors, fonts (stored in the theme, not loaded from Google), spacing and button style.
- `figleaf/patterns/`: every page and section as an editable pattern.
- `figleaf/parts/`: the header and footer.
- `figleaf/templates/`: the page layouts.
- `figleaf/inc/`: the form and the one-click setup.

The source for the theme and the generator script that builds the patterns from the current site are in the repository under `wordpress/`.
