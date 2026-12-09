# Security checklist

Run after any change to the Fig Leaf plugins, and once a quarter. About 10 minutes.

1. **Plugins**: only these Fig Leaf plugins on live: Fig Leaf Site. Fig Leaf Build is never on live (it can create and delete content). No inactive plugins left installed.
2. **Users**: Users > All users. Only people who need it are Administrators. Office staff use the "Office staff" role (they can edit office hours, holidays and announcements only).
3. **Preview**: signed out, open `/?office=closed`. The badge must show the real status, not "Closed". (Only signed-in staff can preview.)
4. **Settings page**: signed in as Office staff, Settings > Fig Leaf Office opens and saves; Plugins, Appearance and Users are not available.
5. **Forms**: the quote forms post only to AgencyZoom, AMS360 or the quote provider. No new third-party scripts (check the page source for unexpected `<script src=`).
6. **Code scan** (developer): `phpcs --standard=WordPress --sniffs=WordPress.Security.EscapeOutput,WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput,WordPress.DB.PreparedSQL figleaf-site figleaf-build` reports nothing.
7. **Updates**: WordPress, Beaver Builder, Themer and other plugins are current on staging, tested with `bb-compatibility.md`, then on live.
8. **Backups**: SiteGround daily backups are on, and a manual backup exists from before the last release.

What the code already does: every admin action checks the user's capability and a nonce; all settings are sanitised on save and escaped on output; the plugins add no AJAX or REST endpoints; no personal data is sent to analytics.
