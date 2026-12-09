# Rolling back

Pick the smallest step that undoes the problem.

| What went wrong | Undo it with | Time |
|---|---|---|
| An editor's change to a page looks wrong | Beaver Builder > the page > Revisions (top bar, clock icon), pick the last good one, Publish | 2 min |
| A Fig Leaf build run replaced a page or header wrongly (staging) | Tools > Fig Leaf Build > 3. Status > **Restore** on that row. It brings back the version before the run; the run's version is kept, so Restore again swaps back | 1 min |
| Office settings wrong (phone, hours, holidays) | Settings > Fig Leaf Office: fix and Save (caches clear on save) | 2 min |
| A theme or plugin update broke the look | Upload the previous zip (kept in the project's `wp-build` folder by version) with *Replace current with uploaded*, then clear caches | 5 min |
| A Beaver Builder or WordPress update broke the look | Plugins > Beaver Builder: install the previous version from your Beaver Builder account (My Account > Downloads > older versions). For WordPress, restore the backup | 10 min |
| Anything else, or more than one thing | SiteGround > Site Tools > Security > Backups > Restore the backup made before the change (Files and Database) | 15 min |

After any rollback: clear caches, check Tools > Site Health, and run the layout check (`tools/visual-check/staging-compare.js`).

Keep: the last three theme and plugin zips, and a SiteGround backup from before every release (release.md, step 1).
