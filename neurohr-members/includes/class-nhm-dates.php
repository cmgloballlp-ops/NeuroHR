<?php
/**
 * Key HR Dates: deadlines, public holidays, laws coming into force and events, entered in
 * Members → Key HR Dates and shown on the member Dashboard and the [nhm_hr_dates] calendar.
 *
 * Stored in one option (nhm_hr_dates): a list of dates, each
 *   id, title, type (deadline|holiday|law|event|custom), type_label (custom only),
 *   repeat (once|monthly|yearly|range),
 *   date (Y-m-d: once, yearly, range start), end (Y-m-d: range end),
 *   day (1–31) + from (Y-m) + until (Y-m or '') for monthly,
 *   before (days before the date it starts showing), link, link_label, note,
 *   states (empty = all states), levels (level IDs; empty = all members).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NHM_Dates {

	const OPTION = 'nhm_hr_dates';

	public static function init() {
		add_shortcode( 'nhm_hr_dates', array( __CLASS__, 'shortcode' ) );
	}

	/** type => [ label, colour key ]. */
	public static function types() {
		return array(
			'deadline' => array( __( 'Deadline', 'neurohr-members' ), 'ink' ),
			'holiday'  => array( __( 'Public Holiday', 'neurohr-members' ), 'orange' ),
			'law'      => array( __( 'Law in Force', 'neurohr-members' ), 'blue' ),
			'event'    => array( __( 'Event', 'neurohr-members' ), 'purple' ),
			'custom'   => array( __( 'Other', 'neurohr-members' ), 'grey' ),
		);
	}

	public static function repeats() {
		return array(
			'once'    => __( 'One Date', 'neurohr-members' ),
			'monthly' => __( 'Every Month', 'neurohr-members' ),
			'yearly'  => __( 'Every Year', 'neurohr-members' ),
			'range'   => __( 'Date Range', 'neurohr-members' ),
		);
	}

	public static function type_label( array $d ) {
		$types = self::types();
		if ( 'custom' === $d['type'] && '' !== $d['type_label'] ) {
			return $d['type_label'];
		}
		return isset( $types[ $d['type'] ] ) ? $types[ $d['type'] ][0] : $types['custom'][0];
	}

	/* ---------- Storage ---------- */

	public static function all() {
		$rows = get_option( self::OPTION, array() );
		$out  = array();
		foreach ( is_array( $rows ) ? $rows : array() as $r ) {
			if ( is_array( $r ) && ! empty( $r['id'] ) ) {
				$out[ $r['id'] ] = self::clean( $r );
			}
		}
		return $out;
	}

	public static function get( $id ) {
		$all = self::all();
		return isset( $all[ $id ] ) ? $all[ $id ] : null;
	}

	private static function store( array $all ) {
		update_option( self::OPTION, array_values( $all ), false );
	}

	/** Saves one date (new when its id is empty); returns the id, or '' when the title or date is missing. */
	public static function save( array $d ) {
		$d = self::clean( $d );
		if ( '' === $d['title'] || ! self::valid( $d ) ) {
			return '';
		}
		$all = self::all();
		if ( '' === $d['id'] || ! isset( $all[ $d['id'] ] ) ) {
			$d['id'] = 'd' . substr( md5( uniqid( '', true ) ), 0, 10 );
		}
		$all[ $d['id'] ] = $d;
		self::store( $all );
		return $d['id'];
	}

	public static function delete( $id ) {
		$all = self::all();
		unset( $all[ $id ] );
		self::store( $all );
	}

	private static function valid( array $d ) {
		if ( 'monthly' === $d['repeat'] ) {
			return $d['day'] >= 1 && '' !== $d['from'];
		}
		if ( 'range' === $d['repeat'] ) {
			return '' !== $d['date'] && '' !== $d['end'] && $d['end'] >= $d['date'];
		}
		return '' !== $d['date'];
	}

	private static function ymd( $v ) {
		$v = trim( (string) $v );
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) && checkdate( (int) substr( $v, 5, 2 ), (int) substr( $v, 8, 2 ), (int) substr( $v, 0, 4 ) ) ? $v : '';
	}

	private static function ym( $v ) {
		$v = trim( (string) $v );
		return preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/', $v ) ? $v : '';
	}

	public static function clean( array $d ) {
		$types  = self::types();
		$states = NHM_Fields::locations();
		$d      = wp_parse_args( $d, array( 'id' => '', 'title' => '', 'type' => 'deadline', 'type_label' => '', 'repeat' => 'once', 'date' => '', 'end' => '', 'day' => 0, 'from' => '', 'until' => '', 'before' => 30, 'link' => '', 'link_label' => '', 'note' => '', 'states' => array(), 'levels' => array() ) );
		$out    = array(
			'id'         => preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $d['id'] ) ),
			'title'      => sanitize_text_field( (string) $d['title'] ),
			'type'       => isset( $types[ $d['type'] ] ) ? $d['type'] : 'custom',
			'type_label' => sanitize_text_field( (string) $d['type_label'] ),
			'repeat'     => isset( self::repeats()[ $d['repeat'] ] ) ? $d['repeat'] : 'once',
			'date'       => self::ymd( $d['date'] ),
			'end'        => self::ymd( $d['end'] ),
			'day'        => max( 0, min( 31, (int) $d['day'] ) ),
			'from'       => self::ym( $d['from'] ),
			'until'      => self::ym( $d['until'] ),
			'before'     => max( 0, min( 366, (int) $d['before'] ) ),
			'link'       => esc_url_raw( trim( (string) $d['link'] ) ),
			'link_label' => sanitize_text_field( (string) $d['link_label'] ),
			'note'       => sanitize_text_field( (string) $d['note'] ),
			'states'     => array_values( array_intersect( array_map( 'strval', (array) $d['states'] ), $states ) ),
			'levels'     => array_values( array_unique( array_filter( array_map( 'intval', (array) $d['levels'] ) ) ) ),
		);
		if ( 'custom' !== $out['type'] ) {
			$out['type_label'] = '';
		}
		return $out;
	}

	/* ---------- When it happens ---------- */

	private static function days_in( $y, $m ) {
		return (int) gmdate( 't', gmmktime( 0, 0, 0, $m, 1, $y ) );
	}

	/** Every time a date happens between $from and $to (Y-m-d, inclusive): list of [ start, end ]. */
	public static function occurrences( array $d, $from, $to ) {
		$out = array();
		switch ( $d['repeat'] ) {
			case 'once':
				if ( $d['date'] >= $from && $d['date'] <= $to ) {
					$out[] = array( $d['date'], $d['date'] );
				}
				break;
			case 'range':
				if ( $d['end'] >= $from && $d['date'] <= $to ) {
					$out[] = array( $d['date'], $d['end'] );
				}
				break;
			case 'yearly':
				$md = substr( $d['date'], 5 );
				for ( $y = (int) substr( $from, 0, 4 ); $y <= (int) substr( $to, 0, 4 ); $y++ ) {
					if ( $y < (int) substr( $d['date'], 0, 4 ) ) {
						continue;
					}
					$day  = min( (int) substr( $md, 3, 2 ), self::days_in( $y, (int) substr( $md, 0, 2 ) ) ); // 29 Feb → 28 Feb.
					$date = sprintf( '%04d-%s-%02d', $y, substr( $md, 0, 2 ), $day );
					if ( $date >= $from && $date <= $to ) {
						$out[] = array( $date, $date );
					}
				}
				break;
			case 'monthly':
				$y = (int) substr( $from, 0, 4 );
				$m = (int) substr( $from, 5, 2 );
				for ( $i = 0; $i < 240; $i++ ) {
					$ym = sprintf( '%04d-%02d', $y, $m );
					if ( $ym > substr( $to, 0, 7 ) || ( '' !== $d['until'] && $ym > $d['until'] ) ) {
						break;
					}
					if ( $ym >= $d['from'] ) {
						$date = sprintf( '%s-%02d', $ym, min( $d['day'], self::days_in( $y, $m ) ) );
						if ( $date >= $from && $date <= $to ) {
							$out[] = array( $date, $date );
						}
					}
					if ( ++$m > 12 ) {
						$m = 1;
						$y++;
					}
				}
				break;
		}
		return $out;
	}

	/** The title with {month}, {last month} and {year} filled in for one occurrence. */
	public static function title_for( array $d, $date ) {
		$ts   = strtotime( $date . ' 12:00:00 UTC' );
		$prev = strtotime( gmdate( 'Y-m-01', $ts ) . ' 12:00:00 UTC -1 month' );
		return strtr(
			$d['title'],
			array(
				'{month}'      => wp_date( 'F', $ts, new DateTimeZone( 'UTC' ) ),
				'{last month}' => wp_date( 'F', $prev, new DateTimeZone( 'UTC' ) ),
				'{year}'       => gmdate( 'Y', $ts ),
			)
		);
	}

	/** Does this member see the date? (their level, their state). */
	public static function visible_to( array $d, $user_id ) {
		if ( $d['levels'] ) {
			$rank = (int) nhm_user_rank( $user_id );
			$ok   = false;
			foreach ( $d['levels'] as $lid ) {
				if ( $rank >= (int) NHM_Levels::rank( $lid ) ) {
					$ok = true; // "Pro" ticked = Pro and every level above it.
					break;
				}
			}
			if ( ! $ok ) {
				return false;
			}
		}
		if ( $d['states'] ) {
			$where = (string) get_user_meta( $user_id, 'nhm_location', true );
			return '' !== $where && in_array( $where, $d['states'], true );
		}
		return true;
	}

	/**
	 * What a member sees: occurrences from $today for $days days, each from its own "start showing"
	 * day; sorted by date. Each item: date, end, title, type, type_label, repeat_text, link,
	 * link_label, note, states, days (from today; 0 = today, negative = a range under way).
	 */
	public static function upcoming( $user_id, $today, $days = 60, $limit = 0, $respect_before = true ) {
		$to  = gmdate( 'Y-m-d', strtotime( $today . ' 12:00:00 UTC +' . (int) $days . ' days' ) );
		$out = array();
		foreach ( self::all() as $d ) {
			if ( ! self::visible_to( $d, $user_id ) ) {
				continue;
			}
			foreach ( self::occurrences( $d, $today, $to ) as $occ ) {
				$until = (int) round( ( strtotime( $occ[0] . ' UTC' ) - strtotime( $today . ' UTC' ) ) / DAY_IN_SECONDS );
				if ( $respect_before && $until > $d['before'] ) {
					continue;
				}
				$out[] = array(
					'id'          => $d['id'],
					'date'        => $occ[0],
					'end'         => $occ[1],
					'title'       => self::title_for( $d, $occ[0] ),
					'type'        => $d['type'],
					'type_label'  => self::type_label( $d ),
					'repeat_text' => self::repeat_text( $d ),
					'link'        => $d['link'],
					'link_label'  => '' !== $d['link_label'] ? $d['link_label'] : ( $d['link'] ? __( 'Read More', 'neurohr-members' ) : '' ),
					'note'        => $d['note'],
					'states'      => $d['states'],
					'days'        => $until,
				);
			}
		}
		usort(
			$out,
			function ( $a, $b ) {
				return strcmp( $a['date'] . $a['title'], $b['date'] . $b['title'] );
			}
		);
		return $limit ? array_slice( $out, 0, $limit ) : $out;
	}

	public static function repeat_text( array $d ) {
		switch ( $d['repeat'] ) {
			case 'monthly':
				/* translators: %s: day of the month with suffix, e.g. 15th */
				return sprintf( __( 'Every %s', 'neurohr-members' ), self::ordinal( $d['day'] ) );
			case 'yearly':
				return __( 'Every Year', 'neurohr-members' );
			default:
				return '';
		}
	}

	public static function ordinal( $n ) {
		$n = (int) $n;
		$s = ( $n % 100 >= 11 && $n % 100 <= 13 ) ? 'th' : ( array( 'th', 'st', 'nd', 'rd' )[ $n % 10 ] ?? 'th' );
		return $n . $s;
	}

	/** "in 12 days", "Today", "Tomorrow", "Now · until 3 Mar". */
	public static function when_text( array $it ) {
		if ( $it['days'] < 0 || ( 0 === $it['days'] && $it['end'] > $it['date'] ) ) {
			/* translators: %s: date */
			return sprintf( __( 'Now · until %s', 'neurohr-members' ), wp_date( 'j M', strtotime( $it['end'] . ' 12:00:00 UTC' ), new DateTimeZone( 'UTC' ) ) );
		}
		if ( 0 === $it['days'] ) {
			return __( 'Today', 'neurohr-members' );
		}
		if ( 1 === $it['days'] ) {
			return __( 'Tomorrow', 'neurohr-members' );
		}
		/* translators: %d: number of days */
		return sprintf( _n( 'in %d day', 'in %d days', $it['days'], 'neurohr-members' ), $it['days'] );
	}

	/* ---------- Showing them ---------- */

	/** One row (Dashboard and calendar). */
	public static function row_html( array $it ) {
		$types = self::types();
		$tone  = isset( $types[ $it['type'] ] ) ? $types[ $it['type'] ][1] : 'grey';
		$ts    = strtotime( $it['date'] . ' 12:00:00 UTC' );
		$utc   = new DateTimeZone( 'UTC' );
		$meta  = array( $it['type_label'] );
		if ( '' !== $it['repeat_text'] ) {
			$meta[] = $it['repeat_text'];
		}
		$meta[] = $it['states'] ? implode( ', ', $it['states'] ) : ( 'holiday' === $it['type'] ? __( 'All States', 'neurohr-members' ) : '' );
		$meta   = array_filter( $meta, 'strlen' );
		$h      = '<li class="nhd-date nhd-date--' . esc_attr( $tone ) . '" data-type="' . esc_attr( $it['type'] ) . '">';
		$h     .= '<span class="nhd-date__day" aria-hidden="true"><small>' . esc_html( strtoupper( wp_date( 'M', $ts, $utc ) ) ) . '</small><b>' . esc_html( wp_date( 'd', $ts, $utc ) ) . '</b></span>';
		$h     .= '<span class="nhd-date__main"><b class="nhd-date__title">' . esc_html( $it['title'] ) . '</b><span class="nhd-date__meta">' . esc_html( implode( ' · ', $meta ) );
		if ( $it['link'] ) {
			$h .= ( $meta ? ' · ' : '' ) . '<a href="' . esc_url( $it['link'] ) . '">' . esc_html( $it['link_label'] ) . '</a>';
		}
		$h .= '</span>' . ( '' !== $it['note'] ? '<span class="nhd-date__note">' . esc_html( $it['note'] ) . '</span>' : '' ) . '</span>';
		$h .= '<span class="nhd-date__when"><span class="screen-reader-text">' . esc_html( wp_date( 'j F Y', $ts, $utc ) ) . ', </span>' . esc_html( self::when_text( $it ) ) . '</span></li>';
		return $h;
	}

	/** The member's state, or '' (for the "Kedah" chip and the hint to set one). */
	public static function user_state( $user_id ) {
		return (string) get_user_meta( $user_id, 'nhm_location', true );
	}

	/** [nhm_hr_dates months="12"]: every date for the next months, by month, with type filters. */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'months' => 12 ), $atts, 'nhm_hr_dates' );
		$uid  = get_current_user_id();
		if ( ! $uid ) {
			return '';
		}
		NHM_Dashboard::enqueue();
		$today = NHM_Greeting::now( $uid )->format( 'Y-m-d' );
		// To the end of the month $months - 1 months from now (12 = this month and the next 11).
		$months = max( 1, min( 24, (int) $atts['months'] ) );
		$last   = new DateTimeImmutable( substr( $today, 0, 7 ) . '-01 12:00:00', new DateTimeZone( 'UTC' ) );
		$last   = $last->modify( '+' . $months . ' months' )->modify( '-1 day' );
		$days   = (int) round( ( $last->getTimestamp() - strtotime( $today . ' 12:00:00 UTC' ) ) / DAY_IN_SECONDS );
		$items = self::upcoming( $uid, $today, $days, 0, false );
		$types = array();
		foreach ( $items as $it ) {
			$types[ $it['type'] ] = $it['type_label'];
		}
		$h = '<div class="nhd nhd-cal" data-nhd-filter>';
		if ( count( $types ) > 1 ) {
			$h .= '<div class="nhd-chips" role="group" aria-label="' . esc_attr__( 'Show', 'neurohr-members' ) . '"><button type="button" class="nhd-chip is-on" data-nhd-show="" aria-pressed="true">' . esc_html__( 'All', 'neurohr-members' ) . '</button>';
			foreach ( $types as $k => $label ) {
				$h .= '<button type="button" class="nhd-chip" data-nhd-show="' . esc_attr( $k ) . '" aria-pressed="false">' . esc_html( $label ) . '</button>';
			}
			$h .= '</div>';
		}
		$h .= self::state_hint( $uid );
		if ( ! $items ) {
			return $h . '<p class="nhd-empty">' . esc_html__( 'No dates yet.', 'neurohr-members' ) . '</p></div>';
		}
		$month = '';
		foreach ( $items as $it ) {
			$m = substr( max( $it['date'], $today ), 0, 7 );
			if ( $m !== $month ) {
				$h    .= ( '' === $month ? '' : '</ul></section>' ) . '<section class="nhd-cal__month"><h2>' . esc_html( wp_date( 'F Y', strtotime( $m . '-15 12:00:00 UTC' ), new DateTimeZone( 'UTC' ) ) ) . '</h2><ul class="nhd-dates">';
				$month = $m;
			}
			$h .= self::row_html( $it );
		}
		return $h . '</ul></section></div>';
	}

	/** "Set your state in your Profile to see state holidays." when the member has none. */
	public static function state_hint( $user_id ) {
		if ( '' !== self::user_state( $user_id ) ) {
			return '';
		}
		$has = false;
		foreach ( self::all() as $d ) {
			if ( $d['states'] ) {
				$has = true;
				break;
			}
		}
		if ( ! $has ) {
			return '';
		}
		$url = nhm_account_url();
		return '<p class="nhd-hint">' . ( $url ? '<a href="' . esc_url( add_query_arg( 'tab', 'profile', $url ) ) . '">' . esc_html__( 'Set your state in your Profile', 'neurohr-members' ) . '</a> ' . esc_html__( 'to see state holidays too.', 'neurohr-members' ) : esc_html__( 'Set your state in your Profile to see state holidays too.', 'neurohr-members' ) ) . '</p>';
	}

	/* ---------- Bulk add ---------- */

	/**
	 * One date per line: "2027-01-01, New Year's Day, holiday, Kedah / Kelantan" (type and states
	 * optional; type defaults to holiday). Dates as 2027-01-01 or 1/1/2027 (day/month/year).
	 * Returns [ added, list of lines not understood ].
	 */
	public static function bulk_add( $text, $default_type = 'holiday' ) {
		$added = 0;
		$bad   = array();
		$types = self::types();
		$names = array();
		foreach ( $types as $k => $t ) {
			$names[ strtolower( $t[0] ) ] = $k;
			$names[ $k ]                  = $k;
		}
		$states = NHM_Fields::locations();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			$parts = array_map( 'trim', str_getcsv( str_replace( "\t", ',', $line ) ) );
			$date  = self::parse_date( isset( $parts[0] ) ? $parts[0] : '' );
			$title = isset( $parts[1] ) ? $parts[1] : '';
			if ( '' === $date || '' === $title ) {
				$bad[] = $line;
				continue;
			}
			$type = $default_type;
			if ( isset( $parts[2] ) && '' !== $parts[2] ) {
				$type = isset( $names[ strtolower( $parts[2] ) ] ) ? $names[ strtolower( $parts[2] ) ] : 'custom';
			}
			$picked = array();
			if ( isset( $parts[3] ) && '' !== $parts[3] ) {
				foreach ( preg_split( '/\s*[\/;|]\s*/', $parts[3] ) as $s ) {
					foreach ( $states as $known ) {
						if ( 0 === strcasecmp( $known, $s ) || 0 === strcasecmp( preg_replace( '/^W\.P\.\s*/', '', $known ), $s ) ) {
							$picked[] = $known;
						}
					}
				}
			}
			$id = self::save(
				array(
					'title'      => $title,
					'type'       => $type,
					'type_label' => 'custom' === $type && isset( $parts[2] ) ? $parts[2] : '',
					'repeat'     => 'once',
					'date'       => $date,
					'before'     => 30,
					'states'     => $picked,
				)
			);
			if ( $id ) {
				$added++;
			} else {
				$bad[] = $line;
			}
		}
		return array( $added, $bad );
	}

	private static function parse_date( $s ) {
		$s = trim( $s );
		if ( preg_match( '/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $s, $m ) ) {
			return self::ymd( sprintf( '%04d-%02d-%02d', $m[1], $m[2], $m[3] ) );
		}
		if ( preg_match( '#^(\d{1,2})[/.](\d{1,2})[/.](\d{4})$#', $s, $m ) ) {
			return self::ymd( sprintf( '%04d-%02d-%02d', $m[3], $m[2], $m[1] ) );
		}
		$ts = strtotime( $s . ' 12:00:00 UTC' );
		return $ts ? self::ymd( gmdate( 'Y-m-d', $ts ) ) : '';
	}
}
