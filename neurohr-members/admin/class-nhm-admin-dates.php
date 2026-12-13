<?php
/**
 * Members → Key HR Dates: list, add, edit, delete, and add many at once (paste a list).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NHM_Admin_Dates {

	public static function init() {
		add_action( 'admin_post_nhm_save_date', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_nhm_delete_date', array( __CLASS__, 'delete' ) );
		add_action( 'admin_post_nhm_bulk_dates', array( __CLASS__, 'bulk' ) );
	}

	private static function url( $args = array() ) {
		return add_query_arg( $args, admin_url( 'admin.php?page=nhm-dates' ) );
	}

	public static function save() {
		NHM_Admin::check( 'nhm_save_date' );
		// phpcs:disable WordPress.Security.NonceVerification -- checked above.
		$in = isset( $_POST['date'] ) && is_array( $_POST['date'] ) ? wp_unslash( $_POST['date'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- NHM_Dates::clean().
		// phpcs:enable
		if ( ! empty( $in['all_states'] ) ) {
			$in['states'] = array();
		}
		if ( 'own' === ( isset( $in['type'] ) ? $in['type'] : '' ) ) {
			$in['type'] = 'custom';
		}
		if ( isset( $in['from'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $in['from'] ) ) {
			$in['from'] = substr( $in['from'], 0, 7 );
		}
		$id = NHM_Dates::save( $in );
		if ( $id ) {
			NHM_Admin::flash( __( 'Date saved.', 'neurohr-members' ) );
			NHM_Admin::back( self::url() );
		}
		NHM_Admin::flash( __( 'Not saved: give a title and a date (for Every Month: the day and the first month; for Date Range: a start and an end after it).', 'neurohr-members' ), 'error' );
		NHM_Admin::back( self::url( array( 'edit' => isset( $in['id'] ) ? sanitize_key( $in['id'] ) : 'new' ) ) );
	}

	public static function delete() {
		NHM_Admin::check( 'nhm_delete_date' );
		$id = isset( $_GET['id'] ) ? sanitize_key( wp_unslash( $_GET['id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- checked above.
		NHM_Dates::delete( $id );
		NHM_Admin::flash( __( 'Date deleted.', 'neurohr-members' ) );
		NHM_Admin::back( self::url() );
	}

	public static function bulk() {
		NHM_Admin::check( 'nhm_bulk_dates' );
		// phpcs:disable WordPress.Security.NonceVerification -- checked above.
		$text = isset( $_POST['lines'] ) ? sanitize_textarea_field( wp_unslash( $_POST['lines'] ) ) : '';
		$type = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : 'holiday';
		// phpcs:enable
		list( $added, $bad ) = NHM_Dates::bulk_add( $text, isset( NHM_Dates::types()[ $type ] ) ? $type : 'holiday' );
		/* translators: %d: number of dates */
		NHM_Admin::flash( sprintf( _n( '%d date added.', '%d dates added.', $added, 'neurohr-members' ), $added ) );
		if ( $bad ) {
			NHM_Admin::flash( __( 'These lines were not understood:', 'neurohr-members' ) . ' ' . implode( ' | ', array_slice( $bad, 0, 10 ) ), 'error' );
		}
		NHM_Admin::back( self::url() );
	}

	/** "Every Month, Day 15", "Every Year, 28 Feb", "One Date", "Date Range". */
	private static function repeat_cell( array $d ) {
		$utc = new DateTimeZone( 'UTC' );
		switch ( $d['repeat'] ) {
			case 'monthly':
				/* translators: %d: day of month */
				return sprintf( __( 'Every Month, Day %d', 'neurohr-members' ), $d['day'] ) . ( $d['until'] ? ' · ' . sprintf( /* translators: %s: month */ __( 'until %s', 'neurohr-members' ), wp_date( 'M Y', strtotime( $d['until'] . '-15 12:00 UTC' ), $utc ) ) : '' );
			case 'yearly':
				/* translators: %s: day and month */
				return sprintf( __( 'Every Year, %s', 'neurohr-members' ), wp_date( 'j M', strtotime( $d['date'] . ' 12:00 UTC' ), $utc ) );
			case 'range':
				return __( 'Date Range', 'neurohr-members' ) . ' · ' . wp_date( 'j M', strtotime( $d['date'] . ' 12:00 UTC' ), $utc ) . ' – ' . wp_date( 'j M Y', strtotime( $d['end'] . ' 12:00 UTC' ), $utc );
			default:
				return __( 'One Date', 'neurohr-members' );
		}
	}

	/** Next date from today, or '' when it is over. */
	private static function next_date( array $d, $today ) {
		$occ = NHM_Dates::occurrences( $d, $today, gmdate( 'Y-m-d', strtotime( $today . ' 12:00 UTC +800 days' ) ) );
		return $occ ? $occ[0][0] : '';
	}

	public static function page() {
		if ( ! current_user_can( NHM_CAP ) ) {
			return;
		}
		$today = current_time( 'Y-m-d' );
		$all   = NHM_Dates::all();
		$types = NHM_Dates::types();
		// phpcs:disable WordPress.Security.NonceVerification -- view filters only.
		$show = isset( $_GET['show'] ) ? sanitize_key( wp_unslash( $_GET['show'] ) ) : '';
		$edit = isset( $_GET['edit'] ) ? sanitize_key( wp_unslash( $_GET['edit'] ) ) : '';
		// phpcs:enable
		$rows = array();
		$past = 0;
		foreach ( $all as $d ) {
			$next = self::next_date( $d, $today );
			if ( '' === $next ) {
				$past++;
			}
			$is_past = '' === $next;
			if ( ( 'past' === $show ) !== $is_past || ( '' !== $show && 'past' !== $show && $d['type'] !== $show ) ) {
				continue;
			}
			$rows[] = array( $d, $next );
		}
		usort(
			$rows,
			function ( $a, $b ) {
				return strcmp( ( '' === $a[1] ? '9' : $a[1] ) . $a[0]['title'], ( '' === $b[1] ? '9' : $b[1] ) . $b[0]['title'] );
			}
		);
		$actions = '<a class="button" href="#nhm-bulk">' . esc_html__( 'Add Many (Paste a List)', 'neurohr-members' ) . '</a> <a class="button button-primary" href="' . esc_url( self::url( array( 'edit' => 'new' ) ) ) . '#nhm-date-form">' . esc_html__( '+ Add Date', 'neurohr-members' ) . '</a>';
		echo '<div class="wrap nhm-admin">';
		NHM_Admin::header( __( 'Key HR Dates', 'neurohr-members' ), $actions );
		echo '<p class="description nhm-intro">' . wp_kses_post( __( 'Deadlines, public holidays, laws coming into force and events. They show on the member Dashboard (<code>[nhm_dashboard]</code>) from their "Start showing" day, and on the full calendar (<code>[nhm_hr_dates]</code>). Repeating dates roll on by themselves; one-off dates that are over move to Past.', 'neurohr-members' ) ) . '</p>';

		echo '<nav class="nhm-admin-tabs">';
		$tabs = array( '' => __( 'All', 'neurohr-members' ) );
		foreach ( $types as $k => $t ) {
			$tabs[ $k ] = $t[0];
		}
		$tabs['past'] = __( 'Past', 'neurohr-members' ) . ' (' . $past . ')';
		foreach ( $tabs as $k => $label ) {
			echo '<a class="' . ( $k === $show ? 'is-active' : '' ) . '" href="' . esc_url( self::url( '' === $k ? array() : array( 'show' => $k ) ) ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</nav>';

		echo '<table class="widefat striped nhm-dates-table"><thead><tr><th scope="col" style="width:30%">' . esc_html__( 'Title', 'neurohr-members' ) . '</th><th scope="col" style="width:14%">' . esc_html__( 'Type', 'neurohr-members' ) . '</th><th scope="col" style="width:20%">' . esc_html__( 'Repeats', 'neurohr-members' ) . '</th><th scope="col" style="width:12%">' . esc_html__( 'Next', 'neurohr-members' ) . '</th><th scope="col" style="width:16%">' . esc_html__( 'States · Shown To', 'neurohr-members' ) . '</th><th scope="col" style="width:8%"><span class="screen-reader-text">' . esc_html__( 'Actions', 'neurohr-members' ) . '</span></th></tr></thead><tbody>';
		if ( ! $rows ) {
			echo '<tr><td colspan="6">' . esc_html__( 'No dates here yet.', 'neurohr-members' ) . '</td></tr>';
		}
		foreach ( $rows as $row ) {
			list( $d, $next ) = $row;
			$levels           = array();
			foreach ( $d['levels'] as $lid ) {
				$levels[] = NHM_Levels::name( $lid );
			}
			$del = wp_nonce_url( admin_url( 'admin-post.php?action=nhm_delete_date&id=' . $d['id'] ), 'nhm_delete_date' );
			echo '<tr><th scope="row"><strong><a href="' . esc_url( self::url( array( 'edit' => $d['id'] ) ) ) . '#nhm-date-form">' . esc_html( $d['title'] ) . '</a></strong>' . ( $d['link'] ? '<br><span class="description">' . esc_html( $d['link'] ) . '</span>' : '' ) . '</th>';
			echo '<td><span class="nhm-pill" style="white-space:nowrap">' . esc_html( NHM_Dates::type_label( $d ) ) . '</span></td>';
			echo '<td>' . esc_html( self::repeat_cell( $d ) ) . '</td>';
			echo '<td style="white-space:nowrap"><strong>' . esc_html( '' === $next ? '—' : wp_date( 'j M Y', strtotime( $next . ' 12:00 UTC' ), new DateTimeZone( 'UTC' ) ) ) . '</strong></td>';
			echo '<td>' . esc_html( ( $d['states'] ? implode( ', ', $d['states'] ) : __( 'All', 'neurohr-members' ) ) . ' · ' . ( $levels ? implode( ', ', $levels ) . ( 1 === count( $levels ) ? ' ' . __( 'and above', 'neurohr-members' ) : '' ) : __( 'All Members', 'neurohr-members' ) ) ) . '</td>';
			echo '<td style="white-space:nowrap"><a href="' . esc_url( self::url( array( 'edit' => $d['id'] ) ) ) . '#nhm-date-form">' . esc_html__( 'Edit', 'neurohr-members' ) . '</a> · <a href="' . esc_url( $del ) . '" data-nhm-confirm="' . esc_attr__( 'Delete this date?', 'neurohr-members' ) . '" style="color:#b32d2e">' . esc_html__( 'Delete', 'neurohr-members' ) . '</a></td></tr>';
		}
		echo '</tbody></table>';

		self::form( '' !== $edit && 'new' !== $edit ? NHM_Dates::get( $edit ) : null, '' !== $edit );
		self::bulk_form();
		echo '</div>';
	}

	private static function form( $d, $open ) {
		$is_new = ! $d;
		$d      = $d ? $d : NHM_Dates::clean( array( 'type' => 'deadline', 'repeat' => 'once', 'day' => 15, 'from' => current_time( 'Y-m' ) ) );
		$types  = NHM_Dates::types();
		$n      = function ( $k ) {
			return 'date[' . $k . ']';
		};
		echo '<section class="nhm-admin-card" id="nhm-date-form"><h2><span class="dashicons dashicons-calendar-alt"></span>' . esc_html( $is_new ? __( 'Add Date', 'neurohr-members' ) : __( 'Edit Date', 'neurohr-members' ) ) . '</h2>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-nhm-dateform>';
		echo '<input type="hidden" name="action" value="nhm_save_date"><input type="hidden" name="' . esc_attr( $n( 'id' ) ) . '" value="' . esc_attr( $d['id'] ) . '">';
		wp_nonce_field( 'nhm_save_date' );
		echo '<div class="nhm-fields">';
		echo '<p class="nhm-field"><label for="nhd-title">' . esc_html__( 'Title', 'neurohr-members' ) . '</label><input type="text" id="nhd-title" name="' . esc_attr( $n( 'title' ) ) . '" value="' . esc_attr( $d['title'] ) . '" required><span class="description">' . esc_html__( 'Every Month / Every Year can use {month}, {last month} and {year}, e.g. "Pay EPF, SOCSO, EIS and PCB for {last month} Wages".', 'neurohr-members' ) . '</span></p>';

		echo '<fieldset class="nhm-field"><legend>' . esc_html__( 'Type', 'neurohr-members' ) . '</legend><span class="nhm-radio-row">';
		foreach ( $types as $k => $t ) {
			if ( 'custom' === $k ) {
				continue;
			}
			echo '<label><input type="radio" name="' . esc_attr( $n( 'type' ) ) . '" value="' . esc_attr( $k ) . '"' . checked( $d['type'], $k, false ) . '> ' . esc_html( $t[0] ) . '</label> ';
		}
		echo '<label><input type="radio" name="' . esc_attr( $n( 'type' ) ) . '" value="own"' . checked( $d['type'], 'custom', false ) . '> ' . esc_html__( 'Own Type:', 'neurohr-members' ) . '</label> <input type="text" name="' . esc_attr( $n( 'type_label' ) ) . '" value="' . esc_attr( $d['type_label'] ) . '" placeholder="' . esc_attr__( 'e.g. Training', 'neurohr-members' ) . '" style="max-width:180px"></span></fieldset>';

		echo '<fieldset class="nhm-field"><legend>' . esc_html__( 'Repeats', 'neurohr-members' ) . '</legend><span class="nhm-radio-row">';
		foreach ( NHM_Dates::repeats() as $k => $label ) {
			echo '<label><input type="radio" name="' . esc_attr( $n( 'repeat' ) ) . '" value="' . esc_attr( $k ) . '"' . checked( $d['repeat'], $k, false ) . ' data-nhm-rep> ' . esc_html( $label ) . '</label> ';
		}
		echo '</span></fieldset>';

		echo '<p class="nhm-field" data-nhm-when="once yearly range"><label for="nhd-date"><span data-nhm-when="once yearly">' . esc_html__( 'Date', 'neurohr-members' ) . '</span><span data-nhm-when="range">' . esc_html__( 'From', 'neurohr-members' ) . '</span></label><input type="date" id="nhd-date" name="' . esc_attr( $n( 'date' ) ) . '" value="' . esc_attr( $d['date'] ) . '" style="max-width:200px"><span class="description" data-nhm-when="yearly">' . esc_html__( 'The first time; the same day and month every year after.', 'neurohr-members' ) . '</span></p>';
		echo '<p class="nhm-field" data-nhm-when="range"><label for="nhd-end">' . esc_html__( 'Until', 'neurohr-members' ) . '</label><input type="date" id="nhd-end" name="' . esc_attr( $n( 'end' ) ) . '" value="' . esc_attr( $d['end'] ) . '" style="max-width:200px"></p>';
		echo '<p class="nhm-field" data-nhm-when="monthly"><span class="nhm-inline-fields"><label>' . esc_html__( 'On day', 'neurohr-members' ) . ' <input type="number" min="1" max="31" name="' . esc_attr( $n( 'day' ) ) . '" value="' . esc_attr( (string) ( $d['day'] ? $d['day'] : 15 ) ) . '" style="width:70px"></label> <label>' . esc_html__( 'of each month, from', 'neurohr-members' ) . ' <input type="month" name="' . esc_attr( $n( 'from' ) ) . '" value="' . esc_attr( $d['from'] ) . '" style="width:170px"></label> <label>' . esc_html__( 'until (optional)', 'neurohr-members' ) . ' <input type="month" name="' . esc_attr( $n( 'until' ) ) . '" value="' . esc_attr( $d['until'] ) . '" style="width:170px"></label></span><span class="description">' . esc_html__( 'Day 31 in a short month = its last day.', 'neurohr-members' ) . '</span></p>';

		echo '<p class="nhm-field"><label for="nhd-before">' . esc_html__( 'Start Showing', 'neurohr-members' ) . '</label><span><input type="number" min="0" max="366" id="nhd-before" name="' . esc_attr( $n( 'before' ) ) . '" value="' . (int) $d['before'] . '" style="width:80px"> ' . esc_html__( 'days before', 'neurohr-members' ) . '</span></p>';
		echo '<p class="nhm-field"><label for="nhd-link">' . esc_html__( 'Link (Optional)', 'neurohr-members' ) . '</label><input type="text" id="nhd-link" name="' . esc_attr( $n( 'link' ) ) . '" value="' . esc_attr( $d['link'] ) . '" placeholder="/payroll/ or https://…"><input type="text" name="' . esc_attr( $n( 'link_label' ) ) . '" value="' . esc_attr( $d['link_label'] ) . '" placeholder="' . esc_attr__( 'Link text, e.g. Payroll Calculator', 'neurohr-members' ) . '" style="margin-top:6px"></p>';

		echo '<fieldset class="nhm-field"><legend>' . esc_html__( 'States', 'neurohr-members' ) . '</legend><label><input type="checkbox" name="' . esc_attr( $n( 'all_states' ) ) . '" value="1"' . checked( ! $d['states'], true, false ) . ' data-nhm-allstates> <strong>' . esc_html__( 'All States', 'neurohr-members' ) . '</strong></label><span class="nhm-check-grid" data-nhm-states>';
		foreach ( NHM_Fields::locations() as $s ) {
			echo '<label><input type="checkbox" name="' . esc_attr( $n( 'states' ) ) . '[]" value="' . esc_attr( $s ) . '"' . checked( in_array( $s, $d['states'], true ), true, false ) . '> ' . esc_html( $s ) . '</label>';
		}
		echo '</span><span class="description">' . esc_html__( 'State dates show only to members whose Location (Profile) is one of these states.', 'neurohr-members' ) . '</span></fieldset>';

		echo '<fieldset class="nhm-field"><legend>' . esc_html__( 'Shown To', 'neurohr-members' ) . '</legend><span class="nhm-radio-row">';
		foreach ( NHM_Levels::all() as $level ) {
			echo '<label><input type="checkbox" name="' . esc_attr( $n( 'levels' ) ) . '[]" value="' . (int) $level['id'] . '"' . checked( in_array( (int) $level['id'], $d['levels'], true ), true, false ) . '> ' . esc_html( $level['name'] ) . '</label> ';
		}
		echo '</span><span class="description">' . esc_html__( 'None ticked = all members. A ticked level includes every level above it.', 'neurohr-members' ) . '</span></fieldset>';

		echo '<p class="nhm-field"><label for="nhd-note">' . esc_html__( 'Note (Optional)', 'neurohr-members' ) . '</label><input type="text" id="nhd-note" name="' . esc_attr( $n( 'note' ) ) . '" value="' . esc_attr( $d['note'] ) . '"></p>';
		echo '</div><p><button type="submit" class="button button-primary">' . esc_html__( 'Save Date', 'neurohr-members' ) . '</button> ';
		echo $is_new ? '' : '<a class="button" href="' . esc_url( self::url() ) . '">' . esc_html__( 'Cancel', 'neurohr-members' ) . '</a>';
		echo '</p></form></section>';
		// Show only the fields of the chosen "Repeats"; "All States" clears the state ticks.
		echo '<script>(function(){var f=document.querySelector("[data-nhm-dateform]");if(!f)return;function sync(){var r=f.querySelector("[data-nhm-rep]:checked"),v=r?r.value:"once";f.querySelectorAll("[data-nhm-when]").forEach(function(el){el.hidden=(" "+el.getAttribute("data-nhm-when")+" ").indexOf(" "+v+" ")<0;});var all=f.querySelector("[data-nhm-allstates]"),box=f.querySelector("[data-nhm-states]");if(all&&box){box.style.opacity=all.checked?".45":"1";}}f.addEventListener("change",function(e){if(e.target.closest("[data-nhm-states]")&&e.target.checked){var a=f.querySelector("[data-nhm-allstates]");if(a)a.checked=false;}if(e.target.hasAttribute("data-nhm-allstates")&&e.target.checked){f.querySelectorAll("[data-nhm-states] input").forEach(function(i){i.checked=false;});}sync();});sync();})();</script>';
		echo '<style>.nhm-radio-row{display:flex;flex-wrap:wrap;gap:6px 16px}.nhm-check-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:4px 12px;margin:8px 0}.nhm-inline-fields{display:flex;flex-wrap:wrap;gap:8px 14px;align-items:center}.nhm-dates-table th,.nhm-dates-table td{vertical-align:middle}</style>';
	}

	private static function bulk_form() {
		echo '<section class="nhm-admin-card" id="nhm-bulk"><h2><span class="dashicons dashicons-list-view"></span>' . esc_html__( 'Add Many (Paste a List)', 'neurohr-members' ) . '</h2>';
		echo '<p class="nhm-admin-card__intro">' . esc_html__( 'One date per line: date, title, type (optional), states (optional, separated by /). Good for a year of public holidays. Each becomes a One Date entry shown 30 days before; edit any of them afterwards.', 'neurohr-members' ) . '</p>';
		echo '<pre style="background:#f6f7f7;padding:10px 12px;border-radius:6px">2027-01-01, New Year\'s Day, Public Holiday, Kedah / Kelantan / Terengganu&#10;2027-02-01, [Act name] comes into force, Law in Force&#10;31/03/2027, Submit Form E, Deadline</pre>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="nhm_bulk_dates">';
		wp_nonce_field( 'nhm_bulk_dates' );
		echo '<p><label for="nhd-lines" class="screen-reader-text">' . esc_html__( 'Dates', 'neurohr-members' ) . '</label><textarea id="nhd-lines" name="lines" rows="8" class="large-text code"></textarea></p>';
		echo '<p><label>' . esc_html__( 'Type when a line has none:', 'neurohr-members' ) . ' <select name="type">';
		foreach ( NHM_Dates::types() as $k => $t ) {
			if ( 'custom' !== $k ) {
				echo '<option value="' . esc_attr( $k ) . '"' . selected( 'holiday', $k, false ) . '>' . esc_html( $t[0] ) . '</option>';
			}
		}
		echo '</select></label> <button type="submit" class="button button-primary">' . esc_html__( 'Add These Dates', 'neurohr-members' ) . '</button></p></form></section>';
	}
}
