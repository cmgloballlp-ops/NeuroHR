<?php
/**
 * Members → Key HR Dates (0.7.2): two tabs.
 * - Public Holidays: one year at a time, by month, tick boxes and Delete Selected, Delete All
 *   <year>, Upload Holiday List (Excel .xlsx, .csv, or paste from Excel) with a check step.
 * - Other Dates: deadlines, laws, events (and repeating holidays), tick boxes, Delete Selected;
 *   dates that come from HR News are listed for reference.
 * Adding or editing opens a panel on the right: What · When · Who.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NHM_Admin_Dates {

	const UPLOAD = 'nhm_hol_upload_'; // Transient (per admin) holding the rows being checked.

	public static function init() {
		add_action( 'admin_post_nhm_save_date', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_nhm_delete_date', array( __CLASS__, 'delete' ) );
		add_action( 'admin_post_nhm_delete_dates', array( __CLASS__, 'delete_selected' ) );
		add_action( 'admin_post_nhm_delete_year', array( __CLASS__, 'delete_year' ) );
		add_action( 'admin_post_nhm_upload_holidays', array( __CLASS__, 'upload' ) );
		add_action( 'admin_post_nhm_save_holidays', array( __CLASS__, 'save_holidays' ) );
	}

	private static function url( $args = array() ) {
		return add_query_arg( $args, admin_url( 'admin.php?page=nhm-dates' ) );
	}

	/* ---------- Actions ---------- */

	public static function save() {
		NHM_Admin::check( 'nhm_save_date' );
		// phpcs:disable WordPress.Security.NonceVerification -- checked above.
		$in  = isset( $_POST['date'] ) && is_array( $_POST['date'] ) ? wp_unslash( $_POST['date'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- NHM_Dates::clean().
		$tab = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : 'other';
		// phpcs:enable
		if ( 'own' === ( isset( $in['type'] ) ? $in['type'] : '' ) ) {
			$in['type'] = 'custom';
		}
		// States: All / Peninsular / Sabah / Sarawak / chosen ones.
		$scope = isset( $in['scope'] ) ? (string) $in['scope'] : 'all';
		if ( 'all' === $scope ) {
			$in['states'] = array();
		} elseif ( 'peninsular' === $scope ) {
			$in['states'] = NHM_Dates::peninsular();
		} elseif ( 'sabah' === $scope ) {
			$in['states'] = array( 'Sabah' );
		} elseif ( 'sarawak' === $scope ) {
			$in['states'] = array( 'Sarawak' );
		}
		// Shown to: one level "and above" (empty = all members).
		$in['levels'] = ! empty( $in['level'] ) ? array( (int) $in['level'] ) : array();
		if ( isset( $in['from'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $in['from'] ) ) {
			$in['from'] = substr( $in['from'], 0, 7 );
		}
		if ( 'monthly' === ( isset( $in['repeat'] ) ? $in['repeat'] : '' ) && empty( $in['from'] ) ) {
			$in['from'] = current_time( 'Y-m' );
		}
		$id = NHM_Dates::save( $in );
		if ( $id ) {
			NHM_Admin::flash( __( 'Date saved.', 'neurohr-members' ) );
			NHM_Admin::back( self::url( array( 'tab' => $tab ) ) );
		}
		NHM_Admin::flash( __( 'Not saved: give a title and a date (Monthly: the day; From – To: an end after the start).', 'neurohr-members' ), 'error' );
		NHM_Admin::back( self::url( array( 'tab' => $tab, 'edit' => ! empty( $in['id'] ) ? sanitize_key( $in['id'] ) : 'new' ) ) );
	}

	public static function delete() {
		NHM_Admin::check( 'nhm_delete_date' );
		// phpcs:disable WordPress.Security.NonceVerification -- checked above.
		$id  = isset( $_GET['id'] ) ? sanitize_key( wp_unslash( $_GET['id'] ) ) : '';
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'other';
		// phpcs:enable
		NHM_Dates::delete( $id );
		NHM_Admin::flash( __( 'Date deleted.', 'neurohr-members' ) );
		NHM_Admin::back( self::url( array( 'tab' => $tab ) ) );
	}

	public static function delete_selected() {
		NHM_Admin::check( 'nhm_delete_dates' );
		// phpcs:disable WordPress.Security.NonceVerification -- checked above.
		$ids  = isset( $_POST['ids'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['ids'] ) ) : array();
		$back = isset( $_POST['back'] ) ? esc_url_raw( wp_unslash( $_POST['back'] ) ) : self::url();
		// phpcs:enable
		$n = NHM_Dates::delete_many( $ids );
		/* translators: %d: number of dates */
		NHM_Admin::flash( sprintf( _n( '%d date deleted.', '%d dates deleted.', $n, 'neurohr-members' ), $n ) );
		NHM_Admin::back( $back );
	}

	public static function delete_year() {
		NHM_Admin::check( 'nhm_delete_year' );
		$year = isset( $_POST['year'] ) ? (int) $_POST['year'] : 0; // phpcs:ignore WordPress.Security.NonceVerification -- checked above.
		$ids  = array();
		foreach ( NHM_Dates::holidays_of( $year ) as $d ) {
			$ids[] = $d['id'];
		}
		$n = NHM_Dates::delete_many( $ids );
		/* translators: 1: number, 2: year */
		NHM_Admin::flash( sprintf( _n( '%1$d holiday of %2$d deleted.', '%1$d holidays of %2$d deleted.', $n, 'neurohr-members' ), $n, $year ) );
		NHM_Admin::back( self::url( array( 'tab' => 'holidays', 'year' => $year ) ) );
	}

	/** Step 1 → 2: read the file or the pasted table, keep the rows for checking. */
	public static function upload() {
		NHM_Admin::check( 'nhm_upload_holidays' );
		$rows = array();
		// phpcs:disable WordPress.Security.NonceVerification -- checked above.
		if ( ! empty( $_FILES['file']['tmp_name'] ) && is_uploaded_file( $_FILES['file']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$name = strtolower( sanitize_file_name( wp_unslash( $_FILES['file']['name'] ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$tmp  = $_FILES['file']['tmp_name']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			if ( '.xlsx' === substr( $name, -5 ) ) {
				$rows = NHM_Dates::read_xlsx( $tmp );
			} elseif ( preg_match( '/\.(csv|tsv|txt)$/', $name ) ) {
				$rows = NHM_Dates::read_text_table( (string) file_get_contents( $tmp ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			} else {
				NHM_Admin::flash( __( 'Please upload an Excel (.xlsx) or CSV file, or paste the table.', 'neurohr-members' ), 'error' );
				NHM_Admin::back( self::url( array( 'tab' => 'holidays', 'upload' => 1 ) ) );
			}
		} elseif ( isset( $_POST['paste'] ) ) {
			$rows = NHM_Dates::read_text_table( sanitize_textarea_field( wp_unslash( $_POST['paste'] ) ) );
		}
		$mode = isset( $_POST['mode'] ) && 'add' === $_POST['mode'] ? 'add' : 'replace';
		// phpcs:enable
		$parsed = NHM_Dates::parse_holidays( $rows );
		if ( ! $parsed ) {
			NHM_Admin::flash( __( 'No holidays found. The table needs the columns Date, Holiday, Region.', 'neurohr-members' ), 'error' );
			NHM_Admin::back( self::url( array( 'tab' => 'holidays', 'upload' => 1 ) ) );
		}
		set_transient( self::UPLOAD . get_current_user_id(), array( 'rows' => $parsed, 'mode' => $mode, 'name' => isset( $name ) ? $name : '' ), HOUR_IN_SECONDS );
		NHM_Admin::back( self::url( array( 'tab' => 'holidays', 'upload' => 'check' ) ) );
	}

	/** Step 2 → 3: fixes typed in the check step, then save. */
	public static function save_holidays() {
		NHM_Admin::check( 'nhm_save_holidays' );
		$key  = self::UPLOAD . get_current_user_id();
		$data = get_transient( $key );
		if ( ! is_array( $data ) || empty( $data['rows'] ) ) {
			NHM_Admin::flash( __( 'The list has expired. Please upload it again.', 'neurohr-members' ), 'error' );
			NHM_Admin::back( self::url( array( 'tab' => 'holidays', 'upload' => 1 ) ) );
		}
		// phpcs:disable WordPress.Security.NonceVerification -- checked above.
		$fix  = isset( $_POST['fix'] ) && is_array( $_POST['fix'] ) ? wp_unslash( $_POST['fix'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- parsed below.
		$mode = isset( $_POST['mode'] ) && 'add' === $_POST['mode'] ? 'add' : 'replace';
		// phpcs:enable
		$rows = $data['rows'];
		foreach ( $fix as $i => $f ) {
			$i = (int) $i;
			if ( ! isset( $rows[ $i ] ) || ! is_array( $f ) ) {
				continue;
			}
			$again      = NHM_Dates::parse_holidays( array( array( isset( $f['date'] ) ? sanitize_text_field( $f['date'] ) : '', isset( $f['title'] ) ? sanitize_text_field( $f['title'] ) : $rows[ $i ]['title'], isset( $f['region'] ) ? sanitize_text_field( $f['region'] ) : $rows[ $i ]['region'] ) ) );
			$rows[ $i ] = $again ? $again[0] : $rows[ $i ];
		}
		$bad = count( array_filter( $rows, function ( $r ) { return ! $r['ok']; } ) );
		list( $saved, $skipped ) = NHM_Dates::save_holidays( $rows, 'replace' === $mode );
		delete_transient( $key );
		$years = array();
		foreach ( $rows as $r ) {
			if ( $r['ok'] ) {
				$years[ (int) substr( $r['date'], 0, 4 ) ] = 1;
			}
		}
		/* translators: %d: number of holidays */
		$msg = sprintf( _n( '%d holiday saved.', '%d holidays saved.', $saved, 'neurohr-members' ), $saved );
		if ( $skipped ) {
			/* translators: %d: number */
			$msg .= ' ' . sprintf( _n( '%d already there.', '%d already there.', $skipped, 'neurohr-members' ), $skipped );
		}
		if ( $bad ) {
			/* translators: %d: number */
			$msg .= ' ' . sprintf( _n( '%d row not saved (still not understood).', '%d rows not saved (still not understood).', $bad, 'neurohr-members' ), $bad );
		}
		NHM_Admin::flash( $msg, $bad ? 'warning' : 'success' );
		NHM_Admin::back( self::url( array( 'tab' => 'holidays', 'year' => $years ? min( array_keys( $years ) ) : '' ) ) );
	}

	/* ---------- Helpers ---------- */

	private static function short_state( $s ) {
		return strtr( $s, array( 'W.P. ' => '', 'Negeri Sembilan' => 'N. Sembilan', 'Pulau Pinang' => 'Penang' ) );
	}

	private static function state_chips( array $states, $max = 4 ) {
		if ( ! $states ) {
			return '<span class="nhd-a-all">' . esc_html__( 'All States', 'neurohr-members' ) . '</span>';
		}
		$h = '<span class="nhd-a-chips">';
		foreach ( array_slice( $states, 0, $max ) as $s ) {
			$h .= '<span>' . esc_html( self::short_state( $s ) ) . '</span>';
		}
		if ( count( $states ) > $max ) {
			$h .= '<span title="' . esc_attr( implode( ', ', array_slice( $states, $max ) ) ) . '">+' . ( count( $states ) - $max ) . '</span>';
		}
		return $h . '</span>';
	}

	private static function when_text( array $d ) {
		$utc = new DateTimeZone( 'UTC' );
		switch ( $d['repeat'] ) {
			case 'monthly':
				/* translators: %d: day of month */
				return sprintf( __( 'Every month, day %d', 'neurohr-members' ), $d['day'] );
			case 'yearly':
				/* translators: %s: day and month */
				return sprintf( __( 'Every year, %s', 'neurohr-members' ), wp_date( 'j M', strtotime( $d['date'] . ' 12:00 UTC' ), $utc ) );
			case 'range':
				return wp_date( 'j M', strtotime( $d['date'] . ' 12:00 UTC' ), $utc ) . ' – ' . wp_date( 'j M Y', strtotime( $d['end'] . ' 12:00 UTC' ), $utc );
			default:
				return wp_date( 'j M Y', strtotime( $d['date'] . ' 12:00 UTC' ), $utc );
		}
	}

	private static function next_date( array $d, $today ) {
		$occ = NHM_Dates::occurrences( $d, $today, gmdate( 'Y-m-d', strtotime( $today . ' 12:00 UTC +800 days' ) ) );
		return $occ ? $occ[0][0] : '';
	}

	/* ---------- Page ---------- */

	public static function page() {
		if ( ! current_user_can( NHM_CAP ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification -- view state only.
		$tab    = isset( $_GET['tab'] ) && 'other' === $_GET['tab'] ? 'other' : 'holidays';
		$edit   = isset( $_GET['edit'] ) ? sanitize_key( wp_unslash( $_GET['edit'] ) ) : '';
		$upload = isset( $_GET['upload'] ) ? sanitize_key( wp_unslash( $_GET['upload'] ) ) : '';
		// phpcs:enable
		echo '<div class="wrap nhm-admin nhd-admin">';
		self::styles();
		$tabs = '<span class="nhd-a-seg">';
		foreach ( array( 'holidays' => __( 'Public Holidays', 'neurohr-members' ), 'other' => __( 'Other Dates', 'neurohr-members' ) ) as $k => $label ) {
			$tabs .= '<a class="' . ( $k === $tab ? 'is-on' : '' ) . '" href="' . esc_url( self::url( array( 'tab' => $k ) ) ) . '">' . esc_html( $label ) . '</a>';
		}
		$tabs .= '</span>';
		NHM_Admin::header( __( 'Key HR Dates', 'neurohr-members' ) );
		echo '<div class="nhd-a-top">' . $tabs . '<p class="description">' . wp_kses_post( __( 'Shown on the member Dashboard (<code>[nhm_dashboard]</code>) and the calendar (<code>[nhm_hr_dates]</code>). HR News with an Effective date are added by themselves.', 'neurohr-members' ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built above.

		if ( 'holidays' === $tab ) {
			self::holidays_tab();
		} else {
			self::other_tab();
		}
		if ( '' !== $edit ) {
			self::panel( 'new' === $edit ? null : NHM_Dates::get( $edit ), $tab );
		}
		if ( '1' === $upload ) {
			self::upload_box();
		} elseif ( 'check' === $upload ) {
			self::check_box();
		}
		self::script();
		echo '</div>';
	}

	private static function holidays_tab() {
		$years = NHM_Dates::holiday_years();
		$now   = (int) current_time( 'Y' );
		// phpcs:ignore WordPress.Security.NonceVerification
		$year = isset( $_GET['year'] ) && (int) $_GET['year'] ? (int) $_GET['year'] : ( in_array( $now + 1, $years, true ) && (int) current_time( 'n' ) >= 11 ? $now + 1 : $now );
		$list = NHM_Dates::holidays_of( $year );

		echo '<section class="nhd-a-card nhd-a-bar"><div class="nhd-a-year">';
		echo '<a class="nhd-a-ic" href="' . esc_url( self::url( array( 'tab' => 'holidays', 'year' => $year - 1 ) ) ) . '" aria-label="' . esc_attr__( 'Previous year', 'neurohr-members' ) . '">‹</a><strong>' . (int) $year . '</strong><a class="nhd-a-ic" href="' . esc_url( self::url( array( 'tab' => 'holidays', 'year' => $year + 1 ) ) ) . '" aria-label="' . esc_attr__( 'Next year', 'neurohr-members' ) . '">›</a>';
		/* translators: %d: number of holidays */
		echo '<span class="nhd-a-muted">' . esc_html( sprintf( _n( '%d holiday', '%d holidays', count( $list ), 'neurohr-members' ), count( $list ) ) ) . ( $years ? ' · ' . esc_html__( 'Years with holidays:', 'neurohr-members' ) . ' ' . esc_html( implode( ', ', $years ) ) : '' ) . '</span></div><div class="nhd-a-actions">';
		if ( $list ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="nhm_delete_year"><input type="hidden" name="year" value="' . (int) $year . '">';
			wp_nonce_field( 'nhm_delete_year' );
			/* translators: %d: year */
			echo '<button type="submit" class="button nhd-a-danger" data-nhm-confirm="' . esc_attr( sprintf( __( 'Delete all %1$d holidays of %2$d? Other years and other dates stay.', 'neurohr-members' ), count( $list ), $year ) ) . '">' . esc_html( sprintf( __( 'Delete All %d Holidays', 'neurohr-members' ), $year ) ) . '</button></form>';
		}
		echo '<a class="button button-primary" href="' . esc_url( self::url( array( 'tab' => 'holidays', 'year' => $year, 'upload' => 1 ) ) ) . '">' . esc_html__( '↑ Upload Holiday List', 'neurohr-members' ) . '</a>';
		echo '<a class="button" href="' . esc_url( self::url( array( 'tab' => 'holidays', 'year' => $year, 'edit' => 'new' ) ) ) . '">' . esc_html__( '+ Add One', 'neurohr-members' ) . '</a>';
		echo '</div></section>';

		if ( ! $list ) {
			/* translators: %d: year */
			echo '<section class="nhd-a-card nhd-a-empty"><p><strong>' . esc_html( sprintf( __( 'No holidays for %d yet.', 'neurohr-members' ), $year ) ) . '</strong></p><p>' . esc_html__( 'Upload your Excel list (columns Date, Holiday, Region) or paste it from Excel.', 'neurohr-members' ) . '</p></section>';
			return;
		}
		$back = self::url( array( 'tab' => 'holidays', 'year' => $year ) );
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-nhd-bulk><input type="hidden" name="action" value="nhm_delete_dates"><input type="hidden" name="back" value="' . esc_attr( $back ) . '">';
		wp_nonce_field( 'nhm_delete_dates' );
		self::bulk_bar();
		$by  = array();
		$utc = new DateTimeZone( 'UTC' );
		foreach ( $list as $d ) {
			$by[ substr( $d['date'], 0, 7 ) ][] = $d;
		}
		foreach ( $by as $ym => $rows ) {
			echo '<section class="nhd-a-card"><h2>' . esc_html( wp_date( 'F Y', strtotime( $ym . '-15 12:00 UTC' ), $utc ) ) . '</h2>';
			echo '<table class="nhd-a-table"><thead><tr><th scope="col" style="width:5%"><input type="checkbox" data-nhd-all aria-label="' . esc_attr__( 'Select all this month', 'neurohr-members' ) . '"></th><th scope="col" style="width:14%">' . esc_html__( 'Date', 'neurohr-members' ) . '</th><th scope="col" style="width:36%">' . esc_html__( 'Holiday', 'neurohr-members' ) . '</th><th scope="col" style="width:37%">' . esc_html__( 'States', 'neurohr-members' ) . '</th><th scope="col" style="width:8%"><span class="screen-reader-text">' . esc_html__( 'Actions', 'neurohr-members' ) . '</span></th></tr></thead><tbody>';
			foreach ( $rows as $d ) {
				echo '<tr><td><input type="checkbox" name="ids[]" value="' . esc_attr( $d['id'] ) . '" aria-label="' . esc_attr( $d['title'] ) . '"></td>';
				echo '<td class="nhd-a-date">' . esc_html( wp_date( 'D, j M', strtotime( $d['date'] . ' 12:00 UTC' ), $utc ) ) . '</td>';
				echo '<th scope="row">' . esc_html( $d['title'] ) . '</th><td>' . self::state_chips( $d['states'] ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in state_chips.
				echo '<td class="nhd-a-act"><a href="' . esc_url( self::url( array( 'tab' => 'holidays', 'year' => substr( $d['date'], 0, 4 ), 'edit' => $d['id'] ) ) ) . '">' . esc_html__( 'Edit', 'neurohr-members' ) . '</a></td></tr>';
			}
			echo '</tbody></table></section>';
		}
		echo '</form>';
	}

	private static function bulk_bar() {
		echo '<div class="nhd-a-bulk" data-nhd-bar hidden><span data-nhd-count></span><span><button type="button" class="button" data-nhd-clear>' . esc_html__( 'Clear', 'neurohr-members' ) . '</button> <button type="submit" class="button nhd-a-del" data-nhm-confirm="' . esc_attr__( 'Delete the selected dates?', 'neurohr-members' ) . '">' . esc_html__( 'Delete Selected', 'neurohr-members' ) . '</button></span></div>';
	}

	private static function other_tab() {
		$today = current_time( 'Y-m-d' );
		$rows  = array();
		$past  = array();
		foreach ( NHM_Dates::all() as $d ) {
			if ( NHM_Dates::is_holiday_entry( $d ) ) {
				continue;
			}
			$next = self::next_date( $d, $today );
			if ( '' === $next ) {
				$past[] = $d;
			} else {
				$rows[] = array( $d, $next );
			}
		}
		usort(
			$rows,
			function ( $a, $b ) {
				return strcmp( $a[1] . $a[0]['title'], $b[1] . $b[0]['title'] );
			}
		);
		$types = NHM_Dates::types();
		echo '<section class="nhd-a-card nhd-a-bar"><div><strong>' . esc_html__( 'Deadlines, Laws, Events', 'neurohr-members' ) . '</strong> <span class="nhd-a-muted">' . esc_html__( 'Repeating dates roll on by themselves.', 'neurohr-members' ) . '</span></div><div class="nhd-a-actions"><a class="button button-primary" href="' . esc_url( self::url( array( 'tab' => 'other', 'edit' => 'new' ) ) ) . '">' . esc_html__( '+ Add Date', 'neurohr-members' ) . '</a></div></section>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-nhd-bulk><input type="hidden" name="action" value="nhm_delete_dates"><input type="hidden" name="back" value="' . esc_attr( self::url( array( 'tab' => 'other' ) ) ) . '">';
		wp_nonce_field( 'nhm_delete_dates' );
		self::bulk_bar();
		echo '<section class="nhd-a-card"><table class="nhd-a-table"><thead><tr><th scope="col" style="width:5%"><input type="checkbox" data-nhd-all aria-label="' . esc_attr__( 'Select all', 'neurohr-members' ) . '"></th><th scope="col" style="width:38%">' . esc_html__( 'Title', 'neurohr-members' ) . '</th><th scope="col" style="width:22%">' . esc_html__( 'When', 'neurohr-members' ) . '</th><th scope="col" style="width:12%">' . esc_html__( 'Next', 'neurohr-members' ) . '</th><th scope="col" style="width:15%">' . esc_html__( 'Who', 'neurohr-members' ) . '</th><th scope="col" style="width:8%"><span class="screen-reader-text">' . esc_html__( 'Actions', 'neurohr-members' ) . '</span></th></tr></thead><tbody>';
		if ( ! $rows ) {
			echo '<tr><td colspan="6">' . esc_html__( 'No dates yet. Add your first one, e.g. the monthly EPF, SOCSO, EIS and PCB deadline.', 'neurohr-members' ) . '</td></tr>';
		}
		foreach ( $rows as $r ) {
			list( $d, $next ) = $r;
			$tone             = isset( $types[ $d['type'] ] ) ? $types[ $d['type'] ][1] : 'grey';
			$who              = $d['levels'] ? NHM_Levels::name( $d['levels'][0] ) . ' +' : __( 'All Members', 'neurohr-members' );
			echo '<tr><td><input type="checkbox" name="ids[]" value="' . esc_attr( $d['id'] ) . '" aria-label="' . esc_attr( $d['title'] ) . '"></td>';
			echo '<th scope="row"><a href="' . esc_url( self::url( array( 'tab' => 'other', 'edit' => $d['id'] ) ) ) . '">' . esc_html( $d['title'] ) . '</a><br><span class="nhd-a-type nhd-a-type--' . esc_attr( $tone ) . '">' . esc_html( NHM_Dates::type_label( $d ) ) . '</span></th>';
			echo '<td>' . esc_html( self::when_text( $d ) ) . '</td><td class="nhd-a-date">' . esc_html( wp_date( 'j M Y', strtotime( $next . ' 12:00 UTC' ), new DateTimeZone( 'UTC' ) ) ) . '</td>';
			echo '<td>' . esc_html( $who ) . '<br>' . self::state_chips( $d['states'], 2 ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in state_chips.
			echo '<td class="nhd-a-act"><a href="' . esc_url( self::url( array( 'tab' => 'other', 'edit' => $d['id'] ) ) ) . '">' . esc_html__( 'Edit', 'neurohr-members' ) . '</a></td></tr>';
		}
		echo '</tbody></table></section>';
		if ( $past ) {
			/* translators: %d: number */
			echo '<details class="nhd-a-card"><summary><strong>' . esc_html( sprintf( __( 'Past (%d)', 'neurohr-members' ), count( $past ) ) ) . '</strong></summary><table class="nhd-a-table"><tbody>';
			foreach ( $past as $d ) {
				echo '<tr><td style="width:5%"><input type="checkbox" name="ids[]" value="' . esc_attr( $d['id'] ) . '" aria-label="' . esc_attr( $d['title'] ) . '"></td><th scope="row">' . esc_html( $d['title'] ) . '</th><td>' . esc_html( self::when_text( $d ) ) . '</td></tr>';
			}
			echo '</tbody></table></details>';
		}
		echo '</form>';

		// HR News with an effective date (read only: edited in the news post).
		$news = NHM_Dates::news_items( $today, gmdate( 'Y-m-d', strtotime( $today . ' 12:00 UTC +365 days' ) ) );
		if ( $news ) {
			echo '<section class="nhd-a-card"><h2>' . esc_html__( 'From HR News', 'neurohr-members' ) . ' <span class="nhd-a-muted">' . esc_html__( 'Effective dates set in the news posts (post editor → News details).', 'neurohr-members' ) . '</span></h2><table class="nhd-a-table"><tbody>';
			foreach ( $news as $it ) {
				$pid = (int) substr( $it['id'], 5 );
				echo '<tr><th scope="row">' . esc_html( $it['title'] ) . '<br><span class="nhd-a-type nhd-a-type--blue">' . esc_html( $it['type_label'] ) . '</span></th><td class="nhd-a-date">' . esc_html( wp_date( 'j M Y', strtotime( $it['date'] . ' 12:00 UTC' ), new DateTimeZone( 'UTC' ) ) ) . '</td><td class="nhd-a-act"><a href="' . esc_url( (string) get_edit_post_link( $pid ) ) . '">' . esc_html__( 'Edit News', 'neurohr-members' ) . '</a></td></tr>';
			}
			echo '</tbody></table></section>';
		}
	}

	/* ---------- Upload ---------- */

	private static function upload_box() {
		// phpcs:ignore WordPress.Security.NonceVerification
		$year = isset( $_GET['year'] ) ? (int) $_GET['year'] : (int) current_time( 'Y' );
		echo '<div class="nhd-a-modal" role="dialog" aria-modal="true" aria-labelledby="nhd-up-t"><div class="nhd-a-sheet">';
		echo '<header><h2 id="nhd-up-t">' . esc_html__( 'Upload Holiday List', 'neurohr-members' ) . '</h2><a class="nhd-a-ic" href="' . esc_url( self::url( array( 'tab' => 'holidays', 'year' => $year ) ) ) . '" aria-label="' . esc_attr__( 'Close', 'neurohr-members' ) . '">×</a></header>';
		echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="nhm_upload_holidays">';
		wp_nonce_field( 'nhm_upload_holidays' );
		echo '<div class="nhd-a-body">' . self::steps( 1 );
		echo '<p>' . wp_kses_post( __( 'Three columns: <strong>Date</strong> (31/12/2027), <strong>Holiday</strong>, <strong>Region</strong> (states separated by commas, or "Malaysia (all states)"). A heading row is skipped. Penang, Kuala Lumpur, Labuan, Putrajaya are understood.', 'neurohr-members' ) ) . '</p>';
		echo '<p class="nhm-field"><label for="nhd-file"><strong>' . esc_html__( 'Excel or CSV file', 'neurohr-members' ) . '</strong></label><input type="file" id="nhd-file" name="file" accept=".xlsx,.csv,.tsv,.txt"></p>';
		echo '<p class="nhm-field"><label for="nhd-paste"><strong>' . esc_html__( 'Or paste from Excel', 'neurohr-members' ) . '</strong></label><textarea id="nhd-paste" name="paste" rows="7" class="large-text code" placeholder="Date&#9;Holiday&#9;Region&#10;01/01/2027&#9;New Year\'s Day&#9;Melaka, Pahang, Penang, Kuala Lumpur"></textarea></p>';
		self::mode_choice( 'replace' );
		echo '</div><footer><a class="button" href="' . esc_url( self::url( array( 'tab' => 'holidays', 'year' => $year ) ) ) . '">' . esc_html__( 'Cancel', 'neurohr-members' ) . '</a> <button type="submit" class="button button-primary">' . esc_html__( 'Check the List', 'neurohr-members' ) . '</button></footer></form></div></div>';
	}

	private static function steps( $on ) {
		$h = '<ol class="nhd-a-steps">';
		foreach ( array( 1 => __( 'File or Paste', 'neurohr-members' ), 2 => __( 'Check', 'neurohr-members' ), 3 => __( 'Save', 'neurohr-members' ) ) as $n => $label ) {
			$h .= '<li class="' . ( $n < $on ? 'is-done' : ( $n === $on ? 'is-on' : '' ) ) . '"><span>' . ( $n < $on ? '✓' : (int) $n ) . '</span>' . esc_html( $label ) . '</li>';
		}
		return $h . '</ol>';
	}

	private static function mode_choice( $mode, $years = '' ) {
		echo '<fieldset class="nhd-a-modes"><legend><strong>' . esc_html__( 'When Saving', 'neurohr-members' ) . '</strong></legend>';
		/* translators: %s: year(s) */
		$rep = '' !== $years ? sprintf( __( 'Replace all %s holidays', 'neurohr-members' ), $years ) : __( 'Replace the holidays of the year(s) in the list', 'neurohr-members' );
		echo '<label><input type="radio" name="mode" value="replace"' . checked( 'replace', $mode, false ) . '> <span><strong>' . esc_html( $rep ) . '</strong> ' . esc_html__( '(recommended)', 'neurohr-members' ) . '<br><small>' . esc_html__( 'Holidays already saved for that year are removed first. Other years and other dates are not touched.', 'neurohr-members' ) . '</small></span></label>';
		echo '<label><input type="radio" name="mode" value="add"' . checked( 'add', $mode, false ) . '> <span><strong>' . esc_html__( 'Add to the list', 'neurohr-members' ) . '</strong><br><small>' . esc_html__( 'A holiday with the same date and name is skipped.', 'neurohr-members' ) . '</small></span></label></fieldset>';
	}

	private static function check_box() {
		$data = get_transient( self::UPLOAD . get_current_user_id() );
		if ( ! is_array( $data ) || empty( $data['rows'] ) ) {
			return;
		}
		$rows  = $data['rows'];
		$good  = count( array_filter( $rows, function ( $r ) { return $r['ok']; } ) );
		$years = array();
		foreach ( $rows as $r ) {
			if ( $r['ok'] ) {
				$years[ substr( $r['date'], 0, 4 ) ] = 1;
			}
		}
		ksort( $years );
		$ylist = implode( ', ', array_keys( $years ) );
		$utc   = new DateTimeZone( 'UTC' );
		echo '<div class="nhd-a-modal" role="dialog" aria-modal="true" aria-labelledby="nhd-ck-t"><div class="nhd-a-sheet nhd-a-sheet--wide">';
		echo '<header><h2 id="nhd-ck-t">' . esc_html__( 'Upload Holiday List', 'neurohr-members' ) . '</h2><a class="nhd-a-ic" href="' . esc_url( self::url( array( 'tab' => 'holidays' ) ) ) . '" aria-label="' . esc_attr__( 'Close', 'neurohr-members' ) . '">×</a></header>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="nhm_save_holidays">';
		wp_nonce_field( 'nhm_save_holidays' );
		echo '<div class="nhd-a-body">' . self::steps( 2 ); // phpcs:ignore WordPress.Security.EscapeOutput -- built above.
		/* translators: 1: file name or "Pasted list", 2: rows, 3: years */
		echo '<p class="nhd-a-sum"><span>' . esc_html( sprintf( __( '%1$s · %2$d rows · %3$s', 'neurohr-members' ), '' !== $data['name'] ? $data['name'] : __( 'Pasted list', 'neurohr-members' ), count( $rows ), $ylist ) ) . '</span><span><b class="ok">' . (int) $good . ' ' . esc_html__( 'ready', 'neurohr-members' ) . '</b>' . ( count( $rows ) > $good ? ' · <b class="bad">' . (int) ( count( $rows ) - $good ) . ' ' . esc_html__( 'need a look', 'neurohr-members' ) . '</b>' : '' ) . '</span></p>';
		echo '<div class="nhd-a-scroll"><table class="nhd-a-table"><thead><tr><th scope="col" style="width:4%"><span class="screen-reader-text">' . esc_html__( 'Status', 'neurohr-members' ) . '</span></th><th scope="col" style="width:16%">' . esc_html__( 'Date', 'neurohr-members' ) . '</th><th scope="col" style="width:36%">' . esc_html__( 'Holiday', 'neurohr-members' ) . '</th><th scope="col" style="width:44%">' . esc_html__( 'States (as understood)', 'neurohr-members' ) . '</th></tr></thead><tbody>';
		foreach ( $rows as $i => $r ) {
			if ( $r['ok'] ) {
				echo '<tr><td class="ok">✓</td><td class="nhd-a-date">' . esc_html( wp_date( 'D, j M Y', strtotime( $r['date'] . ' 12:00 UTC' ), $utc ) ) . '</td><th scope="row">' . esc_html( $r['title'] ) . '</th><td>' . ( $r['states'] ? esc_html( implode( ', ', $r['states'] ) ) : '<span class="nhd-a-all">' . esc_html__( 'All States', 'neurohr-members' ) . '</span>' ) . '</td></tr>';
			} else {
				echo '<tr class="is-bad"><td class="bad">!</td><td><input type="text" name="fix[' . (int) $i . '][date]" value="' . esc_attr( '' !== $r['date'] ? gmdate( 'd/m/Y', strtotime( $r['date'] ) ) : '' ) . '" aria-label="' . esc_attr__( 'Date', 'neurohr-members' ) . '" style="width:110px"></td><th scope="row"><input type="text" name="fix[' . (int) $i . '][title]" value="' . esc_attr( $r['title'] ) . '" aria-label="' . esc_attr__( 'Holiday', 'neurohr-members' ) . '"></th><td><input type="text" name="fix[' . (int) $i . '][region]" value="' . esc_attr( $r['region'] ) . '" aria-label="' . esc_attr__( 'Region', 'neurohr-members' ) . '" style="width:100%"><br><small class="bad">' . esc_html( $r['problem'] ) . '</small></td></tr>';
			}
		}
		echo '</tbody></table></div>';
		self::mode_choice( $data['mode'], $ylist );
		echo '</div><footer><span class="nhd-a-muted">' . esc_html__( 'Fix the rows marked ! here; rows still not understood are left out.', 'neurohr-members' ) . '</span><span><a class="button" href="' . esc_url( self::url( array( 'tab' => 'holidays', 'upload' => 1 ) ) ) . '">' . esc_html__( 'Back', 'neurohr-members' ) . '</a> ';
		echo '<button type="submit" class="button button-primary">' . esc_html__( 'Save Holidays', 'neurohr-members' ) . '</button></span></footer></form></div></div>';
	}

	/* ---------- Add / edit panel ---------- */

	private static function panel( $d, $tab ) {
		$is_new = ! $d;
		$type0  = 'holidays' === $tab ? 'holiday' : 'deadline';
		$d      = $d ? $d : NHM_Dates::clean( array( 'type' => $type0, 'repeat' => 'once', 'day' => 15, 'from' => current_time( 'Y-m' ), 'before' => NHM_Dates::default_before( $type0 ) ) );
		$types  = NHM_Dates::types();
		$n      = function ( $k ) {
			return 'date[' . $k . ']';
		};
		$scope = 'all';
		if ( $d['states'] ) {
			$scope = 'choose';
			if ( ! array_diff( NHM_Dates::peninsular(), $d['states'] ) && ! array_diff( $d['states'], NHM_Dates::peninsular() ) ) {
				$scope = 'peninsular';
			} elseif ( array( 'Sabah' ) === $d['states'] ) {
				$scope = 'sabah';
			} elseif ( array( 'Sarawak' ) === $d['states'] ) {
				$scope = 'sarawak';
			}
		}
		$level = $d['levels'] ? (int) min( $d['levels'] ) : 0;
		$close = self::url( array( 'tab' => $tab ) );
		$pages = get_pages( array( 'sort_column' => 'post_title', 'number' => 300 ) );

		echo '<a class="nhd-a-shade" href="' . esc_url( $close ) . '" aria-label="' . esc_attr__( 'Close', 'neurohr-members' ) . '"></a>';
		echo '<aside class="nhd-a-panel" aria-labelledby="nhd-p-t"><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-nhd-form>';
		echo '<header><h2 id="nhd-p-t">' . esc_html( $is_new ? __( 'Add Date', 'neurohr-members' ) : __( 'Edit Date', 'neurohr-members' ) ) . '</h2><a class="nhd-a-ic" href="' . esc_url( $close ) . '" aria-label="' . esc_attr__( 'Close', 'neurohr-members' ) . '">×</a></header>';
		echo '<input type="hidden" name="action" value="nhm_save_date"><input type="hidden" name="tab" value="' . esc_attr( $tab ) . '"><input type="hidden" name="' . esc_attr( $n( 'id' ) ) . '" value="' . esc_attr( $d['id'] ) . '">';
		wp_nonce_field( 'nhm_save_date' );
		echo '<div class="nhd-a-body">';

		// 1 · What
		echo '<section><p class="nhd-a-step">' . esc_html__( '1 · What', 'neurohr-members' ) . '</p>';
		echo '<p class="nhm-field"><label for="nhd-title"><strong>' . esc_html__( 'Title', 'neurohr-members' ) . '</strong></label><input type="text" id="nhd-title" name="' . esc_attr( $n( 'title' ) ) . '" value="' . esc_attr( $d['title'] ) . '" required data-nhd-title placeholder="' . esc_attr__( 'e.g. Pay EPF, SOCSO, EIS and PCB for {last month} Wages', 'neurohr-members' ) . '"><small class="nhd-a-muted" data-nhd-preview hidden></small></p>';
		echo '<div class="nhd-a-pills" role="radiogroup" aria-label="' . esc_attr__( 'Type', 'neurohr-members' ) . '">';
		foreach ( $types as $k => $t ) {
			$val = 'custom' === $k ? 'own' : $k;
			echo '<label><input type="radio" name="' . esc_attr( $n( 'type' ) ) . '" value="' . esc_attr( $val ) . '"' . checked( $d['type'], $k, false ) . ' data-before="' . (int) NHM_Dates::default_before( $k ) . '"><span>' . esc_html( 'custom' === $k ? __( 'Other…', 'neurohr-members' ) : $t[0] ) . '</span></label>';
		}
		echo '</div><p class="nhm-field" data-nhd-own' . ( 'custom' === $d['type'] ? '' : ' hidden' ) . '><input type="text" name="' . esc_attr( $n( 'type_label' ) ) . '" value="' . esc_attr( $d['type_label'] ) . '" placeholder="' . esc_attr__( 'Type name, e.g. Training', 'neurohr-members' ) . '"></p></section>';

		// 2 · When
		echo '<section><p class="nhd-a-step">' . esc_html__( '2 · When', 'neurohr-members' ) . '</p><div class="nhd-a-seg nhd-a-seg--4" role="radiogroup" aria-label="' . esc_attr__( 'Repeats', 'neurohr-members' ) . '">';
		foreach ( array( 'once' => __( 'Once', 'neurohr-members' ), 'monthly' => __( 'Monthly', 'neurohr-members' ), 'yearly' => __( 'Yearly', 'neurohr-members' ), 'range' => __( 'From – To', 'neurohr-members' ) ) as $k => $label ) {
			echo '<label><input type="radio" name="' . esc_attr( $n( 'repeat' ) ) . '" value="' . esc_attr( $k ) . '"' . checked( $d['repeat'], $k, false ) . ' data-nhd-rep><span>' . esc_html( $label ) . '</span></label>';
		}
		echo '</div>';
		echo '<p class="nhm-field" data-when="once yearly range"><label for="nhd-date"><strong data-when="once">' . esc_html__( 'Date', 'neurohr-members' ) . '</strong><strong data-when="yearly">' . esc_html__( 'First date (same day every year)', 'neurohr-members' ) . '</strong><strong data-when="range">' . esc_html__( 'From', 'neurohr-members' ) . '</strong></label><input type="date" id="nhd-date" name="' . esc_attr( $n( 'date' ) ) . '" value="' . esc_attr( $d['date'] ) . '"></p>';
		echo '<p class="nhm-field" data-when="range"><label for="nhd-end"><strong>' . esc_html__( 'To', 'neurohr-members' ) . '</strong></label><input type="date" id="nhd-end" name="' . esc_attr( $n( 'end' ) ) . '" value="' . esc_attr( $d['end'] ) . '"></p>';
		echo '<p class="nhm-field nhd-a-inline" data-when="monthly"><label>' . esc_html__( 'Every month on day', 'neurohr-members' ) . ' <input type="number" min="1" max="31" name="' . esc_attr( $n( 'day' ) ) . '" value="' . (int) ( $d['day'] ? $d['day'] : 15 ) . '" style="width:70px"></label><small class="nhd-a-muted">' . esc_html__( 'Day 31 = the last day of each month.', 'neurohr-members' ) . '</small><input type="hidden" name="' . esc_attr( $n( 'from' ) ) . '" value="' . esc_attr( $d['from'] ) . '"><input type="hidden" name="' . esc_attr( $n( 'until' ) ) . '" value="' . esc_attr( $d['until'] ) . '"></p>';
		echo '<p class="nhd-a-note nhd-a-inline"><label>' . esc_html__( 'Shows on the Dashboard', 'neurohr-members' ) . ' <input type="number" min="0" max="366" name="' . esc_attr( $n( 'before' ) ) . '" value="' . (int) $d['before'] . '" style="width:70px" data-nhd-before> ' . esc_html__( 'days before.', 'neurohr-members' ) . '</label></p></section>';

		// 3 · Who
		$who = 'all' !== $scope || $level || '' !== $d['link'] || '' !== $d['note'];
		echo '<details class="nhd-a-who"' . ( $who ? ' open' : '' ) . '><summary><span class="nhd-a-step">' . esc_html__( '3 · Who (Optional)', 'neurohr-members' ) . '</span><span class="nhd-a-muted">' . esc_html__( 'Everyone · all states', 'neurohr-members' ) . '</span></summary>';
		echo '<p><strong>' . esc_html__( 'States', 'neurohr-members' ) . '</strong></p><div class="nhd-a-pills">';
		foreach ( array( 'all' => __( 'All States', 'neurohr-members' ), 'peninsular' => __( 'Peninsular', 'neurohr-members' ), 'sabah' => 'Sabah', 'sarawak' => 'Sarawak', 'choose' => __( 'Choose…', 'neurohr-members' ) ) as $k => $label ) {
			echo '<label><input type="radio" name="' . esc_attr( $n( 'scope' ) ) . '" value="' . esc_attr( $k ) . '"' . checked( $scope, $k, false ) . ' data-nhd-scope><span>' . esc_html( $label ) . '</span></label>';
		}
		echo '</div><div class="nhd-a-states" data-nhd-states' . ( 'choose' === $scope ? '' : ' hidden' ) . '>';
		foreach ( NHM_Fields::locations() as $s ) {
			echo '<label><input type="checkbox" name="' . esc_attr( $n( 'states' ) ) . '[]" value="' . esc_attr( $s ) . '"' . checked( in_array( $s, $d['states'], true ), true, false ) . '> ' . esc_html( $s ) . '</label>';
		}
		echo '</div><p class="nhd-a-muted"><small>' . esc_html__( 'Members whose Profile state is not one of these do not see it; members without a state see it with the states named.', 'neurohr-members' ) . '</small></p>';
		echo '<p><strong>' . esc_html__( 'Shown To', 'neurohr-members' ) . '</strong></p><div class="nhd-a-pills"><label><input type="radio" name="' . esc_attr( $n( 'level' ) ) . '" value="0"' . checked( 0, $level, false ) . '><span>' . esc_html__( 'All Members', 'neurohr-members' ) . '</span></label>';
		foreach ( NHM_Levels::all() as $lv ) {
			if ( ! empty( $lv['is_base'] ) || ! empty( $lv['same_as_prev'] ) ) {
				continue;
			}
			/* translators: %s: level */
			echo '<label><input type="radio" name="' . esc_attr( $n( 'level' ) ) . '" value="' . (int) $lv['id'] . '"' . checked( (int) $lv['id'], $level, false ) . '><span>' . esc_html( sprintf( __( '%s and above', 'neurohr-members' ), $lv['name'] ) ) . '</span></label>';
		}
		echo '</div>';
		echo '<p class="nhm-field"><label for="nhd-link"><strong>' . esc_html__( 'Link (Optional)', 'neurohr-members' ) . '</strong></label><input type="text" id="nhd-link" name="' . esc_attr( $n( 'link' ) ) . '" value="' . esc_attr( $d['link'] ) . '" list="nhd-pages" placeholder="' . esc_attr__( 'Pick a page or paste an address', 'neurohr-members' ) . '"><datalist id="nhd-pages">';
		foreach ( (array) $pages as $p ) {
			echo '<option value="' . esc_attr( (string) get_permalink( $p->ID ) ) . '" label="' . esc_attr( $p->post_title ) . '"></option>';
		}
		echo '</datalist><input type="text" name="' . esc_attr( $n( 'link_label' ) ) . '" value="' . esc_attr( $d['link_label'] ) . '" placeholder="' . esc_attr__( 'Link text, e.g. Payroll Calculator', 'neurohr-members' ) . '" style="margin-top:6px"></p>';
		echo '<p class="nhm-field"><label for="nhd-note"><strong>' . esc_html__( 'Note (Optional)', 'neurohr-members' ) . '</strong></label><input type="text" id="nhd-note" name="' . esc_attr( $n( 'note' ) ) . '" value="' . esc_attr( $d['note'] ) . '"></p></details>';

		echo '</div><footer>';
		if ( ! $is_new ) {
			echo '<a class="nhd-a-delete" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=nhm_delete_date&tab=' . $tab . '&id=' . $d['id'] ), 'nhm_delete_date' ) ) . '" data-nhm-confirm="' . esc_attr__( 'Delete this date?', 'neurohr-members' ) . '">' . esc_html__( 'Delete', 'neurohr-members' ) . '</a>';
		}
		echo '<span><a class="button" href="' . esc_url( $close ) . '">' . esc_html__( 'Cancel', 'neurohr-members' ) . '</a> <button type="submit" class="button button-primary">' . esc_html__( 'Save Date', 'neurohr-members' ) . '</button></span></footer></form></aside>';
	}

	/* ---------- Look and behaviour ---------- */

	private static function styles() {
		echo '<style>
.nhd-admin{--o:#f47b20;--ink:#1d2330;--sand:#f3ede6;--line:#f1ebe4;--mute:#6b6560;max-width:1180px}
.nhd-a-top{display:flex;flex-wrap:wrap;align-items:center;gap:10px 18px;margin:4px 0 16px}.nhd-a-top .description{margin:0}
.nhd-a-seg{display:inline-flex;gap:4px;background:#ebe3d9;padding:4px;border-radius:12px}.nhd-a-seg a,.nhd-a-seg label span{display:block;padding:8px 16px;border-radius:9px;font-weight:600;color:#4b5260;text-decoration:none;cursor:pointer}.nhd-a-seg a.is-on,.nhd-a-seg input:checked+span{background:#fff;color:var(--ink);box-shadow:0 1px 3px rgba(0,0,0,.08)}
.nhd-a-seg--4{display:grid;grid-template-columns:repeat(4,1fr);text-align:center}.nhd-a-seg input,.nhd-a-pills input{position:absolute;opacity:0;width:1px;height:1px}
.nhd-a-card{background:#fff;border-radius:16px;padding:16px 18px;margin:0 0 14px;box-shadow:0 1px 2px rgba(0,0,0,.04)}.nhd-a-card h2{margin:0 0 10px;font-size:15px}.nhd-a-card summary{cursor:pointer}
.nhd-a-bar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px}.nhd-a-year{display:flex;align-items:center;gap:10px}.nhd-a-year strong{font-size:20px;min-width:56px;text-align:center}.nhd-a-actions{display:flex;flex-wrap:wrap;gap:8px;align-items:center}.nhd-a-actions form{margin:0}
.nhd-a-ic{display:inline-grid;place-items:center;width:34px;height:34px;border-radius:9px;background:var(--sand);color:var(--ink);text-decoration:none;font-size:18px}
.nhd-a-muted{color:var(--mute);font-weight:400}.nhd-a-empty p{margin:4px 0}
.button.nhd-a-danger{color:#a3261b;border-color:#f0c9c4}.button.nhd-a-del{background:#d63638;border-color:#d63638;color:#fff}
.nhd-a-table{width:100%;border-collapse:separate;border-spacing:0}.nhd-a-table th,.nhd-a-table td{text-align:left;padding:9px 10px;border-bottom:1px solid var(--line);vertical-align:middle;font-weight:400}.nhd-a-table thead th{font-size:12px;font-weight:600;color:#5f6672;background:#f8f4ef}.nhd-a-table tbody th{font-weight:600}.nhd-a-table tbody tr:last-child>*{border-bottom:0}.nhd-a-table tr.is-picked>*{background:#fff8f1}
.nhd-a-date{white-space:nowrap;font-weight:600}.nhd-a-act{white-space:nowrap;text-align:right}
.nhd-a-chips{display:flex;flex-wrap:wrap;gap:4px}.nhd-a-chips span{font-size:11.5px;font-weight:600;background:var(--sand);padding:2px 8px;border-radius:999px}.nhd-a-all{font-size:11.5px;font-weight:700;color:#fff;background:var(--o);padding:2px 9px;border-radius:999px}
.nhd-a-type{display:inline-block;margin-top:3px;font-size:11px;font-weight:700;padding:1px 8px;border-radius:999px;background:var(--sand);color:#4b5260}.nhd-a-type--ink{background:var(--ink);color:#fff}.nhd-a-type--orange{background:#fbe3cf;color:#8a3d08}.nhd-a-type--blue{background:#e4e9f4;color:#2f3e66}.nhd-a-type--purple{background:#ece4f7;color:#4d3480}
.nhd-a-bulk{position:sticky;top:32px;z-index:5;display:flex;justify-content:space-between;align-items:center;gap:10px;background:var(--ink);color:#fff;border-radius:12px;padding:8px 10px 8px 16px;margin:0 0 12px;font-weight:600}.nhd-a-bulk[hidden]{display:none}
.nhd-a-modal{position:fixed;inset:0;z-index:100000;background:rgba(29,35,48,.55);display:flex;align-items:flex-start;justify-content:center;padding:6vh 16px;overflow:auto}
.nhd-a-sheet{background:#fff;border-radius:20px;width:100%;max-width:640px;box-shadow:0 30px 80px rgba(0,0,0,.25)}.nhd-a-sheet--wide{max-width:900px}
.nhd-a-sheet header,.nhd-a-panel header{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid var(--line)}.nhd-a-sheet header h2,.nhd-a-panel header h2{margin:0;font-size:18px}
.nhd-a-body{padding:16px 20px;display:flex;flex-direction:column;gap:14px}.nhd-a-body .nhm-field{margin:0;display:flex;flex-direction:column;gap:5px}.nhd-a-body input[type=text],.nhd-a-body input[type=date],.nhd-a-body textarea{width:100%;max-width:none}
.nhd-a-sheet footer,.nhd-a-panel footer{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:14px 20px;border-top:1px solid var(--line)}
.nhd-a-steps{display:flex;gap:18px;margin:0;padding:0;list-style:none;font-weight:600;color:#8a8f98}.nhd-a-steps li{display:flex;align-items:center;gap:6px}.nhd-a-steps span{width:22px;height:22px;border-radius:50%;display:grid;place-items:center;background:var(--sand);font-size:12px}.nhd-a-steps .is-on{color:var(--ink)}.nhd-a-steps .is-on span{background:var(--ink);color:#fff}.nhd-a-steps .is-done{color:#2f6b4f}.nhd-a-steps .is-done span{background:#e8f3ed}
.nhd-a-sum{display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;background:#f8f4ef;border-radius:12px;padding:10px 14px;margin:0}.ok{color:#2f6b4f;font-weight:700}.bad{color:#a3261b;font-weight:700}.nhd-a-table tr.is-bad>*{background:#fdf1ef}
.nhd-a-scroll{max-height:46vh;overflow:auto;border:1px solid #ece5dc;border-radius:12px}
.nhd-a-modes{border:0;margin:0;padding:0;display:flex;flex-direction:column;gap:8px}.nhd-a-modes legend{margin-bottom:6px}.nhd-a-modes label{display:flex;gap:10px;align-items:flex-start;padding:10px 12px;border:1px solid #e6ded4;border-radius:12px;cursor:pointer}.nhd-a-modes label:has(input:checked){border:2px solid var(--ink)}.nhd-a-modes small{color:var(--mute)}
.nhd-a-shade{position:fixed;inset:0;z-index:99998;background:rgba(29,35,48,.35)}
.nhd-a-panel{position:fixed;top:32px;right:0;bottom:0;z-index:99999;width:min(520px,100%);background:#fff;box-shadow:-20px 0 50px rgba(29,35,48,.18)}.nhd-a-panel form{height:100%;display:flex;flex-direction:column}.nhd-a-panel .nhd-a-body{flex:1;overflow:auto;gap:20px}.nhd-a-panel section{display:flex;flex-direction:column;gap:10px}
.nhd-a-step{margin:0;font-size:11.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#b9530e}
.nhd-a-pills{display:flex;flex-wrap:wrap;gap:6px}.nhd-a-pills label span{display:block;padding:7px 13px;border-radius:999px;background:var(--sand);font-weight:600;cursor:pointer}.nhd-a-pills input:checked+span{background:var(--ink);color:#fff}.nhd-a-pills input:focus-visible+span,.nhd-a-seg input:focus-visible+span{outline:2px solid var(--o);outline-offset:2px}
.nhd-a-inline{display:flex;flex-wrap:wrap;align-items:center;gap:6px 10px}.nhd-a-note{margin:0;background:#f8f4ef;border-radius:12px;padding:10px 12px}
.nhd-a-who summary{display:flex;justify-content:space-between;align-items:center;cursor:pointer;list-style:none}.nhd-a-who[open] summary{margin-bottom:8px}.nhd-a-who p{margin:10px 0 6px}
.nhd-a-states{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:4px 10px;margin-top:8px}.nhd-a-states[hidden],[data-when][hidden],[data-nhd-own][hidden]{display:none}
.nhd-a-delete{color:#b32d2e;text-decoration:none;font-weight:600}
@media (max-width:782px){.nhd-a-panel{top:46px}.nhd-a-bulk{top:46px}}
</style>';
	}

	private static function script() {
		echo '<script>(function(){'
		// Bulk: count, select all (per table), clear.
		. 'document.querySelectorAll("[data-nhd-bulk]").forEach(function(f){var bar=f.querySelector("[data-nhd-bar]"),cnt=f.querySelector("[data-nhd-count]");function sync(){var n=f.querySelectorAll("input[name=\'ids[]\']:checked").length;bar.hidden=!n;cnt.textContent=n+" '. esc_js( __( 'selected', 'neurohr-members' ) ) . '";f.querySelectorAll("input[name=\'ids[]\']").forEach(function(c){var tr=c.closest("tr");if(tr)tr.classList.toggle("is-picked",c.checked);});}'
		. 'f.addEventListener("change",function(e){if(e.target.hasAttribute("data-nhd-all")){e.target.closest("table").querySelectorAll("input[name=\'ids[]\']").forEach(function(c){c.checked=e.target.checked;});}sync();});'
		. 'var cl=f.querySelector("[data-nhd-clear]");if(cl)cl.addEventListener("click",function(){f.querySelectorAll("input[type=checkbox]").forEach(function(c){c.checked=false;});sync();});sync();});'
		// Panel: repeats show their fields; own type; states choose; title preview; days before per type.
		. 'var p=document.querySelector("[data-nhd-form]");if(!p)return;var touched=false;var bf=p.querySelector("[data-nhd-before]");if(bf)bf.addEventListener("input",function(){touched=true;});'
		. 'var months=' . wp_json_encode( array_map( function ( $m ) { return wp_date( 'F', gmmktime( 12, 0, 0, $m, 15, 2026 ), new DateTimeZone( 'UTC' ) ); }, range( 1, 12 ) ) ) . ';'
		. 'function sync(e){var r=p.querySelector("[data-nhd-rep]:checked"),v=r?r.value:"once";p.querySelectorAll("[data-when]").forEach(function(el){el.hidden=(" "+el.getAttribute("data-when")+" ").indexOf(" "+v+" ")<0;});'
		. 'var t=p.querySelector("input[name=\'date[type]\']:checked");p.querySelector("[data-nhd-own]").hidden=!(t&&t.value==="own");if(e&&e.target===t&&!touched&&bf){bf.value=t.getAttribute("data-before");}'
		. 'var s=p.querySelector("[data-nhd-scope]:checked");p.querySelector("[data-nhd-states]").hidden=!(s&&s.value==="choose");'
		. 'var ti=p.querySelector("[data-nhd-title]"),pv=p.querySelector("[data-nhd-preview]"),d=new Date(),m=d.getMonth();if(/\\{(last month|month|year)\\}/.test(ti.value)){pv.hidden=false;pv.textContent="' . esc_js( __( 'Members see:', 'neurohr-members' ) ) . ' "+ti.value.replace("{last month}",months[(m+11)%12]).replace("{month}",months[m]).replace("{year}",d.getFullYear());}else{pv.hidden=true;}}'
		. 'p.addEventListener("change",sync);p.addEventListener("input",sync);sync();})();</script>';
	}
}
