<?php
/**
 * Appearance settings and the building blocks of hub pages, also offered as shortcodes
 * for a custom page (Blocksy "Shortcode" block, Elementor, …):
 *
 *   [nh_hub_sections]                                   links to every section, with counts
 *   [nh_hub_search section="knowledge"]                 live search box
 *   [nh_hub_topics section="cases" items="5" columns="3"] topic cards
 *   [nh_hub_latest section="cases" count="6"]           latest resources as cards
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NH_Display {

	const OPTION = 'nh_hub_display';

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'inline_colors' ), 20 );
		add_shortcode( 'nh_hub_sections', array( __CLASS__, 'sc_sections' ) );
		add_shortcode( 'nh_hub_types', array( __CLASS__, 'sc_sections' ) ); // Old name (v0.3.1).
		add_shortcode( 'nh_hub_search', array( __CLASS__, 'sc_search' ) );
		add_shortcode( 'nh_hub_topics', array( __CLASS__, 'sc_topics' ) );
		add_shortcode( 'nh_hub_latest', array( __CLASS__, 'sc_latest' ) );
	}

	/* ---------- Settings ---------- */

	public static function defaults() {
		return array(
			'eyebrow'       => 'Welcome to',
			'title'         => 'NeuroHR Knowledge Hub',
			'intro'         => 'Explore practical HR guides, compliance tips and trend insights tailored for Malaysian SMEs.',
			'image_id'      => 0,
			'cases_title'   => 'Legal Case Insights',
			'cases_intro'   => 'Malaysian Industrial Court decisions, explained for employers and HR practitioners.',
			'faq_title'     => 'Frequently Asked Questions',
			'faq_intro'     => 'Quick answers about NeuroHR and how to use it.',
			'templates_title' => 'HR Templates',
			'templates_intro' => 'Ready-to-use letters, forms and policies for Malaysian employers.',
			'videos_title'    => 'Videos',
			'videos_intro'    => 'Short HR training and explainer videos.',

			'color'         => '#f47b20',
			'home_page'     => 0,
			'per_topic'     => 5,
			'require_login' => 1,
			'style_posts'   => 1,
			'news_label'    => 'HR News & Update',
			'news_intro'    => 'The latest employment law, payroll and policy changes in Malaysia, explained for employers and HR.',
			'review_months' => 12,
			'updated_days'  => 30,
			'print_notice'  => NH_Print::default_notice(),
			'lang_enabled'      => 'zh,en',
			'lang_default_new'  => 'zh',
			'lang_default_view' => 'zh',
			'lang_news'         => 'en',
			'news_sub_title'    => 'Get updates by email',
			'news_sub_text'     => 'New regulations and deadlines, straight to your inbox.',
			'mc_form'           => array(),
		);
	}

	public static function get( $key = null ) {
		$saved    = get_option( self::OPTION, array() );
		$settings = array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
		return null === $key ? $settings : ( isset( $settings[ $key ] ) ? $settings[ $key ] : null );
	}

	/**
	 * Settings are spread over several tabs but stored in one option, so only the fields
	 * the submitted tab contains are changed; everything else keeps its saved value.
	 * (Checkboxes send a hidden 0 first, so an unticked box is still "contained".)
	 */
	public static function sanitize( $input ) {
		$input = (array) $input;
		$d     = self::defaults();
		$out   = self::get(); // Current values (saved + defaults).
		$out   = array_intersect_key( $out, $d ); // Drop keys of removed features.

		foreach ( array( 'eyebrow', 'title', 'cases_title', 'faq_title', 'templates_title', 'videos_title', 'news_label', 'news_sub_title' ) as $key ) {
			if ( isset( $input[ $key ] ) ) {
				$out[ $key ] = sanitize_text_field( $input[ $key ] );
			}
		}
		foreach ( array( 'intro', 'cases_intro', 'faq_intro', 'templates_intro', 'videos_intro', 'print_notice', 'news_intro', 'news_sub_text' ) as $key ) {
			if ( isset( $input[ $key ] ) ) {
				$out[ $key ] = sanitize_textarea_field( $input[ $key ] );
			}
		}
		foreach ( array( 'image_id', 'home_page' ) as $key ) {
			if ( isset( $input[ $key ] ) ) {
				$out[ $key ] = absint( $input[ $key ] );
			}
		}
		if ( isset( $input['review_months'] ) ) {
			$out['review_months'] = max( 1, min( 60, absint( $input['review_months'] ) ) );
		}
		if ( isset( $input['updated_days'] ) ) {
			$out['updated_days'] = min( 365, absint( $input['updated_days'] ) );
		}
		if ( isset( $input['per_topic'] ) ) {
			$out['per_topic'] = max( 1, min( 10, absint( $input['per_topic'] ) ) );
		}
		if ( isset( $input['color'] ) ) {
			$color        = sanitize_hex_color( $input['color'] );
			$out['color'] = $color ? $color : $d['color'];
		}
		// Languages: the form sends lang_present so that unticking every box is noticed.
		if ( isset( $input['lang_present'] ) ) {
			$on = array();
			foreach ( (array) ( isset( $input['lang_enabled'] ) ? $input['lang_enabled'] : array() ) as $code ) {
				$code = NH_Lang::valid( $code );
				if ( $code ) {
					$on[] = $code;
				}
			}
			$out['lang_enabled'] = $on ? implode( ',', array_unique( $on ) ) : 'en';
			foreach ( array( 'lang_default_new', 'lang_default_view', 'lang_news' ) as $key ) {
				$code        = isset( $input[ $key ] ) ? NH_Lang::valid( $input[ $key ] ) : '';
				$out[ $key ] = ( $code && in_array( $code, explode( ',', $out['lang_enabled'] ), true ) ) ? $code : explode( ',', $out['lang_enabled'] )[0];
			}
		}
		// Mailchimp: a new embed code replaces the form; the tick removes it.
		if ( ! empty( $input['mc_remove'] ) ) {
			$out['mc_form'] = array();
		} elseif ( isset( $input['mc_code'] ) && '' !== trim( (string) $input['mc_code'] ) ) {
			$parsed = NH_News::parse_mailchimp( (string) $input['mc_code'] );
			if ( $parsed ) {
				$out['mc_form'] = $parsed;
			} else {
				add_settings_error( self::OPTION, 'nh_mc', __( 'This is not a Mailchimp embedded form code: the form was not changed.', 'neurohr-hub' ) );
			}
		}
		foreach ( array( 'require_login', 'style_posts' ) as $key ) {
			if ( isset( $input[ $key ] ) ) {
				$out[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
			}
		}
		return $out;
	}

	/** Hero texts of a section. */
	public static function hero_texts( $section ) {
		$s = NH_Sections::get( $section );
		if ( ! $s ) {
			return array( 'eyebrow' => '', 'title' => '', 'intro' => '', 'image_id' => 0 );
		}
		return array( 'eyebrow' => $s['eyebrow'], 'title' => $s['title'], 'intro' => $s['intro'], 'image_id' => (int) $s['image_id'] );
	}

	/* ---------- Colours and assets ---------- */

	public static function inline_colors() {
		if ( wp_style_is( 'nh-hub', 'enqueued' ) ) {
			wp_add_inline_style( 'nh-hub', self::color_css() );
		}
	}

	public static function color_css() {
		$color = (string) self::get( 'color' );
		if ( 4 === strlen( $color ) ) { // #abc -> #aabbcc, so the 10% tint below is valid.
			$color = '#' . $color[1] . $color[1] . $color[2] . $color[2] . $color[3] . $color[3];
		}
		// Darker shade for hover states (computed here so older browsers without color-mix() get it too).
		$dark = '#';
		foreach ( array( 1, 3, 5 ) as $i ) {
			$dark .= str_pad( dechex( (int) round( hexdec( substr( $color, $i, 2 ) ) * 0.82 ) ), 2, '0', STR_PAD_LEFT );
		}
		return '.nh-hub{--nh-primary:' . $color . ';--nh-primary-soft:' . $color . '1a;--nh-primary-dark:' . $dark . ';}';
	}

	/** Shortcodes can sit on any page: load the stylesheet when one renders. */
	public static function ensure_assets() {
		if ( ! wp_style_is( 'nh-hub', 'enqueued' ) ) {
			wp_enqueue_style( 'nh-hub', NH_HUB_URL . 'assets/hub.css', array(), NH_HUB_VERSION );
			wp_add_inline_style( 'nh-hub', self::color_css() );
		}
	}

	/* ---------- Custom Knowledge Hub home ---------- */

	public static function custom_home_page() {
		$id = (int) self::get( 'home_page' );
		return ( $id && 'publish' === get_post_status( $id ) ) ? $id : 0;
	}

	public static function render_custom_home( $page_id ) {
		// The global post here is a resource from the main query. Point it at the page while
		// rendering, otherwise content filters (incl. the access gate) act on that resource.
		global $post;
		$previous = $post;
		$post     = get_post( $page_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride -- restored below.
		setup_postdata( $post );

		if ( did_action( 'elementor/loaded' ) && class_exists( '\Elementor\Plugin' )
			&& \Elementor\Plugin::$instance->documents->get( $page_id ) && \Elementor\Plugin::$instance->documents->get( $page_id )->is_built_with_elementor() ) {
			$html = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $page_id, true );
		} else {
			$html = apply_filters( 'the_content', $post->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- core filter.
		}

		$post = $previous; // phpcs:ignore WordPress.WP.GlobalVariablesOverride -- restoring.
		if ( $previous ) {
			setup_postdata( $previous );
		}
		return $html;
	}

	/* ---------- Building blocks ---------- */

	public static function render_hero( $section ) {
		$t = self::hero_texts( $section );
		ob_start();
		?>
		<section class="nh-hero<?php echo $t['image_id'] ? ' nh-hero--media' : ''; ?>">
			<?php if ( $t['image_id'] ) : ?>
				<div class="nh-hero__media"><?php echo wp_get_attachment_image( $t['image_id'], 'large', false, array( 'class' => 'nh-hero__img', 'loading' => 'eager' ) ); ?></div>
			<?php endif; ?>
			<div class="nh-hero__text">
				<?php $nh_stats = self::stats_line( $section, $t['eyebrow'] ); ?>
				<?php if ( $nh_stats ) : // 0.18: "26 ARTICLES · UPDATED 13 DEC 2026" (or your own small heading). ?>
					<p class="nh-hero__eyebrow nh-hero__eyebrow--stats"><span class="nh-hero__dot" aria-hidden="true"></span><?php echo esc_html( $nh_stats ); ?></p>
				<?php elseif ( $t['eyebrow'] ) : ?>
					<p class="nh-hero__eyebrow"><?php echo esc_html( $t['eyebrow'] ); ?></p>
				<?php endif; ?>
				<h1 class="nh-hero__title"><?php echo esc_html( $t['title'] ); ?></h1>
				<?php if ( $t['intro'] ) : ?>
					<p class="nh-hero__intro"><?php echo esc_html( $t['intro'] ); ?></p>
				<?php endif; ?>
			</div>
		</section>
		<?php
		return ob_get_clean();
	}

	/**
	 * Live search box. Searches one section (and optionally one topic) as you type;
	 * Enter opens the full results page of that section/topic.
	 */
	public static function search_box( $section = 'knowledge', $topic = null, $value = '' ) {
		self::ensure_assets();
		NH_Search::enqueue();
		$data   = NH_Sections::get( $section );
		$scope  = $topic ? $topic->name : ( $data ? $data['label'] : '' );
		$action = NH_Rewrite::url( $section, $topic ? $topic->slug : '' );
		/* translators: %s: section or topic name */
		$placeholder = sprintf( __( 'Search %s', 'neurohr-hub' ), $scope );
		$uid         = 'nh-s-' . wp_unique_id();
		ob_start();
		?>
		<form class="nh-searchbox" method="get" action="<?php echo esc_url( $action ); ?>" role="search"
			data-section="<?php echo esc_attr( $section ); ?>" data-topic="<?php echo $topic ? (int) $topic->term_id : 0; ?>">
			<svg class="nh-searchbox__icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
			<input type="search" name="q" value="<?php echo esc_attr( $value ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>…"
				autocomplete="off" role="combobox" aria-expanded="false" aria-autocomplete="list" aria-controls="<?php echo esc_attr( $uid ); ?>" aria-label="<?php echo esc_attr( $placeholder ); ?>">
			<button type="submit" class="nh-searchbox__btn"><?php esc_html_e( 'Search', 'neurohr-hub' ); ?></button>
			<?php do_action( 'nh_hub_search_after_button' ); ?>
			<div class="nh-live" id="<?php echo esc_attr( $uid ); ?>" role="listbox" hidden></div>
		</form>
		<?php
		return ob_get_clean();
	}

	/** Topic cards of a section: icon, name, count, first items, "Explore more". */
	public static function topic_cards( $section, $items = null, $columns = 3 ) {
		self::ensure_assets();
		$items   = max( 1, min( 10, (int) ( $items ? $items : self::get( 'per_topic' ) ) ) );
		$columns = max( 1, min( 4, (int) $columns ) );
		$topics  = NH_Sections::topics( $section );
		if ( ! $topics ) {
			return '<p class="nh-empty">' . esc_html__( 'Nothing here yet.', 'neurohr-hub' ) . '</p>';
		}

		$cache_key = 'nh_cards_' . $section . '_' . $items . '_' . NH_Lang::list_key(); // One version per content, in the reader's language (or only the language picked: All · EN · 中文).
		$cards     = get_transient( $cache_key );
		if ( ! is_array( $cards ) ) {
			$cards = array();
			foreach ( $topics as $topic ) {
				$q = new WP_Query(
					array(
						'post_type'      => NH_Post_Types::CPT,
						'post_status'    => 'publish',
						'posts_per_page' => $items,
						'fields'         => 'ids',
						'orderby'        => 'title',
						'order'          => 'ASC',
						'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery -- cached.
							NH_Sections::type_clause( $section ),
							array( 'taxonomy' => $topic->taxonomy, 'terms' => $topic->term_id ),
						),
					)
				);
				$cards[ $topic->term_id ] = array( 'ids' => $q->posts, 'total' => (int) $q->found_posts );
			}
			set_transient( $cache_key, $cards, DAY_IN_SECONDS );
			NH_Frontend::remember_cache_key( $cache_key );
		}

		ob_start();
		?>
		<?php
		$shown = false;
		foreach ( $cards as $card_check ) {
			$shown = $shown || ! empty( $card_check['ids'] );
		}
		if ( ! $shown && NH_Lang::filter() ) {
			return NH_Lang::empty_state();
		}
		?>
		<?php $nh_files = 'download' === self::section_kind( $section ); // Templates: file type + ↓ on each row. ?>
		<?php wp_enqueue_script( 'nh-topics-masonry', NH_HUB_URL . 'assets/topics-masonry.js', array(), NH_HUB_VERSION, true ); ?>
		<div class="nh-topics-grid" style="--nh-cols:<?php echo (int) $columns; ?>">
			<?php foreach ( $topics as $topic ) : ?>
				<?php
				$card = isset( $cards[ $topic->term_id ] ) ? $cards[ $topic->term_id ] : array( 'ids' => array(), 'total' => 0 );
				if ( ! $card['ids'] ) {
					continue;
				}
				$url = NH_Lang::keep_filter( NH_Rewrite::url( $section, $topic->slug ) );
				?>
				<section class="nh-topic-card">
					<header class="nh-topic-card__head">
						<span class="nh-topic-card__icon"><?php echo self::topic_icon( $topic ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method. ?></span>
						<h2 class="nh-topic-card__title"><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $topic->name ); ?></a></h2>
						<span class="nh-topic-card__count"><?php echo (int) $card['total']; ?></span>
					</header>
					<ul class="nh-topic-card__list">
						<?php foreach ( $card['ids'] as $id ) : ?>
							<li<?php echo $nh_files ? ' class="nh-li-file"' : ''; ?>>
								<?php echo $nh_files ? self::file_badge( $id ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method. ?>
								<a href="<?php echo esc_url( get_permalink( $id ) ); ?>"><?php echo esc_html( get_the_title( $id ) ); ?></a>
								<?php echo NH_Review::badge( $id ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method. ?>
								<?php echo NH_Lang::badge( $id ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method. ?>
								<?php echo $nh_files ? self::download_button( $id, true ) : self::lock_icon( $id ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method. ?>
							</li>
						<?php endforeach; ?>
					</ul>
					<?php if ( $card['total'] > count( $card['ids'] ) ) : ?>
						<a class="nh-topic-card__more" href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Explore more', 'neurohr-hub' ); ?> ›</a>
					<?php endif; ?>
				</section>
			<?php endforeach; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/** All FAQs as an accordion (the FAQ section has no topics). */
	public static function faq_list() {
		self::ensure_assets();
		$faqs = get_posts(
			array(
				'post_type'      => NH_Post_Types::CPT,
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
				'tax_query'      => array( NH_Types::kind_clause( 'faq' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		if ( ! $faqs ) {
			return '<p class="nh-empty">' . esc_html__( 'No questions yet.', 'neurohr-hub' ) . '</p>';
		}
		global $post;
		$previous = $post;
		ob_start();
		echo '<div class="nh-panel nh-faq-list">';
		foreach ( $faqs as $faq ) {
			$post = $faq; // phpcs:ignore WordPress.WP.GlobalVariablesOverride -- the access gate reads the global post; restored below.
			setup_postdata( $post );
			nh_hub_render_faq( $faq );
		}
		echo '</div>';
		$post = $previous; // phpcs:ignore WordPress.WP.GlobalVariablesOverride -- restoring.
		if ( $previous ) {
			setup_postdata( $previous );
		}
		return ob_get_clean();
	}

	/** Lock icon for members who cannot open an item (guests are never on hub pages when login is required). */
	public static function lock_icon( $id ) {
		if ( ! is_user_logged_in() || NH_Access::can_view( $id ) ) {
			return '';
		}
		return sprintf(
			'<span class="nh-lock-icon" title="%1$s" aria-label="%2$s">&#128274;</span>',
			esc_attr( nh_hub_level_label( NH_Access::get_post_level( $id ) ) ),
			esc_attr__( 'Members only', 'neurohr-hub' )
		);
	}

	/** Uploaded topic icon, else (0.18) one picked from the topic's name, else a book. */
	public static function topic_icon( $topic ) {
		$image_id = (int) get_term_meta( $topic->term_id, 'nh_image_id', true );
		if ( $image_id && wp_attachment_is_image( $image_id ) ) {
			return wp_get_attachment_image( $image_id, 'thumbnail', false, array( 'alt' => '', 'loading' => 'lazy' ) );
		}
		$guess = self::guess_topic_icon( $topic->name );
		if ( $guess ) {
			return $guess;
		}
		return '<svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5z"/><path d="M4 20.5A2.5 2.5 0 0 1 6.5 18H20v3H6.5A2.5 2.5 0 0 1 4 20.5z"/><path d="M9 7h7M9 10.5h5"/></svg>';
	}

	/** A fitting line icon for a topic name (Culture → people, Contracts → document …), or ''. */
	public static function guess_topic_icon( $name ) {
		$n     = strtolower( (string) $name );
		$paths = array(
			'culture|engagement|people|team|wellbeing|diversity'          => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.5 3.4-5.5 6.5-5.5s5.7 2 6.5 5.5"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18.5 14.8c1.6.8 2.6 2.6 3 5.2"/>',
			'discipline|conduct|misconduct|grievance|investigation'      => '<path d="M12 3l8 3v6c0 4.5-3.4 8-8 9-4.6-1-8-4.5-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
			'dismissal|termination|retrench|resign|exit|separation'      => '<path d="M14 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4"/><path d="M10 16l-4-4 4-4M6 12h10"/>',
			'contract|document|letter|form|policy|policies|handbook'     => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h4"/>',
			'law|legal|compliance|act|regulation|court|statutory'        => '<path d="M12 3v18M7 21h10M5 7h14"/><path d="M5 7l-3 7a3.5 3.5 0 0 0 6 0zM19 7l-3 7a3.5 3.5 0 0 0 6 0z"/>',
			'payroll|salary|wage|pay|epf|socso|eis|pcb|tax|benefit|compensation' => '<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 9v.01M18 15v.01"/>',
			'leave|holiday|attendance|working hours|overtime|time'       => '<rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M8 3v4M16 3v4M3.5 10h17"/>',
			'hiring|recruit|onboard|talent|interview|probation'          => '<circle cx="10" cy="8" r="3.5"/><path d="M3.5 20c.8-3.5 3.4-5.5 6.5-5.5 1.4 0 2.6.4 3.7 1.1M18 14v6M15 17h6"/>',
			'safety|health|osh|wellness|medical'                         => '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>',
			'tech|analytics|data|digital|system|ai'                      => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
			'strategy|function|planning|organisation|organization|leadership|management' => '<circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="4"/><circle cx="12" cy="12" r="1"/>',
			'training|learning|development|performance|skill'            => '<path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v5c2 2 10 2 12 0v-5"/>',
		);
		foreach ( $paths as $words => $svg ) {
			if ( preg_match( '/\b(' . $words . ')/', $n ) ) {
				return '<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $svg . '</svg>';
			}
		}
		return '';
	}

	/* ---------- Section home, 0.18 ---------- */

	/** What a section holds: article, case-study, faq, download or video. */
	public static function section_kind( $section ) {
		$data = NH_Sections::get( $section );
		if ( NH_Sections::is_faq( $section ) ) {
			return 'faq';
		}
		return ( $data && $data['type_ids'] ) ? NH_Types::kind( $data['type_ids'][0] ) : 'article';
	}

	/** Count and last update of a section (cached until content changes). */
	public static function section_stats( $section ) {
		$key   = 'nh_sec_stats_' . $section . '_' . NH_Lang::list_key();
		$stats = get_transient( $key );
		if ( ! is_array( $stats ) ) {
			$q     = new WP_Query(
				array(
					'post_type'      => NH_Post_Types::CPT,
					'post_status'    => 'publish',
					'posts_per_page' => 1,
					'orderby'        => 'modified',
					'order'          => 'DESC',
					'tax_query'      => array( NH_Sections::type_clause( $section ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
					'nh_all_langs'   => false,
				)
			);
			$stats = array(
				'count'   => (int) $q->found_posts,
				'updated' => $q->posts ? get_post_modified_time( 'Y-m-d', false, $q->posts[0] ) : '',
			);
			set_transient( $key, $stats, 12 * HOUR_IN_SECONDS );
			NH_Frontend::remember_cache_key( $key );
		}
		return $stats;
	}

	/**
	 * "26 ARTICLES · UPDATED 13 DEC 2026" — shown when the section's small heading is empty
	 * or still the old "Welcome to". Your own small heading is kept.
	 */
	public static function stats_line( $section, $eyebrow = '' ) {
		$eyebrow = trim( (string) $eyebrow );
		if ( '' !== $eyebrow && 0 !== strcasecmp( $eyebrow, 'Welcome to' ) ) {
			return '';
		}
		$st = self::section_stats( $section );
		if ( ! $st['count'] ) {
			return __( 'Coming Soon', 'neurohr-hub' );
		}
		$units = array(
			'article'    => array( __( 'article', 'neurohr-hub' ), __( 'articles', 'neurohr-hub' ) ),
			'case-study' => array( __( 'case', 'neurohr-hub' ), __( 'cases', 'neurohr-hub' ) ),
			'faq'        => array( __( 'question', 'neurohr-hub' ), __( 'questions', 'neurohr-hub' ) ),
			'download'   => array( __( 'template', 'neurohr-hub' ), __( 'templates', 'neurohr-hub' ) ),
			'video'      => array( __( 'video', 'neurohr-hub' ), __( 'videos', 'neurohr-hub' ) ),
		);
		$u    = $units[ self::section_kind( $section ) ] ?? $units['article'];
		$line = $st['count'] . ' ' . ( 1 === $st['count'] ? $u[0] : $u[1] );
		if ( $st['updated'] ) {
			/* translators: %s: date */
			$line .= ' · ' . sprintf( __( 'Updated %s', 'neurohr-hub' ), date_i18n( 'j M Y', strtotime( $st['updated'] . ' 12:00:00' ) ) );
		}
		return $line;
	}

	/** Newest items of a section (one version per content, in the reader's language / the filter). */
	public static function section_items( $section, $count = 3 ) {
		return get_posts(
			array(
				'post_type'           => NH_Post_Types::CPT,
				'post_status'         => 'publish',
				'posts_per_page'      => $count,
				'orderby'             => 'date',
				'order'               => 'DESC',
				'ignore_sticky_posts' => true,
				'tax_query'           => array( NH_Sections::type_clause( $section ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
				'suppress_filters'    => false,
			)
		);
	}

	/** "EMPLOYMENT CONTRACTS · 13 Dec 2026" + Updated / 中文·EN badges. */
	private static function item_meta( $post, $section ) {
		$data  = NH_Sections::get( $section );
		$terms = ( $data && $data['taxonomy'] ) ? get_the_terms( $post, $data['taxonomy'] ) : array();
		$h     = '<span class="nh-imeta">';
		if ( $terms && ! is_wp_error( $terms ) ) {
			$h .= '<span class="nh-imeta__cat">' . esc_html( $terms[0]->name ) . '</span><span aria-hidden="true">·</span>';
		}
		$h .= '<time datetime="' . esc_attr( get_the_date( 'Y-m-d', $post ) ) . '">' . esc_html( get_the_date( 'j M Y', $post ) ) . '</time>';
		$h .= NH_Review::badge( $post->ID ) . NH_Lang::badge( $post->ID );
		return $h . '</span>';
	}

	/** File type of a template: DOCX, PDF, XLSX … */
	public static function file_type( $post_id ) {
		$file = class_exists( 'NH_Media' ) ? NH_Media::get_file( $post_id ) : null;
		$name = $file ? (string) $file['name'] : (string) get_post_meta( $post_id, '_nh_file_url', true );
		$ext  = strtolower( pathinfo( (string) wp_parse_url( $name, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
		return $ext ? $ext : 'file';
	}

	private static function file_badge( $post_id ) {
		$ext = self::file_type( $post_id );
		return '<span class="nh-fbadge nh-fbadge--' . esc_attr( $ext ) . '">' . esc_html( strtoupper( $ext ) ) . '</span>';
	}

	/** Download button, or a lock to the upgrade page for members without access. */
	private static function download_button( $post_id, $small = false ) {
		if ( ! class_exists( 'NH_Media' ) || ! NH_Media::has_download( $post_id ) ) {
			return '';
		}
		$icon = '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v11M7 10l5 5 5-5M5 20h14"/></svg>';
		if ( ! NH_Access::can_view( $post_id ) ) {
			$lock = '<svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>';
			$url  = NH_Access::upgrade_url( NH_Access::get_post_level( $post_id ) );
			return $small
				? '<a class="nh-dl nh-dl--lock" href="' . esc_url( $url ) . '" title="' . esc_attr__( 'Upgrade to download', 'neurohr-hub' ) . '" aria-label="' . esc_attr__( 'Upgrade to download', 'neurohr-hub' ) . '">' . $lock . '</a>'
				: '<a class="nh-btn nh-btn--line" href="' . esc_url( $url ) . '">' . $lock . esc_html__( 'Upgrade', 'neurohr-hub' ) . '</a>';
		}
		return $small
			? '<a class="nh-dl" href="' . esc_url( NH_Media::download_url( $post_id ) ) . '" rel="nofollow" title="' . esc_attr__( 'Download', 'neurohr-hub' ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: title */ __( 'Download %s', 'neurohr-hub' ), get_the_title( $post_id ) ) ) . '">' . $icon . '</a>'
			: '<a class="nh-btn nh-btn--primary" href="' . esc_url( NH_Media::download_url( $post_id ) ) . '" rel="nofollow">' . $icon . esc_html__( 'Download', 'neurohr-hub' ) . '</a>';
	}

	/** Computers: "Latest" — the 3 newest, as cards. */
	public static function latest_cards( $section ) {
		$items = self::section_items( $section, 3 );
		if ( ! $items ) {
			return '';
		}
		$st   = self::section_stats( $section );
		$kind = self::section_kind( $section );
		$h    = '<section class="nh-latest3"><div class="nh-sechead"><h2>' . esc_html__( 'Latest', 'neurohr-hub' ) . '</h2>';
		/* translators: %d: number of items */
		$h .= '<a href="#nh-browse" class="nh-sechead__all">' . esc_html( sprintf( __( 'See all %d', 'neurohr-hub' ), $st['count'] ) ) . ' <span aria-hidden="true">↓</span></a></div><div class="nh-latest3__grid">'; // No "all items" page: jumps to the topics below.
		foreach ( $items as $p ) {
			$sub = 'download' === $kind
				? strtoupper( self::file_type( $p->ID ) ) . ( NH_Media::get_file( $p->ID ) ? ' · ' . NH_Media::format_size( NH_Media::get_file( $p->ID )['size'] ) : '' )
				: nh_hub_excerpt( $p, 18 );
			$h .= '<a class="nh-latest3__card" href="' . esc_url( get_permalink( $p ) ) . '">' . self::item_meta( $p, $section ) . '<span class="nh-latest3__t">' . esc_html( get_the_title( $p ) ) . '</span><span class="nh-latest3__x">' . esc_html( $sub ) . '</span></a>';
		}
		return $h . '</div></section>';
	}

	/** Fewer than 6 items: one simple list instead of topic cards (templates with View / Download). */
	public static function section_list( $section ) {
		$items = self::section_items( $section, 6 );
		if ( ! $items ) {
			return NH_Lang::filter() ? NH_Lang::empty_state() : self::coming_soon( $section );
		}
		$kind  = self::section_kind( $section );
		$label = NH_Sections::get( $section )['label'] ?? '';
		/* translators: %s: section name */
		$h  = '<section class="nh-seclist"><div class="nh-sechead"><h2>' . esc_html( sprintf( __( 'All %s', 'neurohr-hub' ), $label ) ) . '</h2></div><div class="nh-panel nh-seclist__rows">';
		foreach ( $items as $p ) {
			if ( 'download' === $kind ) {
				$file = NH_Media::get_file( $p->ID );
				$n    = (int) get_post_meta( $p->ID, NH_Media::COUNT_META, true );
				$h   .= '<div class="nh-seclist__row nh-seclist__row--file">' . self::file_badge( $p->ID ) . '<span class="nh-seclist__main">' . self::item_meta( $p, $section ) . '<a class="nh-seclist__t" href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a>';
				$bits = array_filter( array( $file ? NH_Media::format_size( $file['size'] ) : '', $n ? sprintf( /* translators: %d: downloads */ _n( '%d download', '%d downloads', $n, 'neurohr-hub' ), $n ) : '' ) );
				$h   .= $bits ? '<span class="nh-seclist__x">' . esc_html( implode( ' · ', $bits ) ) . '</span>' : '';
				$h   .= '</span><span class="nh-seclist__btns"><a class="nh-btn nh-btn--line" href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html__( 'View', 'neurohr-hub' ) . '</a>' . self::download_button( $p->ID ) . '</span></div>';
			} else {
				$h .= '<a class="nh-seclist__row" href="' . esc_url( get_permalink( $p ) ) . '"><span class="nh-seclist__main">' . self::item_meta( $p, $section ) . '<span class="nh-seclist__t">' . esc_html( get_the_title( $p ) ) . '</span></span>' . self::lock_icon( $p->ID ) . '<span class="nh-seclist__go" aria-hidden="true">›</span></a>';
			}
		}
		return $h . '</div></section>';
	}

	/** Nothing in a section yet: "… Coming Soon" and the other sections. */
	public static function coming_soon( $section ) {
		$label = NH_Sections::get( $section )['label'] ?? '';
		$h     = '<section class="nh-panel nh-soon"><span class="nh-soon__icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"><rect x="2.5" y="5" width="19" height="14" rx="3"/><path d="M10 9.5v5l4.5-2.5z" fill="currentColor"/></svg></span>';
		/* translators: %s: section name */
		$h .= '<h2>' . esc_html( sprintf( __( '%s Coming Soon', 'neurohr-hub' ), $label ) ) . '</h2><p>' . esc_html__( 'We are working on it. Until then, these can help:', 'neurohr-hub' ) . '</p><div class="nh-soon__go">';
		foreach ( NH_Sections::visible() as $key => $data ) {
			if ( $key === $section ) {
				continue;
			}
			$st = self::section_stats( $key );
			if ( ! $st['count'] ) {
				continue;
			}
			$h .= '<a href="' . esc_url( NH_Rewrite::url( $key ) ) . '"><strong>' . esc_html( $data['label'] ) . '</strong><small>' . esc_html( self::stats_line( $key ) ) . '</small></a>';
		}
		return $h . '</div></section>';
	}

	/* ---------- Shortcodes ---------- */

	private static function section_att( $atts ) {
		$key = isset( $atts['section'] ) ? sanitize_key( $atts['section'] ) : 'knowledge';
		return NH_Sections::get( $key ) ? $key : 'knowledge';
	}

	public static function sc_sections() {
		self::ensure_assets();
		ob_start();
		echo '<div class="nh-hub nh-sc"><nav class="nh-sections" aria-label="' . esc_attr__( 'Sections', 'neurohr-hub' ) . '">';
		foreach ( NH_Sections::visible() as $key => $section ) {
			printf(
				'<a href="%1$s">%2$s <span class="nh-count">%3$d</span></a>',
				esc_url( NH_Rewrite::url( $key ) ),
				esc_html( $section['label'] ),
				(int) NH_Sections::count( $key )
			);
		}
		echo '</nav></div>';
		return ob_get_clean();
	}

	public static function sc_search( $atts = array() ) {
		return '<div class="nh-hub nh-sc">' . self::search_box( self::section_att( (array) $atts ) ) . '</div>';
	}

	public static function sc_topics( $atts = array() ) {
		$atts = shortcode_atts( array( 'section' => 'knowledge', 'items' => self::get( 'per_topic' ), 'columns' => 3 ), $atts, 'nh_hub_topics' );
		return '<div class="nh-hub nh-sc">' . self::topic_cards( self::section_att( $atts ), $atts['items'], $atts['columns'] ) . '</div>';
	}

	/**
	 * [nh_hub_latest] — newest resources as cards.
	 * section: knowledge | cases | faq | templates | videos | all, or several: "knowledge,videos"
	 * topic:   HR Topic or Case Topic slug(s): "termination-dismissal,dismissal-cases"
	 * access:  "public" = only free samples (Everyone)
	 * count:   1–24 (default 6)
	 */
	public static function sc_latest( $atts = array() ) {
		self::ensure_assets();
		$atts = shortcode_atts( array( 'section' => 'knowledge', 'count' => 6, 'access' => '', 'topic' => '' ), $atts, 'nh_hub_latest' );
		$args = array(
			'post_type'      => NH_Post_Types::CPT,
			'post_status'    => 'publish',
			'posts_per_page' => max( 1, min( 24, (int) $atts['count'] ) ),
		);
		$tax_query = array();

		$sections = array_filter( array_map( 'sanitize_key', array_map( 'trim', explode( ',', (string) $atts['section'] ) ) ) );
		if ( ! in_array( 'all', $sections, true ) ) {
			$types = array();
			foreach ( $sections as $key ) {
				$section = NH_Sections::get( $key );
				if ( $section && 'all' !== $key ) {
					$types = array_merge( $types, $section['type_ids'] );
				}
			}
			if ( ! $types ) {
				$types = NH_Sections::get( 'knowledge' )['type_ids'];
			}
			$tax_query[] = array( 'taxonomy' => NH_Post_Types::TAX_TYPE, 'field' => 'term_id', 'terms' => $types ? array_values( array_unique( $types ) ) : array( 0 ) );
		}

		$topics = array_filter( array_map( 'sanitize_title', array_map( 'trim', explode( ',', (string) $atts['topic'] ) ) ) );
		if ( $topics ) {
			$any = array( 'relation' => 'OR' );
			foreach ( array_keys( NH_Sections::topic_taxonomies() ) as $taxonomy ) {
				$any[] = array( 'taxonomy' => $taxonomy, 'field' => 'slug', 'terms' => $topics );
			}
			$tax_query[] = $any;
		}
		if ( $tax_query ) {
			$args['tax_query'] = array_merge( array( 'relation' => 'AND' ), $tax_query ); // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		// access="public": only free samples — for a public page that shows what members get.
		if ( 'public' === $atts['access'] ) {
			$args['meta_key']   = NH_Access::META; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['meta_value'] = '0'; // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		$posts = get_posts( $args );
		if ( ! $posts ) {
			return '';
		}
		ob_start();
		echo '<div class="nh-hub nh-sc"><div class="nh-grid">';
		foreach ( $posts as $p ) {
			nh_hub_render_card( $p );
		}
		echo '</div></div>';
		return ob_get_clean();
	}
}
