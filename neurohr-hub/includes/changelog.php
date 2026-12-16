<?php
/**
 * Plugin changelog, shown under Knowledge Hub → Settings → Changelog.
 * Add the newest version at the top.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'0.18.2' => array(
		'date'    => '14 Dec 2026',
		'changes' => array(
			'Saved page: each item shows "HR NEWS & UPDATE · 13 Dec 2026" (news no longer labelled HR Insights), the title over the full width, and a small bookmark and share. Removing shows "Removed from Saved · Undo" for 5 seconds. "3 saved" at the top; with 4 or more items of different kinds, chips to show one kind (All · HR News · HR Insights …).',
		),
	),
	'0.18.1' => array(
		'date'    => '14 Dec 2026',
		'changes' => array(
			'Fixed: the Saved page (…/saved/ under the HR Insights address) showed "Page Not Found" when the HR Insights address had been renamed in Settings → Sections. The address rules are refreshed by themselves after the update.',
		),
	),
	'0.18.0' => array(
		'date'    => '14 Dec 2026',
		'changes' => array(
			'Section homes (HR Insights, Legal Case Studies, HR Templates, Video Learning …): "26 ARTICLES · UPDATED 13 DEC 2026" above the title instead of "— Welcome to" (your own small heading in Sections is kept). Search and All · EN · 中文 on one row.',
			'"Latest": the 3 newest as cards, then "Browse by Topic" (masonry cards as before; a thin › instead of the round dot). Each topic gets an icon that fits its name (Culture → people, Contracts → document, Payroll → money …) unless you uploaded one.',
			'Fewer than 6 items in a section: one simple list instead of topic cards. HR Templates: file type (DOCX / PDF / XLSX), size, downloads, View and Download; in topic cards each template has its file type and a ↓ button. Members without access see a lock that leads to Upgrade.',
			'An empty section shows "… Coming Soon" with links to the other sections.',
			'Phones (with NeuroHR App 0.1.5): section chips, then search (round button), then All · EN · 中文; one big Latest card; topic tiles.',
		),
	),
	'0.17.5' => array(
		'date'    => '14 Dec 2026',
		'changes' => array(
			'"X min read" counts Chinese too: English 200 words a minute, Chinese 400 characters a minute, mixed text both. Before, Chinese characters were not counted, so 中文 articles showed too few minutes.',
		),
	),
	'0.17.4' => array(
		'date'    => '14 Dec 2026',
		'changes' => array(
			'Addresses of translations: a 中文 version gets the English address + "-zh" (…/can-an-employer-…-malaysia-zh/), set when you click "+ Create 中文 version" and kept when you translate the title. No more %E9%9B%87… or "-2".',
			'Existing translations: the Language & translations box shows the suggested address with a "Use …-zh" button, and the Resources / Posts list has the bulk action "Fix translation addresses". The old address keeps opening the page.',
			'Language & translations box: the "Creates a draft copy…" note is hidden when every language already exists.',
		),
	),
	'0.17.3' => array(
		'date'    => '14 Dec 2026',
		'changes' => array(
			'Under a news post: "Related News" (same tags or categories first, filled up with the newest of the last 12 months; "More News" when none is related). Each row: EMPLOYMENT LAWS · 13 Dec 2026, a Coming into force / In force tag, the title and two lines. Skips the other languages of this post, posts with a newer update, and events (e.g. a holiday) more than 30 days past. "See All Employment Laws News →" under the list. Phones show 3, computers 4.',
			'Resource editor: "Template file" shows only for Template download types and "Video" only for Video types, and changes as soon as the type is changed (a box that already has a file or link always shows).',
			'Settings → Languages: the text now says what the defaults do (only for visitors who are not logged in; members use their own Content Language).',
			'Settings and Sections: the Save button stays at the bottom of the screen and says "You have unsaved changes"; leaving the page with unsaved changes asks first.',
		),
	),
	'0.17.2' => array(
		'date'    => '2026-12-14',
		'changes' => array(
			'The Language switch on HR News and hub section pages is now one capsule: All · EN · 中文. All lists each article once, in the reader\'s language; EN or 中文 lists only that language (for that page, its categories, topics and later pages; not remembered). The dark part slides to the choice. With nothing in that language: "No 中文 news here yet" and See All Languages. The newest item card on phones follows the choice too.',
			'Reader\'s language: members use My account → Language (English when never saved; the device no longer overrides it). Visitors keep their choice on the device. It changes from the app\'s More menu (NeuroHR App 0.1.4) or My account — not from the list switch, and not from "Also available in" on an article, which now just opens that version.',
		),
	),
	'0.17.1' => array(
		'date'    => '2026-12-13',
		'changes' => array(
			'The latest items given to NeuroHR Members also say which section they are from (HR News, HR Insights, Legal Case Studies, HR Templates…), for the tabs of the new member Dashboard (Members 0.7).',
		),
	),
	'0.17.0' => array(
		'date'    => '2026-12-12',
		'changes' => array(
			'News home and news lists in a news design: the latest story large (without a picture it shows the effective date), the rest as cards, category chips instead of category cards, search with results while typing, Key Dates and an email box. Category descriptions show on their category page.',
			'A news post keeps the 0.16 article page (In This Guide, template card, Save / Share, newer update, related guides, free-account invitation) and adds a status chip (Coming into force / In force / Event), the excerpt as a lead, Effective / Who is affected / Source, "What Employers Need To Do", Official Documents and the email box.',
			'Editor → "News details" box on posts for these fields; every field is optional. "Coming into force" turns into "In force" by itself after the effective date.',
			'News posts have languages like hub resources: "Language & translations" box with "+ Create 中文 version" (copies categories, tags, picture, related guides and news details), each story listed once in the reader\'s language, a Language switch on the news page and "Also available in" on the post. News default: Settings → General → Languages (English).',
			'Every news post gets a hidden tag lang-en / lang-zh, so Mailchimp can read one RSS feed per language (/tag/lang-en/feed/). Existing posts are tagged English on update.',
			'Settings → Look → Email updates (Mailchimp): paste the embedded form code; the box takes the hub design, preselects the reader\'s language and subscribes without leaving the page.',
		),
	),
	'0.16.0' => array(
		'date'    => '2026-11-28',
		'changes' => array(
			'HR News & Updates is now a section of the hub, still made of ordinary WordPress posts (same addresses, public, Google and RSS as before): a news home with title, search (results while typing, also for visitors), category cards with their latest news and the latest news list; category, tag and search pages as hub lists with dates.',
			'News posts use the new article page: category chip, date and reading time, Save and Share, In This Guide, the template card, and for visitors an invitation to create a free account. The editor of a post has "Related guides and templates (Knowledge Hub)" and "Newer update" boxes; an older post can point readers to its newer update.',
			'Members can save news, and the hub-wide search also finds news.',
			'Knowledge Hub → News Categories: a one-time tidy-up with suggested categories (Employment Law, Payroll & Statutory, Public Holidays, Workplace Safety & Health, Budget & Policy, HR Trends), tags and newer updates for every post; nothing changes until Apply. Removed categories keep their address (it opens the news home).',
			'Phones: "Updated" sits next to the topic chip, the facts line is shorter ("Reviewed …"), In This Guide is a card with % read that opens only the section being read, the lead paragraph and sub-heading dots match computers, and the template bar shows the file type with Download or See Template.',
		),
	),
	'0.15.0' => array(
		'date'    => '2026-11-28',
		'changes' => array(
			'New article page on computers: quiet breadcrumb, topic chip, dark title, one line of facts (reading time, reviewed, Updated) with Save, Share and Print as matching buttons, shorter lines, first paragraph as a lead, bigger section headings.',
			'Tables in articles: a soft card with a light orange heading row, everything aligned left, lines between rows only.',
			'Sidebar: "In This Guide" card with how much has been read; only the sub-headings of the section being read are open; sections already read turn grey. Below it, the template the article links to ("Templates to Download") with a Download button (or See Template for members below its level).',
			'A thin reading bar along the top of the page and a back-to-top button.',
		),
	),
	'0.14.0' => array(
		'date'    => '2026-11-27',
		'changes' => array(
			'The phone look of the hub moved to the new NeuroHR App plugin, so all phone design is in one place. Without NeuroHR App, phones show the normal responsive hub.',
			'For NeuroHR App: a small header on phones (back button, title, Save and Share on resources), section chips and the newest item on section homes, the topic name above a resource title.',
		),
	),
	'0.13.0' => array(
		'date'    => '2026-11-17',
		'changes' => array(
			'Saved: a bookmark button on every resource. Saved items are listed at /knowledge/saved/ (newest first, up to 300 per member).',
			'Share button: opens the phone\'s share sheet, or copies the link on a computer.',
			'Phones: lists show as a timeline with dates; templates show as cards with a file badge (DOC, XLS, PDF…) and a download or lock icon; resources get Save and Share at the top and a sticky "Ready-to-use template" bar when they reference a template.',
			'Gives NeuroHR Members 0.5 the newest items for "Latest for You" (in the reader\'s language) and the links for the phone bottom bar and More sheet.',
		),
	),
	'0.12.1' => array(
		'date'    => '2026-11-17',
		'changes' => array(
			'Under a resource: "Referenced in" is no longer shown (it repeated resources already listed); editors still see it in the References box. Headings in Title Case: Further Reading, Related Legal Cases, Related Videos, Templates to Download, Related Questions, You May Also Like, Frequently Asked Questions.',
		),
	),
	'0.12.0' => array(
		'date'    => '2026-11-17',
		'changes' => array(
			'Settings → Sections manages the sections: name, address, which Resource Types are in it (a type belongs to one section), topic group, heading texts, order, shown or hidden. Add new sections and new topic groups. A changed address keeps working: the old one redirects (301).',
			'Resource Types can be renamed freely, slug included: the hub knows them by ID. Settings → Resource types sets each type\'s behaviour (Article, Legal case, FAQ, Video, Template download) and default level. Types in no section are flagged.',
			'Fixed: renaming a Resource Type\'s slug emptied its section. On update, renamed types are recognised, and each built-in section takes its type\'s name and address (e.g. HR Insights → /hr-insights/).',
		),
	),
	'0.11.0' => array(
		'date'    => '2026-11-17',
		'changes' => array(
			'Languages: each resource is 中文 or English (Bahasa Melayu reserved, Settings → General → Languages). Translations are linked in the editor ("Language & translations" box, or "+ Create 中文 version" for a linked draft copy). Lists, topic cards, search and suggestions show each content once, in the reader\'s language (Language switch on section pages, member\'s My account language, else 中文); content without that translation shows in its own language with a small label. Search looks in every version. "Also available in" on translated resources, hreflang for search engines. Existing content is English.',
			'Attachments box on every resource: upload / choose files or add links, rename, reorder, remove. Uploaded files are protected (only readers of the resource); readers below the level see the names with a lock. Old BetterDocs files: tick "Move to protected folder" (or Import BetterDocs → Protect all attachment files) — they stay attachments.',
			'PDF and pictures open in a new tab instead of downloading, for attachments and Templates.',
			'[nh_hub_latest]: several sections (section="knowledge,videos") and topics (topic="slug,slug").',
			'Settings → Shortcodes: every shortcode with its options, this site\'s topic and FAQ group codes, and examples to copy.',
		),
	),
	'0.10.0' => array(
		'date'    => '2026-11-17',
		'changes' => array(
			'Free samples: access level "Everyone (no login)" on a single resource. Visitors can read it (and its video or template file) without logging in, see a "Create a free account" box under it, and Google may list it (sitemap, no noindex). Everything else still needs a login. Old stored "0" values (which meant Free) stay Free.',
			'Editable address: the "Link" field in the editor works for resources. Old addresses redirect (301) to the new one.',
			'References box: pick any number of resources, search by kind; shown under the resource grouped as Further reading, Related legal cases, Related videos, Templates to download, Related questions. "You may also like" (automatic) is separate and can be switched off per resource.',
			'"Referenced in": every resource lists the resources that reference it.',
			'Inline cards: [nh_ref id="123"] in the text (button "Copy card" in the References box) shows that resource as a small card, with a lock when the reader has no access.',
			'FAQ anywhere: FAQ Groups; [nh_faq group="slug"] or [nh_faq ids="1,2"] on any page or post; an "FAQ under this resource" box; /faq/ grouped by FAQ group. Each question keeps its own level ("Everyone" = public answer); locked answers show only the question and a log in / upgrade line. Public answers are added as Google FAQ data.',
		),
	),
	'0.9.1' => array(
		'date'    => '2026-11-15',
		'changes' => array(
			'Dashboard, Settings and the other hub admin screens use the full screen width.',
		),
	),
	'0.9.0' => array(
		'date'    => '2026-11-15',
		'changes' => array(
			'Videos can be a file kept on this site instead of YouTube / Vimeo: no outside title, logo or link on the player. Every request checks login and level, so a copied video address does not work for anyone else, opened in a browser tab, or on another site.',
			'Video files are served in 2 MB pieces (seeking works, iPhone works, shared hosting stays responsive). Large files can be uploaded with cPanel / FTP into wp-content/uploads/nh-protected/incoming/ and picked in the editor.',
		),
	),
	'0.8.2' => array(
		'date'    => '2026-10-30',
		'changes' => array(
			'Keeps a short record of what each member opened and downloaded (kept 90 days, staff not counted). NeuroHR Members 0.4.3 shows it next to refund requests.',
		),
	),
	'0.8.1' => array(
		'date'    => '2026-10-23',
		'changes' => array(
			'The NeuroHR Members top-bar search gets the hub\'s live results while typing.',
		),
	),
	'0.8.0' => array(
		'date'    => '2026-10-23',
		'changes' => array(
			'Logged-in people see hub pages (sections, topics, resources, HR News & Update) inside the NeuroHR Members member layout: sidebar, top bar with search and their name. Needs NeuroHR Members 0.3.0. Visitors who are not logged in see the normal site as before.',
			'The search box in the member top bar searches the whole hub as you type: results appear in a list under the box (Enter opens all results).',
		),
	),
	'0.7.0' => array(
		'date'    => '2026-10-23',
		'changes' => array(
			'Levels now come from NeuroHR Members: names, order and new levels follow the Members → Levels screen. Existing resource levels keep working (same IDs 1–4).',
			'Deleting a level in Members moves resources and type defaults that needed it to the next level up.',
			'Guests go to the NeuroHR Members login page; "Upgrade" buttons use each level\'s upgrade link; "Create a free account" opens the registration page.',
			'Dashboard → Upgrade interest shows a column for every level below the top.',
			'Without NeuroHR Members the hub still reads MemberPress as before.',
		),
	),
	'0.6.1' => array(
		'date'    => '2026-10-22',
		'changes' => array(
			'Fixed: "Choose or upload file…" in the Template file box did nothing in the block editor. Image pickers on the settings and topic screens made safe the same way.',
		),
	),
	'0.6.0' => array(
		'date'    => '2026-10-22',
		'changes' => array(
			'Content review: "Reviewed today" in the editor, "Last reviewed" date on the page, an "Updated" badge in lists after a review, a Reviewed column and a "Mark as reviewed today" bulk action, and "Due for review" on the Dashboard (Settings → General → Content review).',
			'Upgrade interest on the Dashboard: locked views per member level and upgrade button clicks for each resource.',
			'Print / PDF button on resources, printing only the article with a copyright notice that names the member (Settings → Look → Print & PDF).',
		),
	),
	'0.5.2' => array(
		'date'    => '2026-10-22',
		'changes' => array(
			'Topic cards fit together with no empty space under shorter cards, still in left-to-right order.',
		),
	),
	'0.5.1' => array(
		'date'    => '2026-10-22',
		'changes' => array(
			'Brand colour wins over the theme inside the hub (no more blue hovers or blue buttons with Blocksy).',
			'Round search box with an orange button; search results and list rows turn orange on hover.',
			'Topic cards are laid out left to right.',
			'All Resources: a tab per section, a topic filter, only the columns that matter, and "Add to {section}" buttons that preset the type.',
			'Settings split into General, Sections, Membership levels, Type defaults, Look and Changelog, grouped in cards. Saving one tab no longer touches the others.',
			'Dashboard redesigned: section tiles, ranked lists, a clearer "Needs attention" panel, content by level bars.',
			'Member dashboard removed (you keep your own design).',
			'Fixed: the Dashboard and Type defaults pages crashed in 0.4.0/0.5.0.',
		),
	),
	'0.5.0' => array(
		'date'    => '2026-10-22',
		'changes' => array(
			'Templates section (/templates/): files are moved into a protected folder; members download through a checked link; downloads are counted.',
			'Videos section (/videos/): YouTube or Vimeo; the player is only shown to members who may watch.',
			'Member dashboard [nh_member_dashboard]: plan and upgrade, search across all sections, section tiles with new items, extra links, what is new, most read.',
			'Search across all sections at /knowledge/search/.',
			'Tool to move BetterDocs attachments stored on the site into protected downloads.',
			'Dashboard (admin): most downloaded, Downloads column.',
		),
	),
	'0.4.0' => array(
		'date'    => '2026-10-22',
		'changes' => array(
			'Separate sections, each with its own address, home and topics: Knowledge Hub (/knowledge/), Legal Case Insights (/legal-case-insights/), FAQ (/faq/).',
			'Case studies use their own Case Topics again (the original legal categories). Existing cases are moved automatically.',
			'Live search: results appear while typing, searching only the current section (or topic). Enter opens all results.',
			'One design everywhere: section homes, topic pages and search results share the same look; the old filter bar and tabs are gone.',
			'WordPress posts (HR News & Update) can use the same design (Settings → General).',
			'Old /knowledge/{case}/ links and v0.3 addresses redirect to the new ones.',
			'News and Regulation resource types removed (news lives in WordPress posts).',
		),
	),
	'0.3.2' => array(
		'date'    => '2026-10-22',
		'changes' => array(
			'Login required for the whole Knowledge Hub (Settings → General, on by default). Guests go to the MemberPress login page and come back afterwards.',
			'Hub kept out of search engines, sitemaps, site search and the REST API for guests.',
			'RSS feed for MailerLite works through a private key.',
			'"Public" level hidden while login is required; imported BetterDocs FAQs become Free.',
		),
	),
	'0.3.1' => array(
		'date'    => '2026-10-22',
		'changes' => array(
			'Article pages: table of contents (sticky on desktop, collapsible on mobile), reading time, full breadcrumb, brand-coloured title.',
			'Locked articles still show their table of contents as a preview, linking to the upgrade box.',
			'New hub home: hero, search, type buttons and topic cards like the old BetterDocs page.',
			'Choose an Elementor page as the hub home; shortcodes [nh_hub_search], [nh_hub_types], [nh_hub_topics], [nh_hub_latest].',
			'Topic icon and display order fields.',
			'Settings → General: hero text and image, brand colour, items per topic card.',
		),
	),
	'0.3.0' => array(
		'date'    => '2026-10-22',
		'changes' => array(
			'Import from a BetterDocs export file (XML) with preview; maps the 19 old categories to the new 16 topics.',
			'Carries over excerpts, view counts, related articles and attachments. BetterDocs FAQs become Public.',
			'"HR for SMEs" became the SME tag.',
			'New URLs: /knowledge/{type}/, /knowledge/{topic}/ and /knowledge/{type}/{topic}/. Old BetterDocs category URLs redirect.',
			'Topic pages show one section per type (articles, case studies, FAQs …).',
			'Related Resources box in the editor, with automatic suggestions by tag and topic.',
			'Dashboard: counts per type and level, most viewed, content health checks, searches with no results.',
			'View counting that works with LiteSpeed page cache.',
			'Settings split into tabs; this changelog.',
			'Resources can no longer use a slug that clashes with a type or topic page.',
		),
	),
	'0.2.0' => array(
		'date'    => '2026-10-22',
		'changes' => array(
			'Default access level per resource type (Lite for articles, cases and FAQs; Pro for videos and downloads).',
			'URLs moved to /knowledge/ so BetterDocs article links keep working.',
			'Tags.',
			'Templates work with both classic and block themes.',
		),
	),
	'0.1.0' => array(
		'date'    => '2026-10-22',
		'changes' => array(
			'First version: Resource post type, types, topics, MemberPress level access, hub listing, FAQ accordion, single pages.',
		),
	),
);
