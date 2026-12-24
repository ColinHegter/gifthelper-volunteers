# Staging for Gift Helper version 2

Open this link to get a private test copy of the version 2 site, built from the `v2.1-partners` branch:

https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/ColinHegter/gifthelper-volunteers/v2.1-partners/staging/blueprint.json

- It runs in your browser (WordPress Playground). Nothing touches gifthelper.co.za, and nothing is shared with anyone else: each person who opens the link gets their own fresh copy. Playground saves it in that browser (under "Playgrounds"), so you can come back to it.
- Open it in Chrome, Edge, Firefox or Safari. It does **not** work in the browser built into the Claude desktop app, which can't run Playground ("Ooops! WordPress Playground had a hiccup").
- It holds sample clubs (Kloof, Hillcrest), a finished Christmas Gift Wrapping event (to try the thank-you email), Comrades Marathon Marshals (several roles), a one-day Library Book Sale, sample volunteers, and a Beach Clean-up request from a new club waiting for approval.
- **Trying the badges**: log in as `kloof`, open Christmas Gift Wrapping 2026 → **Thank volunteers**. Dev already has the Pixie badge from an earlier event, so he earns Helping Hands. Sending works once the event is over (after 18:00 on 24 December 2026).
- **Partners**: `/partners` shows made-up sample companies and offers. The District admin login opens them on the District tab.
- Emails are not sent. They're kept at `/?staging-emails` (link in the red bar at the bottom of each page).
- Logins: `admin` / `password` (District admin, logged in at the start), `kloof` / `kloof-staging`, `hillcrest` / `hillcrest-staging`. These exist only in the staging copy.
- To see code changes, open the link again: it builds a new copy from the latest code on the branch.

Files: `blueprint.json` (what Playground does), `seed.php` (sample data), `mail-viewer.php` (keeps emails and shows the staging bar). None of these are in the plugin itself.
