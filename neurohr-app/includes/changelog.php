<?php
/**
 * Version history of NeuroHR App.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'0.1.6' => array(
		'date'  => '14 Dec 2026',
		'items' => array(
			'Saved on phones (with Knowledge Hub 0.18.2): no second "Saved" title, titles use the full width, small bookmark and share buttons, filter chips scroll sideways.',
		),
	),
	'0.1.5' => array(
		'date'  => '14 Dec 2026',
		'items' => array(
			'Hub section pages on phones (with Knowledge Hub 0.18): "26 ARTICLES · UPDATED …" above the title; section chips, then search with a round button (the hint text fits), then All · EN · 中文; one big Latest card; lower topic tiles with their own icons. Sections with fewer than 6 items show a simple list.',
		),
	),
	'0.1.4' => array(
		'date'  => '14 Dec 2026',
		'items' => array(
			'More sheet: "Content Language  EN ›". Tapping it opens a small choice (English / 中文); the choice is saved to My account, so phone and computer show the same versions. Articles open in that language when they have it; menus stay in English. Needs Knowledge Hub 0.17.2 (hidden otherwise).',
		),
	),
	'0.1.3' => array(
		'date'  => '13 Dec 2026',
		'items' => array(
			'Bottom bar: Home · News · Search · Hub · More (News was Hub, Hub was Templates). News lights up on the news page, news posts and their categories; Hub on every Knowledge Hub page (articles, cases, FAQs, templates, videos, topics, Saved).',
			'Bottom bar is smaller (about 58px high instead of 72px; smaller icons and labels). The dark pill slides to the tapped tab, the tab dips when pressed, and Android phones give a short buzz (setting: Short buzz when a bottom-bar tab is tapped). Phones set to reduce motion get no animation and no buzz.',
			'Articles: the title is smaller (21px), and headings inside the article are always smaller than the title (h1 and h2 19px, h3 17px), even when the theme or pasted text makes them big.',
			'Search: "See all 42 results →" is a full-width button under the results (it was squeezed into the icon column).',
			'More sheet: Notifications is hidden until app notifications exist (setting: Show "Notifications" in the More sheet). Email preferences stay in My Account.',
			'More shortcuts: default Legal Case Studies, HR Templates, Video Learning, HR FAQs, HR Tools (/hr-tools/), Saved. Menu items without an icon get one from their address and name (e.g. templates → document, tools → tools), or an arrow; never empty. Needs NeuroHR Members 0.6.1 (icon field with preview, new icons).',
		),
	),
	'0.1.2' => array(
		'date'  => '28 Nov 2026',
		'items' => array(
			'Article pages: a thin orange line under the header shows how much has been read.',
			'Template bar: file type, and Download (or See Template with a lock for members below its plan). Needs Knowledge Hub 0.16.',
			'News lists get the app header with a back button.',
		),
	),
	'0.1.1' => array(
		'date'  => '28 Nov 2026',
		'items' => array(
			'Tables on phones: the first column no longer stays fixed; the whole table scrolls sideways, so small screens see more.',
		),
	),
	'0.1.0' => array(
		'date'  => '27 Nov 2026',
		'items' => array(
			'New plugin: the phone app moved here from NeuroHR Members 0.5 (bottom bar, search screen, More sheet, app home, install as an app). Settings are taken over.',
			'Bottom bar as a floating capsule; the open tab is a dark pill.',
			'Knowledge Hub pages on phones: header with back button, section chips, newest item, two-column topic cards, article header with Save and Share.',
			'Pages never get wider than the phone; tables scroll sideways on their own with the first column fixed.',
			'Faster page changes: instant tap feedback, loading on touch and the bottom-bar pages in the background (Chrome / Android), back button uses the browser history, fade between pages.',
		),
	),
);
