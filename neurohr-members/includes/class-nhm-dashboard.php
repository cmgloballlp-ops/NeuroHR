<?php
/**
 * The member Dashboard: [nhm_dashboard] on the Dashboard page.
 *
 * Greeting · big search with popular searches · Key HR Dates · plan card · expert help ·
 * Latest for You (tabs by section) · Continue Reading · HR Tools.
 * One page for computers and phones (one column on phones; NeuroHR App's bottom bar stays).
 * Settings: Members → Settings → Dashboard. Dates: Members → Key HR Dates.
 * HR Tools: Appearance → Menus, location "Dashboard: HR Tools" (icon and description per item).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NHM_Dashboard {

	public static function init() {
		add_shortcode( 'nhm_dashboard', array( __CLASS__, 'shortcode' ) );
		add_action( 'after_setup_theme', array( __CLASS__, 'menus' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ) );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'nhm_app_is_home', array( __CLASS__, 'not_app_home' ) );
	}

	public static function menus() {
		register_nav_menus( array( 'nhm_dash_tools' => __( 'Dashboard: HR Tools', 'neurohr-members' ) ) );
	}

	/** The page being shown holds [nhm_dashboard] (or [nhm_hr_dates] with $or_dates). */
	public static function on_page( $or_dates = false ) {
		if ( ! is_singular() ) {
			return false;
		}
		$post = get_post( get_queried_object_id() );
		if ( ! $post ) {
			return false;
		}
		$text = (string) $post->post_content . (string) get_post_meta( $post->ID, '_elementor_data', true );
		return false !== strpos( $text, '[nhm_dashboard' ) || ( $or_dates && false !== strpos( $text, '[nhm_hr_dates' ) );
	}

	public static function body_class( $classes ) {
		if ( is_user_logged_in() && self::on_page() ) {
			$classes[] = 'nhm-dash-page'; // The top bar's search hides: the Dashboard has its own.
		}
		return $classes;
	}

	/** NeuroHR App: no old app home on top of the new Dashboard. */
	public static function not_app_home( $is ) {
		return self::on_page() ? false : $is;
	}

	public static function maybe_enqueue() {
		if ( is_user_logged_in() && self::on_page( true ) ) {
			self::enqueue();
		}
	}

	public static function enqueue() {
		wp_enqueue_style( 'nhm-dashboard', NHM_URL . 'assets/dashboard.css', array(), NHM_VERSION );
		wp_add_inline_style( 'nhm-dashboard', '.nhd{--nhd-o:' . NHM_Settings::brand() . ';}' );
		wp_enqueue_script( 'nhm-dashboard', NHM_URL . 'assets/dashboard.js', array(), NHM_VERSION, true );
	}

	/* ---------- Settings helpers ---------- */

	public static function popular() {
		$lines = preg_split( '/\r\n|\r|\n|,/', (string) NHM_Settings::get( 'dash_popular' ) );
		return array_values( array_filter( array_map( 'trim', $lines ), 'strlen' ) );
	}

	/** The lowest level that gets Expert HR Support (1-on-1 consultation, support center). */
	public static function expert_level() {
		$id = (int) NHM_Settings::get( 'dash_expert_level' );
		if ( $id && NHM_Levels::get( $id ) ) {
			return $id;
		}
		$corp = NHM_Levels::resolve( 'corporate' );
		$top  = NHM_Levels::top();
		return $corp ? (int) $corp['id'] : (int) $top['id'];
	}

	/** Text under the plan for members of $level_id (what the next plan adds). */
	public static function upgrade_note( $level_id ) {
		$all = (array) NHM_Settings::get( 'dash_upgrade' );
		if ( isset( $all[ $level_id ] ) && '' !== trim( (string) $all[ $level_id ] ) ) {
			return (string) $all[ $level_id ];
		}
		return self::default_note( $level_id );
	}

	public static function default_note( $level_id ) {
		$next = NHM_Levels::next_up( $level_id );
		if ( ! $next ) {
			return '';
		}
		$rank = (int) NHM_Levels::rank( $level_id );
		if ( $rank <= (int) NHM_Levels::rank( NHM_Levels::base_id() ) ) {
			return __( 'Read every guide, legal case study and FAQ with {next}.', 'neurohr-members' );
		}
		if ( (int) NHM_Levels::rank( $next ) >= (int) NHM_Levels::rank( self::expert_level() ) ) {
			return __( 'Get staff logins and expert HR support with {next}.', 'neurohr-members' );
		}
		return __( 'Unlock HR Templates downloads and Video Learning with {next}.', 'neurohr-members' );
	}

	public static function title_case( $s ) {
		return preg_replace_callback(
			'/(?<![\p{L}\p{N}\'’])(\p{Ll})(\p{L}*)/u',
			function ( $m ) {
				$small = array( 'a', 'an', 'and', 'as', 'at', 'but', 'by', 'for', 'in', 'of', 'on', 'or', 'the', 'to', 'with' );
				return in_array( $m[0], $small, true ) ? $m[0] : mb_strtoupper( $m[1] ) . $m[2];
			},
			(string) $s
		);
	}

	/* ---------- The page ---------- */

	public static function shortcode() {
		$uid = get_current_user_id();
		if ( ! $uid ) {
			return '';
		}
		self::enqueue();
		$h  = '<div class="nhd" data-nhd>';
		$h .= self::hello( $uid );
		$h .= self::search();
		$h .= '<div class="nhd-row"><div class="nhd-col nhd-col--wide">' . self::dates( $uid ) . '</div><div class="nhd-col nhd-stack">' . self::plan( $uid ) . self::expert( $uid ) . '</div></div>';
		$h .= '<div class="nhd-row"><div class="nhd-col nhd-col--wide">' . self::latest() . '</div><div class="nhd-col">' . self::reading( $uid ) . '</div></div>';
		$h .= self::tools();
		return $h . '</div>';
	}

	private static function hello( $uid ) {
		$now = NHM_Greeting::now( $uid );
		$h   = '<header class="nhd-hello"><div><p class="nhd-hello__date">' . esc_html( wp_date( 'l, j F Y', $now->getTimestamp(), NHM_Greeting::timezone( $uid ) ) ) . '</p>';
		$h  .= '<h1 class="nhd-hello__title">' . esc_html( self::title_case( NHM_Greeting::greeting( $uid ) ) ) . '</h1>';
		$line = NHM_Greeting::line( $uid );
		$h   .= '<p class="nhd-hello__line' . ( NHM_Greeting::is_quote( $line ) ? ' is-quote' : '' ) . '">' . esc_html( $line ) . '</p></div>';
		$h  .= '<a class="nhd-hello__me" href="' . esc_url( nhm_account_url() ) . '" aria-label="' . esc_attr__( 'My Account', 'neurohr-members' ) . '">' . NHM_Avatar::img( $uid, 44, 'nhd-hello__avatar' ) . '</a></header>';
		return $h;
	}

	private static function search() {
		list( $action, $name ) = NHM_Shell::search_target();
		$live  = NHM_Shell::live_search() && 'q' === $name;
		$label = (string) NHM_Settings::get( 'dash_question' );
		if ( $live ) {
			NH_Search::enqueue();
		}
		$h  = '<section class="nhd-search"><form class="nhd-search__form" role="search" method="get" action="' . esc_url( $action ) . '"' . ( $live ? ' data-nh-live data-section="all" data-topic="0"' : '' ) . '>';
		$h .= '<label class="nhd-search__q" for="nhd-q">' . esc_html( $label ) . '</label>';
		$h .= '<div class="nhd-search__box">' . NHM_Shell::icon( 'search' ) . '<input id="nhd-q" type="search" name="' . esc_attr( $name ) . '" placeholder="' . esc_attr( (string) NHM_Settings::get( 'shell_search' ) ) . '"' . ( $live ? ' autocomplete="off" role="combobox" aria-expanded="false" aria-autocomplete="list" aria-controls="nhs-live-dash"' : '' ) . '>';
		$h .= '<button type="submit">' . esc_html__( 'Search', 'neurohr-members' ) . '</button>';
		$h .= $live ? '<div class="nh-live nhs-live nhd-live" id="nhs-live-dash" role="listbox" hidden></div>' : '';
		$h .= '</div></form>';
		$pop = self::popular();
		if ( $pop ) {
			$h .= '<p class="nhd-search__pop"><span>' . esc_html__( 'Popular:', 'neurohr-members' ) . '</span>';
			foreach ( $pop as $p ) {
				$h .= '<a href="' . esc_url( add_query_arg( $name, rawurlencode( $p ), $action ) ) . '">' . esc_html( $p ) . '</a>';
			}
			$h .= '</p>';
		}
		return $h . '</section>';
	}

	private static function dates( $uid ) {
		$days  = max( 7, (int) NHM_Settings::get( 'dash_days' ) );
		$today = NHM_Greeting::now( $uid )->format( 'Y-m-d' );
		$items = NHM_Dates::upcoming( $uid, $today, $days, max( 1, (int) NHM_Settings::get( 'dash_max' ) ) );
		$state = NHM_Dates::user_state( $uid );
		$cal   = NHM_Shell::page_with( 'nhm_hr_dates' );
		$h     = '<section class="nhd-card nhd-dates-card"><div class="nhd-card__head"><h2>' . esc_html__( 'Key HR Dates', 'neurohr-members' ) . '</h2><span class="nhd-tags">';
		/* translators: %d: number of days */
		$h .= '<span class="nhd-tag is-on">' . esc_html( sprintf( __( 'Next %d Days', 'neurohr-members' ), $days ) ) . '</span>';
		$h .= '' !== $state ? '<a class="nhd-tag" href="' . esc_url( add_query_arg( 'tab', 'profile', nhm_account_url() ) ) . '" title="' . esc_attr__( 'Change your state in your Profile', 'neurohr-members' ) . '">' . esc_html( $state ) . '</a>' : '';
		$h .= '</span></div>';
		if ( $items ) {
			$h .= '<ul class="nhd-dates">';
			foreach ( $items as $it ) {
				$h .= NHM_Dates::row_html( $it );
			}
			$h .= '</ul>';
		} else {
			$h .= '<p class="nhd-empty">' . esc_html__( 'Nothing due in the coming weeks.', 'neurohr-members' ) . '</p>';
		}
		$h .= NHM_Dates::state_hint( $uid );
		$h .= $cal ? '<a class="nhd-more" href="' . esc_url( $cal ) . '">' . esc_html__( 'See the Full Calendar', 'neurohr-members' ) . ' →</a>' : '';
		return $h . '</section>';
	}

	private static function plan( $uid ) {
		$m       = NHM_Members::membership( $uid );
		$account = (string) nhm_account_url();
		$billing = $account ? add_query_arg( 'tab', 'billing', $account ) : '';
		$days    = $m['days_left'];
		$h       = '<section class="nhd-card nhd-plan"><div class="nhd-card__head"><span class="nhd-kicker">' . esc_html__( 'Your Plan', 'neurohr-members' ) . '</span><span class="nhd-pill">' . esc_html( $m['name'] ) . '</span></div>';
		if ( null !== $days && $m['expiry'] ) {
			/* translators: %d: days */
			$h    .= '<p class="nhd-plan__big">' . esc_html( sprintf( _n( '%d Day Left', '%d Days Left', $days, 'neurohr-members' ), $days ) ) . '</p>';
			$total = self::term_days( $m );
			$h    .= '<span class="nhd-bar" aria-hidden="true"><i style="width:' . esc_attr( (string) max( 2, min( 100, round( $days / $total * 100 ) ) ) ) . '%"></i></span>';
			/* translators: %s: date */
			$h .= '<p class="nhd-plan__sub">' . esc_html( sprintf( __( 'Valid until %s', 'neurohr-members' ), NHM_Emails::format_date( $m['expiry'] ) ) ) . '</p>';
		} else {
			$h .= '<p class="nhd-plan__big">' . esc_html( (int) $m['level'] === (int) NHM_Levels::base_id() ? __( 'Free Account', 'neurohr-members' ) : __( 'No End Date', 'neurohr-members' ) ) . '</p>';
		}
		$company = $m['company_id'] ? NHM_Companies::get( $m['company_id'] ) : null;
		if ( 'company' === $m['source'] && $company ) {
			return $h . '<p class="nhd-plan__sub">' . esc_html( $company['name'] ) . '</p></section>'; // The company's contact renews and upgrades.
		}
		if ( NHM_Renew::is_on( $uid ) ) {
			$h .= '<p class="nhd-plan__sub">' . esc_html__( 'Auto-renew on', 'neurohr-members' ) . '</p>';
		} elseif ( null !== $days && $days <= 30 && 'personal' === $m['source'] ) {
			return $h . '<a class="nhd-btn" href="' . esc_url( $billing ? $billing : $account ) . '">' . esc_html__( 'Renew Now', 'neurohr-members' ) . '</a></section>';
		}
		$next = NHM_Levels::next_up( $m['level'] );
		$note = $next ? str_replace( '{next}', NHM_Levels::name( $next ), self::upgrade_note( (int) $m['level'] ) ) : '';
		if ( $next ) {
			$h .= '' !== $note ? '<p class="nhd-plan__note">' . esc_html( $note ) . '</p>' : '';
			/* translators: %s: plan name */
			$h .= '<a class="nhd-btn" href="' . esc_url( nhm_upgrade_url( $m['level'] ) ) . '">' . esc_html( sprintf( __( 'Upgrade to %s', 'neurohr-members' ), NHM_Levels::name( $next ) ) ) . '</a>';
		}
		return $h . '</section>';
	}

	private static function term_days( array $m ) {
		$p = $m['personal'];
		if ( 'personal' === $m['source'] && $p && $p['start'] && $p['expiry'] ) {
			return max( 1, (int) round( ( strtotime( $p['expiry'] ) - strtotime( $p['start'] ) ) / DAY_IN_SECONDS ) );
		}
		if ( 'company' === $m['source'] && $m['company_id'] ) {
			$c = NHM_Companies::get( $m['company_id'] );
			if ( $c && ! empty( $c['start_date'] ) && $m['expiry'] ) {
				return max( 1, (int) round( ( strtotime( $m['expiry'] ) - strtotime( $c['start_date'] ) ) / DAY_IN_SECONDS ) );
			}
		}
		return 365;
	}

	private static function expert( $uid ) {
		$is_expert = (int) nhm_user_rank( $uid ) >= (int) NHM_Levels::rank( self::expert_level() );
		$links     = array();
		if ( $is_expert ) {
			$title = __( 'Expert HR Support', 'neurohr-members' );
			$text  = __( 'Book your 1-to-1 HR advisory session or ask our support team.', 'neurohr-members' );
			$links = array( array( NHM_Settings::get( 'dash_consult_url' ), __( 'Book a Consultation', 'neurohr-members' ) ), array( NHM_Settings::get( 'dash_support_url' ), __( 'Support Center', 'neurohr-members' ) ) );
		} else {
			$title = __( 'Need Help With an HR Issue?', 'neurohr-members' );
			$text  = __( 'Get practical guidance from an HR consultant.', 'neurohr-members' );
			$links = array( array( NHM_Settings::get( 'dash_contact_url' ), __( 'Speak to a Consultant', 'neurohr-members' ) ), array( NHM_Settings::get( 'dash_services_url' ), __( 'HR Services', 'neurohr-members' ) ) );
		}
		$btns = '';
		foreach ( $links as $i => $l ) {
			if ( '' !== (string) $l[0] ) {
				$btns .= '<a class="nhd-btn' . ( $i ? ' nhd-btn--light' : ' nhd-btn--ink' ) . '" href="' . esc_url( self::abs_url( $l[0] ) ) . '">' . esc_html( $l[1] ) . '</a>';
			}
		}
		if ( '' === $btns ) {
			return '';
		}
		return '<section class="nhd-card nhd-help"><h2>' . esc_html( $title ) . '</h2><p>' . esc_html( $text ) . '</p><p class="nhd-btns">' . $btns . '</p></section>';
	}

	/** "/services/" → full address. */
	public static function abs_url( $url ) {
		$url = trim( (string) $url );
		return ( 0 === strpos( $url, '/' ) && 0 !== strpos( $url, '//' ) ) ? home_url( $url ) : $url;
	}

	private static function latest() {
		$items = apply_filters( 'nhm_latest_items', array(), 30 );
		usort(
			$items,
			function ( $a, $b ) {
				return strcmp( $b['date'], $a['date'] );
			}
		);
		$kinds = array();
		foreach ( $items as $it ) {
			if ( ! empty( $it['kind'] ) && ! isset( $kinds[ $it['kind'] ] ) ) {
				$kinds[ $it['kind'] ] = ! empty( $it['kind_label'] ) ? $it['kind_label'] : $it['kind'];
			}
		}
		$h = '<section class="nhd-card nhd-latest" data-nhd-filter><div class="nhd-card__head"><h2>' . esc_html__( 'Latest for You', 'neurohr-members' ) . '</h2>';
		if ( count( $kinds ) > 1 ) {
			$h .= '<span class="nhd-tags" role="group" aria-label="' . esc_attr__( 'Show', 'neurohr-members' ) . '"><button type="button" class="nhd-tag is-on" data-nhd-show="" aria-pressed="true">' . esc_html__( 'All', 'neurohr-members' ) . '</button>';
			foreach ( $kinds as $k => $label ) {
				$h .= '<button type="button" class="nhd-tag" data-nhd-show="' . esc_attr( $k ) . '" aria-pressed="false">' . esc_html( $label ) . '</button>';
			}
			$h .= '</span>';
		}
		$h .= '</div>';
		if ( ! $items ) {
			return $h . '<p class="nhd-empty">' . esc_html__( 'New guides and updates will show here.', 'neurohr-members' ) . '</p></section>';
		}
		$h    .= '<ul class="nhd-feed" data-nhd-max="5">';
		$count = array();
		foreach ( $items as $it ) {
			$kind = ! empty( $it['kind'] ) ? $it['kind'] : '';
			$n    = isset( $count[ $kind ] ) ? $count[ $kind ] + 1 : 1;
			$all  = isset( $count['*'] ) ? $count['*'] + 1 : 1;
			if ( $n > 5 && $all > 5 ) {
				continue; // At most 5 per tab, and 5 under All.
			}
			$count[ $kind ] = $n;
			$count['*']     = $all;
			$type           = ! empty( $it['kind_label'] ) ? $it['kind_label'] : $it['label'];
			$h             .= '<li data-type="' . esc_attr( $kind ) . '"' . ( $all > 5 ? ' data-nhd-extra hidden' : '' ) . '><a href="' . esc_url( $it['url'] ) . '"><span class="nhd-feed__kind nhd-kind--' . esc_attr( sanitize_html_class( $kind ) ) . '">' . esc_html( $type ) . '</span><b>' . esc_html( $it['title'] ) . '</b><time datetime="' . esc_attr( mysql2date( 'c', $it['date'] ) ) . '">' . esc_html( mysql2date( 'j M', $it['date'] ) ) . '</time></a></li>';
		}
		$h .= '</ul>';
		// "See All …" follows the tab: the page of that section. On "All" there is none (no page lists every section).
		$single = 1 === count( $kinds );
		foreach ( $kinds as $k => $label ) {
			$url = self::section_url( $k );
			if ( '' !== $url ) {
				/* translators: %s: section, e.g. HR Templates */
				$h .= '<a class="nhd-more" href="' . esc_url( $url ) . '" data-nhd-for="' . esc_attr( $k ) . '"' . ( $single ? '' : ' hidden' ) . '>' . esc_html( sprintf( __( 'See All %s', 'neurohr-members' ), $label ) ) . ' →</a>';
			}
		}
		return $h . '</section>';
	}

	/** The page of a Latest for You section: the news page for "news", else the hub section. */
	public static function section_url( $kind ) {
		if ( 'news' === $kind ) {
			if ( class_exists( 'NH_Blog' ) && method_exists( 'NH_Blog', 'news_url' ) ) {
				return (string) NH_Blog::news_url();
			}
			$page = (int) get_option( 'page_for_posts' );
			return $page ? (string) get_permalink( $page ) : '';
		}
		if ( class_exists( 'NH_Rewrite' ) && class_exists( 'NH_Sections' ) && NH_Sections::get( $kind ) ) {
			return (string) NH_Rewrite::url( $kind );
		}
		return '';
	}

	private static function reading( $uid ) {
		$items = NHM_Recent::get( $uid, 2 );
		$h     = '<section class="nhd-card nhd-reading"><h2>' . esc_html__( 'Continue Reading', 'neurohr-members' ) . '</h2>';
		if ( $items ) {
			foreach ( $items as $it ) {
				$h .= '<a class="nhd-read" href="' . esc_url( $it['url'] ) . '"><b>' . esc_html( $it['title'] ) . '</b><span><i aria-hidden="true"><i style="width:' . (int) max( 3, $it['pct'] ) . '%"></i></i>' . (int) $it['pct'] . '%</span></a>';
			}
		} else {
			$h .= '<p class="nhd-empty">' . esc_html__( 'Articles you open will show here, so you can pick up where you left off.', 'neurohr-members' ) . '</p>';
		}
		if ( class_exists( 'NH_App' ) && method_exists( 'NH_App', 'saved_ids' ) ) {
			$n   = count( (array) NH_App::saved_ids( $uid ) );
			$url = method_exists( 'NH_App', 'saved_url' ) ? NH_App::saved_url() : '';
			/* translators: %d: number of saved items */
			$h .= '<p class="nhd-saved"><span>' . wp_kses( sprintf( _n( 'You have <strong>%d saved</strong> item', 'You have <strong>%d saved</strong> items', $n, 'neurohr-members' ), $n ), array( 'strong' => array() ) ) . '</span>' . ( $url ? '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Open Saved', 'neurohr-members' ) . ' →</a>' : '' ) . '</p>';
		}
		return $h . '</section>';
	}

	/** HR Tools: the "Dashboard: HR Tools" menu, else the tool pages that exist. */
	public static function tool_items() {
		$out = array();
		if ( has_nav_menu( 'nhm_dash_tools' ) ) {
			$loc = get_nav_menu_locations();
			foreach ( NHM_Visibility::filter_items( (array) wp_get_nav_menu_items( $loc['nhm_dash_tools'] ) ) as $item ) {
				if ( (int) $item->menu_item_parent ) {
					continue;
				}
				$icon  = (string) get_post_meta( $item->ID, NHM_Visibility::META_ICON, true );
				$out[] = array( $item->title, $item->url, '' !== $icon ? $icon : self::guess_icon( $item->url . ' ' . $item->title ), trim( (string) $item->description ) );
			}
			return $out;
		}
		$known = array(
			array( 'nh_payroll_calculator', __( 'Payroll Calculator', 'neurohr-members' ), __( 'EPF, SOCSO, EIS, PCB', 'neurohr-members' ) ),
			array( 'nh_termination_calculator', __( 'Termination Calculator', 'neurohr-members' ), __( 'Benefits, notice, leave', 'neurohr-members' ) ),
		);
		foreach ( $known as $k ) {
			$url = shortcode_exists( $k[0] ) ? NHM_Shell::page_with( $k[0] ) : '';
			if ( $url ) {
				$out[] = array( $k[1], $url, 'calc', $k[2] );
			}
		}
		$all = get_page_by_path( 'hr-tools' );
		if ( $all && 'publish' === $all->post_status ) {
			$out[] = array( __( 'All HR Tools', 'neurohr-members' ), (string) get_permalink( $all->ID ), 'grid', __( 'Tests and calculators', 'neurohr-members' ) );
		}
		return $out;
	}

	public static function guess_icon( $text ) {
		$text = strtolower( (string) $text );
		foreach ( array( 'calc' => array( 'payroll', 'calculat', 'salary', 'termination', 'leave' ), 'user' => array( 'personality', 'disc', 'test', 'profile' ), 'file' => array( 'template', 'letter', 'form' ), 'calendar' => array( 'date', 'holiday', 'calendar' ) ) as $icon => $words ) {
			foreach ( $words as $w ) {
				if ( false !== strpos( $text, $w ) ) {
					return $icon;
				}
			}
		}
		return 'tools';
	}

	private static function tools() {
		$items = self::tool_items();
		if ( ! $items ) {
			return '';
		}
		$h = '<section class="nhd-tools"><h2>' . esc_html__( 'HR Tools', 'neurohr-members' ) . '</h2><div class="nhd-tools__grid">';
		foreach ( $items as $t ) {
			$h .= '<a class="nhd-tool" href="' . esc_url( $t[1] ) . '"><span class="nhd-tool__ico" aria-hidden="true">' . NHM_Shell::icon( $t[2] ) . '</span><span><b>' . esc_html( $t[0] ) . '</b>' . ( '' !== $t[3] ? '<small>' . esc_html( $t[3] ) . '</small>' : '' ) . '</span></a>';
		}
		return $h . '</div></section>';
	}
}
