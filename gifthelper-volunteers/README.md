# Gift Helper – Rotary Volunteer Sign-up (WordPress plugin)

Volunteer sign-up page for the Rotary Club of Kloof Christmas Gift Wrapping at Hillcrest Corner, 16–24 December 2026.

## What it does

- A festive, stand-alone sign-up page in Rotary blue and gold, using the Rotary Club of Kloof logo.
- The form asks for first name, last name, age group, gender, email, phone, dates (more than one allowed, 16–24 Dec) and shifts (more than one allowed). There is also an optional notes box.
- Volunteers must tick two boxes: one confirming they give their time freely (no pay, donations only, 100% to community projects), and one agreeing to the privacy terms. Under-18s must also confirm a parent or guardian agrees.
- Each volunteer's details are saved in the WordPress database. If someone signs up again with the same email address, their record is updated rather than duplicated.
- Each volunteer gets a thank-you email from **thankyou@gifthelper.co.za**. A short notice goes to the coordinator email.
- In wp-admin, **Volunteers** has a searchable list, a Roster overview (date × shift grid) and **Download Excel** (.xlsx with a Volunteers sheet and a Roster sheet).
- Coordinators (version 1.1.0) can edit volunteers, deactivate/reactivate them, mark them confirmed for specific date + shift slots, send confirmation emails, and view, print or download the schedule. See "Managing volunteers" below.
- Spam protection: a hidden honeypot field, a signed time check and a per-connection limit. No CAPTCHA.

## Install (cPanel + WordPress)

1. **Install WordPress** on gifthelper.co.za (cPanel → WordPress Manager / Softaculous), if you haven't yet. Turn on SSL: cPanel → SSL/TLS Status → Run AutoSSL.
2. **Create the mailbox**: cPanel → Email Accounts → Create → `thankyou@gifthelper.co.za`. Note the password.
3. **Upload the plugin**: wp-admin → Plugins → Add New → Upload Plugin → choose `gifthelper-volunteers.zip` → Install → Activate.
   Activation creates the database table and a page called **Volunteer Sign-up** (/volunteer/).
4. **Make it the home page**: Settings → Reading → "Your homepage displays: A static page" → Homepage: *Volunteer Sign-up* → Save.
5. **Settings**: Volunteers → Settings. Check the venue name, set the **Coordinator email** (the person who should get new sign-up notices and volunteers' replies), and save.
6. **Make email reliable** (important): install the free **WP Mail SMTP** plugin. Choose "Other SMTP" and enter:
   host `mail.gifthelper.co.za`, port 465, encryption SSL, username `thankyou@gifthelper.co.za`, and the mailbox password.
   Tick "Force From Email" with `thankyou@gifthelper.co.za`. Then send a test email.
   In cPanel → Email Deliverability, make sure SPF and DKIM show as valid for gifthelper.co.za. Without these, the thank-you emails may land in spam.
7. **Caching**: if a caching plugin (e.g. LiteSpeed Cache) is active, exclude the sign-up page / home page from cache. The form works with caching, but excluding it is safest.
8. **Test**: sign up with your own email address. Check the thank-you email arrives, then check that Volunteers → All volunteers shows you and that Download Excel works. Delete the test record.

## Giving Rotary members access to the list

Coordinators don't need WordPress knowledge. They use the **Coordinator login** link at the bottom of the sign-up page, or go straight to `<your site>/?gh=coordinators`. After logging in they see how many people have signed up, a date × shift availability table, the full volunteer list and a big **Download Excel** button. They never see the WordPress admin screens.

To create a coordinator: Users → Add New User → enter their name and email → set Role to **Volunteer Coordinator** → Add New User. WordPress emails them a link to set their password. Ask them to use a strong password. The page only works safely over https, so make sure AutoSSL has run.

## Managing volunteers (version 1.1.0)

Everything is in the coordinator area (`<your site>/?gh=coordinators`), on three tabs:

- **Volunteers**: search and filter (active / inactive, confirmation state, needs review). Each row has:
  - **Edit**: change details, dates and shifts, tick **Confirmed** and the exact date + shift slots they're booked for, mark **Needs review**, and add private coordinator notes.
  - **Send email / Resend email**: sends the confirmation email listing their confirmed sessions and the coordinator's contact details, and asks them to let the coordinator know if they can't make any session.
  - **Deactivate / Reactivate**: hides a volunteer from the counts, schedule and emails without deleting them. If a deactivated person signs up again with the same email, they stay inactive and show a "Signed up again" badge.
  - **Send confirmation emails**: one button for every confirmed volunteer who hasn't had an email for their current shifts. It sends 20 per click so the page doesn't time out.
  - If a confirmed volunteer's shifts change after the email went out, the list shows **Shifts changed – resend email**.
- **Schedule**: date × shift grid of confirmed volunteers with phone numbers (shifts with fewer than 2 people are red), with an option to also show who else is available. **Print or save as PDF** (fits one A4 landscape page) and **Download schedule (Excel)**.
- **Email settings**: the coordinator name, phone and email shown in confirmation emails. Emails can't be sent until a name and a phone or email are filled in. Admins can also set these under Volunteers → Settings.

The full **Download Excel** now has three sheets: Volunteers (with status, confirmed shifts, confirmation email, needs review and notes), Roster overview and Schedule.

Updating from 1.0.x: upload the new zip and choose **Replace current with uploaded**. New database columns are added automatically and existing volunteers are kept, all marked active and not confirmed.

## Promoting the sign-up page (version 1.2.0)

- **Link previews**: sharing the sign-up page on WhatsApp, Facebook or X shows the "Volunteers needed" poster (`assets/poster-og.jpg`).
- **"Shifts that still need you"** on the sign-up page lists shifts with fewer available volunteers than the target (Volunteers → Settings, or the coordinator Promote tab; default 4). Tapping one ticks that date and shift. Only counts are shown, never names.
- **Share buttons** (WhatsApp, Facebook, X, email, copy link, and a phone "Share" button that sends the poster image) in a "Help us spread the word" section and on the thank-you screen. The thank-you email invites volunteers to share too.
- **Promote tab** in the coordinator area: poster download and ready-made WhatsApp, Facebook/Instagram and email messages, aimed at the Upper Highway, that list the current gaps automatically. Also a list of local places to share.
- To change the poster, replace `assets/poster.jpg` (full size) and `assets/poster-og.jpg` (1000 px wide, under 300 KB for WhatsApp).

## Past dates lock at 18:00 (version 1.3.1)

A date counts as past from 18:00 South African time on that day, whatever the server's time zone is. Past dates disappear from "Shifts that still need you", are greyed out on the sign-up form, and are locked with their saved values on the coordinator Edit screen. Unticking **Confirmed** only cancels shifts still to come. The cut-off is in `is_past()` in `includes/class-gh-config.php`.

## Public roster link for WhatsApp (version 1.5.0)

Coordinator area → **Schedule** → **Share the roster on WhatsApp**. The link looks like `https://www.gifthelper.co.za/r/k7m2qx`. Anyone who taps it sees the latest roster PDF straight away, with no login and no other step. The PDF is built fresh each time, so the same link always shows the current names. The page is never cached and asks search engines not to index it.

- **Share on WhatsApp**, **Copy link** and **Open link** buttons. WhatsApp shows a preview with the poster and a title, never names.
- **Show confirmed volunteers only**: choose which version of the roster the link shows (by default, confirmed and available volunteers, the same as **Download roster (PDF)**).
- **Make a new link**: the 6-character code is random, so the link can't be guessed. If it reaches the wrong people, make a new one. The old link then shows "This roster link is no longer active".
- The code is in `includes/class-gh-public-roster.php`.

## Volunteer roster report (version 1.4.0)

Coordinator area → **Schedule** → **Download roster (PDF)**: one A4 page with names only, by date and shift, coloured by how many people each shift has (0–1, 2–3, 4+). It lists confirmed volunteers first, then people who are available but not confirmed yet. There is also a confirmed-only version. The layout is in `includes/class-gh-roster-pdf.php`; the fonts in `assets/fonts` are a cut-down DejaVu Sans (licence included).

## Names in proper case (version 1.3.2)

First and last names are saved in proper case from both the sign-up form and the coordinator Edit screen, however they were typed. Surname prefixes are saved in small letters ("van der Merwe", "du Plessis"). The rules are in `proper_name()` and `proper_surname()` in `includes/class-gh-config.php`. Existing records change the next time they are saved.

## Automatic updates (version 1.3.0 and later)

The plugin updates itself from GitHub releases at https://github.com/ColinHegter/gifthelper-volunteers. Each release is tagged like `v1.3.1` and has an asset named `gifthelper-volunteers.zip` with a top folder `gifthelper-volunteers`. WordPress shows the update on the Plugins page within about 12 hours, or straight away with the **Check for updates** link under the plugin. With **Enable auto-updates** turned on for this plugin, WordPress installs it in the background, keeps it active and keeps all volunteer records.

## Changing things

- **Open/close sign-ups**: Volunteers → Settings → "Accept new volunteer sign-ups".
- **Dates, shifts, age groups**: `includes/class-gh-config.php`.
- **Page wording**: `templates/page-content.php`. **Email wording**: `templates/email-thank-you.php` (thank-you) and `templates/email-confirmation.php` plus `GH_Mailer::build_confirmation()` for the plain-text version (confirmation).
- **Using the form inside a normal theme page**: add the shortcode `[gifthelper_volunteer_form]`. Use `[gifthelper_volunteer_form layout="form"]` for the form card only.

## After the project (POPIA)

Download the Excel file if you need it, then use Volunteers → Settings → **Delete all volunteer records**. Deactivating or deleting the plugin does not remove the data on its own.

Requirements: WordPress 5.8+, PHP 7.4+. Excel export uses PHP ZipArchive, which is standard on cPanel; if it is missing, the export falls back to CSV.
