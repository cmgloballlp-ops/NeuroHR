<?php
// Members 0.7: Key HR Dates, recently viewed, [nhm_dashboard], [nhm_hr_dates].
require __DIR__ . '/stubs-front.php';
require __DIR__ . '/stub-extra.php';
if ( ! function_exists( 'has_nav_menu' ) ) { function has_nav_menu( $l ) { return false; } }
if ( ! function_exists( 'get_page_by_path' ) ) { function get_page_by_path( $p ) { return isset( $GLOBALS['pages_by_path'][ $p ] ) ? $GLOBALS['pages_by_path'][ $p ] : null; } }
if ( ! function_exists( 'get_post_types' ) ) { function get_post_types( $a = array() ) { return array( 'post' => 'post', 'page' => 'page', 'attachment' => 'attachment', 'nh_resource' => 'nh_resource' ); } }
if ( ! function_exists( 'get_post' ) ) { function get_post( $id ) { return isset( $GLOBALS['posts_'][ (int) $id ] ) ? $GLOBALS['posts_'][ (int) $id ] : null; } }
if ( ! function_exists( 'get_the_title' ) ) { function get_the_title( $p ) { return is_object( $p ) ? $p->post_title : ''; } }
if ( ! function_exists( 'mysql2date' ) ) { function mysql2date( $f, $d ) { return gmdate( 'c' === $f ? 'c' : $f, strtotime( $d ) ); } }
if ( ! function_exists( 'get_posts' ) ) { function get_posts( $a ) { $out = array(); foreach ( $GLOBALS['posts_'] ?? array() as $p ) { if ( 'post' === $p->post_type && isset( $GLOBALS['postmeta'][ $p->ID ]['_nh_news_effective'] ) ) { $out[] = $p; } } return $out; } }
if ( ! function_exists( 'get_post_status' ) ) { function get_post_status( $id ) { return 'publish'; } }
$W = $argv[1];
require $W . '/neurohr-members/neurohr-members.php';
NHM_Levels::ensure();
$fails = 0; $n = 0;
function ok( $c, $l ) { global $fails, $n; $n++; if ( ! $c ) { $fails++; echo "FAIL: $l\n"; } }
foreach ( array( 'nhm_dashboard', 'nhm_hr_dates', 'nh_payroll_calculator', 'nh_termination_calculator' ) as $sc ) { set_transient( 'nhm_page_with_' . md5( $sc ), 0, 60 ); }
set_transient( 'nhm_page_with_' . md5( 'nhm_hr_dates' ), 0, 60 );
$_SERVER['REQUEST_URI'] = '/dashboard/'; $_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['REMOTE_ADDR'] = '9.9.9.9';
NHM_Settings::update( array( 'page_account' => 4 ) );
add_user( 40, 'marcus@co.my', 'Marcus Lim' );
update_user_meta( 40, 'first_name', 'Marcus' );

// ---------- Dates: saving and cleaning ----------
ok( '' === NHM_Dates::save( array( 'title' => '', 'date' => '2026-12-25' ) ), 'no title: not saved' );
ok( '' === NHM_Dates::save( array( 'title' => 'X', 'repeat' => 'once', 'date' => '2026-02-30' ) ), 'impossible date: not saved' );
ok( '' === NHM_Dates::save( array( 'title' => 'X', 'repeat' => 'range', 'date' => '2026-03-05', 'end' => '2026-03-01' ) ), 'range ending before it starts: not saved' );
$xmas = NHM_Dates::save( array( 'title' => 'Christmas Day', 'type' => 'holiday', 'repeat' => 'yearly', 'date' => '2026-12-25', 'before' => 30 ) );
$epf  = NHM_Dates::save( array( 'title' => 'Pay EPF, SOCSO, EIS and PCB for {last month} Wages', 'type' => 'deadline', 'repeat' => 'monthly', 'day' => 15, 'from' => '2026-01', 'before' => 40, 'link' => '/payroll/', 'link_label' => 'Payroll Calculator' ) );
$law  = NHM_Dates::save( array( 'title' => 'New Act in Force', 'type' => 'law', 'repeat' => 'once', 'date' => '2027-02-01', 'before' => 60, 'levels' => array( 3 ) ) );
$keda = NHM_Dates::save( array( 'title' => 'Kedah Holiday', 'type' => 'holiday', 'repeat' => 'once', 'date' => '2026-12-20', 'states' => array( 'Kedah', 'Atlantis' ) ) );
$wk   = NHM_Dates::save( array( 'title' => 'Webinar Week', 'type' => 'event', 'repeat' => 'range', 'date' => '2026-12-10', 'end' => '2026-12-16', 'before' => 10 ) );
$own  = NHM_Dates::save( array( 'title' => 'Staff Party', 'type' => 'custom', 'type_label' => 'Company Event', 'repeat' => 'once', 'date' => '2026-12-31' ) );
ok( $xmas && $epf && $law && $keda && $wk && $own, 'six dates saved' );
ok( 6 === count( NHM_Dates::all() ), 'six stored' );
ok( array( 'Kedah' ) === NHM_Dates::get( $keda )['states'], 'unknown state dropped' );
ok( 'Company Event' === NHM_Dates::type_label( NHM_Dates::get( $own ) ), 'own type label' );
ok( 'Public Holiday' === NHM_Dates::type_label( NHM_Dates::get( $xmas ) ), 'built-in type label in Title Case' );

// ---------- Occurrences ----------
$d = NHM_Dates::get( $epf );
$o = NHM_Dates::occurrences( $d, '2026-12-13', '2027-03-31' );
ok( array( '2026-12-15', '2027-01-15', '2027-02-15', '2027-03-15' ) === array_column( $o, 0 ), 'monthly on the 15th' );
$d31 = NHM_Dates::clean( array( 'title' => 'x', 'repeat' => 'monthly', 'day' => 31, 'from' => '2027-01' ) );
ok( array( '2027-01-31', '2027-02-28', '2027-03-31', '2027-04-30' ) === array_column( NHM_Dates::occurrences( $d31, '2027-01-01', '2027-04-30' ), 0 ), 'day 31 = last day of short months' );
$dun = NHM_Dates::clean( array( 'title' => 'x', 'repeat' => 'monthly', 'day' => 5, 'from' => '2027-01', 'until' => '2027-02' ) );
ok( 2 === count( NHM_Dates::occurrences( $dun, '2026-01-01', '2027-12-31' ) ), 'monthly stops at "until" and starts at "from"' );
$feb = NHM_Dates::clean( array( 'title' => 'x', 'repeat' => 'yearly', 'date' => '2024-02-29' ) );
ok( array( '2025-02-28', '2026-02-28', '2027-02-28', '2028-02-29' ) === array_column( NHM_Dates::occurrences( $feb, '2025-01-01', '2028-12-31' ), 0 ), 'yearly 29 Feb → 28 Feb in other years' );
ok( array() === NHM_Dates::occurrences( NHM_Dates::get( $xmas ), '2025-01-01', '2025-12-31' ), 'yearly does not happen before its first year' );
ok( 'Pay EPF, SOCSO, EIS and PCB for December Wages' === NHM_Dates::title_for( $d, '2027-01-15' ), '{last month} filled in: ' . NHM_Dates::title_for( $d, '2027-01-15' ) );
ok( 'January' === NHM_Dates::title_for( NHM_Dates::clean( array( 'title' => '{month}' ) ), '2027-01-15' ) && '2027' === NHM_Dates::title_for( NHM_Dates::clean( array( 'title' => '{year}' ) ), '2027-01-15' ), '{month} and {year}' );
ok( '15th' === NHM_Dates::ordinal( 15 ) && '1st' === NHM_Dates::ordinal( 1 ) && '22nd' === NHM_Dates::ordinal( 22 ) && '13th' === NHM_Dates::ordinal( 13 ) && '3rd' === NHM_Dates::ordinal( 3 ), 'ordinals' );

// ---------- What a member sees ----------
$up = NHM_Dates::upcoming( 40, '2026-12-13', 60 );
$titles = array_column( $up, 'title' );
ok( in_array( 'Christmas Day', $titles, true ), 'Christmas shows (12 days ahead, shows 30 days before)' );
ok( in_array( 'Pay EPF, SOCSO, EIS and PCB for November Wages', $titles, true ) && in_array( 'Pay EPF, SOCSO, EIS and PCB for December Wages', $titles, true ), 'EPF this month and next (shows 40 days before)' );
ok( ! in_array( 'New Act in Force', $titles, true ), 'Pro-only date hidden from a Free member' );
ok( in_array( 'Kedah Holiday', $titles, true ), 'no state set: state holiday shown (with its states)' );
ok( in_array( 'Webinar Week', $titles, true ), 'range under way shows' );
ok( $up === array_values( $up ) && '2026-12-10' === $up[0]['date'] && $up[0]['days'] < 0, 'sorted by date; the range under way first' );
update_user_meta( 40, 'nhm_location', 'Kedah' );
ok( in_array( 'Kedah Holiday', array_column( NHM_Dates::upcoming( 40, '2026-12-13', 60 ), 'title' ), true ), 'Kedah member sees the Kedah holiday' );
update_user_meta( 40, 'nhm_location', 'Selangor' );
ok( ! in_array( 'Kedah Holiday', array_column( NHM_Dates::upcoming( 40, '2026-12-13', 60 ), 'title' ), true ), 'Selangor member does not' );
NHM_Members::set_plan( 40, 3, '2026-01-01', '2027-10-24' );
NHM_Members::flush( 40 );
ok( in_array( 'New Act in Force', array_column( NHM_Dates::upcoming( 40, '2026-12-13', 60 ), 'title' ), true ), 'Pro member sees the Pro-only date' );
NHM_Members::set_plan( 40, 4, '2026-01-01', '2027-10-24' ); NHM_Members::flush( 40 );
ok( in_array( 'New Act in Force', array_column( NHM_Dates::upcoming( 40, '2026-12-13', 60 ), 'title' ), true ), 'a level above Pro sees it too' );
ok( 2 === count( NHM_Dates::upcoming( 40, '2026-12-13', 60, 2 ) ), 'limit' );
$x = NHM_Dates::upcoming( 40, '2026-12-13', 60 );
foreach ( $x as $it ) { if ( 'Christmas Day' === $it['title'] ) { $c = $it; } if ( 'Webinar Week' === $it['title'] ) { $wkit = $it; } }
ok( 'in 12 days' === NHM_Dates::when_text( $c ), 'when: ' . NHM_Dates::when_text( $c ) );
ok( 0 === strpos( NHM_Dates::when_text( $wkit ), 'Now · until 16 Dec' ), 'range under way: ' . NHM_Dates::when_text( $wkit ) );
ok( 'Today' === NHM_Dates::when_text( array( 'days' => 0, 'date' => '2026-12-13', 'end' => '2026-12-13' ) ) && 'Tomorrow' === NHM_Dates::when_text( array( 'days' => 1, 'date' => '2026-12-14', 'end' => '2026-12-14' ) ), 'today / tomorrow' );
$row = NHM_Dates::row_html( $c );
ok( false !== strpos( $row, '<small>DEC</small><b>25</b>' ) && false !== strpos( $row, 'Public Holiday · Every Year · All States' ), 'row: date chip and meta' );
foreach ( $x as $it ) { if ( 0 === strpos( $it['title'], 'Pay EPF' ) ) { $e = $it; break; } }
ok( false !== strpos( NHM_Dates::row_html( $e ), 'Deadline · Every 15th · <a href="/payroll/">Payroll Calculator</a>' ), 'row: monthly deadline with link' );
ok( false !== strpos( NHM_Dates::row_html( $e ), 'nhd-date--ink' ), 'deadline row is the dark one' );

// ---------- Bulk add ----------
list( $added, $bad ) = NHM_Dates::bulk_add( "2027-01-01, New Year's Day, Public Holiday, Kedah / Kelantan / W.P. Kuala Lumpur\n31/03/2027, Submit Form E, Deadline\nnot a date, Nothing\n2027-05-01, Labour Day\n2027-06-01, Retreat, Team Day" );
ok( 4 === $added && 1 === count( $bad ), "bulk: 4 added, 1 not understood ($added)" );
$by = array(); foreach ( NHM_Dates::all() as $dd ) { $by[ $dd['title'] ] = $dd; }
ok( array( 'Kedah', 'Kelantan', 'W.P. Kuala Lumpur' ) === $by["New Year's Day"]['states'], 'bulk: states' );
ok( 'deadline' === $by['Submit Form E']['type'] && '2027-03-31' === $by['Submit Form E']['date'], 'bulk: type by name, day/month/year date' );
ok( 'holiday' === $by['Labour Day']['type'], 'bulk: default type' );
ok( 'custom' === $by['Retreat']['type'] && 'Team Day' === $by['Retreat']['type_label'], 'bulk: unknown type becomes own type' );
NHM_Dates::delete( $by['Retreat']['id'] );
ok( ! NHM_Dates::get( $by['Retreat']['id'] ), 'delete' );

// ---------- Recently viewed ----------
$GLOBALS['posts_'][101] = (object) array( 'ID' => 101, 'post_type' => 'nh_resource', 'post_status' => 'publish', 'post_title' => 'Salary Payment in Cash in Malaysia' );
$GLOBALS['posts_'][102] = (object) array( 'ID' => 102, 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Stamping of Employment Contracts' );
$GLOBALS['posts_'][103] = (object) array( 'ID' => 103, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'About' );
ok( false === NHM_Recent::record( 40, 103, 50 ), 'pages are not counted' );
ok( NHM_Recent::record( 40, 101, 40 ) && NHM_Recent::record( 40, 102, 95 ), 'two articles recorded' );
NHM_Recent::record( 40, 101, 10 );
$r = NHM_Recent::get( 40, 3 );
ok( 1 === count( $r ) && 101 === $r[0]['id'] && 40 === $r[0]['pct'], 'unfinished only; the furthest read counts (40%, not 10%)' );
ok( 2 === count( NHM_Recent::get( 40, 3, false ) ), 'all recent' );
for ( $i = 0; $i < 30; $i++ ) { $GLOBALS['posts_'][ 200 + $i ] = (object) array( 'ID' => 200 + $i, 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => "P$i" ); NHM_Recent::record( 40, 200 + $i, 5 ); }
ok( 20 === count( get_user_meta( 40, NHM_Recent::META, true ) ), 'keeps at most 20' );
delete_user_meta( 40, NHM_Recent::META );
NHM_Recent::record( 40, 101, 40 );

// ---------- Dashboard ----------
wp_set_current_user( 40 );
add_filter( 'nhm_latest_items', function ( $i, $limit ) {
	$out = array();
	for ( $k = 0; $k < 8; $k++ ) { $out[] = array( 'title' => "News $k", 'url' => "/n$k/", 'label' => 'HR Updates', 'date' => '2026-12-' . sprintf( '%02d', 12 - $k ) . ' 09:00:00', 'kind' => 'news', 'kind_label' => 'HR News' ); }
	$out[] = array( 'title' => 'Old Insight', 'url' => '/i/', 'label' => 'HR Insights', 'date' => '2026-10-01 09:00:00', 'kind' => 'knowledge', 'kind_label' => 'HR Insights' );
	return array_merge( $i, $out );
}, 10, 2 );
NHM_Settings::update( array( 'dash_contact_url' => '/contact/', 'dash_services_url' => '/services/', 'dash_consult_url' => '/book/', 'dash_support_url' => '/support/' ) );
NHM_Members::set_plan( 40, 2, '2025-10-24', '2027-10-24' ); NHM_Members::flush( 40 );
$h = NHM_Dashboard::shortcode();
ok( false !== strpos( $h, 'class="nhd-hello__title">' ) && preg_match( '/Good (Morning|Afternoon|Evening), Marcus!|Working Late, Marcus\?/', $h ), 'greeting in Title Case' );
ok( false !== strpos( $h, 'What HR Question Do You Have Today?' ) && false !== strpos( $h, '>EPF Rates</a>' ), 'search question and popular searches' );
ok( false !== strpos( $h, 'Key HR Dates' ) && false !== strpos( $h, 'Christmas Day' ), 'Key HR Dates on the dashboard' );
ok( false !== strpos( $h, 'Next 60 Days' ) && false !== strpos( $h, '>Selangor</a>' ), 'Next 60 Days and the member state chip' );
ok( preg_match( '/\d+ Days Left/', $h ) && false !== strpos( $h, 'Valid until' ), 'plan: days left' );
ok( false !== strpos( $h, 'Unlock HR Templates downloads and Video Learning with Pro.' ) && false !== strpos( $h, 'Upgrade to Pro' ), 'Lite: upgrade note and button' );
ok( false !== strpos( $h, 'Need Help With an HR Issue?' ) && false !== strpos( $h, 'Speak to a Consultant' ) && false === strpos( $h, 'Book a Consultation' ), 'Lite: Need Help card' );
ok( 1 === substr_count( $h, 'data-nhd-show="news"' ) && 1 === substr_count( $h, 'data-nhd-show="knowledge"' ), 'Latest for You tabs by section' );
ok( 5 === substr_count( $h, '<li data-type="news">' ) && false !== strpos( $h, 'data-type="knowledge" data-nhd-extra hidden' ), 'five under All; the insight kept for its tab' );
ok( false !== strpos( $h, 'Salary Payment in Cash in Malaysia' ) && false !== strpos( $h, '40%' ), 'Continue Reading' );
ok( false === strpos( $h, 'See Everything New' ), 'no link to one section on the All tab' );
ok( false !== strpos( $h, 'href="https://x.my/news/" data-nhd-for="news" hidden>See All HR News' ), '"See All HR News" for the HR News tab (shown when picked)' );
ok( false === strpos( $h, '{{' ) && false === strpos( $h, '{next}' ), 'no placeholders left' );
NHM_Members::set_plan( 40, 4, '2025-10-24', '2027-10-24' ); NHM_Members::flush( 40 );
$h = NHM_Dashboard::shortcode();
ok( false !== strpos( $h, 'Expert HR Support' ) && false !== strpos( $h, 'Book a Consultation' ) && false !== strpos( $h, '/support/' ), 'Corporate: Expert HR Support' );
NHM_Members::set_plan( 40, 1, '', '' ); NHM_Members::flush( 40 );
$h = NHM_Dashboard::shortcode();
ok( false !== strpos( $h, 'Free Account' ) && false !== strpos( $h, 'Upgrade to Lite' ) && false !== strpos( $h, 'Read every guide, legal case study and FAQ with Lite.' ), 'Free: upgrade to Lite' );
NHM_Settings::update( array( 'dash_upgrade' => array( 1 => 'Join {next} today.' ) ) );
ok( false !== strpos( NHM_Dashboard::shortcode(), 'Join Lite today.' ), 'own upgrade text per level' );
ok( 'Good Afternoon, Marcus!' === NHM_Dashboard::title_case( 'Good afternoon, Marcus!' ) && "It's Late" === NHM_Dashboard::title_case( "it's late" ), 'title case' );

// ---------- Calendar ----------
$cal = NHM_Dates::shortcode( array( 'months' => 12 ) );
ok( 12 === preg_match_all( '#<section class="nhd-cal__month"#', $cal ) && 11 === preg_match_all( '#<section class="nhd-cal__month"[^>]* hidden>#', $cal ), '12 months, only the first shown' );
ok( false !== strpos( $cal, 'data-nhd-type="holiday"' ) && false !== strpos( $cal, 'data-nhd-type="deadline"' ), 'calendar type filters' );
preg_match( '#<div class="nhd-cal__week"[^>]*>(.*?)</div>#s', $cal, $wk );
ok( isset( $wk[1] ) && 0 === strpos( strip_tags( str_replace( '</span>', '|', $wk[1] ) ), 'Sun|Mon|' ), 'weeks start on Sunday' );
$m0 = gmdate( 'Y-m' ); $first = new DateTimeImmutable( $m0 . '-01' );
preg_match( '#data-month="' . $m0 . '".*?<div class="nhd-cal__days">(.*?)<b>1</b>#s', $cal, $lead );
ok( isset( $lead[1] ) && (int) $first->format( 'w' ) === substr_count( $lead[1], 'is-out' ), 'blank days before the 1st match the weekday' );
ok( false !== strpos( $cal, 'data-day="' . gmdate( 'Y-m' ) . '-15"' ), 'a day with dates is a button' );
ok( false !== strpos( $cal, 'data-days="' ) && false !== strpos( $cal, 'nhd-cal__ev nhd-ev--ink' ), 'list rows know their days; deadline chips are dark' );
ok( false !== strpos( $cal, 'is-today' ), 'today marked' );

class NH_Blog { public static function news_url() { return 'https://x.my/news/'; } public static function label() { return 'HR News'; } }
// ---------- News with an effective date (Knowledge Hub 0.17) ----------
class NH_News { const EFFECTIVE = '_nh_news_effective'; const STATUS = '_nh_news_status'; }
$GLOBALS['posts_'][501] = (object) array( 'ID' => 501, 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Minimum Wage Order Comes Into Force' );
$GLOBALS['postmeta'][501]['_nh_news_effective'] = gmdate( 'Y-m-d', strtotime( '+20 days' ) );
$GLOBALS['posts_'][502] = (object) array( 'ID' => 502, 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'HR Conference' );
$GLOBALS['postmeta'][502]['_nh_news_effective'] = gmdate( 'Y-m-d', strtotime( '+30 days' ) );
$GLOBALS['postmeta'][502]['_nh_news_status'] = 'event';
$GLOBALS['posts_'][503] = (object) array( 'ID' => 503, 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Far Away Law' );
$GLOBALS['postmeta'][503]['_nh_news_effective'] = gmdate( 'Y-m-d', strtotime( '+200 days' ) );
wp_set_current_user( 40 );
$tday = NHM_Greeting::now( 40 )->format( 'Y-m-d' );
$up   = NHM_Dates::upcoming( 40, $tday, 60 );
$by   = array(); foreach ( $up as $it ) { $by[ $it['title'] ] = $it; }
ok( isset( $by['Minimum Wage Order Comes Into Force'] ) && 'law' === $by['Minimum Wage Order Comes Into Force']['type'] && 'Law in Force' === $by['Minimum Wage Order Comes Into Force']['type_label'], 'news with an effective date: Law in Force' );
ok( isset( $by['HR Conference'] ) && 'event' === $by['HR Conference']['type'], 'news marked Event: Event' );
ok( ! isset( $by['Far Away Law'] ), 'news outside the window not shown' );
ok( false !== strpos( NHM_Dates::row_html( $by['HR Conference'] ), 'Read the News' ), 'news row links to the news' );
ok( false !== strpos( NHM_Dates::shortcode( array( 'months' => 12 ) ), 'Far Away Law' ), 'calendar shows it in its month' );
NHM_Settings::update( array( 'dash_news_dates' => 0 ) );
ok( ! in_array( 'HR Conference', array_column( NHM_Dates::upcoming( 40, $tday, 60 ), 'title' ), true ), 'switch off: no news dates' );
NHM_Settings::update( array( 'dash_news_dates' => 1 ) );

// ---------- Quote lines, photo shape ----------
ok( NHM_Greeting::is_quote( '“Lead by example.”' ) && NHM_Greeting::is_quote( '"Haste makes waste."' ) && ! NHM_Greeting::is_quote( 'Great teams start with good HR.' ), 'quote lines recognised' );
NHM_Settings::update( array( 'greet_lines' => '“Lead by example.”' ) );
ok( false !== strpos( NHM_Dashboard::shortcode(), 'nhd-hello__line is-quote">“Lead by example.”' ), 'quote line in italics class' );
NHM_Settings::update( array( 'greet_lines' => '' ) );
ok( false !== strpos( NHM_Avatar::img( 40, 44, 'x' ), 'class="x nhm-sq"' ), 'every photo gets the squircle class' );
ok( false !== strpos( file_get_contents( $W . '/neurohr-members/assets/shell.css' ), 'img.nhm-sq' ) && false !== strpos( file_get_contents( $W . '/neurohr-members/assets/front.css' ), 'img.nhm-sq' ), 'squircle style in the member area and account pages' );
ok( false !== strpos( file_get_contents( $W . '/neurohr-members/assets/dashboard.css' ), '.nhd-plan { order: 3; }' ), 'phone order: plan before dates' );
wp_set_current_user( 0 );
ok( '' === NHM_Dashboard::shortcode() && '' === NHM_Dates::shortcode( array() ), 'nothing for visitors' );

// ---------- 0.7.2: holiday lists (the owner's 2027 list), bulk delete ----------
list( $st, $bad ) = NHM_Dates::parse_states( 'Melaka, Negeri Sembilan, Pahang, Penang, Perak, Selangor, Sabah, Sarawak, Kuala Lumpur, Labuan, Putrajaya' );
ok( 11 === count( $st ) && in_array( 'Pulau Pinang', $st, true ) && in_array( 'W.P. Kuala Lumpur', $st, true ) && in_array( 'W.P. Labuan', $st, true ) && in_array( 'W.P. Putrajaya', $st, true ) && ! $bad, 'states: Penang, Kuala Lumpur, Labuan, Putrajaya understood' );
ok( array( array(), array() ) === NHM_Dates::parse_states( 'Malaysia (all states)' ), '"Malaysia (all states)" = all states' );
list( $st, $bad ) = NHM_Dates::parse_states( 'Sabah, Labuann' );
ok( array( 'Sabah' ) === $st && array( 'Labuann' ) === $bad, 'a word that is not a state is reported' );
list( $st ) = NHM_Dates::parse_states( 'Peninsular' );
ok( 14 === count( $st ) && in_array( 'W.P. Labuan', $st, true ) && ! in_array( 'Sabah', $st, true ), 'Peninsular = 11 states + 3 federal territories' );
$tsv  = file_get_contents( __DIR__ . '/fixtures/holidays-2027.tsv' );
$rows = NHM_Dates::parse_holidays( NHM_Dates::read_text_table( $tsv ) );
ok( 50 === count( $rows ), 'pasted from Excel: 50 holidays, heading skipped (' . count( $rows ) . ')' );
ok( 50 === count( array_filter( $rows, function ( $r ) { return $r['ok']; } ) ), 'every row of the owner\'s list understood' );
ok( '2027-01-06' === $rows[1]['date'] && "Isra and Mi'raj" === $rows[1]['title'] && array( 'Kedah', 'Negeri Sembilan', 'Perlis', 'Terengganu' ) === $rows[1]['states'], 'dd/mm/yyyy, title and states read right' );
ok( array() === $rows[5]['states'] && 'Chinese New Year' === $rows[5]['title'], 'all-states holiday' );
$x = NHM_Dates::parse_holidays( NHM_Dates::read_xlsx( __DIR__ . '/fixtures/holidays-2027.xlsx' ) );
ok( 50 === count( $x ) && '2027-12-26' === $x[49]['date'] && $x[49]['ok'], 'Excel .xlsx with date numbers read the same (' . count( $x ) . ')' );
$csv = NHM_Dates::parse_holidays( NHM_Dates::read_text_table( "Date,Holiday,Region\n01/05/2027,Labour Day,\"Malaysia (all states)\"\n30/05/2027,Harvest Festival,\"Sabah, Labuan\"\nxx,Bad,Johor" ) );
ok( 3 === count( $csv ) && $csv[1]['ok'] && array( 'Sabah', 'W.P. Labuan' ) === $csv[1]['states'] && ! $csv[2]['ok'], 'CSV with quoted regions; bad date flagged' );
// Save: replace the year.
NHM_Dates::save( array( 'title' => 'Old 2027 Holiday', 'type' => 'holiday', 'repeat' => 'once', 'date' => '2027-04-04' ) );
NHM_Dates::save( array( 'title' => 'Old 2026 Holiday', 'type' => 'holiday', 'repeat' => 'once', 'date' => '2026-12-30' ) );
list( $saved, $skipped ) = NHM_Dates::save_holidays( $rows, true );
ok( 50 === $saved && 0 === $skipped, 'replace: 50 saved' );
$titles27 = array_column( NHM_Dates::holidays_of( 2027 ), 'title' );
ok( 50 === count( $titles27 ) && ! in_array( 'Old 2027 Holiday', $titles27, true ) && ! in_array( "New Year's Day", array( 'x' ), true ), 'replace removed the old 2027 holidays (' . count( $titles27 ) . ')' );
ok( in_array( 'Old 2026 Holiday', array_column( NHM_Dates::holidays_of( 2026 ), 'title' ), true ), 'other years untouched' );
ok( (bool) NHM_Dates::get( $epf ), 'other dates untouched' );
list( $saved, $skipped ) = NHM_Dates::save_holidays( $rows, false );
ok( 0 === $saved && 50 === $skipped, 'add: same date and name skipped' );
ok( in_array( 2027, NHM_Dates::holiday_years(), true ), 'years with holidays' );
$ids = array_column( array_slice( NHM_Dates::holidays_of( 2027 ), 0, 3 ), 'id' );
ok( 3 === NHM_Dates::delete_many( $ids ) && 47 === count( NHM_Dates::holidays_of( 2027 ) ), 'delete selected' );
ok( 20 === NHM_Dates::default_before( 'deadline' ) && 30 === NHM_Dates::default_before( 'holiday' ) && 60 === NHM_Dates::default_before( 'law' ), 'start showing defaults per type' );
// Long state lists are shortened on the member side.
$it = array( 'date' => '2027-10-28', 'end' => '2027-10-28', 'title' => 'Deepavali', 'type' => 'holiday', 'type_label' => 'Public Holiday', 'repeat_text' => '', 'link' => '', 'link_label' => '', 'note' => '', 'states' => $x[44]['states'], 'days' => 300 );
ok( 'Deepavali' === $x[44]['title'] && 15 === count( $x[44]['states'] ) && false !== strpos( NHM_Dates::row_html( $it ), 'Johor, Kedah, Kelantan +12 more' ), 'many states: first three + "N more"' );

echo "$n dashboard tests, $fails failed\n";
exit( $fails ? 1 : 0 );
