# Fig Leaf WordPress theme: setup and editing guide (version 2)

The theme is `figleaf.zip`. Version 2 rebuilds the WordPress site from the approved preview site's own HTML, CSS and JavaScript, so every page looks and behaves exactly like the preview: same layouts, same animations (drifting leaves, stats counter, animated insurance icons, hero cards), same mobile menu and carrier filter. Text, links and photos stay editable in WordPress's normal editor.

It needs WordPress 6.6 or newer.

## 1. Install (about 5 minutes)

1. In WordPress, go to **Appearance > Themes > Add New Theme > Upload Theme**. Choose `figleaf.zip` and click **Install Now**.
   - If an older Fig Leaf theme is already installed, WordPress asks what to do. Choose **Replace active with uploaded**.
2. Click **Activate** if it isn't active yet.
3. Go to **Appearance > Fig Leaf Setup**:
   - **Where form messages go:** the email address that receives contact and quote messages.
   - Leave all three boxes ticked: **Create the pages**, **Replace pages that already exist**, and **Use Home as the homepage**.
   - Click **Save and run**.

Setup creates or updates all 35 pages of the approved site (Home, the insurance pages including Business Owners Policy, Carriers, About and the team bios, Contact, Testimonials, the quote pages and the Privacy Policy), builds the links between them, makes Home the front page and turns on pretty links such as `/auto-insurance/`.

If a page already exists at the same address, setup replaces its content. The old content is kept in that page's **Revisions**, so nothing is lost. Untick "Replace pages that already exist" to leave existing pages alone.

4. **Clear the site cache.** On SiteGround: **Speed Optimizer > Caching > Purge cache** in WordPress (or **Site Tools > Speed > Caching > Flush cache**). Then reload a page with Ctrl+Shift+R (Cmd+Shift+R on a Mac).
5. **Set the site name.** In **Settings > General**, set **Site Title** to `The Fig Leaf Agency`. WordPress uses it in a few places (the browser tab of non-page screens, feeds, emails).
6. **Make the form emails reliable.** Install a free SMTP plugin such as **WP Mail SMTP** and connect it to the agency's email account. Without one, many hosts send form emails to spam or don't send them at all.

## 2. Editing day to day

Open **Pages**, click a page, and the editor shows it exactly as visitors see it.

| To change… | Do this |
|---|---|
| Any text | Click it and type. Bold, italic and links work from the small toolbar. |
| A link or button address | Click the link or button. In the right sidebar, the **Element** panel has **Link (href)**. |
| A photo | Click the photo and choose **Replace** in the toolbar, then pick from the Media Library or upload. Change the alt text in the **Element** panel. |
| The header (phone, menu, Get a Quote) | **Appearance > Editor > Patterns > Header** |
| The footer (address, links, badges) | **Appearance > Editor > Patterns > Footer** |
| Where form messages go | **Appearance > Fig Leaf Setup** |

Tips:

- **List View** (the icon with three lines at the top left) shows every section and element by name, which helps you find small items.
- **Fig Leaf page style** in the page sidebar picks which page design a page uses (Home, insurance page, carriers, contact and so on). Setup sets this for every page; you only need it for new pages.
- **A new insurance page:** create a page, click **+**, open **Patterns > Fig Leaf: page starters**, insert the starter ("Insurance page with quote form" or "Insurance page with contact form"), set **Fig Leaf page style** to the matching style, and change the text.
- **Removing a section:** select it (List View helps) and press Delete, or use the three-dot menu > **Delete**.
- **Undoing a mistake:** open **Revisions** in the page sidebar to restore an earlier version.
- The animations (leaves, counters, reveals) run on the live page. In the editor everything is shown in its final position so it's easy to edit.

### Things that keep working automatically

- **Stats counter:** type a new number over "20+" or "1,000s" and the counter counts up to whatever you type.
- **Carriers filter:** the A–C / D–H / I–O / P–Z buttons filter the carrier cards. Duplicate a card in the right group to add a carrier, or delete a card to remove one.
- **Homepage hero cards:** they expand when clicked and change the word in "We cover your ___."
- **Contact form:** sends through WordPress to the address set in Fig Leaf Setup, with hidden spam protection.
- **Quote forms** on the insurance pages are the same embedded secure quote forms as the preview site.

## 3. Search and share tags (SEO)

The theme carries all the SEO for every page, so **no SEO plugin is needed**:

- the search title and meta description,
- the Open Graph and Twitter tags (the picture and text shown when a page is shared on Facebook, LinkedIn, iMessage and so on), with a 1200×630 share image for each page,
- the schema (structured data): The Fig Leaf Agency as an InsuranceAgency with address, phone and hours on every page, plus a Service on each insurance page, a Person on each team bio, a ContactPage on Contact and breadcrumbs,
- the alt text of the photos.

Setup writes them into each page when you click **Save and run** with **Replace pages that already exist** ticked. Addresses in the tags follow the WordPress site's own address, so they stay right when the site moves from the staging address to figleafagency.com. WordPress adds the canonical link itself.

To change a page's title or description, ask for the change in `seo/seo.json` in the repository and install the rebuilt theme (see `seo/README.md`). Alt text can also be changed photo by photo in the editor (**Element** panel), but the next setup run with "Replace pages" will put the repository's version back.

If you ever install Yoast, Rank Math or All in One SEO, the theme's tags switch off on their own so nothing is doubled, and that plugin's settings take over.

## 4. Things to know

- **SiteGround Speed Optimizer:** if an animation stops working after you turn on "Combine JavaScript" or "Defer render-blocking JS", exclude the files under `themes/figleaf/site/assets/` from those options, then purge the cache.
- **Some photos load from outside the site** (the stock photos and a few images from figleafagency.com), exactly as on the preview. If one stops loading, replace it from the Media Library.
- **Team bios** with placeholder text such as "[Position goes here]" came over as they are on the preview. Edit them on each bio page under About.
- **Not carried over:** the client review bar and the checklist pages from the preview. They were review tools, not part of the site.

## What's in the box

- `figleaf/site/assets/`: the approved site's CSS, JavaScript, fonts and images, unchanged.
- `figleaf/content/`: every page, converted into editable blocks.
- `figleaf/parts/`: the header and footer.
- `figleaf/inc/`: the page element block, the contact form endpoint and the one-click setup.

The generator that converts the approved site into the theme is in the repository at `wordpress/build/convert.py`.
