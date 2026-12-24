# Gift Helper – Rotary District 9370 volunteer sign-up (WordPress plugin)

Version 2.1.0. Rotary clubs in District 9370 request a volunteer page for an event, a District admin approves it, and the event gets its own short web address (`gifthelper.co.za/kloof1`, `gifthelper.co.za/hillcrest2` …) with online sign-up, rosters, emails and promotion tools.

## Pages

| Address | What it is |
|---|---|
| `/` | District 9370 home page: introduction, cards for current events looking for volunteers, "How it works", and a link for clubs. Heading and introduction: wp-admin → Gift Helper. |
| `/kloof1` | An event's volunteer page and sign-up form. Club letters + a number: the club's first event is 1, the next 2 and so on. |
| `/new-event` | Form for a Rotary, Rotaract or Interact club to request a volunteer page. |
| `/?gh=coordinators` | Coordinator area (club coordinators and District admins). |
| `/r/xxxxxx` | An event's public roster PDF, for WhatsApp. No login. |
| `/volunteer/` | Old address: now goes to the home page. |

All these pages are stand-alone: the WordPress theme's header, footer and styles are not used.

## How it works

1. **A club requests a page** at `/new-event`: club (or "my club isn't listed" + club name and logo), event name, venue, description, why volunteer, page style (Rotary blue and gold, or Christmas), picture for social media, **roles with days, times and people needed**, which extra questions to ask, whether under-18s may help, and the contact person.
2. **The District is emailed** at the District admin email (default `admin@gifthelper.co.za`) with a summary and a review link.
3. **A District admin approves or declines** it in the coordinator area → District tab. For a new club they choose the club's web address letters (suggested from the name, letters only). On approval the page goes live, the event gets a public roster link, and the contact person gets an email with the address and, if they don't have one yet, a coordinator login for the club (a "set your password" link).
4. **Volunteers sign up** on the event page. They tick the shifts that suit them, grouped by role and day. Shifts that overlap in time are greyed out, and the server checks this too.
5. **The club's coordinators** see only their club's events: volunteers, confirmations, schedule, roster PDF, Excel, ready-made messages, and appeals to past volunteers.

## Roles and shifts

- Every event has one or more **roles** (for example Volunteer, or Marshal, Medal handout and Information desk). An event with one role shows no role headings.
- Each role has **shifts**: a date, a start and end time, an optional name ("Morning") and the number of people needed.
- On the request form, each role has a first and last day and one or more time slots; each slot is repeated on every day in between. Single shifts can be removed later, numbers changed, and more shifts added on the Event details tab. A shift that people have signed up for can't be removed.
- A person can sign up for several shifts and roles, as long as times on the same day don't overlap.
- Shifts lock when they end (South African time). Days that are over are no longer shown on the sign-up form.

## Sign-up form

- Always asked, always required: first name, last name, email, phone, age group.
- Optional questions a club can switch on (off, optional or required): gender, T-shirt size (the club ticks the sizes it has, from XS to XXXL; all are ticked to start with), emergency contact, own transport, club/school/organisation, skills or qualifications, dietary requirements, "Anything we should know?". Plus up to three of the club's own questions (short text, yes/no, or a list).
- Under-18s: allowed with a parent's or guardian's agreement, or not allowed (18+ only).
- **Future events** (required, no default): "Yes – events run by the [club]", "Yes – any Rotary event in District 9370", "No – please don't contact me about future events".
- Volunteers tick that they give their time freely and agree to the privacy note. The privacy note says the club is responsible for the details, the District admins can see them, and requests to see, change or delete them go to the District admin email.
- Spam protection: a hidden honeypot field, a signed time check and a per-connection limit. No CAPTCHA.

## T-shirts

When an event asks for T-shirt sizes, the coordinator area has a **T-shirts** tab: a table of totals by size and gender (with totals across and down), and a distribution list sorted by surname with size, confirmed, phone and a "Received" column to tick. Both can show everyone who signed up or confirmed volunteers only, print, and download as Excel (two sheets). Inactive volunteers are left out.

## Thank-you email

Once a shift has finished, the coordinator area shows the **Thank volunteers** tab. The club first marks each person as **Helped** or **Didn't come** (people who offered but weren't booked are listed too). When the whole event is over, the tab sends a thank-you to everyone marked Helped, once each. The club edits the draft (placeholders `{first_name}`, `{shifts}`, `{event}`, `{club}`, `{contact_name}`), previews it and sends a test to itself first. It won't send while text in [square brackets] is left in.

## Volunteer badges

- One badge for each event a person helps at: 1 Pixie, 2 Helping Hands, 3 Ribbon Ranger, 4 Gift Giver, 5 Star Bringer, 6 Lantern Keeper, 7 Trailblazer, 8 Joy Ringer, 9 Golden Heart, 10 Super Gifter. Several shifts at one event count once. After ten events the badge stays Super Gifter.
- A badge is earned when the club has marked the person as **Helped**, the event is over, and the thank-you email has gone out. The email carries the badge and says what the next one is. The row is then locked.
- Badges count across all clubs. Coordinators see the badge next to a volunteer's name (and in the Excel download) only if the volunteer agreed to hear about future events.
- Code: `includes/class-gh-badges.php`; images in `assets/badges`. Stored on the sign-up: `attended` (empty = not marked) and `badge_no`.

## Thank-you partners (version 2.1.0)

- `/partners` explains the programme and lists the partners with the rules of each offer. `/become-a-partner` is the form for a company to register interest, with or without an offer in mind. It promises no exposure or other return.
- Each form is emailed to the District admin address, and the sender gets a copy. District tab → **Partners**: open a company, enter the agreed offer and rules, tick that it agreed in writing, and show it on the page. Nothing shows before that. An offer drops off after its last day; the company stays listed as a supporter.
- Not built yet: giving voucher codes to volunteers, and counting how many are left.
- Code: `includes/class-gh-partners.php`; templates `partners.php`, `partner-form.php`, `coord-partners.php`, `parts/partner-fields.php`.

## People and past events

- Each person is stored once (by email address) and has a sign-up per event. All past events' data is kept.
- **Appeals**: coordinator area → Promote → "Ask past volunteers" sends one email about the event to people who chose "any Rotary event", or this club's events. It leaves out people already signed up, people already sent an appeal for this event, and people this club deactivated or marked "needs review". Coordinators see only the number, not who. Each email has a link to stop them.
- **Volunteers from before version 2** (the 2026 gift wrapping) were only asked about that project, so they get no appeals. District tab → "Volunteers who haven't been asked about future events" sends each of them one email with Yes/No buttons. No answer means no contact.
- Links in emails need a button press to take effect, so email scanners that open links can't change anything.
- **POPIA requests**: District tab → "Find or delete a person's data" shows a person's events and deletes the person and all their sign-ups permanently (type DELETE to confirm).

## Logins

- **Club coordinators** (role *Club Volunteer Coordinator*): one or more per club; each login is linked to one or more clubs and sees only those clubs' events. Made automatically when an event is approved, or by a District admin on the District tab ("Add a coordinator"). They never see wp-admin.
- **District admins**: WordPress administrators, or users with the role *District Gift Helper Admin*. They see every club and event and the District tab.

## Emails

All sent from `thankyou@gifthelper.co.za` through WP Mail SMTP (see the setup guide).

| Email | To | Sender name / replies go to |
|---|---|---|
| Thank you for volunteering | volunteer | club / event contact |
| New volunteer notice | event contact | District / volunteer |
| You're confirmed | volunteer | club / event contact |
| Thank you and badge, after the event | volunteers marked Helped | club / event contact |
| Appeal for an event | past volunteers who said yes | club / event contact |
| May we tell you about future events? | pre-v2 volunteers | District / District admin |
| Event to approve | District admin email | District / requester |
| Request received, page live, request declined | event contact | District / District admin |

## Upgrading from version 1

On the first load after updating, version 2 moves the 2026 gift-wrapping data into the new tables, once: the Rotary Club of Kloof (letters `kloof`), the event **Christmas Gift Wrapping 2026** at `/kloof1` (Christmas style, the poster, 9 days × 3 shifts with the old target per shift), every volunteer with their availability, confirmations and "email sent" state, the contact person, and the existing WhatsApp roster link (`/r/…` keeps working). Existing coordinators become Kloof's coordinators. The old table `wp_gh_volunteers` is left untouched as a backup.

After updating, check that Settings → Reading still shows the "Volunteer Sign-up" page as the home page (it now shows the District home page). If `/kloof1` shows "page not found", go to Settings → Permalinks and press Save once.

The home page and event pages show live counts ("3 more needed"), so they tell caching plugins not to cache them.

## Automatic updates

The plugin updates itself from GitHub releases at https://github.com/ColinHegter/gifthelper-volunteers. Each release is tagged like `v2.0.0` and has an asset named `gifthelper-volunteers.zip` with a top folder `gifthelper-volunteers`.

## Where things are

- Clubs, events, roles, shifts, approval: `includes/class-gh-events.php`. People and sign-ups: `includes/class-gh-data.php`. Tables and the version 1 move: `includes/class-gh-install.php`.
- Pages and addresses: `includes/class-gh-router.php`; templates `home.php`, `event.php`, `request.php`. Coordinator area: `includes/class-gh-coordinators.php`, templates `coordinators.php` and `coord-*.php`.
- Emails: `includes/class-gh-mailer.php`. Roster PDF: `includes/class-gh-roster-pdf.php` (fonts in `assets/fonts` are a cut-down DejaVu Sans, licence included). Excel: `includes/class-gh-admin.php` and `class-gh-xlsx.php`.
- Optional sign-up questions, age groups, T-shirt sizes, contact-preference wording: `includes/class-gh-config.php`.
- Names are saved in proper case ("van der Merwe", "McDonald"): `proper_name()` and `proper_surname()` in `includes/class-gh-config.php`.

Requirements: WordPress 5.8+, PHP 7.4+. Excel export uses PHP ZipArchive; without it the export falls back to CSV.
