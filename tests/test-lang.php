<?php
// Knowledge Hub 0.17.2 / Members 0.7.4 / App 0.1.4: content language and the All · EN · 中文 filter.
require __DIR__ . '/wp-stub.php';
if ( ! defined( 'YEAR_IN_SECONDS' ) ) { define( 'YEAR_IN_SECONDS', 31536000 ); }
if ( ! defined( 'COOKIEPATH' ) ) { define( 'COOKIEPATH', '/' ); define( 'COOKIE_DOMAIN', '' ); }
foreach ( array( 'is_ssl' => false, 'wp_create_nonce' => 'NONCE', 'headers_sent' => true, 'wp_doing_ajax' => false ) as $f => $v ) {
	if ( ! function_exists( $f ) ) { eval( 'function ' . $f . '() { return ' . var_export( $v, true ) . '; }' ); }
}
if ( ! function_exists( 'wp_safe_redirect' ) ) { function wp_safe_redirect( $u ) { return false; } }
if ( ! function_exists( 'wp_verify_nonce' ) ) { function wp_verify_nonce( $n ) { return 'NONCE' === $n ? 1 : false; } }
if ( ! function_exists( 'sanitize_text_field' ) ) { function sanitize_text_field( $t ) { return trim( (string) $t ); } }
if ( ! function_exists( 'get_post_meta' ) ) { function get_post_meta( $id, $k, $s = false ) { return $GLOBALS['postmeta'][ $id ][ $k ] ?? ''; } }
if ( ! function_exists( 'get_permalink' ) ) { function get_permalink( $id ) { return 'https://example.test/p/' . ( is_object( $id ) ? $id->ID : $id ) . '/'; } }
if ( ! function_exists( 'get_post_type' ) ) { function get_post_type( $id ) { return 'post'; } }
class NH_Post_Types { const CPT = 'nh_resource'; }
class NH_Display { static $s = array( 'lang_enabled' => 'zh,en', 'lang_news' => 'en', 'lang_default_view' => 'zh', 'lang_default_new' => 'zh' ); static function get( $k ) { return self::$s[ $k ] ?? ''; } }
class NH_Frontend { static function remember_cache_key( $k ) {} }
class Q { public $v = array(); function get( $k ) { return $this->v[ $k ] ?? ''; } function set( $k, $x ) { $this->v[ $k ] = $x; } function is_feed() { return false; } function is_home() { return false; } function is_singular() { return false; } function is_tax() { return false; } function is_post_type_archive() { return false; } }
require $argv[1] . '/neurohr-hub/includes/class-nh-lang.php';

$fails = 0; $n = 0;
function ok( $c, $l ) { global $fails, $n; $n++; if ( ! $c ) { $fails++; echo "FAIL: $l\n"; } }
function reset_lang() {
	foreach ( array( 'preferred' => array(), 'hidden' => array(), 'groups' => null ) as $p => $v ) {
		$r = new ReflectionProperty( 'NH_Lang', $p ); $r->setAccessible( true ); $r->setValue( null, $v );
	}
}
$GLOBALS['options']['_t_nh_lang_news'] = array( 'en', 'zh' );

// Reader's language.
$_SERVER['REQUEST_URI'] = '/hr-news/';
$GLOBALS['current'] = 7;
reset_lang();
ok( 'en' === NH_Lang::preferred(), 'member who never saved a language: English (not the 中文 default)' );
$_COOKIE['nh_lang'] = 'zh'; reset_lang();
ok( 'en' === NH_Lang::preferred( 'post' ), 'member: an old device cookie no longer overrides My account' );
$GLOBALS['usermeta'][7]['nhm_lang'] = 'zh'; reset_lang();
ok( 'zh' === NH_Lang::preferred() && 'zh' === NH_Lang::chosen(), 'member who chose 中文: 中文' );
$_GET['lang'] = 'en'; reset_lang();
ok( 'en' === NH_Lang::preferred(), '?lang= still works for that page' );
unset( $_GET['lang'] );
$GLOBALS['current'] = 0; reset_lang();
ok( 'zh' === NH_Lang::preferred(), 'visitor: device choice kept' );
unset( $_COOKIE['nh_lang'] ); reset_lang();
ok( 'zh' === NH_Lang::preferred() && 'en' === NH_Lang::preferred( 'post' ), 'visitor without a choice: Settings defaults' );
$GLOBALS['current'] = 7; reset_lang();

// Setting the language (More menu).
$u = NH_Lang::set_url( 'zh' );
ok( false !== strpos( $u, 'nh_set_lang=zh' ) && false !== strpos( $u, '_nhl=NONCE' ), 'set link for members carries a nonce' );
$GLOBALS['usermeta'][7]['nhm_lang'] = 'en';
$_GET = array( 'nh_set_lang' => 'zh', '_nhl' => 'bad' ); NH_Lang::remember_choice();
ok( 'en' === $GLOBALS['usermeta'][7]['nhm_lang'], 'bad nonce: nothing saved' );
$_GET = array( 'nh_set_lang' => 'zh', '_nhl' => 'NONCE' ); NH_Lang::remember_choice();
ok( 'zh' === $GLOBALS['usermeta'][7]['nhm_lang'], 'More menu choice saved to My account' );
$_GET = array( 'nh_set_lang' => 'xx', '_nhl' => 'NONCE' ); NH_Lang::remember_choice();
ok( 'zh' === $GLOBALS['usermeta'][7]['nhm_lang'], 'unknown language ignored' );
$_GET = array(); reset_lang();

// Filter.
ok( '' === NH_Lang::filter(), 'no ?show=: All' );
$_GET['show'] = 'en'; reset_lang();
ok( 'en' === NH_Lang::filter() && 'only-en' === NH_Lang::list_key(), '?show=en: EN only, own cache key' );
$_GET['show'] = 'fr';
ok( '' === NH_Lang::filter(), 'unknown filter: All' );
$_GET['show'] = 'zh';
$_SERVER['REQUEST_URI'] = '/hr-news/page/2/?show=zh';
ok( 'https://example.test/hr-news/' === NH_Lang::filter_url( '' ), 'All link drops filter and page' );
ok( 'https://example.test/hr-news/?show=en' === NH_Lang::filter_url( 'en' ), 'EN link' );
ok( 'https://example.test/category/laws/?show=zh' === NH_Lang::keep_filter( 'https://example.test/category/laws/' ), 'category links keep the filter' );

$html = NH_Lang::switcher( 'news' );
ok( false !== strpos( $html, 'nh-langseg' ) && false === strpos( $html, 'Language</span>' ), 'one capsule, no "Language" label' );
preg_match_all( '#<a class="nh-langseg__item[^"]*"[^>]*>([^<]+)</a>#u', $html, $m );
ok( array( 'All', 'EN', '中文' ) === $m[1], 'order All · EN · 中文 (got ' . implode( ',', $m[1] ) . ')' );
ok( 1 === substr_count( $html, 'is-active' ) && preg_match( '#is-active"[^>]*>中文#u', $html ), '中文 is the active one' );
$_GET = array(); $_SERVER['REQUEST_URI'] = '/hr-news/';
ok( preg_match( '#is-active"[^>]*>All#', NH_Lang::switcher( 'news' ) ), 'default: All active' );
$GLOBALS['options']['_t_nh_lang_news'] = array( 'en' );
ok( '' === NH_Lang::switcher( 'news' ), 'only one language in the list: no switch' );
$GLOBALS['options']['_t_nh_lang_news'] = array( 'en', 'zh' );

// Queries.
$GLOBALS['options']['_t_nh_lang_groups'] = array( 10 => array( 10 => 'en', 11 => 'zh' ) );
$_GET['show'] = 'zh'; reset_lang();
$q = new Q(); $q->set( 'post_type', 'post' );
NH_Lang::one_per_content( $q );
$mq = $q->get( 'meta_query' );
ok( is_array( $mq ) && '_nh_lang' === $mq[0]['key'] && 'zh' === $mq[0]['value'], '中文: only 中文 posts' );
ok( in_array( 10, (array) $q->get( 'post__not_in' ), true ), '中文: English version of a pair hidden' );
$_GET['show'] = 'en'; reset_lang();
$q = new Q(); $q->set( 'post_type', 'post' ); $q->set( 'meta_query', array( array( 'key' => 'x', 'value' => 1 ) ) );
NH_Lang::one_per_content( $q );
$mq = $q->get( 'meta_query' );
ok( 'AND' === $mq['relation'] && 'OR' === $mq[1]['relation'] && 'NOT EXISTS' === $mq[1][1]['compare'], 'EN: English or no language, kept with other conditions' );
$_GET = array(); reset_lang();
$q = new Q(); $q->set( 'post_type', 'post' );
NH_Lang::one_per_content( $q );
ok( '' === $q->get( 'meta_query' ) && in_array( 10, (array) $q->get( 'post__not_in' ), true ), 'All: no language limit, one version (member chose 中文)' );

// Empty state, versions bar.
ok( '' === NH_Lang::empty_state(), 'no empty-state text on All' );
$_GET['show'] = 'zh';
$e = NH_Lang::empty_state( 'news' );
ok( false !== strpos( $e, 'No 中文 news here yet' ) && false !== strpos( $e, 'See All Languages' ), 'empty state text and button' );
$_GET = array();
$GLOBALS['postmeta'][10]['_nh_lang'] = 'en'; $GLOBALS['postmeta'][11]['_nh_lang'] = 'zh';
$GLOBALS['postmeta'][10]['_nh_tr'] = 10; $GLOBALS['postmeta'][11]['_nh_tr'] = 10;

// Search with a filter: matches mapped to that language, others dropped.
$GLOBALS['postmeta'][20]['_nh_lang'] = 'en';
$_GET['show'] = 'zh'; reset_lang();
$q = new Q(); $q->set( 'nh_lang_map', true ); $q->set( 'fields', 'ids' ); $q->set( 'post_type', 'post' );
$r = NH_Lang::search_results( array( 10, 20 ), $q );
ok( array( 11 ) === $r, 'search on 中文: English match of a pair shows its 中文 version, English-only match dropped (got ' . implode( ',', $r ) . ')' );
$_GET = array(); reset_lang();
$r = NH_Lang::search_results( array( 10, 20 ), $q );
ok( array( 11, 20 ) === $r, 'search on All: both, in the reader\'s language' );

// 0.17.4: translation addresses = English address + "-zh".
$GLOBALS['PO'] = array(
	30 => (object) array( 'ID' => 30, 'post_type' => 'nh_resource', 'post_name' => 'can-an-employer-dismiss-malaysia', 'post_title' => 'Can an Employer Dismiss', 'post_status' => 'publish' ),
	31 => (object) array( 'ID' => 31, 'post_type' => 'nh_resource', 'post_name' => 'can-an-employer-dismiss-malaysia-2', 'post_title' => '雇主能否', 'post_status' => 'publish' ),
	32 => (object) array( 'ID' => 32, 'post_type' => 'nh_resource', 'post_name' => '%e9%9b%87%e4%b8%bb', 'post_title' => '雇主', 'post_status' => 'publish' ),
);
$GLOBALS['postmeta'][30] = array( '_nh_lang' => 'en', '_nh_tr' => 30 );
$GLOBALS['postmeta'][31] = array( '_nh_lang' => 'zh', '_nh_tr' => 30 );
$GLOBALS['postmeta'][32] = array( '_nh_lang' => 'zh', '_nh_tr' => 32 );
$GLOBALS['updated'] = array();
if ( ! function_exists( 'get_post' ) ) { function get_post( $p ) { return is_object( $p ) ? $p : ( $GLOBALS['PO'][ (int) $p ] ?? null ); } }
if ( ! function_exists( 'wp_update_post' ) ) { function wp_update_post( $a ) { $GLOBALS['updated'][ $a['ID'] ] = $a['post_name']; $GLOBALS['PO'][ $a['ID'] ]->post_name = $a['post_name']; return $a['ID']; } }
if ( ! function_exists( 'get_posts' ) ) { function get_posts( $a ) { $o = array(); foreach ( $GLOBALS['PO'] as $p ) { if ( in_array( $p->ID, $a['post__not_in'] ?? array(), true ) ) { continue; } if ( isset( $a['meta_key'] ) && (string) ( $GLOBALS['postmeta'][ $p->ID ][ $a['meta_key'] ] ?? '' ) !== (string) $a['meta_value'] ) { continue; } $o[] = 'ids' === ( $a['fields'] ?? '' ) ? $p->ID : $p; } return $o; } }
add_user( 7, 'm@n.my', 'Member', array( 'edit_post' ) );
ok( 'can-an-employer-dismiss-malaysia-zh' === NH_Lang::suggested_slug( 31 ), '中文 version: English address + -zh (got ' . NH_Lang::suggested_slug( 31 ) . ')' );
ok( '' === NH_Lang::suggested_slug( 30 ), 'English version: no suggestion' );
ok( '' === NH_Lang::suggested_slug( 32 ), 'not linked to an English version: no suggestion' );
$fixed = NH_Lang::fix_url( 31 );
ok( ( $GLOBALS['updated'][31] ?? '' ) === 'can-an-employer-dismiss-malaysia-zh', 'Use …-zh changes the address' );
ok( '' === NH_Lang::suggested_slug( 31 ) || 'can-an-employer-dismiss-malaysia-zh' === $GLOBALS['PO'][31]->post_name, 'after fixing: matches' );
ok( false === NH_Lang::fix_url( 31 ), 'already right: nothing to do' );
$src = file_get_contents( $argv[1] . '/neurohr-hub/includes/class-nh-lang.php' );
ok( false !== strpos( $src, "self::base_slug( \$post ) . '-' . \$lang" ), 'new 中文 version gets …-zh when created' );

// 0.17.5: "min read" counts Chinese characters.
if ( ! function_exists( 'strip_shortcodes' ) ) { function strip_shortcodes( $t ) { return $t; } }
if ( ! function_exists( 'wp_strip_all_tags' ) ) { function wp_strip_all_tags( $t ) { return strip_tags( $t ); } }
require_once $argv[1] . '/neurohr-hub/includes/class-nh-toc.php';
ok( 5 === NH_Toc::minutes_for( '<p>' . str_repeat( 'Employers must report job vacancies to PERKESO within thirty days. ', 100 ) . '</p>' ), 'English: 1000 words = 5 min' );
ok( 4 === NH_Toc::minutes_for( '<p>' . str_repeat( '马来西亚雇主须向社险机构通报职位空缺，违规最高罚款五千令吉。', 50 ) . '</p>' ), 'Chinese: about 1450 characters = 4 min (was 1)' );
ok( 1 === NH_Toc::minutes_for( '<p>雇主须向 PERKESO 通报</p>' ), 'short: 1 min' );

// Members: Content Language.
$src = file_get_contents( $argv[1] . '/neurohr-members/includes/class-nhm-account.php' );
ok( false === strpos( $src, 'Saved for later' ) && false !== strpos( $src, "'Content Language'" ), 'Preferences: new note and label' );
ok( false !== strpos( $src, 'array_search( $raw, self::languages(), true )' ), '中文 posted as its name is saved as zh' );
// App: row present.
$app = file_get_contents( $argv[1] . '/neurohr-app/includes/class-nha-app.php' );
ok( false !== strpos( $app, 'self::lang_row()' ) && false !== strpos( $app, 'NH_Lang::set_url( $code )' ), 'More sheet has Content Language' );

echo "$n language tests, $fails failed\n";
exit( $fails ? 1 : 0 );
