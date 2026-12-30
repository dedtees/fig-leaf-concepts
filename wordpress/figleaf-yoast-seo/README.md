# Yoast setup for the Fig Leaf site (staging first)

About 10 minutes. You install two plugins, press one button, then check three pages.

The SEO text is the approved 12/7 SEO text plus the client's review edits: the Contact description without "usually the same day", and the new team titles from Dec 15 in the bio titles, descriptions and schema.

## 1. Back up staging
SiteGround > Site Tools > Security > Backups > Create backup. Name it "before Yoast".

## 2. Install Yoast SEO
Plugins > Add New > search **Yoast SEO** > Install > Activate.
When Yoast opens its "First-time configuration", you can **skip it**. Step 3 fills in the organization name, logo, Facebook page and default share image if they are empty. If you do go through it, choose **Organization**, name it "The Fig Leaf Agency", and step 3 will leave your answers alone.

## 3. Install "Fig Leaf SEO for Yoast" and fill in all pages
1. Plugins > Add New > Upload Plugin > `figleaf-yoast-seo.zip` > Install > Activate.
2. Go to **Tools > Fig Leaf SEO**. The table lists every page and says whether it exists on this site.
3. Leave "Replace fields that already have a value" **unticked** (so anything you typed into Yoast yourself is kept), and press **Fill in Yoast for all pages**.

The green message says how many pages were filled in. What it did:
- **Each page's Yoast box**: SEO title, meta description, focus keyphrase, the social (Facebook/X) title, description and image, and the Schema page type (Contact page, About page, and Profile page for each bio).
- **Share images**: it uploads the 12 share images (1200×630) and the logo to the Media Library.
- **Photo alt text**: it fixes the alt text on the hero photos that show their file name (auto-hero-tilted, dwelling, home-cta, and the others) in the Media Library. Beaver Builder photo modules pick it up automatically.

**Undo** on the same screen puts back every value from before the fill-in.

Pages that don't exist yet (the bios for Magdalena, Russell, Juan and Leidy) are listed as "not on this site yet". Once you publish them at the same addresses (/about/magdalena-tomko/ and so on), press the button again. It only fills in what is still empty.

**Keep the plugin active.** Besides the button, it adds the agency schema to Yoast's: InsuranceAgency with address, phone, hours and service area, a Service on each insurance page, and a Person with job title on each bio.

## 4. Clear caches
SiteGround Speed Optimizer > Purge, and Beaver Builder > Tools > Clear cache.

## 5. Check
- Open the homepage, Auto Insurance and Burke's bio, then View Page Source. The `<title>` should be the new one, for example "NJ Insurance Agency in Hazlet | The Fig Leaf Agency", and you should see `og:image` and a `yoast-schema-graph` block.
- Paste a page's code into https://validator.schema.org (Code Snippet tab). Staging blocks search engines, so the URL tab won't work there. It should show InsuranceAgency, plus a Service on insurance pages and a Person on bios.
- In the page editor, the Yoast box shows the title and description with a green or orange light. That's expected. You can edit any of them there from now on.

## 6. Going live
Do the same steps on live, or push staging to live with Yoast and the plugin installed. On live, check that **Settings > Reading > "Discourage search engines"** is **off** and that robots.txt does not say `Disallow: /`. Staging's robots.txt blocks all search engines, which is correct for staging.

## If you'd rather not use the helper plugin
`fig-leaf-yoast-fields.csv` has every page's values to paste into the Yoast box by hand (SEO tab and Social tab), and `photo-alt-text.csv` has the alt text for the Media Library. Without the plugin, Yoast's schema calls the agency a plain Organization: no address, hours, services or team job titles.

## Also found
- The homepage has a broken image: the photo next to "Start the course" points at `/wp-content/uploads/2026/12/life-insurance.jpg`, which isn't on staging. Pick the photo again in that Photo module.
- CRQ Form has no H1 heading.
