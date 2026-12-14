# NeuroHR Members — v0.7.5

**New in 0.7.5:** Settings → Emails in groups that open and close, placeholders as buttons in the editor; save bar at the bottom of Settings.

**New in 0.7.4:** My account → Preferences → **Content Language** (English / 中文) decides which version of an article opens first (with Knowledge Hub 0.17.2; the app's More menu changes it too). Fixed: 中文 was saved as English. Never saved = English.

Replaces MemberPress on neurohr.com.my. It manages levels, personal plans, company accounts with seats, plan end dates and reminders, the login / registration / account pages (as shortcodes on your own pages), and members-only pages.
It also tells the Knowledge Hub (0.8.1) and Simple Payroll (0.5.0) which level each person has, gives logged-in people one member-area layout on every page, and hides WordPress's own login screens.
Members pay their invoice online (Stripe: card, FPX, GrabPay), by bank transfer or by DuitNow QR (with a slip you approve). The plan starts when the invoice is paid. Card auto-renew (personal plans) and refunds are in since 0.4.3.

## New in 0.7.3

- Dashboard → Latest for You: "See All HR Templates →" (and so on) follows the chosen tab; no link on *All*.

## New in 0.7.2: Key HR Dates admin

- **Two tabs.** *Public Holidays*: one year at a time (‹ 2027 ›), by month, tick boxes + **Delete Selected**, **Delete All 2027 Holidays**, **+ Add One**. *Other Dates*: deadlines, laws, events, tick boxes + Delete Selected; past ones folded under *Past*; dates from HR News listed with *Edit News*.
- **Upload Holiday List**: Excel (.xlsx), CSV, or paste the table from Excel. Columns **Date** (31/12/2027) · **Holiday** · **Region** (states with commas, or "Malaysia (all states)"). Penang → Pulau Pinang, Kuala Lumpur / Labuan / Putrajaya → W.P. … A **check** step shows every row; rows marked ! can be fixed there. **Replace all <year> holidays** (default: the year is cleared first, other years and dates stay) or **Add to the list** (same date + name skipped).
- **Add / Edit panel** on the right: *What* (title with a preview of {last month}; type), *When* (Once / Monthly / Yearly / From – To; days before, default Deadline 20, Holiday 30, Law 60, Event 14), *Who* (All States / Peninsular / Sabah / Sarawak / Choose…; All Members or a level and above; link; note).
- Members **without a state** see every state holiday with its states named; with a state, only theirs and national ones.

**After updating:** Public Holidays → 2027 → *Delete All 2027 Holidays* (removes the rows read wrongly by 0.7.1's "Add Many"), then *Upload Holiday List* with your Excel and *Replace*.

## New in 0.7.1

- **Calendar** (`[nhm_hr_dates]`): a month calendar, weeks from Sunday, ‹ › and Today, type filters; labels in the days on computers, dots on phones; holidays tinted; tap a day to see only its dates in the list below ("Show the Whole Month" to go back).
- **News dates**: HR News with an Effective date (Knowledge Hub 0.17 → post editor → News details) join Key HR Dates by themselves as Law in Force (or Event), linked to the news. Settings → Dashboard → *Add HR News with an effective date* and *Show News Dates … Days Before* (60).
- **Photos**: every profile photo and initials badge has the iPhone-icon shape (squircle).
- **Greeting line**: darker, shown on phones; lines in quotation marks show in italics, so you can mix your own lines and sayings in Settings → Member Area → Greeting.
- **Phones**: Your Plan before Key HR Dates; Continue Reading before Latest for You.

## New in 0.7.0: member Dashboard and Key HR Dates

**Dashboard**: put `[nhm_dashboard]` on the Dashboard page (alone, in a Shortcode block or Elementor Shortcode widget; remove the old Elementor sections). Computers and phones show the same page (one column on phones; NeuroHR App's old app home is not shown on top of it):

- Greeting in Title Case ("Good Afternoon, Marcus!"), the date and a line for today.
- A big search box ("What HR Question Do You Have Today?") with results while typing, and Popular searches. On this page the top bar's own search is hidden; every other page keeps it.
- **Key HR Dates** for the member (see below), "Next 60 Days" and their state, "See the Full Calendar" when a page has `[nhm_hr_dates]`.
- **Your Plan**: days left, end date, what the next plan adds and "Upgrade to …" (Renew Now in the last 30 days; company members see their company, no button).
- **Expert help**: Corporate and above see Expert HR Support (Book a Consultation, Support Center); others see Need Help With an HR Issue? (Speak to a Consultant, HR Services). Buttons without a link are hidden.
- **Latest for You** with tabs by section (All, HR News, HR Insights, Legal Case Studies, HR Templates…; needs Knowledge Hub 0.17.1), five per tab.
- **Continue Reading**: the last articles the member opened and did not finish, with how far they read; the number of Saved items.
- **HR Tools**: Appearance → Menus, location "Dashboard: HR Tools" (each item's icon and Description). Without a menu: Payroll Calculator, Termination Calculator and All HR Tools (/hr-tools/), when those pages exist.

Settings: Members → Settings → **Dashboard** (question, popular searches, days ahead and rows for dates, the text above Upgrade per level, who gets Expert HR Support, the four help links).

**Key HR Dates**: Members → **Key HR Dates**. Each date has a type (Deadline, Public Holiday, Law in Force, Event or an own type), how it repeats (One Date, Every Month on day N from/until a month, Every Year, Date Range), "Start showing … days before", an optional link, states (state dates show only to members whose Profile Location is that state; members without a state get a hint to set it) and levels (a ticked level includes those above it). Titles can use {month}, {last month} and {year}. **Add Many (Paste a List)** takes one line per date: `2027-01-01, New Year's Day, Public Holiday, Kedah / Kelantan`.
`[nhm_hr_dates]` (optional `months="12"`) shows every date for this month and the next 11, by month, with type filters.

**Recently viewed**: when a logged-in member opens an article, case, news post or other content (not pages), the site remembers it and how far they scrolled (user meta `nhm_recent`, last 20).

Greeting texts are now Title Case by default (Settings → Member Area → Greeting; texts you saved yourself stay as they are, the Dashboard shows them in Title Case).

## New in 0.6.0

- The phone app moved to its own plugin **NeuroHR App** (Members → Phone App). Install NeuroHR App 0.1 together with this version (and Knowledge Hub 0.14). Settings from 0.5 are taken over automatically.
- `[nhm_greeting]` stays in Members.

## New in 0.5.0

- **Greeting**: `[nhm_greeting]` → "Good morning, Marcus!" by the member's time zone (else Malaysia): morning 5:00–11:59, afternoon 12:00–17:59, evening 18:00–20:59, "Working late, Marcus?" 21:00–4:59. No first name → "Good morning!". `[nhm_greeting part="line"]` → one of 20 lines, never the same twice in a row. Edit in Settings → Member Area → *Greeting*.
- **Phone app layout** (≤768px; computers unchanged): bottom bar Home · Hub · (Search) · Templates · More; full-screen search (live results, recent searches); More sheet (profile, shortcuts, My Account, Plan & Billing, My Company, Notifications, Install, Log Out). Shortcuts = menu location *Phone: More shortcuts* (default: HR News, Case Insights, Videos, Saved, FAQ, Payroll).
- **App home** on the Dashboard page (the page in *Logged-in members who open the home page go to*): greeting, swipeable plan card with days-left ring, today's line, Renew / Upgrade card, *Latest for You* (Knowledge Hub 0.13). The Elementor content still shows on computers.
- **My Account on phones** opens as a grouped list; sections have a back link.
- **PWA**: `/nhm-manifest.webmanifest`, `/nhm-sw.js`, `/nhm-offline/`. Needs an App Icon or a Site Icon (512×512). Pages are never cached (network only, offline page when there is no internet); only CSS/JS/fonts/images are kept. Settings → Member Area → *Install as an App*.
- Search box: no square theme focus box while typing.

**After updating:** Update Knowledge Hub to 0.13.0. Set a Site Icon (or Settings → Member Area → App Icon). Optional: add `[nhm_greeting]` to your Dashboard page; make a menu for *Phone: More shortcuts*. If you use a caching plugin, exclude `/nhm-sw.js` and `/nhm-manifest.webmanifest`.

## New in 0.4.5

- My account → Personal Billing Details: **Bill To** Individual / Company. Individual: *NRIC / Passport No.*, no company name; Company: *Company Name on Invoice*, *Attention To (Contact Person)*, *Registration No. (SSM)*. The PDF prints *NRIC / Passport No.* for individuals (new invoices).
- Title Case for titles, labels, tabs, table headings and buttons (member pages and admin).
- Admin list screens (Members, Invoices, Companies, Payments, Dashboard) use the full screen width.

## New in 0.4.4

- **Invitation page**: Settings → Pages & login → *Invitation page* (`[nhm_invite]`, *Create page*). Invitation links open it: company name, who invited them, fixed email, name + password, Terms tick box; no plans or prices. Without it, invitations use the registration page.
- My account tables (Invoices, Company seats) redone; *View invoice*; refund window fixed; seats: *Remove* (not the owner), invitations *Send again* / *Cancel*, with a confirmation window in the site style.
- Change password boxes aligned; labels stay left whatever the theme does.

## New in 0.4.3

**After updating:** Stripe → Webhooks → your endpoint → add the events `payment_intent.succeeded`, `payment_intent.payment_failed`, `charge.refunded`, `charge.dispute.created` (test and live). Settings → Pages & login → *Policy pages*: Terms of Use, Privacy Policy, Refund Policy. Update Knowledge Hub to 0.8.2 (usage log for refunds).

**Card auto-renew** (Lite, Pro; Levels → *Offer card auto-renew*, off for Corporate / Consulting)
- Payment page: "Renew automatically every year at RM x" ticked by default; Stripe keeps the card (FPX / GrabPay still offered but cannot renew).
- Price locked while auto-renew stays on (price rise ignored, price drop followed; upgrade = new lock; turned off = lock cleared; staff can edit it on the profile).
- Emails: 7 and 3 days before, card-expiring 30 days before, *Plan renewed* with the paid invoice. Charge on the last day; the new term follows the old last day.
- Failed: email, access kept 3 days, second try (at once with a new card); second failure → renewal invoice with pay link at the locked price, auto-renew off, admin email.
- My account → Plan & billing: Auto-renew card (next payment, card, lock), *Update card*, *Turn off* (optional reason), *Add a card and turn on*.
- Profile → Card auto-renew: status, lock, *Turn off*, *Run renewal now (test mode)* / *Charge renewal now*. Test failure card: 4000 0000 0000 0341.

**Refunds**
- Member: My account → Invoices → *Request a refund* within 72 hours of paying (Business info → Refunds), reason + details. Access to members-only content is paused at once.
- Members → Payments → **Refund requests**: usage since paying (Knowledge Hub opens/downloads, kept 90 days), *complete by* (14 working days), amount = paid − Stripe fee (editable). *Approve* → card/FPX/GrabPay refunded through Stripe at once; bank/QR → you pay back, then *Mark as refunded* (date, reference). *Do not approve* with a reason → access back.
- Any refund ends the plan and auto-renew. **Refund Note** PDF (format and next running number in Business info, e.g. RN-{YYYY}-{####}), emailed and in My account.
- Refunds made in the Stripe dashboard are followed. Chargeback → access paused + admin email; profile → *Restore access*.
- Dashboard: received / refunded / net this year; auto-renewals in the next 30 days.

**Also:** registration tick box for Terms of Use + Privacy Policy (agreement date on the profile); Refund Policy tick box on the payment page; new date (dd/mm/yyyy, Sunday first) and 24-hour time pickers; Business info → next invoice number.

## New in 0.4.2

- **Invoice line**: "NeuroHR - Lite Membership (1 year)". The brand is Business info → *Product name on invoices* (empty = site name); the company name no longer appears in the line. Stripe's payment page uses the same text. Old invoices keep their text.
- **Invoice PDF**: DuitNow QR printed beside the payment details on unpaid invoices (when QR payments are on); Qty / Unit price / Amount headings right-aligned.
- **Payment page**: tap the QR to open it big (with amount and reference); *Save QR image* link for people paying on the same phone.
- **Block** (Members bulk action, or the profile → *Block or delete*): logged out at once, cannot log in, own plan back to Free, a company seat is freed (owners stay owner), unpaid invoices voided, email added to the block list. Message: "This account can't be used on NeuroHR. If you think this is a mistake, please contact us at …" (Business info email). Tab **Blocked**; *Unblock* any time (plan stays Free).
- **Block list**: Settings → Registration → *Blocked emails*: one email or `@domain` per line. Checked at registration, login, wp-login registration and email change in My account.
- **Delete account** (needs the WordPress *delete users* right): paid invoices are kept (name and email stay on them), unpaid ones voided. *Delete with invoices and payments (test accounts)* also removes their personal invoices, payments, slips and history. Company invoices are never deleted. A blocked email stays blocked after deletion. *Back to the free plan* (bulk) still only removes a plan.

## New in 0.3 — quick tour

1. **Member area** (Settings → *Member area*): once logged in, people see every page — Dashboard, Knowledge Hub, HR News & Update, My account — inside one layout: sidebar menu on the left, top bar with search and their photo, name and *Plan · Company*, a card at the bottom of the sidebar, a small footer. On phones the sidebar is a drawer (☰). Visitors who are not logged in keep your Blocksy site.
2. **Menus**: Settings → Member area → *Create the member menus* makes them for you (Dashboard, all hub sections, HR News & Update, Simple Payroll, My account, Log out). Or in Appearance → Menus fill the locations *Member area: main menu*, *Member area: account menu*, *Member area: footer links*. Every menu item (in every menu, also Blocksy's header menu) has an **icon** and **Who sees this**: everyone / only visitors / only members / a plan or higher / exactly these plans. The box *NeuroHR Members* on the left adds **Log in / Log out**, **My account**, **Register**, **Upgrade** and **Member name + photo** — each shows itself only to the right people.
3. **Elementor**: every section, container, column and widget → Advanced tab → **NeuroHR: who sees this** (same choices). In the editor everything stays visible.
4. **Hidden WordPress** (Settings → Pages & login): `wp-login.php` and `/wp-admin` show *page not found* to visitors. Everyone, you too, logs in on your own login page; logout is `/logout/`. Author pages and XML-RPC are off; WordPress's own account emails use your templates.
5. **Registration**: new accounts confirm their email first (on by default); phone with country code (+60 first); *Location* with the Malaysian states and *Outside Malaysia*.
6. **Forgot password** is a pop-up on the login page; the email link comes back to the login page and opens *Choose a new password*.
7. **My account in tabs**: Profile (photo, second email, preferences), Security (password, devices, log out other devices), Notifications (MailerLite groups), Company (staff + the company's billing details, which the owner can now change), Plan & billing.
8. **Invoices** are always for a plan: pick the plan and 1–3 terms; the price per term can be changed; discount. No PAID stamp — a *Status* line instead, plus the membership period. Option *Level prices already include SST*.
9. **Companies**: you type the client code yourself (e.g. your own BP-2026-014). One price per company.

### If the login page ever breaks

There is **no secret login address** (it would be a back door). If you are locked out:
1. Log in to **cPanel → File Manager** → `public_html/wp-content/plugins/`.
2. Rename the folder `neurohr-members` to `neurohr-members-off`. WordPress switches the plugin off; `wp-login.php` works normally again.
3. Log in at `https://www.neurohr.com.my/wp-login.php`, then rename the folder back to `neurohr-members` and activate the plugin again (Plugins). Your data is untouched.
4. Fix the login page (Settings → Pages & login).

While no login page is set in Settings → Pages & login, `wp-login.php` keeps working, so you cannot lock yourself out while setting up.

## New in 0.2 — quick tour

1. **Settings → Business info & invoices**: your company name, SSM, TIN, address, logo, bank details. *Preview a sample invoice* to check the PDF.
2. **Levels**: give each paid level a **price** and **term** (one-time / recurring; lifetime, expire after N days/weeks/months/years, or a fixed date). Each level shows its **registration shortcode** `[nhm_register level="pro"]` and **link** `/register/?plan=pro`.
3. In your Elementor pricing table, link each CTA button to that level's link (or `[nhm_register_url level="pro"]`).
4. Someone clicks it → creates an account (Free) → gets the invoice by email → you see it under **Members → Dashboard / Invoices → Waiting to start a plan** → *Mark as paid* → the plan starts for one term and they get the paid invoice.
5. Members who are already logged in get **Get Pro / Renew Pro** instead of the form; it makes the invoice the same way.
6. **Settings → Registration → Form fields**: add your own questions (text, drop-down, tick boxes …), required or not.
7. **Settings → Emails**: every email in one list (Member notices / Admin notices) with *Edit*, *Send Test*, *Reset to Default*, and your *From* name and address.

## Install order

1. **Back up the site** (files + database).
2. Upload and activate **NeuroHR Members 0.3.0**. Then update **Knowledge Hub to 0.8.1** and **Simple Payroll to 0.5.0** (Plugins → Add New → Upload → *Replace current with uploaded*).
3. Keep MemberPress active for now. The hub and payroll already read levels from NeuroHR Members.
4. **Members → Settings → Pages & login**: pick or create the five pages (below).
5. **Members → Companies**: add your Corporate / Consulting clients. **Members → All members** → a person → *Membership*: give people their own plan.
6. Go through the test checklist. Then **deactivate MemberPress** (do not delete it yet; keep it a few weeks).
7. Members → Settings → Setup: every line should be green.

Updating from 0.2: upload 0.3 over it (*Replace current with uploaded*), then Knowledge Hub 0.8.1. Then: Settings → Member area (check), Appearance → Menus (fill the three member-area locations), Settings → Pages & login (*Members who open the home page go to* `/dashboard/`). Before switching **Hide WordPress** on, check that you can log in on your own login page in a private window.

## Levels (Members → Levels)

| ID | Level | Rank | Note |
|---|---|---|---|
| 1 | Free | 1 | Every logged-in person. Cannot be deleted (you can rename it). |
| 2 | Lite | 2 | |
| 3 | Pro | 3 | |
| 4 | Corporate | 4 | |
| 5 | Consulting | 4 | "Same access as the level above" = Corporate |

- **Rename** freely: other plugins store the ID, not the name.
- **Reorder**: drag the ☰ handle, then *Save levels*. A higher level opens everything below it.
- **Add**: *Add a level* puts it at the top; drag it to its place.
- **Delete**: asks where its people and companies go. Hub resources, hub type defaults, protected pages and the payroll setting that needed it move to the **next level up**.
- Each level has pricing details (price, note, description, what is included, button text and link) for `[nhm_pricing]`. The button link is also where "Upgrade to …" buttons go (e.g. your contact page or a WhatsApp link). Empty = pricing page.

## Plans for people

Members → All members → click a name → section **Membership** (on the WordPress user screen):
- **Own plan** + **Start date** + **Last day**. *+1 term* adds one term of the chosen level (e.g. 1 year) to the current last day (or from today). *No end date* clears it.
- **Last day** counts: access ends the day after. You do not need to downgrade anyone by hand.
- **Note**: invoice number, payment method … (only admins see it).
- **History** at the bottom: every change, reminder and ending.

The members list has tabs: **Paid plans**, **Ending within 30 days**, **Ended**, **Free**, **Blocked** (when someone is blocked), plus filters by plan and company, search, and **Export CSV** (opens in Excel).

## Companies (Corporate / Consulting clients)

Members → Companies → **Add company**: name, plan, **client code** (automatic, e.g. NHR-C0001 — format in Business info), start, last day, **seats**, owner email, and billing details: **SSM no., TIN, SST no., address, postcode, city, state, country, phone, billing email, contact person, industry, employees**, notes.
*Create invoice / renewal* on the company page writes an invoice for the next term; marking it paid extends the company plan.
- **Owner email**: the client's HR contact. If they already have an account, they become owner at once. If not, they get an invitation email and become owner when they sign up.
- **Add people** (one email per line): existing accounts join at once, others get an invitation.
- Seats used = people in the company (owner included) + invitations not accepted yet.
- Everybody in the company gets the company's plan while it runs. If someone also has their own plan, the higher one counts.
- A person can be in one company only. Removing someone (or deleting the company) keeps their account; they go back to their own plan or Free.

The **owner** manages staff on **My account**: invite by email, send again, cancel, remove. Staff see who manages the account and can leave.
Invitation links are valid for 14 days (Settings → Protection & look). The invited email address must be the one used to accept.

## Invoices

Members → **Invoices**: tabs All / Waiting to start a plan / Unpaid / Paid / Void, search, PDF.
- **New invoice** (0.3): bill a person (by email) or a company, choose the **plan** and **1, 2 or 3 terms** (e.g. Pro × 2 = 2 years). The line is written for you ("Pro membership — 2 years"); the price per term starts at the level's price and can be changed; discount, SST, dates, a note. When paid, the plan starts (or extends, for an early renewal) for all the terms; the PDF shows the membership period.
- Business info → **Level prices already include SST**: the SST is then taken out of the total instead of added on top.
- **Mark as paid**: date, method (bank transfer, DuitNow, FPX, cheque …), reference. Starts the plan (once) and emails *Payment Received* with the PDF (Status: Paid).
- **Email invoice**, **Void** (stays listed as VOID; its plan never starts). Paid and void invoices cannot be edited (accounting records), only their note.
- Numbers come from the format in Business info (`INV-{YYYY}-{####}` → INV-2026-0001, restarting each year).
- "Bill to" is copied from the company (or the person's *Billing details* in My account) when the invoice is made; tick *Update the Bill to block* to refresh an unpaid one.
- **SST**: off by default. Turn on in Business info only if you are SST-registered — new invoices then become "Tax Invoice" with your SST no.
- **Recurring** levels: with the first reminder email a renewal invoice is created and attached automatically (Business info → switch).
- Members see their invoices (and their company's, for owners) in **My account → Invoices** and download the PDF.
- e-Invoice: from 1 Sep 2026 businesses below RM3 million yearly turnover are generally exempt from MyInvois; these PDFs are normal invoices. Check with your accountant.

## Payments (0.4)

**Set up (Members → Settings → Payments)**
1. *Bank transfer* is on when your bank details are filled in (Business info & invoices).
2. *DuitNow QR*: upload the QR picture from your bank and the name under it. Members type the amount themselves.
3. *Stripe*: in the Stripe Dashboard → Settings → Payment methods switch on Card, FPX and GrabPay. Developers → API keys → paste the **test** publishable and secret keys. Developers → Webhooks → Add endpoint `https://www.neurohr.com.my/wp-json/nhm/v1/stripe` with the events `checkout.session.completed`, `checkout.session.async_payment_succeeded`, `checkout.session.async_payment_failed`, `checkout.session.expired` → copy the signing secret (whsec_…) into the test box. Save, *Check the secret key*, switch on *Pay online with Stripe*.
4. Test: open an unpaid invoice's payment link in a private window, pay with card 4242 4242 4242 4242 (any future date, any CVC). The invoice must become Paid and the plan start. Try FPX test banks too. Then repeat step 3 with the **live** keys and a live webhook, and choose *Live*.
5. Optional: a page with `[nhm_pay]` chosen as *Payment page*; otherwise the payment page opens on My account.

Never send your secret keys (sk_…, whsec_…) to anyone. Security plugins that block the REST API for visitors must allow `/wp-json/nhm/v1/stripe`.

**Paid sign-ups (0.4.1)**
- Registration form for a paid plan → straight to the payment page (no email confirmation, no login first). The button reads *Continue to payment*.
- Online payment: the account opens and the person is logged in. Bank transfer / QR: the account opens when you approve; the *Payment Received* email has the login link.
- Until paid the account cannot log in; trying to log in or signing up again with the same email sends the payment link again.
- Sign-up and upgrade invoices are due in 3 days (Settings `online_due_days`): reminder the day before, cancelled the day after; a new account that never paid is removed. Payments being checked are never cancelled. Renewal and hand-made invoices keep the normal due date.

**Email (SMTP)**: Settings → Emails → *Send through your mailbox*: cPanel mailbox, server e.g. `mail.neurohr.com.my`, port 465, SSL, full email as username, its password. *Send a test email to me*. Turn on SPF and DKIM in cPanel → Email Deliverability.

**How it works**
- The payment page shows the invoice and the ways to pay. The link carries the invoice's secret token, so a company's accounts team can pay without logging in.
- Stripe: the member pays on Stripe's page and comes back; the invoice is marked Paid (method Card / FPX / GrabPay, reference = Stripe payment ID) and the plan starts. The webhook does the same if the member closes the browser.
- Bank transfer / QR: the member fills in the form and uploads the slip → invoice shows *Checking payment* → you get *Payment to Check* → **Members → Payments → Waiting for check**: *Open slip*, then *Approve — start the plan* or *Reject* with a reason. The plan only starts after you approve.
- Upgrades (e.g. Lite → Pro): the full price of the new plan, starting from the payment date.
- Slips: `wp-content/uploads/nhm-private/slips/` (closed with .htaccess). Check once: opening that folder in a browser must give *403 Forbidden*.

## Pages and shortcodes

Members → Settings → **Pages & login**: choose the page for each, or click *Create page*. Design the pages in Elementor or Blocksy as you like and put the shortcode in a Shortcode widget/block. You can reuse the old MemberPress pages: replace their MemberPress shortcode.

| Page | Shortcode |
|---|---|
| Login | `[nhm_login]` |
| Registration | `[nhm_register]` — one plan: `[nhm_register level="pro"]`, or link to `/register/?plan=pro` |
| Lost password | optional since 0.3 — the login page has a pop-up. If you make a page: `[nhm_lost_password]` |
| My account | `[nhm_account]` — tabs; choose which: `[nhm_account tabs="profile,security,notifications,company,billing"]`. Link a tab: `/my-account/?tab=billing` |
| Pricing | `[nhm_pricing levels="free,lite,pro,corporate" note="All plans are billed yearly."]` — texts per level in Members → Levels (line under the name, price note, label above the card, features: `-` = greyed out, `**bold**`). *Fill in the suggested pricing texts* writes the agreed NeuroHR texts. |

For your own dashboard and other pages (and see *Menus* / *Elementor* below for showing parts to some people only):

| Shortcode | Shows |
|---|---|
| `[nhm_if level="pro"]…[nhm_else]…[/nhm_if]` | first part to Pro and above, second part to everyone else |
| `[nhm_if levels="lite,pro"]…[/nhm_if]` | exactly these levels |
| `[nhm_if guest="yes"]…[/nhm_if]` / `logged_in="yes"` / `not="yes"` | guests / logged-in / the opposite |
| `[nhm_plan_card]` | the member's plan card: plan, last day, days left, **Renew** (30 days before the end or after) and **Upgrade** (below the top plan) buttons, unpaid-invoice note. `style="light"` white card; `title=""` hides "Your plan" |
| `[nhm_user field="first_name"]` | name, first_name, email, level, expiry, days_left, status, company |
| `[nhm_logout text="Log out" redirect="/"]` | logout link |
| `[nhm_register_url level="pro"]` | only the registration link of a level (for Elementor button links) |

Also in Pages & login: where people go **after login** (default `/dashboard/`), after registration, after logout, the **Renew link** (reminder emails and the Renew button; e.g. WhatsApp), and:
- **Upgrade buttons** (My account, the *Upgrade* menu item) open the **Pricing page** when it is set; without one they open the next plan up (`/register/?plan=…`).
- **Members who open the home page go to** `/dashboard/` (editors and admins still see the home page)
- **Hide WordPress** (on): wp-login.php and /wp-admin → *page not found* for visitors; logout at /logout/
- **Links to wp-login.php open my pages** (used when *Hide WordPress* is off)
- **Hide the WordPress toolbar for members** (on)
- **Keep members out of wp-admin** (on) — they go to My account.

### Styling

Everything sits in `<div class="nhm …">`. Brand colour: Settings → Protection & look (default `#f47b20`); it overrides Blocksy's blue inside the forms.
To change the look, add CSS in Blocksy → Customizer → Additional CSS, for example:

```css
.nhm { --nhm-primary: #f47b20; --nhm-radius: 16px; --nhm-max: 460px; }
.nhm .nhm-btn { border-radius: 8px; text-transform: uppercase; }
.nhm-price-card.is-highlight { transform: scale(1.03); }
```

Main classes: `.nhm-form` `.nhm-field` `.nhm-input` `.nhm-btn` `.nhm-btn--primary` `.nhm-alert` `.nhm-card` `.nhm-plan` `.nhm-company` `.nhm-pricing` `.nhm-price-card` `.nhm-locked`. Variables: `--nhm-primary` `--nhm-ink` `--nhm-text` `--nhm-muted` `--nhm-line` `--nhm-soft` `--nhm-radius` `--nhm-shadow` `--nhm-max`.
Turn off *Use the built-in form style* to style everything yourself.

## Member area

Settings → **Member area**:
- *Use the member layout for logged-in people* (on). *Keep the Blocksy styles inside* (off — turn on only if text on plain pages looks too bare).
- Logo (image, or the text logo *NeuroHR* with *HR* in orange), search box text, the card at the bottom of the sidebar (title, text, arrow link), footer text (`{year}`, `{site}`).
- The search box searches the Knowledge Hub (`/knowledge/search/`), or the whole site without the hub.
- The top bar shows the photo, the name and *Corporate · BrightPath Sdn Bhd* (only the plan when the person has no company). Its menu: My account, My company (owners), Plan & billing, Site admin (staff), Log out.
- Which pages keep their own look: pages with the **Elementor Canvas** template, and pages where you tick **Don't use the member layout** (box in the page editor). Pages built with Elementor run full width inside the layout and bring their own title; normal pages get a title and a white card.
- Your own copy of the template: `wp-content/themes/blocksy-child/neurohr-members/shell.php`.
- Caching (LiteSpeed): logged-in pages are never cached, visitors get the normal cached site, so the two looks never mix.

### Menus and who sees them

Appearance → Menus → open a menu item:
- **Who sees this (NeuroHR)**: Everyone · Only visitors who are not logged in · Only logged-in members · Members with this plan or higher · Only members with exactly these plans. Sub-items of a hidden item are hidden too. Staff pass *plan or higher*.
- **Icon in the member-area sidebar**: home, dashboard, book, news, document, calendar, video, people, calculator, invoice, star, help, settings …
- Box **NeuroHR Members** (left): *Log in / Log out* (shows the right one), *My account* (members), *Register* (visitors), *Upgrade* (members below the top plan; goes to the next plan up), *Member name + photo* (members; put sub-items under it for a drop-down in Blocksy's header).

### Elementor

Advanced tab of a section, container, column or widget → **NeuroHR: who sees this**. Example: a "Create a free account" button only for visitors, a "Pro tools" container for Pro and up, an "Upgrade to Pro" banner only for Free and Lite. Check the result in a private window or with a test member.

## Registration

Settings → **Registration**:
- **Confirm the email address** (on): new people get a link and can log in after clicking it (*Send it again* link on the login form). Company invitations and accounts you add are confirmed already.
- Name, email and password are always asked. **Form fields**: Company, Phone (with country code, saved as +60123456789), Job title, Location (Malaysian states + Outside Malaysia) — built in, can be hidden — plus your own: text, long text, number, email, phone, website, date, drop-down, choose one, choose several, single tick box. For each: label, choices, placeholder, help text, *Required*, *Show on the registration form*, *Members can change it in My account*. Drag to reorder. Answers show on the member's profile, in the CSV export and in the *New Signup* email.
- Optional **terms** tick box (links allowed).
- Spam: hidden trap field, minimum fill time, max 5 sign-ups per hour per network, 6 failed logins → 15-minute wait. Optional **Cloudflare Turnstile** (free): add the two keys.
- **MailerLite**: API token + group ID → a "send me updates" tick box. Off by default; under the PDPA it is clearer when people tick it themselves. Two more group IDs (*New content*, *Events & webinars*) add switches in **My account → Notifications**; members join or leave the groups themselves. Plan and invoice emails are always on.
- The email to you about new accounts is *Admin notices → New Signup* in the Emails tab.

## Members-only pages

The page editor has a box **Who can see this page**: Everyone / Logged-in members (Free +) / Lite + / Pro + / Corporate / …
- Guests go to the login page and come back.
- Members below the level see an upgrade box (or are sent to the upgrade link — Settings → Protection & look).
- Editors and admins always see the page. The login, registration, lost-password and pricing pages always stay open.
- Set **/dashboard/** to *Logged-in members* to replace the MemberPress rule.
- More post types (e.g. Posts): Settings → Protection & look. Knowledge Hub resources keep their own levels.

## Emails

Settings → **Emails**: *From name*, *From email*, *Admin email addresses* (several allowed), reminder days, and two lists. Each email: tick box on/off, **Edit** (subject + text with placeholders), **Send Test**, **Reset to Default**.

| Member notices | When |
|---|---|
| Welcome Email | after registration |
| Account Created For You | import / accounts you make (link to choose a password) |
| Plan Application | paid signup or upgrade request — invoice attached |
| Invoice | you click *Email invoice*; renewal invoices — PDF attached |
| Payment Received | invoice marked paid — paid PDF attached |
| Company Invitation | owner or you invite someone |
| Added To Company | someone joins a company |
| Plan Ending Soon | 30 and 7 days before the last day (company: to the owner; renewal invoice attached for recurring plans) |
| Plan Ended | the day after the last day |

| Admin notices | When |
|---|---|
| New Signup | new account (with the registration answers) |
| New Plan Application | someone asked for a paid plan |
| Invitation Accepted / Member Left A Company | company changes |
| Plan Ending Soon (copy) / Plan Ended (copy) | copies for renewal follow-up |

Emails use the site's normal mail setup (SMTP plugin or host).
Each email goes out once per last day; changing the last day starts the reminders again. Nobody gets a reminder for a personal plan when a company plan already gives them the same or more.

**Daily check timing:** WordPress runs it when someone visits the site. For an exact time add a cron job in cPanel (Yeahhost), every 15 minutes:
`wget -q -O - https://www.neurohr.com.my/wp-cron.php?doing_wp_cron >/dev/null 2>&1`
Settings → Setup → *Run the daily check now* sends anything that is due.

## Dashboard, bulk actions, import

- **Members → Dashboard**: accounts, paid plans, active companies, ending within 30 days, waiting for payment, paid this year, unpaid; lists of applications, plans ending soon, people per plan, newest accounts.
- **All members**: tick people → *Set own plan…* (level + last day, empty = one term), *Renew own plan by one term*, *Back to the free plan*, *Export selected*.
- **Members → Import**: CSV for companies (`name, client_code, reg_no, tin, …, plan, start, last_day, seats, owner_email`) and people (`email, name, plan, start, last_day, client_code, role` + your form fields by key or label). *Download template*, *Check only* first. Dates as 2026-10-23 or 23/10/2026. Addresses: separate lines with `|`.
- **My account → Billing details**: name / company / SSM / TIN / address / invoice email for personal invoices.
- **PDPA**: WordPress *Tools → Export / Erase Personal Data* include membership, form answers and billing details. Erasing keeps invoices (accounting records) and says so.

## Test checklist (before deactivating MemberPress)

- [ ] Payments: Stripe test card payment → invoice Paid, plan started, *Payment Received* email; bank transfer with a slip → *Waiting for check* → Approve → plan started; Reject → member email with the reason
- [ ] Settings → Setup: pages green, Knowledge Hub 0.8.0, Payroll 0.5.0, Business info, prices
- [ ] Private window: log in on your login page; then `/wp-login.php` and `/wp-admin/` (logged out) show *page not found*; logout goes through `/logout/`
- [ ] Logged in: the home page goes to /dashboard/; every page (hub, HR News & Update, My account) is in the member layout; on the phone ☰ opens the menu
- [ ] Menus: Register only for visitors, Log in turns into Log out, an item set to *Pro or higher* is hidden for a Free test account
- [ ] Elementor: a widget set to *Only visitors* disappears after logging in
- [ ] Register with a new Gmail → *check your email* → link → logged in, welcome email; logging in before clicking the link shows *Send it again*
- [ ] Login → *Forgot password?* opens the pop-up → email → link opens *Choose a new password* on the login page
- [ ] My account: upload a photo (shows in the top bar), add a second email (confirm link), Security → log out other devices, Notifications switches (check the MailerLite group)
- [ ] Company owner changes the TIN in My account → Company → you get the *Company Billing Details Changed* email; the next invoice shows the new TIN
- [ ] Business info → *Preview a sample invoice*: logo, address, bank details look right
- [ ] Private window: open `/register/?plan=pro` → plan box shows → create account → invoice email with PDF arrives → My account shows "starts when invoice … is paid"
- [ ] Admin: Invoices → *Waiting to start a plan* → Mark as paid → the account is Pro until one term later; *Payment Received* email with PAID PDF
- [ ] Logged in as that member: `/register/?plan=pro` shows *Renew Pro*; `/register/?plan=corporate` shows *Get Corporate*
- [ ] Add a custom field (e.g. drop-down "Company size", required) → it appears on the form, is checked, shows in the profile and CSV
- [ ] Emails tab: *Send Test* for Plan Application and Payment Received (PDF attached)
- [ ] Private window: open a hub article → login page → log in → back on the article
- [ ] Register a new test account (with a Gmail address) → welcome email arrives → lands on /dashboard/
- [ ] Lost password: email arrives, the link opens **your** login page, new password works
- [ ] Give the test account Pro until tomorrow → Pro video plays, upgrade box gone; change last day to yesterday → video locked again
- [ ] Add a test company with 2 seats, owner = test account → My account shows the company; invite your second email → accept from the email → that account reads Corporate content; seats show 2 of 2
- [ ] Owner removes the second account → it goes back to Free
- [ ] /dashboard/ set to Logged-in members: guest goes to login
- [ ] Simple Payroll: Pro account sees logo / address / pay date; Free account sees Upgrade
- [ ] /wp-admin/ as a member → My account; WordPress toolbar hidden for members
- [ ] Settings → Emails → *Send me a test* for each email
- [ ] Mobile: login, register and account pages look right

## For other plugins (API)

```php
if ( function_exists( 'nhm_levels' ) ) {
    nhm_levels();                     // ordered ID => [id, slug, name, rank, is_base, upgrade_url, …]
    nhm_user_level( $user_id );       // level ID of the current plan (0 = guest)
    nhm_user_rank( $user_id );        // rank (0 = guest)
    nhm_user_can_level( 'pro', $id ); // ID, slug or name; editors/admins always true
    nhm_user_membership( $id );       // level, rank, source, expiry, days_left, company_id, role
    nhm_level_rank( $level_id ); nhm_max_rank(); nhm_base_level_id();
    nhm_login_url( $back ); nhm_register_url(); nhm_account_url(); nhm_pricing_url(); nhm_upgrade_url( $level_id );
}
```
Hooks: `nhm_level_deleted( $deleted_id, $content_to_id, $members_to_id )`, `nhm_levels_saved`, `nhm_plan_changed`, `nhm_company_joined`, `nhm_company_left`, `nhm_user_registered`; filter `nhm_membership`.
Store level IDs, compare ranks. IDs are never reused.

## Data

- People: user meta `nhm_level`, `nhm_start`, `nhm_expiry`, `nhm_note`, `nhm_company`, `nhm_company_role`, `nhm_company_name`, `nhm_phone` (+60…), `nhm_job_title`, `nhm_location`, `nhm_last_login`, `nhm_prev_login`, `nhm_avatar`, `nhm_email2`, `nhm_email_pref`, `nhm_lang`, `nhm_tz`, `nhm_notify_*`, `nhm_verify_hash` (until confirmed).
- Photos: `wp-content/uploads/nhm-avatars/` (400 × 400 JPG). Menu items: post meta `_nhm_vis`, `_nhm_vis_level`, `_nhm_vis_levels`, `_nhm_icon`. Pages: `_nhm_no_shell`.
- Tables: `wp_nhm_companies`, `wp_nhm_invites`, `wp_nhm_invoices`, `wp_nhm_payments`, `wp_nhm_log`. Options: `nhm_levels`, `nhm_fields`, `nhm_settings`.
- PDF library: dompdf 3.1.6 (LGPL) in `vendor/dompdf`; temporary files in `wp-content/uploads/nhm-pdf/` (closed to the web).
- Updating from 0.1: upload 0.3 over it. Tables get the new columns, your 0.1 field settings become form fields, your admin email moves to *Admin email addresses*. Client codes are not made up any more: type your own in each company.
- Deactivating the plugin keeps all data. Without it, the hub falls back to MemberPress, and everyone is Free if MemberPress is also off.

## Not in this version

- Google login (later). Privacy Policy text about the usage log: owner to add.
- Language and time zone in My account are saved but not used yet.
- MyInvois e-invoice submission, credit notes, separate official receipts (the paid invoice shows *Status: Paid*).
- Coupons, MemberPress-style rules by category.
- Sub-pages do not inherit protection: set each page.
- PDF fonts: Latin script (English / Malay). Chinese characters in names or addresses would not print in the PDF.

Version history: Members → Settings → Changelog.
