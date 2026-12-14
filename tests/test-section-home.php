<?php
// Knowledge Hub 0.18: section homes (stats line, Latest, simple list, Coming Soon, templates, icons).
// php test-section-home.php /path/to/repo [render-dir]
define( 'ABSPATH', __DIR__ . '/' );
define( 'HOUR_IN_SECONDS', 3600 ); define( 'DAY_IN_SECONDS', 86400 ); define( 'NH_HUB_URL', '/' ); define( 'NH_HUB_VERSION', 't' );
$GLOBALS['T'] = array(); $GLOBALS['can'] = true;
function __( $t ) { return $t; } function _n( $a, $b, $n ) { return 1 === $n ? $a : $b; }
function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES ); } function esc_attr( $t ) { return esc_html( $t ); } function esc_url( $t ) { return (string) $t; }
function esc_html__( $t ) { return $t; } function esc_attr__( $t ) { return $t; } function esc_html_e( $t ) { echo $t; }
function get_transient( $k ) { return $GLOBALS['T'][ $k ] ?? false; } function set_transient( $k, $v ) { $GLOBALS['T'][ $k ] = $v; }
function date_i18n( $f, $ts ) { return date( $f, $ts ); } function get_the_date( $f, $p ) { return date( $f, strtotime( $p->post_date ) ); }
function get_permalink( $p ) { return 'https://x/p/' . ( is_object( $p ) ? $p->ID : $p ) . '/'; } function get_the_title( $p ) { return ( is_object( $p ) ? $p : $GLOBALS['P'][ $p ] )->post_title; }
function get_the_terms( $p, $tax ) { return array( (object) array( 'name' => $p->topic ) ); } function is_wp_error( $x ) { return false; }
function get_post_meta( $id, $k, $s = true ) { return $GLOBALS['P'][ $id ]->meta[ $k ] ?? ''; }
function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); } function nh_hub_excerpt( $p, $n ) { return 'Short summary of the article.'; }
function is_user_logged_in() { return true; } function nh_hub_level_label( $l ) { return 'Pro'; }
function get_post_modified_time( $f, $g, $p ) { return '2026-12-13'; }
function get_posts( $a ) { return array_slice( array_values( $GLOBALS['P'] ), 0, $a['posts_per_page'] ); }
class WP_Query { public $posts; public $found_posts; function __construct( $a ) { $this->found_posts = count( $GLOBALS['P'] ); $this->posts = array_slice( array_values( $GLOBALS['P'] ), 0, 1 ); } }
class NH_Sections { static $kind = 'article'; static function get( $k ) { return array( 'label' => $GLOBALS['label'], 'type_ids' => array( 1 ), 'taxonomy' => 'nh_topic' ); } static function is_faq( $k ) { return false; } static function type_clause( $k ) { return array(); } static function visible() { return array( 'knowledge' => array( 'label' => 'HR Insights' ), 'cases' => array( 'label' => 'Legal Case Studies' ), 'videos' => array( 'label' => 'Video Learning' ) ); } }
class NH_Post_Types { const CPT = 'nh_resource'; }
class NH_Types { static function kind( $id ) { return NH_Sections::$kind; } }
class NH_Rewrite { static function url( $k, $t = '' ) { return 'https://x/' . $k . '/'; } }
class NH_Lang { static $f = ''; static function keep_filter( $u ) { return $u; } static function filter() { return self::$f; } static function badge( $id ) { return ''; } static function list_key() { return 'en'; } static function empty_state() { return '<div class="nh-empty-state--lang">No 中文</div>'; } }
class NH_Review { static function badge( $id ) { return 3 === $id ? '<span class="nh-badge-updated">Updated</span>' : ''; } }
class NH_Frontend { static function remember_cache_key( $k ) {} }
class NH_Access { static function can_view( $id ) { return $GLOBALS['can']; } static function upgrade_url( $l ) { return 'https://x/pricing/'; } static function get_post_level( $id ) { return 3; } }
class NH_Media { const COUNT_META = '_nh_downloads'; static function get_file( $id ) { $n = $GLOBALS['P'][ $id ]->meta['file'] ?? ''; return $n ? array( 'name' => $n, 'size' => 24576 ) : null; } static function has_download( $id ) { return (bool) self::get_file( $id ); } static function download_url( $id ) { return 'https://x/?nh_download=' . $id; } static function format_size( $b ) { return round( $b / 1024 ) . ' KB'; } }
require $argv[1] . '/neurohr-hub/includes/class-nh-display.php';

$fails = 0; $n = 0;
function ok( $c, $l ) { global $fails, $n; $n++; if ( ! $c ) { $fails++; echo "FAIL: $l\n"; } }
function posts( $rows ) { $GLOBALS['P'] = array(); $GLOBALS['T'] = array(); $i = 1; foreach ( $rows as $r ) { $GLOBALS['P'][ $i ] = (object) array( 'ID' => $i, 'post_title' => $r[0], 'topic' => $r[1], 'post_date' => $r[2], 'meta' => $r[3] ?? array() ); $i++; } }
$GLOBALS['label'] = 'HR Insights';

// Stats line.
posts( array_fill( 0, 26, array( 'A guide', 'Culture & Engagement', '2026-12-01 10:00:00' ) ) );
ok( '26 articles · Updated 13 Dec 2026' === NH_Display::stats_line( 'knowledge', 'Welcome to' ), 'stats instead of "Welcome to" (got ' . NH_Display::stats_line( 'knowledge', 'Welcome to' ) . ')' );
ok( '' === NH_Display::stats_line( 'knowledge', 'Our Library' ), 'own small heading kept' );
NH_Sections::$kind = 'case-study'; $GLOBALS['T'] = array();
ok( 0 === strpos( NH_Display::stats_line( 'cases', '' ), '26 cases' ), 'cases unit' );
NH_Sections::$kind = 'article';

// Icons by topic name.
ok( false !== strpos( NH_Display::guess_topic_icon( 'Culture & Engagement' ), 'circle cx="9"' ), 'Culture → people icon' );
ok( false !== strpos( NH_Display::guess_topic_icon( 'Employment Contracts' ), 'M14 3H7' ), 'Contracts → document icon' );
ok( false !== strpos( NH_Display::guess_topic_icon( 'Dismissal Cases' ), 'M10 16l-4-4' ), 'Dismissal → exit icon' );
ok( '' === NH_Display::guess_topic_icon( 'Miscellaneous' ), 'unknown → default book' );

// Latest: 3 cards.
$h = NH_Display::latest_cards( 'knowledge' );
ok( 3 === substr_count( $h, 'nh-latest3__card' ) && false !== strpos( $h, 'See all 26' ) && false !== strpos( $h, 'href="#nh-browse"' ), 'Latest: 3 cards, See all jumps to topics' );
ok( false !== strpos( $h, 'nh-imeta__cat">Culture &amp; Engagement' ) && false !== strpos( $h, '1 Dec 2026' ), 'card: category · date with year' );

// Fewer than 6: list.
posts( array( array( 'Can an Employer Dismiss a Long-Serving Employee?', 'Misconduct', '2026-12-13 10:00:00' ), array( 'Probationer Due to Cancer', 'Dismissal', '2026-11-28 10:00:00' ), array( 'Terminate After Two Days', 'Dismissal', '2026-11-10 10:00:00' ) ) );
$GLOBALS['label'] = 'Legal Case Studies';
$h = NH_Display::section_list( 'cases' );
ok( 3 === substr_count( $h, 'class="nh-seclist__row"' ) && false !== strpos( $h, 'All Legal Case Studies' ) && false !== strpos( $h, 'nh-badge-updated' ), 'list of all cases with badges' );
$legal = $h;

// Templates: file type, size, downloads, View + Download; lock without access.
NH_Sections::$kind = 'download'; $GLOBALS['label'] = 'HR Templates';
posts( array( array( 'Letter of Absence from Work', 'Discipline & Conduct', '2026-11-17 10:00:00', array( 'file' => 'absence.docx', '_nh_downloads' => 18 ) ), array( 'Employee Handbook Checklist', 'HR Strategy', '2026-11-02 10:00:00', array( 'file' => 'handbook.pdf', '_nh_downloads' => 9 ) ), array( 'Leave Tracker 2027', 'Leave', '2026-10-20 10:00:00', array( 'file' => 'leave.xlsx' ) ) ) );
$h = NH_Display::section_list( 'templates' );
ok( false !== strpos( $h, 'nh-fbadge--docx">DOCX' ) && false !== strpos( $h, 'nh-fbadge--pdf">PDF' ) && false !== strpos( $h, 'nh-fbadge--xlsx">XLSX' ), 'file types' );
ok( false !== strpos( $h, '24 KB · 18 downloads' ) && 3 === substr_count( $h, '>View<' ) && 3 === substr_count( $h, 'nh_download=' ), 'size, downloads, View and Download' );
$tpl = $h;
$GLOBALS['can'] = false;
$h = NH_Display::section_list( 'templates' );
ok( false === strpos( $h, 'nh_download=' ) && 3 === substr_count( $h, 'https://x/pricing/' ), 'no access: Upgrade instead of Download' );
$GLOBALS['can'] = true;

// Empty: Coming Soon with other sections; with a language filter: the filter's empty state.
NH_Sections::$kind = 'video'; $GLOBALS['label'] = 'Video Learning';
posts( array() );
$h = NH_Display::section_list( 'videos' );
ok( false !== strpos( $h, 'Video Learning Coming Soon' ), 'Coming Soon' );
NH_Lang::$f = 'zh';
ok( false !== strpos( NH_Display::section_list( 'videos' ), 'No 中文' ), 'filter on: language empty state' );
NH_Lang::$f = '';

echo "$n section-home tests, $fails failed\n";

if ( ! empty( $argv[2] ) ) { // Pages for a visual check.
	$css  = file_get_contents( $argv[1] . '/neurohr-hub/assets/hub.css' );
	$app  = file_get_contents( $argv[1] . '/neurohr-app/assets/app.css' );
	NH_Sections::$kind = 'article'; $GLOBALS['label'] = 'HR Insights';
	posts( array( array( 'Stamp Duty for HR Documents in Malaysia: What Employers Must Get Right', 'Employment Contracts', '2026-12-13 10:00:00' ), array( 'How to Create a Code of Conduct: A Practical Guide for SMEs', 'Discipline & Conduct', '2026-12-02 10:00:00' ), array( '10 Low-Cost Ways to Boost Employee Engagement', 'Culture & Engagement', '2026-11-18 10:00:00' ) ) );
	$GLOBALS['T'] = array( 'nh_sec_stats_knowledge_en' => array( 'count' => 26, 'updated' => '2026-12-13' ) );
	$hero = '<section class="nh-hero"><div class="nh-hero__text"><p class="nh-hero__eyebrow nh-hero__eyebrow--stats"><span class="nh-hero__dot"></span>' . NH_Display::stats_line( 'knowledge', 'Welcome to' ) . '</p><h1 class="nh-hero__title">HR Insights</h1><p class="nh-hero__intro">Practical HR guides, compliance tips and trend insights for Malaysian SMEs.</p></div></section>';
	$chips = '<nav class="nh-appchips"><a class="is-on">HR Insights</a><a>Legal Case Studies</a><a>HR FAQs</a></nav>';
	$search = '<div class="nh-section-home__search"><form class="nh-searchbox"><svg class="nh-searchbox__icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><input type="search" placeholder="Search HR Insights…"><button class="nh-searchbox__btn">Search</button></form><nav class="nh-langseg is-ready"><span class="nh-langseg__pill" style="width:52px;transform:translateX(0)"></span><a class="nh-langseg__item is-active">All</a><a class="nh-langseg__item">EN</a><a class="nh-langseg__item">中文</a></nav></div>';
	$feature = '<a class="nh-appfeature"><span class="nh-appfeature__k">Latest</span><span class="nh-appfeature__t">Stamp Duty for HR Documents in Malaysia</span><span class="nh-appfeature__s">Employment Contracts · 4 min read</span></a>';
	$cards = '';
	foreach ( array( array( 'Culture & Engagement', 6 ), array( 'Employment Contracts', 3 ), array( 'HR Strategy & Function', 5 ), array( 'Discipline & Conduct', 2 ), array( 'Employment Law & Compliance', 7 ), array( 'HR Tech & Analytics', 2 ) ) as $t ) {
		$li = ''; for ( $i = 0; $i < min( 5, $t[1] ); $i++ ) { $li .= '<li><a href="#">An article about ' . strtolower( $t[0] ) . ' number ' . ( $i + 1 ) . '</a></li>'; }
		$cards .= '<section class="nh-topic-card"><header class="nh-topic-card__head"><span class="nh-topic-card__icon">' . ( NH_Display::guess_topic_icon( $t[0] ) ?: '📘' ) . '</span><h2 class="nh-topic-card__title"><a href="#">' . esc_html( $t[0] ) . '</a></h2><span class="nh-topic-card__count">' . $t[1] . '</span></header><ul class="nh-topic-card__list">' . $li . '</ul></section>';
	}
	$body = $hero . $chips . $search . $feature . NH_Display::latest_cards( 'knowledge' ) . '<div class="nh-sechead" id="nh-browse"><h2>Browse by Topic</h2></div><div class="nh-topics-grid" style="--nh-cols:3">' . $cards . '</div>';
	$root = ':root{--nh-primary:#f2711c;--nh-primary-dark:#c2510c;--nh-primary-soft:#fdf0e6;--nh-primary-ink:#fff;--nh-ink:#1d2330;--nh-text:#3b4252;--nh-muted:#6b7280;--nh-line:#eee8e1;--nh-radius:16px;--nh-shadow:0 6px 20px rgba(0,0,0,.05);--nha-ink:#1d2330;--nha-mut:#7a808b;--nha-o:#f2711c;--nha-os:#fdf0e6}body{margin:0;background:#f6f3ef;font-family:system-ui,sans-serif}.nh-wrap{max-width:1200px;margin:0 auto;padding:40px 32px}';
	foreach ( array( 'desk' => '', 'phone' => 'nha-app' ) as $name => $cls ) {
		$x = '<!doctype html><meta charset=utf-8><meta name=viewport content="width=device-width"><style>' . $root . $css . $app . '</style><body class="' . $cls . '"><main class="nh-hub nh-section-home"><div class="nh-wrap">';
		file_put_contents( "$argv[2]/insights-$name.html", $x . $body . '</div></main>' );
		file_put_contents( "$argv[2]/templates-$name.html", $x . str_replace( 'HR Insights', 'HR Templates', $hero . $chips ) . $tpl . '</div></main>' );
		file_put_contents( "$argv[2]/legal-$name.html", $x . str_replace( 'HR Insights', 'Legal Case Studies', $hero . $chips . $search ) . $legal . '</div></main>' );
	}
}
exit( $fails ? 1 : 0 );
