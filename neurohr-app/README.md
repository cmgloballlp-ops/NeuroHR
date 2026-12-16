# NeuroHR App — v0.1.6

The NeuroHR member area as a phone app. Phones only (768px and narrower); computers keep the NeuroHR Members sidebar.
Needs **NeuroHR Members 0.6.1** or newer; works with **NeuroHR Knowledge Hub 0.14** or newer.

## What it does

- **Bottom bar**: a floating capsule with Home · News · Search · Hub · More; the open tab is a dark pill with an orange icon that slides to the tapped tab (pressed tabs dip; Android buzzes briefly).
- **Search**: full-screen, results while typing (Knowledge Hub live search), recent searches.
- **More sheet**: profile, shortcuts (Appearance → Menus → location *Phone: More shortcuts*, icon chosen per item or picked from its address; default: Legal Case Studies, HR Templates, Video Learning, HR FAQs, HR Tools, Saved), My Account, Plan & Billing, My Company, **Content Language** (English / 中文, saved to My account; with Knowledge Hub 0.17.2), Install the app, Log Out. Notifications only when switched on.
- **App home** on the Dashboard page: date, greeting (`[nhm_greeting]` texts from Members), swipeable plan card with days left, today's line, Renew / Upgrade card, *Latest for You*.
- **Hub pages**: small header with a back button (resources: Save + Share), section chips and the newest item on section homes, two-column topic cards, timeline lists, template cards, sticky template bar.
- **Never wider than the phone**: long links wrap, pictures and videos shrink, and **tables scroll sideways on their own** (the whole table moves, "Swipe the table to see more").
- **Speed**: every tap is answered at once (tab turns dark, a bar runs along the top, grey placeholders). Chrome/Android start loading a page when the finger touches its link, and load the bottom-bar pages in the background. Never loaded early: log out, downloads, videos, admin, addresses with `?` (forms, payment links). Loading early runs no JavaScript, so it does not count as a view or download. The back button uses the browser's back (instant when the page is still in memory). Page changes fade (Chrome, Safari 18+).
- **Install as an app (PWA)**: `/nhm-manifest.webmanifest`, `/nhm-sw.js`, `/nhm-offline/` (same addresses as Members 0.5, so installed apps keep working). Pages are never stored on the phone.

## Settings

Members → **Phone App**: phone layout, app home, buzz on tap, Notifications in the More sheet, the three speed switches, app name / icon / colours. Settings from Members 0.5 are taken over on first use.

## Install / update

1. Update **NeuroHR Members to 0.6.1** first (Knowledge Hub 0.14 or newer).
2. Then update **NeuroHR App to 0.1.6** (Plugins → Add New → Upload → *Replace current with uploaded*).
3. Open the site on a phone. If you use a caching plugin, exclude `/nhm-sw.js` and `/nhm-manifest.webmanifest`.

Turning NeuroHR App off: phones get the normal Members layout (sidebar drawer) again; nothing is lost.

## Test checklist (phone)

- [ ] Bottom bar floats; the open tab is dark; tapping a tab turns it dark at once and a bar runs along the top.
- [ ] An article with a table: the page does not move sideways; only the table scrolls, all columns together.
- [ ] Hub home: small title, search, section chips, newest item, topic cards in two columns.
- [ ] Topic page and article: back button works; Save and Share on articles.
- [ ] More sheet, search screen, My Account list, Plan & Billing look as before.
- [ ] Android Chrome: open a page, wait a second, tap Hub: it opens almost at once.

### Checks for 0.1.4 (phone)

- [ ] More → Content Language shows EN; tap it: English / 中文 open under it; pick 中文: the page reloads, the row shows 中文, and Dashboard / Hub show Chinese versions where they exist.
- [ ] My Account → Preferences shows Content Language 中文 too.

### Checks for 0.1.3 (phone)

- [ ] Bottom bar reads Home · News · Search · Hub · More and is visibly smaller.
- [ ] Tap News, then Hub: the dark pill slides across (about a quarter second); the tab dips when pressed; Android buzzes once.
- [ ] A news post lights News; an HR Insights article, a case, a template, Saved light Hub.
- [ ] Article: title smaller; the first heading in the text is smaller than the title.
- [ ] Search a common word: "See all … results →" is one centred line under the results.
- [ ] More sheet: no Notifications row; shortcuts show icons (also items with no icon chosen).
- [ ] My Account → Profile: small photo row at the top, form below; Upload Photo and Save Photo still work.
- [ ] Appearance → Menus: open a More shortcut, choose an icon, the preview changes; save; the phone shows it.

