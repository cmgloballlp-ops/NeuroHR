<?php
// Knowledge Hub 0.17.3: Related News / More News under a news post.
define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['today'] = '2026-12-14';
function __( $t ) { return $t; }
function _n( $a, $b, $n ) { return 1 === $n ? $a : $b; }
function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES ); }
function esc_attr( $t ) { return esc_html( $t ); }
function esc_url( $t ) { return (string) $t; }
function esc_html__( $t ) { return $t; }
function esc_html_e( $t ) { echo $t; }
function esc_attr__( $t ) { return $t; }
function get_option( $k ) { return 'default_category' === $k ? 1 : ''; }
function current_time( $f ) { return 'Y-m-d' === $f ? $GLOBALS['today'] : $GLOBALS['today'] . ' 10:00:00'; }
function get_post( $p ) { return is_object( $p ) ? $p : ( $GLOBALS['P'][ $p ] ?? null ); }
function get_post_status( $id ) { return 'publish'; }
function get_post_type( $id ) { return 'post'; }
function get_post_meta( $id, $k, $s = true ) { return $GLOBALS['M'][ $id ][ $k ] ?? ''; }
function wp_get_post_categories( $id ) { return $GLOBALS['P'][ $id ]->cats; }
function wp_get_post_tags( $id, $a ) { return $GLOBALS['P'][ $id ]->tags; }
function get_the_category( $id ) { $o = array(); foreach ( $GLOBALS['P'][ $id ]->cats as $c ) { $o[] = (object) array( 'term_id' => $c, 'name' => $GLOBALS['C'][ $c ] ); } return $o; }
function get_category_link( $c ) { return 'https://x/category/' . $c->term_id . '/'; }
function get_permalink( $p ) { return 'https://x/p/' . get_post( $p )->ID . '/'; }
function get_the_title( $p ) { return get_post( $p )->post_title; }
function get_the_date( $f, $p ) { return date( $f, strtotime( get_post( $p )->post_date ) ); }
function wp_list_pluck( $a, $k ) { return array_map( function ( $x ) use ( $k ) { return $x->$k; }, $a ); }
function nh_hub_excerpt( $p, $n ) { return 'Excerpt'; }
function date_i18n( $f, $ts ) { return date( $f, $ts ); }
function get_posts( $a ) {
	$out = array();
	foreach ( $GLOBALS['P'] as $p ) {
		if ( in_array( $p->ID, $a['post__not_in'] ?? array(), true ) ) { continue; }
		if ( isset( $a['tag__in'] ) && ! array_intersect( $a['tag__in'], $p->tags ) ) { continue; }
		if ( isset( $a['category__in'] ) && ! array_intersect( $a['category__in'], $p->cats ) ) { continue; }
		if ( isset( $a['date_query'] ) && $p->post_date < '2025-12-14' ) { continue; }
		$out[] = $p;
	}
	usort( $out, function ( $x, $y ) { return strcmp( $y->post_date, $x->post_date ); } );
	return array_slice( $out, 0, $a['posts_per_page'] );
}
class NH_Lang { static function siblings( $id ) { return $GLOBALS['SIB'][ $id ] ?? array(); } }
class NH_Blog_Base {}
require $argv[1] . '/neurohr-hub/includes/class-nh-news.php';
require $argv[1] . '/neurohr-hub/includes/class-nh-blog.php';

$fails = 0; $n = 0;
function ok( $c, $l ) { global $fails, $n; $n++; if ( ! $c ) { $fails++; echo "FAIL: $l\n"; } }
function post( $id, $title, $date, $cats, $tags = array() ) { $GLOBALS['P'][ $id ] = (object) array( 'ID' => $id, 'post_title' => $title, 'post_date' => $date, 'cats' => $cats, 'tags' => $tags ); }
$GLOBALS['C'] = array( 1 => 'Uncategorized', 2 => 'Employment Laws', 3 => 'Public Holidays', 4 => 'HR News' );

post( 10, 'PERKESO vacancies (EN)', '2026-12-13 09:00:00', array( 2 ), array( 50 ) );
post( 11, 'PERKESO 中文', '2026-12-13 09:00:00', array( 2 ), array( 50 ) );
post( 12, 'HR Updates 2027', '2026-12-12 09:00:00', array( 4 ) );
post( 13, 'EIS amendment', '2026-11-01 09:00:00', array( 2 ), array( 50 ) );
post( 14, 'Gig Workers Act', '2026-10-01 09:00:00', array( 2 ) );
post( 15, 'Kedah holiday', '2026-03-16 09:00:00', array( 3 ) );
post( 16, 'Old bullying law', '2026-02-01 09:00:00', array( 2 ) );
post( 17, 'Anti-bullying update', '2026-06-01 09:00:00', array( 2 ) );
post( 18, 'Minimum wage 2024', '2024-12-01 09:00:00', array( 1 ) );
$GLOBALS['SIB'][10] = array( 11 );
$GLOBALS['M'][16]['_nh_newer'] = 17;
$GLOBALS['M'][15]['_nh_news_effective'] = '2026-03-23';
$GLOBALS['M'][15]['_nh_news_status'] = 'event';
$GLOBALS['M'][13]['_nh_news_effective'] = '2026-01-01';
$GLOBALS['M'][13]['_nh_news_status'] = 'coming';
$GLOBALS['M'][14]['_nh_news_effective'] = '2027-01-02';
$GLOBALS['M'][14]['_nh_news_status'] = 'coming';

$r   = NH_Blog::more_news( 10, 4 );
$ids = wp_list_pluck( $r['posts'], 'ID' );
ok( $r['related'], 'related found → "Related News"' );
ok( 13 === $ids[0], 'same tag first (got ' . implode( ',', $ids ) . ')' );
ok( ! in_array( 11, $ids, true ), 'other language of this post skipped' );
ok( ! in_array( 16, $ids, true ), 'post with a newer update skipped' );
ok( ! in_array( 15, $ids, true ), 'holiday long past skipped' );
ok( array( 13, 14, 17, 12 ) === $ids, 'same category next, then filled with newest (got ' . implode( ',', $ids ) . ')' );

$r = NH_Blog::more_news( 18, 4 ); // Only "Uncategorized": nothing related.
ok( ! $r['related'] && 4 === count( $r['posts'] ), 'nothing related → "More News", filled with newest of 12 months' );
ok( ! in_array( 18, wp_list_pluck( $r['posts'], 'ID' ), true ), 'not itself' );

ok( false !== strpos( NH_Blog::see_all_link( 10 ), 'See All Employment Laws News' ), 'See All {category} News' );
ok( false !== strpos( NH_Blog::see_all_link( 12 ), '>See All HR News <' ), 'category that already says News: no "News News"' );

ob_start(); NH_Blog::render_more_row( 14 ); $h = ob_get_clean();
ok( false !== strpos( $h, 'Employment Laws</span>' ) && false !== strpos( $h, '1 Oct 2026' ), 'kicker: category · date with year' );
ok( false !== strpos( $h, 'nh-news-chip--coming' ) && false !== strpos( $h, 'Coming into force' ), 'status tag on the row' );
$GLOBALS['today'] = '2027-01-05';
ob_start(); NH_Blog::render_more_row( 14 ); $h = ob_get_clean();
ok( false !== strpos( $h, 'nh-news-chip--inforce' ), 'turns In force after the date' );

$css = file_get_contents( $argv[1] . '/neurohr-hub/assets/hub.css' );
ok( false !== strpos( $css, '.nh-hub a.nh-mrow:nth-child(n+4) { display: none; }' ), 'phones show 3' );

echo "$n more-news tests, $fails failed\n";
exit( $fails ? 1 : 0 );
