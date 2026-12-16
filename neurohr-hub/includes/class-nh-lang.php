<?php
/**
 * Content languages (the interface stays English).
 *
 * - Each resource has a language: 中文 (zh), English (en); Bahasa Melayu (ms) is reserved and
 *   can be switched on in Settings → General → Languages.
 * - Translations of the same content are linked in a group (_nh_tr = the group's first ID).
 *   Lists, topic cards, search and suggestions show each content ONCE, in the reader's
 *   language; content without that translation shows in the language it has.
 * - Reader's language (0.17.2): ?lang= for that page only; members: the language in
 *   NeuroHR Members → My account (English when never saved); visitors: their choice on this
 *   device (cookie), else the default (Settings, 中文 out of the box). Changed in the app's
 *   More menu or My account (set_url()), never by the list filter or "Also available in".
 * - List filter (0.17.2): "All · EN · 中文" on News and Hub section pages (?show=). All shows
 *   each content once in the reader's language; EN / 中文 shows only that language, for
 *   that page and its later pages and categories. Not remembered.
 * - A resource with translations shows "Also available in …" and tells search engines
 *   about the other versions (hreflang).
 * - Since 0.17 news posts (WordPress posts) work the same way, with their own default
 *   language (Settings → General → Languages, English out of the box). Each post also gets
 *   a hidden tag lang-en / lang-zh / lang-ms, so a mailing tool can read one feed per
 *   language (/tag/lang-en/feed/).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NH_Lang {

	const META   = '_nh_lang';
	const GROUP  = '_nh_tr';
	const COOKIE = 'nh_lang';
	const NONCE  = 'nh_hub_lang_nonce';

	private static $preferred = array();
	private static $hidden    = array();
	private static $groups    = null;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'remember_choice' ), 1 );
		add_action( 'wp_footer', array( __CLASS__, 'switch_script' ), 50 );
		add_action( 'send_headers', array( __CLASS__, 'vary_header' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'one_per_content' ), 20 );
		add_filter( 'the_posts', array( __CLASS__, 'search_results' ), 10, 2 );
		add_action( 'wp_head', array( __CLASS__, 'hreflang' ), 2 );
		add_action( 'deleted_post', array( __CLASS__, 'flush' ) );
		add_action( 'save_post_post', array( __CLASS__, 'sync_tag' ), 20 );
		add_action( 'rest_after_insert_post', array( __CLASS__, 'sync_tag_rest' ) );
		add_filter( 'get_the_terms', array( __CLASS__, 'hide_tags' ), 10, 3 );
		add_filter( 'get_terms', array( __CLASS__, 'hide_tags_list' ), 10, 3 );
		foreach ( self::types() as $type ) {
			add_action( 'save_post_' . $type, array( __CLASS__, 'flush' ), 30 );
		}
		if ( is_admin() ) {
			add_action( 'admin_post_nh_hub_new_translation', array( __CLASS__, 'new_translation' ) );
			add_action( 'admin_post_nh_hub_fix_url', array( __CLASS__, 'fix_url_action' ) );
			add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
			add_action( 'restrict_manage_posts', array( __CLASS__, 'list_filter' ), 20, 2 );
			add_action( 'pre_get_posts', array( __CLASS__, 'admin_filter' ) );
			foreach ( self::types() as $type ) {
				add_action( 'add_meta_boxes_' . $type, array( __CLASS__, 'add_meta_box' ) );
				add_action( 'save_post_' . $type, array( __CLASS__, 'save' ), 8, 2 );
				add_filter( 'manage_' . $type . '_posts_columns', array( __CLASS__, 'add_column' ), 30 );
				add_action( 'manage_' . $type . '_posts_custom_column', array( __CLASS__, 'render_column' ), 10, 2 );
				add_filter( 'bulk_actions-edit-' . $type, array( __CLASS__, 'bulk_action_add' ) );
				add_filter( 'handle_bulk_actions-edit-' . $type, array( __CLASS__, 'bulk_action_run' ), 10, 3 );
			}
		}
	}

	/** Post types with languages: hub resources and news posts. */
	public static function types() {
		return array( NH_Post_Types::CPT, 'post' );
	}

	public static function is_type( $type ) {
		return in_array( $type, self::types(), true );
	}

	/* ---------- Languages ---------- */

	/** Every known language: code => array( name, short, hreflang ). */
	public static function all() {
		return array(
			'zh' => array( 'name' => '中文', 'short' => '中文', 'hreflang' => 'zh-Hans' ),
			'en' => array( 'name' => 'English', 'short' => 'EN', 'hreflang' => 'en' ),
			'ms' => array( 'name' => 'Bahasa Melayu', 'short' => 'BM', 'hreflang' => 'ms' ),
		);
	}

	/** Languages switched on in Settings: code => info. */
	public static function enabled() {
		$on  = array_filter( array_map( 'trim', explode( ',', (string) NH_Display::get( 'lang_enabled' ) ) ) );
		$out = array();
		foreach ( self::all() as $code => $info ) {
			if ( in_array( $code, $on, true ) ) {
				$out[ $code ] = $info;
			}
		}
		return $out ? $out : array( 'en' => self::all()['en'] );
	}

	public static function valid( $code ) {
		$code = sanitize_key( (string) $code );
		return isset( self::all()[ $code ] ) ? $code : '';
	}

	public static function name( $code ) {
		$all = self::all();
		return isset( $all[ $code ] ) ? $all[ $code ]['name'] : $code;
	}

	public static function short( $code ) {
		$all = self::all();
		return isset( $all[ $code ] ) ? $all[ $code ]['short'] : strtoupper( $code );
	}

	/** Language for new resources (Settings); news posts have their own. */
	public static function default_new( $type = '' ) {
		$code = self::valid( NH_Display::get( 'post' === $type ? 'lang_news' : 'lang_default_new' ) );
		return $code && isset( self::enabled()[ $code ] ) ? $code : key( self::enabled() );
	}

	/** Reader's language when nothing else is known (Settings); news posts have their own. */
	public static function default_view( $type = '' ) {
		$code = self::valid( NH_Display::get( 'post' === $type ? 'lang_news' : 'lang_default_view' ) );
		return $code && isset( self::enabled()[ $code ] ) ? $code : key( self::enabled() );
	}

	/* ---------- Resources ---------- */

	public static function of_post( $post ) {
		$id   = is_object( $post ) ? $post->ID : (int) $post;
		$code = self::valid( get_post_meta( $id, self::META, true ) );
		return $code ? $code : 'en'; // Content from before languages existed is English.
	}

	public static function group_of( $post ) {
		$id    = is_object( $post ) ? $post->ID : (int) $post;
		$group = (int) get_post_meta( $id, self::GROUP, true );
		return $group ? $group : $id;
	}

	/** Group key => array( post ID => language ), published resources only, for groups of 2+. */
	private static function groups() {
		if ( null !== self::$groups ) {
			return self::$groups;
		}
		$cached = get_transient( 'nh_lang_groups' );
		if ( is_array( $cached ) ) {
			self::$groups = $cached;
			return $cached;
		}
		global $wpdb;
		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT p.ID, g.meta_value AS grp, l.meta_value AS lang
				 FROM {$wpdb->posts} p
				 INNER JOIN {$wpdb->postmeta} g ON g.post_id = p.ID AND g.meta_key = %s
				 LEFT JOIN {$wpdb->postmeta} l ON l.post_id = p.ID AND l.meta_key = %s
				 WHERE p.post_type IN ( %s, 'post' ) AND p.post_status = 'publish'",
				self::GROUP,
				self::META,
				NH_Post_Types::CPT
			)
		);
		$groups = array();
		foreach ( (array) $rows as $row ) {
			$lang                                 = self::valid( $row->lang );
			$groups[ (int) $row->grp ][ (int) $row->ID ] = $lang ? $lang : 'en';
		}
		$groups = array_filter( $groups, function ( $g ) { return count( $g ) > 1; } );
		set_transient( 'nh_lang_groups', $groups, DAY_IN_SECONDS );
		self::$groups = $groups;
		return $groups;
	}

	/** Published versions of a resource's content: language => ID (itself included). */
	public static function versions( $post ) {
		$id     = is_object( $post ) ? $post->ID : (int) $post;
		$groups = self::groups();
		$group  = self::group_of( $id );
		$out    = array( self::of_post( $id ) => $id );
		if ( isset( $groups[ $group ] ) ) {
			foreach ( $groups[ $group ] as $pid => $lang ) {
				if ( ! isset( $out[ $lang ] ) || $pid === $id ) {
					$out[ $lang ] = $pid;
				}
			}
		}
		$order = array_keys( self::all() );
		uksort( $out, function ( $a, $b ) use ( $order ) { return array_search( $a, $order, true ) - array_search( $b, $order, true ); } );
		return $out;
	}

	/** Other published versions (siblings) of a resource. */
	public static function siblings( $post ) {
		$id = is_object( $post ) ? $post->ID : (int) $post;
		return array_values( array_diff( self::versions( $id ), array( $id ) ) );
	}

	/* ---------- The reader ---------- */

	/**
	 * The app's More menu (and other "Content Language" links): ?nh_set_lang=zh.
	 * Members: saved to My account (with a nonce). Visitors: remembered on this device.
	 */
	public static function remember_choice() {
		if ( is_admin() || ! isset( $_GET['nh_set_lang'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- checked below for members.
			return;
		}
		$code = self::valid( wp_unslash( $_GET['nh_set_lang'] ) ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		if ( ! $code || ! isset( self::enabled()[ $code ] ) ) {
			return;
		}
		if ( is_user_logged_in() ) {
			$nonce = isset( $_GET['_nhl'] ) ? sanitize_text_field( wp_unslash( $_GET['_nhl'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
			if ( ! wp_verify_nonce( $nonce, 'nh_set_lang' ) ) {
				return;
			}
			update_user_meta( get_current_user_id(), 'nhm_lang', $code );
		} elseif ( ! headers_sent() ) {
			setcookie( self::COOKIE, $code, time() + YEAR_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
			$_COOKIE[ self::COOKIE ] = $code;
		}
		self::$preferred = array();
		self::$hidden    = array();
		$back = remove_query_arg( array( 'nh_set_lang', '_nhl' ) );
		if ( ! headers_sent() && wp_safe_redirect( $back ) ) {
			exit;
		}
	}

	/** Link that sets the reader's language and comes back to $url (default: this page). */
	public static function set_url( $code, $url = '' ) {
		if ( '' === $url ) {
			$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
			$url = home_url( $uri );
		}
		$args = array( 'nh_set_lang' => $code );
		if ( is_user_logged_in() ) {
			$args['_nhl'] = wp_create_nonce( 'nh_set_lang' );
		}
		return add_query_arg( $args, remove_query_arg( array( 'nh_set_lang', '_nhl', 'lang' ), $url ) );
	}

	/** The reader's own language (My account / this device), without ?lang= or the default. */
	public static function chosen() {
		if ( is_user_logged_in() ) {
			$member = strtolower( (string) get_user_meta( get_current_user_id(), 'nhm_lang', true ) );
			$code   = self::valid( substr( $member, 0, 2 ) );
			return $code && isset( self::enabled()[ $code ] ) ? $code : ( isset( self::enabled()['en'] ) ? 'en' : key( self::enabled() ) );
		}
		$code = isset( $_COOKIE[ self::COOKIE ] ) ? self::valid( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		return $code && isset( self::enabled()[ $code ] ) ? $code : '';
	}

	/** Reader's language; $type 'post' uses the news default when a visitor chose nothing. */
	public static function preferred( $type = '' ) {
		$type = 'post' === $type ? 'post' : '';
		if ( isset( self::$preferred[ $type ] ) ) {
			return self::$preferred[ $type ];
		}
		$enabled = self::enabled();
		$code    = '';
		if ( isset( $_GET['lang'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- this page only.
			$code = self::valid( wp_unslash( $_GET['lang'] ) ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		}
		if ( ! $code || ! isset( $enabled[ $code ] ) ) {
			$code = self::chosen(); // Members: My account (English when never saved). Visitors: this device.
		}
		if ( ! $code || ! isset( $enabled[ $code ] ) ) {
			$code = self::default_view( $type );
		}
		self::$preferred[ $type ] = $code;
		return $code;
	}

	/* ---------- List filter: All · EN · 中文 ---------- */

	/** The language a list is limited to on this page (?show=), or '' for All. */
	public static function filter() {
		if ( is_admin() || ! isset( $_GET['show'] ) || count( self::enabled() ) < 2 ) { // phpcs:ignore WordPress.Security.NonceVerification -- display filter only.
			return '';
		}
		$code = self::valid( wp_unslash( $_GET['show'] ) ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		return $code && isset( self::enabled()[ $code ] ) ? $code : '';
	}

	/** Cache key part for lists: the filter, else the reader's language. */
	public static function list_key() {
		$f = self::filter();
		return $f ? 'only-' . $f : self::preferred();
	}

	/** This page with the filter set ('' = All). */
	public static function filter_url( $code = '', $url = '' ) {
		if ( '' === $url ) {
			$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
			$url = home_url( $uri );
		}
		$url = remove_query_arg( array( 'show', 'paged', 'lang' ), $url );
		$url = preg_replace( '#/page/\d+/?(\?|$)#', '/$1', $url );
		return $code ? add_query_arg( 'show', $code, $url ) : $url;
	}

	/** A link inside the same list (category, topic): keeps the filter. */
	public static function keep_filter( $url ) {
		$f = self::filter();
		return $f ? add_query_arg( 'show', $f, $url ) : $url;
	}

	/** Meta clause: only content in $code (content without a language is English). */
	public static function meta_clause( $code ) {
		if ( 'en' === $code ) {
			return array(
				'relation' => 'OR',
				array( 'key' => self::META, 'value' => 'en' ),
				array( 'key' => self::META, 'compare' => 'NOT EXISTS' ),
			);
		}
		return array( 'key' => self::META, 'value' => $code );
	}

	/** "No 中文 news here yet." with "See All Languages". */
	public static function empty_state( $what = '' ) {
		$f = self::filter();
		if ( ! $f ) {
			return '';
		}
		$what = '' !== $what ? $what : __( 'articles', 'neurohr-hub' );
		$html  = '<div class="nh-panel nh-empty-state nh-empty-state--lang">';
		/* translators: 1: language (中文, EN), 2: "news", "articles" … */
		$html .= '<p class="nh-empty-state__title">' . esc_html( sprintf( __( 'No %1$s %2$s here yet', 'neurohr-hub' ), self::short( $f ), $what ) ) . '</p>';
		$html .= '<a class="nh-btn" href="' . esc_url( self::filter_url( '' ) ) . '">' . esc_html__( 'See All Languages', 'neurohr-hub' ) . '</a>';
		return $html . '</div>';
	}

	/**
	 * Lists can differ per language, so LiteSpeed Cache must keep one copy of a page per
	 * language cookie (matters for visitors on public pages; members are not cached).
	 */
	public static function vary_header() {
		if ( count( self::enabled() ) > 1 && ! headers_sent() && ! is_admin() ) {
			header( 'X-LiteSpeed-Vary: cookie=' . self::COOKIE, false );
		}
	}

	/** Which version to show for each group, given a language: IDs to leave out of lists. */
	public static function hidden_ids( $lang = null, $type = '' ) {
		$lang = $lang ? $lang : ( self::filter() ? self::filter() : self::preferred( $type ) );
		$key  = $lang . '|' . $type;
		if ( isset( self::$hidden[ $key ] ) ) {
			return self::$hidden[ $key ];
		}
		$order  = array_unique( array_merge( array( $lang, self::default_view( $type ) ), array_keys( self::all() ) ) );
		$hidden = array();
		foreach ( self::groups() as $members ) {
			$show = 0;
			foreach ( $order as $code ) {
				$found = array_search( $code, $members, true );
				if ( false !== $found ) {
					$show = $found;
					break;
				}
			}
			foreach ( array_keys( $members ) as $pid ) {
				if ( $pid !== $show ) {
					$hidden[] = $pid;
				}
			}
		}
		self::$hidden[ $key ] = $hidden;
		return $hidden;
	}

	/**
	 * Lists, topic cards, search, live search and suggestions: one version per content.
	 * Not for single pages, the admin screens, feeds, sitemaps or hand-picked IDs.
	 */
	public static function one_per_content( $query ) {
		if ( ( is_admin() && ! wp_doing_ajax() ) || $query->get( 'nh_all_langs' ) || $query->is_feed() ) {
			return;
		}
		$type = $query->get( 'post_type' );
		$news = self::is_news_query( $query );
		if ( ! $news && NH_Post_Types::CPT !== $type && ! ( is_array( $type ) && in_array( NH_Post_Types::CPT, $type, true ) ) ) {
			return;
		}
		$page = ( $query->get( 'pagename' ) || $query->get( 'page_id' ) ) && ! $query->is_home(); // The posts page is a list.
		if ( $page || $query->get( 'p' ) || $query->get( 'name' ) || $query->get( 'attachment' ) || $query->get( NH_Post_Types::CPT ) || $query->get( 'post__in' ) || $query->is_singular() ) {
			return;
		}
		if ( wp_doing_ajax() && isset( $_REQUEST['action'] ) && 0 !== strpos( sanitize_key( wp_unslash( $_REQUEST['action'] ) ), 'nh_hub_live' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return; // Editor searches in the admin list everything.
		}
		// Searches look in every version (a word may only be in the English one);
		// search_results() then shows each match in the reader's language.
		if ( '' !== (string) $query->get( 's' ) ) {
			$query->set( 'nh_lang_map', true );
			return;
		}
		$hidden = self::hidden_ids( null, $news ? 'post' : '' );
		if ( $hidden ) {
			$query->set( 'post__not_in', array_unique( array_merge( (array) $query->get( 'post__not_in' ), $hidden ) ) );
		}
		$filter = self::filter();
		if ( $filter ) { // "EN" / "中文" on this page: only that language.
			$meta = $query->get( 'meta_query' );
			$meta = is_array( $meta ) && $meta ? array( 'relation' => 'AND', $meta, self::meta_clause( $filter ) ) : array( self::meta_clause( $filter ) );
			$query->set( 'meta_query', $meta );
		}
	}

	/** A query for news posts only: post_type "post", or none given (WordPress then lists posts). */
	private static function is_news_query( $query ) {
		$type = $query->get( 'post_type' );
		if ( is_array( $type ) ) {
			$type = 1 === count( $type ) ? reset( $type ) : 'many';
		}
		if ( 'post' === $type ) {
			return true;
		}
		if ( '' !== (string) $type || $query->is_tax() || $query->is_post_type_archive() ) {
			return false;
		}
		return true;
	}

	/** The version of a content to show to this reader. */
	public static function shown_id( $post_id ) {
		$versions = self::versions( $post_id );
		$type     = 'post' === get_post_type( $post_id ) ? 'post' : '';
		$first    = self::filter() ? self::filter() : self::preferred( $type );
		foreach ( array_unique( array_merge( array( $first, self::preferred( $type ), self::default_view( $type ) ), array_keys( self::all() ) ) ) as $code ) {
			if ( isset( $versions[ $code ] ) ) {
				return (int) $versions[ $code ];
			}
		}
		return (int) $post_id;
	}

	/** Search matches: each content once, in the reader's language. */
	public static function search_results( $posts, $query ) {
		if ( ! $query->get( 'nh_lang_map' ) || ! $posts ) {
			return $posts;
		}
		$fields = $query->get( 'fields' );
		$filter = self::filter();
		$hidden = array_flip( self::hidden_ids( null, self::is_news_query( $query ) ? 'post' : '' ) );
		$out    = array();
		$seen   = array();
		foreach ( $posts as $p ) {
			$id   = is_object( $p ) ? (int) $p->ID : (int) $p;
			$show = isset( $hidden[ $id ] ) ? self::shown_id( $id ) : $id;
			if ( isset( $seen[ $show ] ) ) {
				continue;
			}
			$seen[ $show ] = true;
			if ( $filter && self::of_post( $show ) !== $filter ) {
				continue; // "EN" / "中文": only matches in that language.
			}
			$out[] = ( 'ids' === $fields ) ? $show : ( $show === $id ? $p : get_post( $show ) );
		}
		return $out;
	}

	public static function flush() {
		delete_transient( 'nh_lang_groups' );
		delete_transient( 'nh_lang_news' );
		self::$groups = null;
		self::$hidden = array();
	}

	/* ---------- Front end ---------- */

	/** URL of the current page with ?lang= set. */
	public static function switch_url( $code, $url = '' ) {
		if ( '' === $url ) {
			$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
			$url = home_url( $uri );
		}
		return add_query_arg( 'lang', $code, remove_query_arg( array( 'lang', 'paged' ), $url ) );
	}

	/**
	 * Small language label(s) for lists: "中文 · EN" when the content exists in several
	 * languages; the language alone when it is not the reader's.
	 */
	public static function badge( $post ) {
		if ( count( self::enabled() ) < 2 ) {
			return '';
		}
		$versions = self::versions( $post );
		if ( count( $versions ) < 2 && self::of_post( $post ) === self::preferred( get_post_type( $post ) ) ) {
			return '';
		}
		$labels = array_map( array( __CLASS__, 'short' ), array_keys( $versions ) );
		return '<span class="nh-langtag" title="' . esc_attr__( 'Languages', 'neurohr-hub' ) . '">' . esc_html( implode( ' · ', $labels ) ) . '</span>';
	}

	/** Plain text version of the badge (live search). */
	public static function badge_text( $post ) {
		return trim( wp_strip_all_tags( self::badge( $post ) ) );
	}

	/** "Also available in: 中文 | English" on a resource with translations. */
	public static function versions_bar( $post ) {
		$versions = self::versions( $post );
		if ( count( $versions ) < 2 ) {
			return '';
		}
		$current = self::of_post( $post );
		$html    = '<nav class="nh-versions" aria-label="' . esc_attr__( 'Languages', 'neurohr-hub' ) . '"><span class="nh-versions__label">' . esc_html__( 'Also available in', 'neurohr-hub' ) . '</span>';
		foreach ( $versions as $code => $id ) {
			if ( $code === $current ) {
				$html .= '<span class="nh-versions__item is-current" aria-current="true">' . esc_html( self::name( $code ) ) . '</span>';
			} else {
				$html .= '<a class="nh-versions__item" lang="' . esc_attr( self::all()[ $code ]['hreflang'] ) . '" href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( self::name( $code ) ) . '</a>'; // This version only; the reader's language stays.
			}
		}
		return $html . '</nav>';
	}

	/** Languages that have content in a section (cached with the topic lists). */
	public static function section_languages( $section ) {
		$key   = 'nh_lang_section_' . $section;
		$langs = get_transient( $key );
		if ( ! is_array( $langs ) ) {
			$ids   = get_posts(
				array(
					'post_type'      => NH_Post_Types::CPT,
					'post_status'    => 'publish',
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'nh_all_langs'   => true,
					'tax_query'      => 'all' === $section ? array() : array( NH_Sections::type_clause( $section ) ), // phpcs:ignore WordPress.DB.SlowDBQuery -- cached.
				)
			);
			$langs = array();
			foreach ( $ids as $id ) {
				$langs[ self::of_post( $id ) ] = true;
			}
			$langs = array_keys( $langs );
			set_transient( $key, $langs, DAY_IN_SECONDS );
			NH_Frontend::remember_cache_key( $key );
		}
		return $langs;
	}

	/** Languages that have news posts (cached). */
	public static function news_languages() {
		$langs = get_transient( 'nh_lang_news' );
		if ( ! is_array( $langs ) ) {
			global $wpdb;
			$rows  = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- cached.
				$wpdb->prepare(
					"SELECT DISTINCT COALESCE( m.meta_value, 'en' ) FROM {$wpdb->posts} p
					 LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = %s
					 WHERE p.post_type = 'post' AND p.post_status = 'publish'",
					self::META
				)
			);
			$langs = array_values( array_filter( array_map( array( __CLASS__, 'valid' ), (array) $rows ) ) );
			set_transient( 'nh_lang_news', $langs, DAY_IN_SECONDS );
		}
		return $langs;
	}

	/** Set when a switch is on the page: the footer then adds the sliding script. */
	private static $switch_shown = false;

	/**
	 * "All · EN · 中文" on News and Hub section pages — only where the list has 2+ languages.
	 * One capsule; the dark part slides to the choice. Filters this page only.
	 */
	public static function switcher( $section ) {
		$news  = 'news' === $section;
		$langs = array_values( array_intersect( array_keys( self::enabled() ), $news ? self::news_languages() : self::section_languages( $section ) ) );
		if ( count( $langs ) < 2 ) {
			return '';
		}
		usort( $langs, function ( $a, $b ) { return ( 'en' === $b ) - ( 'en' === $a ); } ); // EN first, then 中文 (BM later).
		$current = self::filter();
		$items   = array_merge( array( '' => __( 'All', 'neurohr-hub' ) ), array_combine( $langs, array_map( array( __CLASS__, 'short' ), $langs ) ) );
		$html    = '<nav class="nh-langseg" aria-label="' . esc_attr__( 'Show articles in', 'neurohr-hub' ) . '"><span class="nh-langseg__pill" aria-hidden="true"></span>';
		foreach ( $items as $code => $label ) {
			$on    = (string) $code === $current;
			$attr  = $code ? ' lang="' . esc_attr( self::all()[ $code ]['hreflang'] ) . '"' : '';
			$html .= '<a class="nh-langseg__item' . ( $on ? ' is-active' : '' ) . '" href="' . esc_url( self::filter_url( (string) $code ) ) . '"' . $attr . ( $on ? ' aria-current="true"' : '' ) . ' rel="nofollow">' . esc_html( $label ) . '</a>';
		}
		self::$switch_shown = true;
		return $html . '</nav>';
	}

	/** Moves the dark part of the capsule to the tapped choice, then opens it. */
	public static function switch_script() {
		if ( ! self::$switch_shown ) {
			return;
		}
		?>
		<script>
		( function () {
			var still = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
			document.querySelectorAll( '.nh-langseg' ).forEach( function ( nav ) {
				var pill = nav.querySelector( '.nh-langseg__pill' );
				function place( a, animate ) {
					if ( ! a || ! pill ) { return; }
					pill.style.transition = animate && ! still ? '' : 'none';
					pill.style.width = a.offsetWidth + 'px';
					pill.style.transform = 'translateX(' + ( a.offsetLeft - 3 ) + 'px)';
					nav.classList.add( 'is-ready' );
				}
				place( nav.querySelector( '.is-active' ), false );
				window.addEventListener( 'resize', function () { place( nav.querySelector( '.is-active' ), false ); } );
				nav.addEventListener( 'click', function ( e ) {
					var a = e.target.closest( '.nh-langseg__item' );
					if ( ! a || a.classList.contains( 'is-active' ) || e.metaKey || e.ctrlKey || e.shiftKey ) { return; }
					e.preventDefault();
					nav.querySelectorAll( '.is-active' ).forEach( function ( x ) { x.classList.remove( 'is-active' ); } );
					a.classList.add( 'is-active' );
					place( a, true );
					setTimeout( function () { window.location.href = a.href; }, still ? 0 : 200 );
				} );
			} );
		} )();
		</script>
		<?php
	}

	/** <link rel="alternate" hreflang> for resources with translations. */
	public static function hreflang() {
		if ( ! is_singular( self::types() ) ) {
			return;
		}
		$versions = self::versions( get_queried_object_id() );
		if ( count( $versions ) < 2 ) {
			return;
		}
		foreach ( $versions as $code => $id ) {
			printf( '<link rel="alternate" hreflang="%1$s" href="%2$s" />' . "\n", esc_attr( self::all()[ $code ]['hreflang'] ), esc_url( get_permalink( $id ) ) );
		}
	}

	/* ---------- Editor ---------- */

	public static function add_meta_box( $post ) {
		add_meta_box( 'nh_lang', __( 'Language & translations', 'neurohr-hub' ), array( __CLASS__, 'render_meta_box' ), $post->post_type, 'side', 'high' );
	}

	public static function render_meta_box( $post ) {
		wp_nonce_field( 'nh_hub_save_lang', self::NONCE );
		$is_new  = 'auto-draft' === $post->post_status && ! get_post_meta( $post->ID, self::META, true );
		$current = $is_new ? self::default_new( $post->post_type ) : self::of_post( $post );
		$group   = self::group_of( $post );
		$is_news = 'post' === $post->post_type;
		$members = get_posts(
			array(
				'post_type'      => $post->post_type,
				'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'posts_per_page' => 10,
				'post__not_in'   => array( $post->ID ),
				'meta_key'       => self::GROUP, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => (string) $group, // phpcs:ignore WordPress.DB.SlowDBQuery
				'nh_all_langs'   => true,
			)
		);
		?>
		<p><label for="nh-lang"><strong><?php echo esc_html( $is_news ? __( 'Language of this post', 'neurohr-hub' ) : __( 'Language of this resource', 'neurohr-hub' ) ); ?></strong></label><br>
			<select id="nh-lang" name="nh_lang">
				<?php foreach ( self::enabled() as $code => $info ) : ?>
					<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $current, $code ); ?>><?php echo esc_html( $info['name'] ); ?></option>
				<?php endforeach; ?>
			</select></p>

		<?php if ( $members ) : ?>
			<p><strong><?php esc_html_e( 'Translations', 'neurohr-hub' ); ?></strong></p>
			<ul style="margin:0 0 8px">
				<?php foreach ( $members as $m ) : ?>
					<li><?php echo esc_html( self::name( self::of_post( $m ) ) ); ?>: <a href="<?php echo esc_url( get_edit_post_link( $m->ID ) ); ?>"><?php echo esc_html( get_the_title( $m ) ); ?></a>
						<?php echo 'publish' !== $m->post_status ? '<span class="description">(' . esc_html( $m->post_status ) . ')</span>' : ''; ?></li>
				<?php endforeach; ?>
			</ul>
			<?php
			$nh_want = self::suggested_slug( $post );
			if ( '' !== $nh_want && $nh_want !== $post->post_name && 'auto-draft' !== $post->post_status ) :
				?>
				<div class="nh-lang-url" style="margin:0 0 10px;padding:8px 10px;border-radius:6px;background:#fff8ee;border:1px solid #f3d3ad">
					<p style="margin:0 0 6px"><?php esc_html_e( 'Suggested address (English address + language):', 'neurohr-hub' ); ?><br><code style="word-break:break-all">…/<?php echo esc_html( $nh_want ); ?>/</code></p>
					<a class="button button-small" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=nh_hub_fix_url&post=' . $post->ID ), 'nh_hub_fix_url_' . $post->ID ) ); ?>" data-nh-fix-url><?php echo esc_html( sprintf( /* translators: %s: end of the address, e.g. -zh */ __( 'Use …-%s', 'neurohr-hub' ), $current ) ); ?></a>
					<p class="description" style="margin:6px 0 0"><?php esc_html_e( 'Save your changes first. The old address keeps working.', 'neurohr-hub' ); ?></p>
				</div>
			<?php endif; ?>
			<p><label><input type="checkbox" name="nh_tr_unlink" value="1"> <?php echo esc_html( $is_news ? __( 'Unlink this post from its translations', 'neurohr-hub' ) : __( 'Unlink this resource from its translations', 'neurohr-hub' ) ); ?></label></p>
		<?php else : ?>
			<p><label for="nh-tr-of"><?php esc_html_e( 'This is a translation of (search a title):', 'neurohr-hub' ); ?></label>
				<input type="search" id="nh-tr-search" class="widefat" autocomplete="off" placeholder="<?php esc_attr_e( 'Type 2+ letters…', 'neurohr-hub' ); ?>">
				<input type="hidden" name="nh_tr_of" id="nh-tr-of" value="">
				<span id="nh-tr-picked" class="description"></span></p>
			<ul id="nh-tr-results" style="margin:0;max-height:160px;overflow:auto"></ul>
		<?php endif; ?>

		<?php if ( 'auto-draft' !== $post->post_status ) : ?>
			<?php
			$have = array_map( array( __CLASS__, 'of_post' ), $members );
			$have[] = $current;
			$nh_missing = array_diff( array_keys( self::enabled() ), $have );
			?>
			<?php if ( $nh_missing ) : // Nothing left to create: no button, no text. ?>
			<p>
				<?php foreach ( self::enabled() as $code => $info ) : ?>
					<?php if ( ! in_array( $code, $have, true ) ) : ?>
						<a class="button button-small" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=nh_hub_new_translation&post=' . $post->ID . '&lang=' . $code ), 'nh_hub_new_translation_' . $post->ID ) ); ?>">
							<?php
							/* translators: %s: language */
							echo esc_html( sprintf( __( '+ Create %s version', 'neurohr-hub' ), $info['name'] ) );
							?>
						</a>
					<?php endif; ?>
				<?php endforeach; ?>
			</p>
			<p class="description"><?php echo esc_html( $is_news ? __( 'Creates a draft copy (same categories, tags, picture and news details) linked as a translation, for you to translate.', 'neurohr-hub' ) : __( 'Creates a draft copy (same type, topics, tags, level and picture) linked as a translation, for you to translate.', 'neurohr-hub' ) ); ?></p>
			<?php endif; ?>
		<?php endif; ?>

		<?php if ( ! $members ) : ?>
		<script>
		( function () {
			var input = document.getElementById( 'nh-tr-search' ), list = document.getElementById( 'nh-tr-results' ), timer;
			if ( ! input ) { return; }
			var nonce = <?php echo wp_json_encode( wp_create_nonce( 'nh_hub_search' ) ); ?>;
			input.addEventListener( 'input', function () {
				clearTimeout( timer );
				var term = input.value.trim();
				if ( term.length < 2 ) { list.innerHTML = ''; return; }
				timer = setTimeout( function () {
					fetch( ajaxurl + '?action=nh_hub_search&nonce=' + encodeURIComponent( nonce ) + '&pt=<?php echo esc_js( $post->post_type ); ?>&exclude=<?php echo (int) $post->ID; ?>&q=' + encodeURIComponent( term ), { credentials: 'same-origin' } )
						.then( function ( r ) { return r.json(); } ).then( function ( res ) {
							list.innerHTML = '';
							( res.data || [] ).forEach( function ( item ) {
								var li = document.createElement( 'li' ), a = document.createElement( 'a' );
								a.href = '#'; a.textContent = item.title + ' (' + item.type + ')';
								a.addEventListener( 'click', function ( e ) {
									e.preventDefault();
									document.getElementById( 'nh-tr-of' ).value = item.id;
									document.getElementById( 'nh-tr-picked' ).textContent = '✓ ' + item.title + ' — <?php echo esc_js( __( 'linked when you save', 'neurohr-hub' ) ); ?>';
									list.innerHTML = '';
								} );
								li.appendChild( a ); list.appendChild( li );
							} );
						} );
				}, 250 );
			} );
		} )();
		</script>
		<?php endif; ?>
		<?php
	}

	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ), 'nh_hub_save_lang' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$lang = isset( $_POST['nh_lang'] ) ? self::valid( wp_unslash( $_POST['nh_lang'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( $lang ) {
			update_post_meta( $post_id, self::META, $lang );
		}
		if ( ! empty( $_POST['nh_tr_unlink'] ) ) {
			delete_post_meta( $post_id, self::GROUP );
		}
		$of = isset( $_POST['nh_tr_of'] ) ? absint( $_POST['nh_tr_of'] ) : 0;
		if ( $of && $of !== (int) $post_id && get_post_type( $post_id ) === get_post_type( $of ) ) {
			$error = self::link( $post_id, $of );
			if ( $error ) {
				set_transient( 'nh_lang_error_' . get_current_user_id(), $error, 120 );
			}
		}
		self::flush();
		if ( 'post' === $post->post_type ) {
			self::sync_tag( $post_id );
		}
	}

	/** Put $post_id in $other's translation group. Returns an error message or ''. */
	public static function link( $post_id, $other ) {
		$group = self::group_of( $other );
		$lang  = self::of_post( $post_id );
		$taken = get_posts(
			array(
				'post_type'      => get_post_type( $other ),
				'post_status'    => 'any',
				'posts_per_page' => 20,
				'fields'         => 'ids',
				'meta_key'       => self::GROUP, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => (string) $group, // phpcs:ignore WordPress.DB.SlowDBQuery
				'nh_all_langs'   => true,
			)
		);
		$taken[] = $other;
		foreach ( array_unique( $taken ) as $id ) {
			if ( (int) $id !== (int) $post_id && self::of_post( $id ) === $lang ) {
				/* translators: 1: language, 2: title */
				return sprintf( __( 'Not linked: "%2$s" already has a %1$s version. Change the language of this one first.', 'neurohr-hub' ), self::name( $lang ), get_the_title( $other ) );
			}
		}
		update_post_meta( $other, self::GROUP, $group );
		update_post_meta( $post_id, self::GROUP, $group );
		self::flush();
		return '';
	}

	/* ---------- Addresses of translations: English address + "-zh" (0.17.4) ---------- */

	/** The English version of $post's group (any status), or null. */
	public static function english_of( $post ) {
		$post = get_post( $post );
		if ( ! $post ) {
			return null;
		}
		$group = self::group_of( $post );
		if ( ! $group ) {
			return null;
		}
		$ids = get_posts(
			array(
				'post_type'      => $post->post_type,
				'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'posts_per_page' => 10,
				'post__not_in'   => array( $post->ID ),
				'meta_key'       => self::GROUP, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => (string) $group, // phpcs:ignore WordPress.DB.SlowDBQuery
				'nh_all_langs'   => true,
				'fields'         => 'ids',
			)
		);
		foreach ( $ids as $id ) {
			if ( 'en' === self::of_post( $id ) ) {
				return get_post( $id );
			}
		}
		return null;
	}

	/** English address of a post: its slug, or one made from its title. */
	private static function base_slug( $post ) {
		$slug = (string) $post->post_name;
		if ( '' === $slug || preg_match( '/%[0-9a-f]{2}/i', $slug ) ) {
			$slug = sanitize_title( $post->post_title );
		}
		return $slug;
	}

	/** The address a translation should have ("…-malaysia-zh"), or '' (English, or no English version). */
	public static function suggested_slug( $post ) {
		$post = get_post( $post );
		if ( ! $post ) {
			return '';
		}
		$lang = self::of_post( $post );
		if ( 'en' === $lang ) {
			return '';
		}
		$en = self::english_of( $post );
		if ( ! $en ) {
			return '';
		}
		$base = self::base_slug( $en );
		return '' !== $base ? $base . '-' . $lang : '';
	}

	/** Gives $post its suggested address. The old address keeps working (WordPress remembers it). */
	public static function fix_url( $post ) {
		$post = get_post( $post );
		$want = $post ? self::suggested_slug( $post ) : '';
		if ( '' === $want || $want === $post->post_name || ! current_user_can( 'edit_post', $post->ID ) ) {
			return false;
		}
		$done = wp_update_post( array( 'ID' => $post->ID, 'post_name' => $want ), true );
		return $done && ! is_wp_error( $done );
	}

	public static function fix_url_action() {
		$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		check_admin_referer( 'nh_hub_fix_url_' . $id );
		self::fix_url( $id );
		wp_safe_redirect( get_edit_post_link( $id, 'raw' ) );
		exit;
	}

	public static function bulk_action_add( $actions ) {
		$actions['nh_fix_urls'] = __( 'Fix translation addresses (English address + -zh)', 'neurohr-hub' );
		return $actions;
	}

	public static function bulk_action_run( $redirect, $action, $ids ) {
		if ( 'nh_fix_urls' !== $action ) {
			return $redirect;
		}
		$n = 0;
		foreach ( (array) $ids as $id ) {
			$n += self::fix_url( (int) $id ) ? 1 : 0;
		}
		return add_query_arg( 'nh_urls_fixed', $n, $redirect );
	}

	public static function notice() {
		if ( isset( $_GET['nh_urls_fixed'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- message only.
			$n = absint( $_GET['nh_urls_fixed'] ); // phpcs:ignore WordPress.Security.NonceVerification
			/* translators: %d: number of addresses changed */
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( _n( '%d address changed. The old address still opens the page.', '%d addresses changed. The old addresses still open the pages.', $n, 'neurohr-hub' ), $n ) ) . ( 0 === $n ? ' ' . esc_html__( 'Only translations (not English) that are linked to an English version are changed.', 'neurohr-hub' ) : '' ) . '</p></div>';
		}
		$error = get_transient( 'nh_lang_error_' . get_current_user_id() );
		if ( $error ) {
			delete_transient( 'nh_lang_error_' . get_current_user_id() );
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $error ) . '</p></div>';
		}
	}

	/** "+ Create 中文 version": a linked draft copy to translate. */
	public static function new_translation() {
		$source = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		$lang   = isset( $_GET['lang'] ) ? self::valid( wp_unslash( $_GET['lang'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		check_admin_referer( 'nh_hub_new_translation_' . $source );
		$post = get_post( $source );
		if ( ! $post || ! self::is_type( $post->post_type ) || ! $lang || ! current_user_can( 'edit_post', $source ) ) {
			wp_die( esc_html__( 'Cannot create this translation.', 'neurohr-hub' ) );
		}
		if ( isset( self::versions( $source )[ $lang ] ) ) {
			wp_safe_redirect( get_edit_post_link( self::versions( $source )[ $lang ], 'raw' ) );
			exit;
		}
		$new = wp_insert_post(
			array(
				'post_type'    => $post->post_type,
				'post_status'  => 'draft',
				'post_title'   => $post->post_title,
				'post_content' => $post->post_content,
				'post_excerpt' => $post->post_excerpt,
				'menu_order'   => $post->menu_order,
				'post_author'  => get_current_user_id(),
				// 0.17.4: "…-malaysia-zh" from the English address, kept when the title is translated.
				'post_name'    => ( 'en' !== $lang && 'en' === self::of_post( $post ) && '' !== self::base_slug( $post ) ) ? self::base_slug( $post ) . '-' . $lang : '',
			),
			true
		);
		if ( is_wp_error( $new ) ) {
			wp_die( esc_html( $new->get_error_message() ) );
		}
		$is_news = 'post' === $post->post_type;
		foreach ( $is_news ? get_object_taxonomies( 'post' ) : NH_Post_Types::taxonomies() as $tax ) {
			if ( 'post_format' === $tax ) {
				continue;
			}
			$terms = wp_get_object_terms( $source, $tax );
			if ( $terms && ! is_wp_error( $terms ) ) {
				$keep = array();
				foreach ( $terms as $term ) {
					if ( 'post_tag' !== $tax || 0 !== strpos( $term->slug, 'lang-' ) ) {
						$keep[] = (int) $term->term_id;
					}
				}
				wp_set_object_terms( $new, $keep, $tax );
			}
		}
		$keys = $is_news ? array_merge( array( '_thumbnail_id', NH_Related::META ), NH_News::meta_keys() ) : array( NH_Access::META, '_thumbnail_id', NH_Faq::GROUP_META, NH_Faq::IDS_META, NH_Related::META );
		foreach ( $keys as $key ) {
			$value = get_post_meta( $source, $key, true );
			if ( '' !== $value && null !== $value ) {
				update_post_meta( $new, $key, $value );
			}
		}
		update_post_meta( $new, self::META, $lang );
		self::link( $new, $source );
		if ( $is_news ) {
			self::sync_tag( $new );
		}
		wp_safe_redirect( get_edit_post_link( $new, 'raw' ) );
		exit;
	}

	/* ---------- Admin list ---------- */

	public static function add_column( $columns ) {
		if ( count( self::enabled() ) > 1 ) {
			$columns['nh_lang'] = __( 'Language', 'neurohr-hub' );
		}
		return $columns;
	}

	public static function render_column( $column, $post_id ) {
		if ( 'nh_lang' !== $column ) {
			return;
		}
		echo esc_html( self::short( self::of_post( $post_id ) ) );
		$group = (int) get_post_meta( $post_id, self::GROUP, true );
		if ( $group ) {
			$others = get_posts( array( 'post_type' => get_post_type( $post_id ), 'post_status' => 'any', 'fields' => 'ids', 'posts_per_page' => 5, 'post__not_in' => array( $post_id ), 'meta_key' => self::GROUP, 'meta_value' => (string) $group, 'nh_all_langs' => true ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			foreach ( $others as $o ) {
				echo ' <a href="' . esc_url( get_edit_post_link( $o ) ) . '" title="' . esc_attr( get_the_title( $o ) ) . '">↔ ' . esc_html( self::short( self::of_post( $o ) ) ) . '</a>';
			}
		}
	}

	public static function list_filter( $post_type, $which = 'top' ) {
		if ( ! self::is_type( $post_type ) || 'top' !== $which || count( self::enabled() ) < 2 ) {
			return;
		}
		$current = isset( $_GET['nh_lang_f'] ) ? self::valid( wp_unslash( $_GET['nh_lang_f'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		echo '<select name="nh_lang_f"><option value="">' . esc_html__( 'All languages', 'neurohr-hub' ) . '</option>';
		foreach ( self::enabled() as $code => $info ) {
			echo '<option value="' . esc_attr( $code ) . '" ' . selected( $current, $code, false ) . '>' . esc_html( $info['name'] ) . '</option>';
		}
		echo '</select>';
	}

	public static function admin_filter( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || ! self::is_type( $query->get( 'post_type' ) ) || empty( $_GET['nh_lang_f'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$code = self::valid( wp_unslash( $_GET['nh_lang_f'] ) ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		if ( $code ) {
			$meta   = (array) $query->get( 'meta_query' );
			$meta[] = array( 'key' => self::META, 'value' => $code );
			$query->set( 'meta_query', $meta );
		}
	}

	/* ---------- Language tags of news posts (for one feed per language) ---------- */

	/** lang-en / lang-zh / lang-ms on a news post: exactly one, matching its language. */
	public static function sync_tag( $post_id ) {
		if ( 'post' !== get_post_type( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		$want  = 'lang-' . self::of_post( $post_id );
		$terms = wp_get_object_terms( $post_id, 'post_tag' );
		if ( is_wp_error( $terms ) ) {
			return;
		}
		$keep = array();
		$has  = false;
		$bad  = false;
		foreach ( $terms as $term ) {
			if ( 0 === strpos( $term->slug, 'lang-' ) ) {
				if ( $term->slug === $want ) {
					$has = true;
				} else {
					$bad = true;
					continue;
				}
			}
			$keep[] = (int) $term->term_id;
		}
		if ( $has && ! $bad ) {
			return;
		}
		if ( ! $has ) {
			$tag = get_term_by( 'slug', $want, 'post_tag' );
			if ( ! $tag ) {
				$made = wp_insert_term( $want, 'post_tag', array( 'slug' => $want ) );
				$tag  = is_wp_error( $made ) ? null : get_term( $made['term_id'], 'post_tag' );
			}
			if ( $tag ) {
				$keep[] = (int) $tag->term_id;
			}
		}
		wp_set_object_terms( $post_id, $keep, 'post_tag' );
	}

	/** The block editor saves tags after save_post: check again afterwards. */
	public static function sync_tag_rest( $post ) {
		self::sync_tag( $post->ID );
	}

	/** Every news post gets its tag (upgrade to 0.15). */
	public static function sync_all_tags() {
		$ids = get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'nh_all_langs' => true, 'suppress_filters' => true ) );
		foreach ( $ids as $id ) {
			self::sync_tag( $id );
		}
	}

	private static function hide_on_this_request() {
		return ! is_admin() && ! is_feed() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST );
	}

	/** Readers never see the lang-… tags (the theme's tag list, the news page). */
	public static function hide_tags( $terms, $post_id, $taxonomy ) {
		if ( 'post_tag' !== $taxonomy || ! is_array( $terms ) || ! self::hide_on_this_request() ) {
			return $terms;
		}
		return array_values(
			array_filter(
				$terms,
				function ( $t ) {
					return ! ( $t instanceof WP_Term && 0 === strpos( $t->slug, 'lang-' ) );
				}
			)
		);
	}

	/** …nor in tag clouds and tag lists (lookups by name, slug or post are left alone). */
	public static function hide_tags_list( $terms, $taxonomies, $args = array() ) {
		if ( ! is_array( $terms ) || ! in_array( 'post_tag', (array) $taxonomies, true ) || ! self::hide_on_this_request() ) {
			return $terms;
		}
		foreach ( array( 'object_ids', 'slug', 'name', 'include', 'term_taxonomy_id' ) as $key ) {
			if ( ! empty( $args[ $key ] ) ) {
				return $terms;
			}
		}
		return array_values(
			array_filter(
				$terms,
				function ( $t ) {
					return ! ( $t instanceof WP_Term && 'post_tag' === $t->taxonomy && 0 === strpos( $t->slug, 'lang-' ) );
				}
			)
		);
	}
}
