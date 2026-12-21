# Staging for Gift Helper version 2

Open this link to get a private test copy of the version 2 site, built from the `v2-multi-event` branch:

https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/ColinHegter/gifthelper-volunteers/v2-multi-event/staging/blueprint.json

- It runs in your browser (WordPress Playground). Nothing touches gifthelper.co.za, and nothing is shared with anyone else: each person who opens the link gets their own fresh copy, and it's gone when the tab is closed.
- It holds sample clubs (Kloof, Hillcrest), a finished Christmas Gift Wrapping event (to try the thank-you email), Comrades Marathon Marshals (several roles), a one-day Library Book Sale, sample volunteers, and a Beach Clean-up request from a new club waiting for approval.
- Emails are not sent. They're kept at `/?staging-emails` (link in the red bar at the bottom of each page).
- Logins: `admin` / `password` (District admin, logged in at the start), `kloof` / `kloof-staging`, `hillcrest` / `hillcrest-staging`. These exist only in the staging copy.
- To see code changes, open the link again: it always builds from the latest code on the branch.

Files: `blueprint.json` (what Playground does), `seed.php` (sample data), `mail-viewer.php` (keeps emails and shows the staging bar). None of these are in the plugin itself.
