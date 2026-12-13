<?php
/**
 * HR News & Updates: the news parts of WordPress posts (0.17).
 *
 * - Editor → "News details" box: status (Coming into force / In force / Event), effective
 *   date, who is affected, what employers need to do, official source and official documents
 *   (related hub guides stay in the "Related guides and templates" box). All optional.
 * - "Coming into force" shows as "In force" by itself once the effective date has passed.
 * - Key Dates: news with an effective date, the coming ones first.
 * - Email updates box: a Mailchimp embedded form (Settings → Look → News posts), drawn in the
 *   hub design and sent without leaving the page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NH_News {

	const STATUS    = '_nh_news_status';
	const EFFECTIVE = '_nh_news_effective';
	const AFFECTED  = '_nh_news_affected';
	const ACTIONS   = '_nh_news_actions';
	const SOURCE    = '_nh_news_source';
	const SRC_LABEL = '_nh_news_source_label';
	const DOCS      = '_nh_news_docs';
	const NONCE     = 'nh_hub_news_nonce';

	public static function init() {
		if ( is_admin() ) {
			add_action( 'add_meta_boxes_post', array( __CLASS__, 'add_meta_box' ) );
			add_action( 'save_post_post', array( __CLASS__, 'save' ), 10, 2 );
		}
	}

	public static function meta_keys() {
		return array( self::STATUS, self::EFFECTIVE, self::AFFECTED, self::ACTIONS, self::SOURCE, self::SRC_LABEL, self::DOCS );
	}

	/* ---------- Data ---------- */

	public static function statuses() {
		return array(
			''       => __( 'None', 'neurohr-hub' ),
			'coming' => __( 'Coming into force', 'neurohr-hub' ),
			'inforce' => __( 'In force', 'neurohr-hub' ),
			'event'  => __( 'Event', 'neurohr-hub' ),
		);
	}

	/** Effective date as Y-m-d, or ''. */
	public static function effective( $post_id ) {
		$date = (string) get_post_meta( $post_id, self::EFFECTIVE, true );
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : '';
	}

	public static function format_date( $ymd, $format = '' ) {
		$ts = strtotime( $ymd . ' 12:00:00' );
		return $ts ? date_i18n( $format ? $format : get_option( 'date_format' ), $ts ) : '';
	}

	/** Status of a news post, with "Coming into force" turning into "In force" after the date. */
	public static function status( $post_id ) {
		$status = (string) get_post_meta( $post_id, self::STATUS, true );
		if ( ! isset( self::statuses()[ $status ] ) ) {
			$status = '';
		}
		$date = self::effective( $post_id );
		if ( 'coming' === $status && $date && $date <= current_time( 'Y-m-d' ) ) {
			$status = 'inforce';
		}
		return $status;
	}

	/** Chip text and modifier: array( 'label' => 'In force · 1 Oct 2025', 'class' => 'inforce' ), or null. */
	public static function chip( $post_id ) {
		$status = self::status( $post_id );
		if ( '' === $status ) {
			return null;
		}
		$date  = self::effective( $post_id );
		$label = self::statuses()[ $status ];
		if ( $date ) {
			$label .= ' · ' . self::format_date( $date );
		}
		return array( 'label' => $label, 'class' => $status );
	}

	public static function chip_html( $post_id ) {
		$chip = self::chip( $post_id );
		return $chip ? '<span class="nh-news-chip nh-news-chip--' . esc_attr( $chip['class'] ) . '">' . esc_html( $chip['label'] ) . '</span>' : '';
	}

	/** "What employers need to do": one action per line. */
	public static function actions( $post_id ) {
		$lines = preg_split( '/\r\n|\r|\n/', (string) get_post_meta( $post_id, self::ACTIONS, true ) );
		return array_values( array_filter( array_map( 'trim', $lines ), 'strlen' ) );
	}

	/** Official documents: list of array( title, url ). */
	public static function docs( $post_id ) {
		$out = array();
		foreach ( (array) get_post_meta( $post_id, self::DOCS, true ) as $doc ) {
			if ( is_array( $doc ) && ! empty( $doc['url'] ) ) {
				$out[] = array(
					'title' => ! empty( $doc['title'] ) ? $doc['title'] : wp_basename( (string) wp_parse_url( $doc['url'], PHP_URL_PATH ) ),
					'url'   => $doc['url'],
				);
			}
		}
		return $out;
	}

	/** First category of a post (not "Uncategorized" when it has others). */
	public static function category( $post ) {
		$cats = get_the_category( is_object( $post ) ? $post->ID : $post );
		if ( ! $cats ) {
			return null;
		}
		$default = (int) get_option( 'default_category' );
		foreach ( $cats as $cat ) {
			if ( (int) $cat->term_id !== $default ) {
				return $cat;
			}
		}
		return $cats[0];
	}

	/**
	 * Key Dates: news with an effective date — coming ones first (soonest first), then the
	 * most recent ones already in force. One version per content, in the reader's language.
	 */
	public static function key_dates( $limit = 4 ) {
		$today = current_time( 'Y-m-d' );
		$base  = array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'no_found_rows'  => true,
			'nh_all_langs'   => true, // Dates may be set on one version only: mapped to the reader's version below.
			'meta_key'       => self::EFFECTIVE, // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'        => 'meta_value',
		);
		$coming = get_posts(
			array_merge(
				$base,
				array(
					'posts_per_page' => $limit * 2,
					'order'          => 'ASC',
					'meta_query'     => array( array( 'key' => self::EFFECTIVE, 'value' => $today, 'compare' => '>', 'type' => 'DATE' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
				)
			)
		);
		$past = array();
		if ( count( $coming ) < $limit * 2 ) {
			$past = get_posts(
				array_merge(
					$base,
					array(
						'posts_per_page' => $limit * 2,
						'order'          => 'DESC',
						'meta_query'     => array( array( 'key' => self::EFFECTIVE, 'value' => array( '1900-01-01', $today ), 'compare' => 'BETWEEN', 'type' => 'DATE' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
					)
				)
			);
		}
		$out  = array();
		$seen = array();
		foreach ( array( array( $coming, true ), array( $past, false ) ) as $set ) {
			foreach ( $set[0] as $p ) {
				$show = NH_Lang::shown_id( $p->ID );
				if ( isset( $seen[ $show ] ) || 'publish' !== get_post_status( $show ) ) {
					continue;
				}
				$seen[ $show ] = true;
				$out[]         = array( 'post' => get_post( $show ), 'date' => self::effective( $p->ID ), 'coming' => $set[1] );
			}
		}
		return array_slice( $out, 0, $limit );
	}

	/* ---------- Mailchimp ---------- */

	/**
	 * Read what the email box needs from a Mailchimp embedded form code: the form address,
	 * the anti-bot field, whether it asks for a name, and a Language group if there is one.
	 * Nothing else of the code is kept or ever printed.
	 */
	public static function parse_mailchimp( $code ) {
		$code = html_entity_decode( $code, ENT_QUOTES );
		if ( ! preg_match( '#action="(https://[a-z0-9.-]+\.list-manage\.com/subscribe/post\?[^"]+)"#i', $code, $m ) ) {
			return array();
		}
		$action = esc_url_raw( $m[1] );
		$parts  = wp_parse_url( $action );
		if ( empty( $parts['host'] ) || ! preg_match( '/\.list-manage\.com$/', $parts['host'] ) ) {
			return array();
		}
		$form = array(
			'action'   => $action,
			'honeypot' => preg_match( '/name="(b_[a-z0-9]+_[a-z0-9]+)"/i', $code, $hp ) ? $hp[1] : '',
			'fname'    => (bool) preg_match( '/name="FNAME"/', $code ),
			'group'    => '',
			'options'  => array(),
		);
		// A radio group (e.g. "Language: English / Chinese") — each option's value and label.
		if ( preg_match_all( '/<input[^>]+type="radio"[^>]+name="(group\[\d+\])"[^>]+id="([^"]+)"[^>]+value="(\d+)"[^>]*>\s*<label[^>]+for="\2">([^<]+)<\/label>/i', $code, $rows, PREG_SET_ORDER ) ) {
			foreach ( $rows as $row ) {
				$form['group']                   = $row[1];
				$form['options'][ (string) $row[3] ] = sanitize_text_field( $row[4] );
			}
		}
		return $form;
	}

	public static function mailchimp() {
		$form = NH_Display::get( 'mc_form' );
		return is_array( $form ) && ! empty( $form['action'] ) ? $form : array();
	}

	/** Language code of a Mailchimp group option, from its label ("English", "Chinese", "中文", "Malay"…). */
	private static function option_lang( $label ) {
		$l = strtolower( $label );
		if ( false !== strpos( $l, 'english' ) || 'en' === $l ) {
			return 'en';
		}
		if ( false !== strpos( $l, 'chinese' ) || false !== strpos( $label, '中文' ) || false !== strpos( $label, '华' ) || 'zh' === $l ) {
			return 'zh';
		}
		if ( false !== strpos( $l, 'malay' ) || false !== strpos( $l, 'melayu' ) || 'bm' === $l || 'ms' === $l ) {
			return 'ms';
		}
		return '';
	}

	/** The "Get updates by email" box, or '' when no Mailchimp form is set. */
	public static function subscribe_box() {
		$form = self::mailchimp();
		if ( ! $form ) {
			return '';
		}
		$d      = NH_Display::get();
		$reader = NH_Lang::preferred( 'post' );
		$uid    = 'nh-sub-' . wp_rand( 100, 999 );
		ob_start();
		?>
		<section class="nh-news-sub" aria-labelledby="<?php echo esc_attr( $uid ); ?>-t">
			<h2 class="nh-news-sub__title" id="<?php echo esc_attr( $uid ); ?>-t"><?php echo esc_html( $d['news_sub_title'] ); ?></h2>
			<?php if ( '' !== trim( (string) $d['news_sub_text'] ) ) : ?>
				<p class="nh-news-sub__text"><?php echo esc_html( $d['news_sub_text'] ); ?></p>
			<?php endif; ?>
			<form class="nh-news-sub__form" action="<?php echo esc_url( $form['action'] ); ?>" method="post" target="_blank" data-nh-mc>
				<label class="screen-reader-text" for="<?php echo esc_attr( $uid ); ?>-e"><?php esc_html_e( 'Email address', 'neurohr-hub' ); ?></label>
				<input type="email" name="EMAIL" id="<?php echo esc_attr( $uid ); ?>-e" required placeholder="<?php esc_attr_e( 'Email address', 'neurohr-hub' ); ?>" autocomplete="email">
				<?php if ( ! empty( $form['fname'] ) ) : ?>
					<label class="screen-reader-text" for="<?php echo esc_attr( $uid ); ?>-n"><?php esc_html_e( 'Name', 'neurohr-hub' ); ?></label>
					<input type="text" name="FNAME" id="<?php echo esc_attr( $uid ); ?>-n" placeholder="<?php esc_attr_e( 'Name (optional)', 'neurohr-hub' ); ?>" autocomplete="name">
				<?php endif; ?>
				<?php if ( $form['group'] && $form['options'] ) : ?>
					<?php
					$picked = '';
					foreach ( $form['options'] as $value => $label ) {
						if ( self::option_lang( $label ) === $reader ) {
							$picked = (string) $value;
						}
					}
					?>
					<fieldset class="nh-news-sub__langs">
						<legend><?php esc_html_e( 'Language', 'neurohr-hub' ); ?></legend>
						<?php foreach ( $form['options'] as $value => $label ) : ?>
							<?php $code = self::option_lang( $label ); ?>
							<label><input type="radio" name="<?php echo esc_attr( $form['group'] ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php checked( $picked, (string) $value ); ?>> <?php echo esc_html( $code ? NH_Lang::name( $code ) : $label ); ?></label>
						<?php endforeach; ?>
					</fieldset>
				<?php endif; ?>
				<?php if ( $form['honeypot'] ) : ?>
					<div aria-hidden="true" style="position:absolute;left:-5000px"><input type="text" name="<?php echo esc_attr( $form['honeypot'] ); ?>" tabindex="-1" value=""></div>
				<?php endif; ?>
				<button type="submit" class="nh-news-sub__btn"><?php esc_html_e( 'Subscribe', 'neurohr-hub' ); ?></button>
				<p class="nh-news-sub__msg" role="status" aria-live="polite" hidden></p>
			</form>
		</section>
		<?php
		self::subscribe_script();
		return ob_get_clean();
	}

	/** Sends the form to Mailchimp's JSONP address, so the reader stays on the page. */
	private static function subscribe_script() {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done = true;
		$t    = array(
			'sending' => __( 'Sending…', 'neurohr-hub' ),
			'ok'      => __( 'Almost done — please check your email to confirm your subscription.', 'neurohr-hub' ),
			'error'   => __( 'Something went wrong. Please try again.', 'neurohr-hub' ),
		);
		?>
		<script>
		( function () {
			var t = <?php echo wp_json_encode( $t ); ?>;
			document.addEventListener( 'submit', function ( e ) {
				var form = e.target.closest ? e.target.closest( '[data-nh-mc]' ) : null;
				if ( ! form || ! window.URLSearchParams ) { return; }
				e.preventDefault();
				var msg = form.querySelector( '.nh-news-sub__msg' ), btn = form.querySelector( 'button' );
				var cb = 'nhMc' + Date.now(), params = new URLSearchParams( new FormData( form ) );
				params.set( 'c', cb );
				var url = form.action.replace( '/subscribe/post?', '/subscribe/post-json?' ) + '&' + params.toString();
				var script = document.createElement( 'script' ), timer;
				function show( text, ok ) {
					msg.hidden = false; msg.textContent = text;
					msg.className = 'nh-news-sub__msg ' + ( ok ? 'is-ok' : 'is-error' );
					btn.disabled = false;
				}
				function done() { clearTimeout( timer ); delete window[ cb ]; script.remove(); }
				window[ cb ] = function ( res ) {
					done();
					if ( res && 'success' === res.result ) {
						show( t.ok, true ); form.reset();
					} else {
						var tmp = document.createElement( 'div' );
						tmp.innerHTML = ( res && res.msg ) ? String( res.msg ) : '';
						show( ( tmp.textContent || '' ).replace( /^\d+\s*-\s*/, '' ) || t.error, false );
					}
				};
				timer = setTimeout( function () { done(); show( t.error, false ); }, 15000 );
				btn.disabled = true; msg.hidden = false; msg.className = 'nh-news-sub__msg'; msg.textContent = t.sending;
				script.src = url; script.onerror = function () { done(); show( t.error, false ); };
				document.body.appendChild( script );
			} );
		} )();
		</script>
		<?php
	}

	/* ---------- Editor ---------- */

	public static function add_meta_box() {
		add_meta_box( 'nh_news', __( 'News details', 'neurohr-hub' ), array( __CLASS__, 'render_meta_box' ), 'post', 'side', 'default' );
	}

	public static function render_meta_box( $post ) {
		wp_nonce_field( 'nh_hub_save_news', self::NONCE );
		wp_enqueue_media();
		$status = (string) get_post_meta( $post->ID, self::STATUS, true );
		$docs   = self::docs( $post->ID );
		?>
		<div class="nh-newsbox">
			<p><label for="nh-news-status"><strong><?php esc_html_e( 'Status label', 'neurohr-hub' ); ?></strong></label><br>
				<select id="nh-news-status" name="nh_news_status" class="widefat">
					<?php foreach ( self::statuses() as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $status, $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<span class="description"><?php esc_html_e( '"Coming into force" shows as "In force" by itself after the effective date.', 'neurohr-hub' ); ?></span></p>
			<p><label for="nh-news-eff"><strong><?php esc_html_e( 'Effective date', 'neurohr-hub' ); ?></strong></label><br>
				<input type="date" id="nh-news-eff" name="nh_news_effective" class="widefat" value="<?php echo esc_attr( self::effective( $post->ID ) ); ?>">
				<span class="description"><?php esc_html_e( 'Also lists the news under Key Dates.', 'neurohr-hub' ); ?></span></p>
			<p><label for="nh-news-aff"><strong><?php esc_html_e( 'Who is affected', 'neurohr-hub' ); ?></strong></label><br>
				<input type="text" id="nh-news-aff" name="nh_news_affected" class="widefat" placeholder="<?php esc_attr_e( 'e.g. All employers', 'neurohr-hub' ); ?>" value="<?php echo esc_attr( get_post_meta( $post->ID, self::AFFECTED, true ) ); ?>"></p>
			<p><label for="nh-news-act"><strong><?php esc_html_e( 'What employers need to do', 'neurohr-hub' ); ?></strong></label><br>
				<textarea id="nh-news-act" name="nh_news_actions" class="widefat" rows="4" placeholder="<?php esc_attr_e( 'One action per line', 'neurohr-hub' ); ?>"><?php echo esc_textarea( get_post_meta( $post->ID, self::ACTIONS, true ) ); ?></textarea></p>
			<p><label for="nh-news-src"><strong><?php esc_html_e( 'Official source', 'neurohr-hub' ); ?></strong></label><br>
				<input type="url" id="nh-news-src" name="nh_news_source" class="widefat" placeholder="https://" value="<?php echo esc_attr( get_post_meta( $post->ID, self::SOURCE, true ) ); ?>">
				<input type="text" name="nh_news_source_label" class="widefat" style="margin-top:4px" placeholder="<?php esc_attr_e( 'Name, e.g. KWSP announcement', 'neurohr-hub' ); ?>" value="<?php echo esc_attr( get_post_meta( $post->ID, self::SRC_LABEL, true ) ); ?>"></p>

			<p style="margin-bottom:4px"><strong><?php esc_html_e( 'Official documents', 'neurohr-hub' ); ?></strong></p>
			<ul id="nh-news-docs" style="margin:0">
				<?php foreach ( $docs as $doc ) : ?>
					<li class="nh-news-doc"><input type="text" name="nh_news_doc_title[]" class="widefat" value="<?php echo esc_attr( $doc['title'] ); ?>" placeholder="<?php esc_attr_e( 'Title', 'neurohr-hub' ); ?>"><input type="url" name="nh_news_doc_url[]" class="widefat" value="<?php echo esc_attr( $doc['url'] ); ?>" placeholder="https://"><button type="button" class="button-link nh-news-doc__rm"><?php esc_html_e( 'Remove', 'neurohr-hub' ); ?></button></li>
				<?php endforeach; ?>
			</ul>
			<p><button type="button" class="button button-small" id="nh-news-doc-file"><?php esc_html_e( 'Add file', 'neurohr-hub' ); ?></button>
				<button type="button" class="button button-small" id="nh-news-doc-link"><?php esc_html_e( 'Add link', 'neurohr-hub' ); ?></button><br>
				<span class="description"><?php esc_html_e( 'Public files (news is open to everyone). PDF and pictures open in a new tab.', 'neurohr-hub' ); ?></span></p>

			<p class="description"><?php esc_html_e( 'Every field is optional; an empty one is simply not shown.', 'neurohr-hub' ); ?></p>
		</div>
		<style>.nh-news-doc{border:1px solid #dcdcde;padding:6px;margin:0 0 6px;background:#f6f7f7}.nh-news-doc input{margin-bottom:4px}</style>
		<script>
		( function () {
			var docs = document.getElementById( 'nh-news-docs' );
			var t = <?php echo wp_json_encode( array( 'title' => __( 'Title', 'neurohr-hub' ), 'remove' => __( 'Remove', 'neurohr-hub' ), 'pick' => __( 'Choose a document', 'neurohr-hub' ) ) ); ?>;
			function addDoc( title, url ) {
				var li = document.createElement( 'li' ); li.className = 'nh-news-doc';
				var a = document.createElement( 'input' ); a.type = 'text'; a.name = 'nh_news_doc_title[]'; a.className = 'widefat'; a.placeholder = t.title; a.value = title || '';
				var b = document.createElement( 'input' ); b.type = 'url'; b.name = 'nh_news_doc_url[]'; b.className = 'widefat'; b.placeholder = 'https://'; b.value = url || '';
				var r = document.createElement( 'button' ); r.type = 'button'; r.className = 'button-link nh-news-doc__rm'; r.textContent = t.remove;
				li.appendChild( a ); li.appendChild( b ); li.appendChild( r ); docs.appendChild( li );
				return li;
			}
			document.getElementById( 'nh-news-doc-link' ).addEventListener( 'click', function () { addDoc( '', '' ).querySelector( 'input' ).focus(); } );
			var frame;
			document.getElementById( 'nh-news-doc-file' ).addEventListener( 'click', function () {
				if ( ! window.wp || ! wp.media ) { addDoc( '', '' ); return; }
				frame = frame || wp.media( { title: t.pick, multiple: true } );
				frame.off( 'select' ).on( 'select', function () {
					frame.state().get( 'selection' ).each( function ( att ) { addDoc( att.get( 'title' ), att.get( 'url' ) ); } );
				} );
				frame.open();
			} );
			document.querySelector( '.nh-newsbox' ).addEventListener( 'click', function ( e ) {
				if ( e.target.classList.contains( 'nh-news-doc__rm' ) ) { e.preventDefault(); e.target.closest( 'li' ).remove(); }
			} );
		} )();
		</script>
		<?php
	}

	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ), 'nh_hub_save_news' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput -- each value is sanitized below.
		$status = isset( $_POST['nh_news_status'] ) ? sanitize_key( wp_unslash( $_POST['nh_news_status'] ) ) : '';
		$date   = isset( $_POST['nh_news_effective'] ) ? sanitize_text_field( wp_unslash( $_POST['nh_news_effective'] ) ) : '';
		$values = array(
			self::STATUS    => isset( self::statuses()[ $status ] ) ? $status : '',
			self::EFFECTIVE => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : '',
			self::AFFECTED  => isset( $_POST['nh_news_affected'] ) ? sanitize_text_field( wp_unslash( $_POST['nh_news_affected'] ) ) : '',
			self::ACTIONS   => isset( $_POST['nh_news_actions'] ) ? sanitize_textarea_field( wp_unslash( $_POST['nh_news_actions'] ) ) : '',
			self::SOURCE    => isset( $_POST['nh_news_source'] ) ? esc_url_raw( trim( wp_unslash( $_POST['nh_news_source'] ) ) ) : '',
			self::SRC_LABEL => isset( $_POST['nh_news_source_label'] ) ? sanitize_text_field( wp_unslash( $_POST['nh_news_source_label'] ) ) : '',
		);
		$titles = isset( $_POST['nh_news_doc_title'] ) ? (array) wp_unslash( $_POST['nh_news_doc_title'] ) : array();
		$urls   = isset( $_POST['nh_news_doc_url'] ) ? (array) wp_unslash( $_POST['nh_news_doc_url'] ) : array();
		// phpcs:enable
		$docs = array();
		foreach ( $urls as $i => $url ) {
			$url = esc_url_raw( trim( (string) $url ) );
			if ( $url ) {
				$docs[] = array( 'title' => isset( $titles[ $i ] ) ? sanitize_text_field( $titles[ $i ] ) : '', 'url' => $url );
			}
		}
		$values[ self::DOCS ] = $docs;
		foreach ( $values as $key => $value ) {
			if ( '' === $value || array() === $value ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, $value );
			}
		}
	}
}
