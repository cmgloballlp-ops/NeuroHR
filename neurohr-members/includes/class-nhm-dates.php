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
			// No state in the Profile: every state date shows, with its states named.
			return '' === $where || in_array( $where, $d['states'], true );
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
		$out = self::collect( $user_id, $today, $to, $today, $respect_before );
		return $limit ? array_slice( $out, 0, $limit ) : $out;
	}

	/** Every date (own dates + news with an effective date) between $from and $to, as items. */
	public static function collect( $user_id, $from, $to, $today, $respect_before = false ) {
		$out = array();
		foreach ( self::all() as $d ) {
			if ( ! self::visible_to( $d, $user_id ) ) {
				continue;
			}
			foreach ( self::occurrences( $d, $from, $to ) as $occ ) {
				$until = self::days_between( $today, $occ[0] );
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
		$before = max( 0, (int) NHM_Settings::get( 'dash_news_before' ) );
		foreach ( self::news_items( $from, $to ) as $it ) {
			$it['days'] = self::days_between( $today, $it['date'] );
			if ( $respect_before && $it['days'] > $before ) {
				continue;
			}
			$out[] = $it;
		}
		usort(
			$out,
			function ( $a, $b ) {
				return strcmp( $a['date'] . $a['title'], $b['date'] . $b['title'] );
			}
		);
		return $out;
	}

	private static function days_between( $from, $to ) {
		return (int) round( ( strtotime( $to . ' 12:00:00 UTC' ) - strtotime( $from . ' 12:00:00 UTC' ) ) / DAY_IN_SECONDS );
	}

	/**
	 * HR News posts with an "Effective date" (Knowledge Hub 0.17, Editor → News details) between
	 * $from and $to: Law in Force, or Event for news marked Event. One per story, in the reader's
	 * language. Off with Settings → Dashboard → "Add news with an effective date".
	 */
	public static function news_items( $from, $to ) {
		if ( ! NHM_Settings::get( 'dash_news_dates' ) || ! class_exists( 'NH_News' ) || ! defined( 'NH_News::EFFECTIVE' ) ) {
			return array();
		}
		$posts = get_posts(
			array(
				'post_type'        => 'post',
				'post_status'      => 'publish',
				'numberposts'      => 60,
				'meta_query'       => array( array( 'key' => NH_News::EFFECTIVE, 'value' => array( $from, $to ), 'compare' => 'BETWEEN', 'type' => 'DATE' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
				'suppress_filters' => false, // One version per story, in the reader's language (Knowledge Hub).
			)
		);
		$types = self::types();
		$out   = array();
		foreach ( (array) $posts as $p ) {
			$date = (string) get_post_meta( $p->ID, NH_News::EFFECTIVE, true );
			if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || $date < $from || $date > $to ) {
				continue;
			}
			$type  = 'event' === (string) get_post_meta( $p->ID, NH_News::STATUS, true ) ? 'event' : 'law';
			$out[] = array(
				'id'          => 'news-' . $p->ID,
				'date'        => $date,
				'end'         => $date,
				'title'       => html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ),
				'type'        => $type,
				'type_label'  => $types[ $type ][0],
				'repeat_text' => '',
				'link'        => (string) get_permalink( $p->ID ),
				'link_label'  => __( 'Read the News', 'neurohr-members' ),
				'note'        => '',
				'states'      => array(),
				'days'        => 0,
			);
		}
		return $out;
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
		$names  = array_map(
			function ( $st ) {
				return strtr( $st, array( 'W.P. ' => '', 'Pulau Pinang' => 'Penang' ) );
			},
			$it['states']
		);
		/* translators: 1: first states, 2: how many more */
		$meta[] = $names ? ( count( $names ) > 3 ? sprintf( __( '%1$s +%2$d more', 'neurohr-members' ), implode( ', ', array_slice( $names, 0, 3 ) ), count( $names ) - 3 ) : implode( ', ', $names ) ) : ( 'holiday' === $it['type'] ? __( 'All States', 'neurohr-members' ) : '' );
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

	/**
	 * [nhm_hr_dates months="12"]: a month calendar (weeks start on Sunday) from this month on.
	 * ‹ › and Today change the month; type chips filter; a day with dates narrows the list under the
	 * calendar to that day (on phones the days show dots). Under the calendar: every date of the month.
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'months' => 12 ), $atts, 'nhm_hr_dates' );
		$uid  = get_current_user_id();
		if ( ! $uid ) {
			return '';
		}
		NHM_Dashboard::enqueue();
		$utc    = new DateTimeZone( 'UTC' );
		$today  = NHM_Greeting::now( $uid )->format( 'Y-m-d' );
		$months = max( 1, min( 24, (int) $atts['months'] ) );
		$first  = new DateTimeImmutable( substr( $today, 0, 7 ) . '-01 12:00:00', $utc );
		$last   = $first->modify( '+' . $months . ' months' )->modify( '-1 day' );
		$items  = self::collect( $uid, $first->format( 'Y-m-d' ), $last->format( 'Y-m-d' ), $today, false );
		// Day => item numbers (a range is on every day it covers).
		$by_day = array();
		$types  = array();
		foreach ( $items as $n => $it ) {
			$types[ $it['type'] ] = $it['type_label'];
			$d                    = new DateTimeImmutable( $it['date'] . ' 12:00:00', $utc );
			$e                    = new DateTimeImmutable( $it['end'] . ' 12:00:00', $utc );
			for ( $k = 0; $d <= $e && $k < 62; $k++, $d = $d->modify( '+1 day' ) ) {
				$by_day[ $d->format( 'Y-m-d' ) ][] = $n;
			}
		}
		$tones = self::types();
		$week  = array();
		for ( $k = 0; $k < 7; $k++ ) { // 1 Nov 2026 is a Sunday: Sunday first.
			$week[] = wp_date( 'D', strtotime( '2026-11-' . sprintf( '%02d', 1 + $k ) . ' 12:00:00 UTC' ), $utc );
		}

		$h  = '<div class="nhd nhd-cal" data-nhd-cal>';
		$h .= '<div class="nhd-cal__bar"><div class="nhd-cal__nav"><button type="button" class="nhd-cal__btn" data-nhd-prev aria-label="' . esc_attr__( 'Previous month', 'neurohr-members' ) . '">‹</button><h2 class="nhd-cal__title" data-nhd-title aria-live="polite">' . esc_html( wp_date( 'F Y', $first->getTimestamp(), $utc ) ) . '</h2><button type="button" class="nhd-cal__btn" data-nhd-next aria-label="' . esc_attr__( 'Next month', 'neurohr-members' ) . '">›</button><button type="button" class="nhd-cal__today" data-nhd-today>' . esc_html__( 'Today', 'neurohr-members' ) . '</button></div>';
		if ( count( $types ) > 1 ) {
			$h .= '<div class="nhd-chips" role="group" aria-label="' . esc_attr__( 'Show', 'neurohr-members' ) . '"><button type="button" class="nhd-chip is-on" data-nhd-type="" aria-pressed="true">' . esc_html__( 'All', 'neurohr-members' ) . '</button>';
			foreach ( $types as $k => $label ) {
				$h .= '<button type="button" class="nhd-chip nhd-chip--' . esc_attr( isset( $tones[ $k ] ) ? $tones[ $k ][1] : 'grey' ) . '" data-nhd-type="' . esc_attr( $k ) . '" aria-pressed="false">' . esc_html( $label ) . '</button>';
			}
			$h .= '</div>';
		}
		$h .= '</div>' . self::state_hint( $uid );

		$m = $first;
		for ( $i = 0; $i < $months; $i++, $m = $m->modify( '+1 month' ) ) {
			$ym    = $m->format( 'Y-m' );
			$dim   = (int) $m->format( 't' );
			$title = wp_date( 'F Y', $m->getTimestamp(), $utc );
			$h    .= '<section class="nhd-cal__month" data-month="' . esc_attr( $ym ) . '" data-title="' . esc_attr( $title ) . '"' . ( $i ? ' hidden' : '' ) . '>';
			$h    .= '<div class="nhd-cal__grid"><div class="nhd-cal__week" aria-hidden="true">';
			foreach ( $week as $w ) {
				$h .= '<span>' . esc_html( $w ) . '</span>';
			}
			$h   .= '</div><div class="nhd-cal__days">';
			$lead = (int) $m->format( 'w' ); // 0 = Sunday.
			for ( $k = 0; $k < $lead; $k++ ) {
				$h .= '<span class="nhd-cal__day is-out" aria-hidden="true"></span>';
			}
			for ( $day = 1; $day <= $dim; $day++ ) {
				$date = $ym . '-' . sprintf( '%02d', $day );
				$list = isset( $by_day[ $date ] ) ? $by_day[ $date ] : array();
				$cls  = 'nhd-cal__day' . ( $date === $today ? ' is-today' : '' ) . ( $date < $today ? ' is-past' : '' );
				$hol  = false;
				$evs  = '';
				foreach ( $list as $n ) {
					$it   = $items[ $n ];
					$hol  = $hol || 'holiday' === $it['type'];
					$tone = isset( $tones[ $it['type'] ] ) ? $tones[ $it['type'] ][1] : 'grey';
					$evs .= '<span class="nhd-cal__ev nhd-ev--' . esc_attr( $tone ) . '" data-type="' . esc_attr( $it['type'] ) . '"><i aria-hidden="true"></i><span>' . esc_html( $it['title'] ) . '</span></span>';
				}
				$cls .= $hol ? ' is-holiday' : '';
				if ( $list ) {
					/* translators: 1: date, 2: number of dates */
					$label = sprintf( _n( '%1$s, %2$d date', '%1$s, %2$d dates', count( $list ), 'neurohr-members' ), wp_date( 'j F', strtotime( $date . ' 12:00:00 UTC' ), $utc ), count( $list ) );
					$h    .= '<button type="button" class="' . esc_attr( $cls . ' has-ev' ) . '" data-day="' . esc_attr( $date ) . '" aria-label="' . esc_attr( $label ) . '" aria-pressed="false"><b>' . (int) $day . '</b><span class="nhd-cal__evs">' . $evs . '</span></button>';
				} else {
					$h .= '<span class="' . esc_attr( $cls ) . '"><b>' . (int) $day . '</b></span>';
				}
			}
			$h   .= '</div></div>';
			$h   .= '<div class="nhd-cal__list"><div class="nhd-cal__listhead"><h3 data-nhd-listtitle data-month-text="' . esc_attr__( 'This Month', 'neurohr-members' ) . '">' . esc_html__( 'This Month', 'neurohr-members' ) . '</h3><button type="button" class="nhd-cal__all" data-nhd-all hidden>' . esc_html__( 'Show the Whole Month', 'neurohr-members' ) . '</button></div>';
			$rows = '';
			foreach ( $items as $it ) {
				if ( substr( $it['date'], 0, 7 ) > $ym || substr( $it['end'], 0, 7 ) < $ym ) {
					continue;
				}
				$days = array();
				$d    = new DateTimeImmutable( max( $it['date'], $ym . '-01' ) . ' 12:00:00', $utc );
				$e    = new DateTimeImmutable( min( $it['end'], $ym . '-' . sprintf( '%02d', $dim ) ) . ' 12:00:00', $utc );
				for ( $k = 0; $d <= $e && $k < 62; $k++, $d = $d->modify( '+1 day' ) ) {
					$days[] = $d->format( 'Y-m-d' );
				}
				$rows .= str_replace( '<li class="nhd-date ', '<li data-days="' . esc_attr( implode( ' ', $days ) ) . '" class="nhd-date ', self::row_html( $it ) );
			}
			$h .= '<ul class="nhd-dates">' . $rows . '</ul><p class="nhd-empty" data-nhd-none' . ( '' !== $rows ? ' hidden' : '' ) . '>' . esc_html__( 'No dates this month.', 'neurohr-members' ) . '</p>';
			$h .= '</div></section>';
		}
		return $h . '</div>';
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
		return '<p class="nhd-hint">' . ( $url ? '<a href="' . esc_url( add_query_arg( 'tab', 'profile', $url ) ) . '">' . esc_html__( 'Set your state in your Profile', 'neurohr-members' ) . '</a> ' . esc_html__( 'to see only the holidays of your state.', 'neurohr-members' ) : esc_html__( 'Set your state in your Profile to see only the holidays of your state.', 'neurohr-members' ) ) . '</p>';
	}

	/* ---------- States: names people type ---------- */

	/** Peninsular Malaysia: the 11 states and 3 federal territories (Labuan included, as asked). */
	public static function peninsular() {
		return array( 'Johor', 'Kedah', 'Kelantan', 'Melaka', 'Negeri Sembilan', 'Pahang', 'Perak', 'Perlis', 'Pulau Pinang', 'Selangor', 'Terengganu', 'W.P. Kuala Lumpur', 'W.P. Labuan', 'W.P. Putrajaya' );
	}

	/**
	 * "Kedah, Penang, Kuala Lumpur" → [ Kedah, Pulau Pinang, W.P. Kuala Lumpur ]. "Malaysia (all
	 * states)", "All", "Nationwide" → [] (all states). Returns [ states, words not understood ].
	 */
	public static function parse_states( $text ) {
		$text = trim( (string) $text );
		if ( '' === $text || preg_match( '/^(malaysia|all|nationwide|national|seluruh malaysia|semua negeri)\b/i', $text ) ) {
			return array( array(), array() );
		}
		$known   = NHM_Fields::locations();
		$aliases = array(
			'penang'          => 'Pulau Pinang',
			'p. pinang'       => 'Pulau Pinang',
			'pinang'          => 'Pulau Pinang',
			'malacca'         => 'Melaka',
			'n. sembilan'     => 'Negeri Sembilan',
			'n sembilan'      => 'Negeri Sembilan',
			'ns'              => 'Negeri Sembilan',
			'kl'              => 'W.P. Kuala Lumpur',
			'kuala lumpur'    => 'W.P. Kuala Lumpur',
			'labuan'          => 'W.P. Labuan',
			'putrajaya'       => 'W.P. Putrajaya',
			'wp kuala lumpur' => 'W.P. Kuala Lumpur',
			'wp labuan'       => 'W.P. Labuan',
			'wp putrajaya'    => 'W.P. Putrajaya',
		);
		$out = array();
		$bad = array();
		foreach ( preg_split( '/\s*(?:,|;|\/|\||\band\b|&)\s*/i', $text ) as $word ) {
			$word = trim( $word, " \t\"'." );
			if ( '' === $word ) {
				continue;
			}
			$key   = strtolower( preg_replace( '/\s+/', ' ', $word ) );
			$found = '';
			foreach ( $known as $k ) {
				if ( strtolower( $k ) === $key || strtolower( str_replace( 'W.P. ', '', $k ) ) === $key ) {
					$found = $k;
				}
			}
			if ( '' === $found && isset( $aliases[ $key ] ) ) {
				$found = $aliases[ $key ];
			}
			if ( '' === $found && 'peninsular' === $key ) {
				$out = array_merge( $out, self::peninsular() );
				continue;
			}
			if ( '' === $found ) {
				$bad[] = $word;
			} else {
				$out[] = $found;
			}
		}
		$out = array_values( array_unique( $out ) );
		// Every state named = all states.
		$all = array_diff( $known, array( end( $known ) ) ); // Without "Outside Malaysia".
		if ( ! $bad && ! array_diff( $all, $out ) ) {
			$out = array();
		}
		return array( $out, $bad );
	}

	/* ---------- Public holiday lists (upload / paste) ---------- */

	/** Rows of a pasted table or a CSV/TSV file: tab-separated when tabs are used, else CSV. */
	public static function read_text_table( $text ) {
		$rows  = array();
		$lines = preg_split( '/\r\n|\r|\n/', (string) $text );
		$tabs  = false !== strpos( (string) $text, "\t" );
		foreach ( $lines as $line ) {
			if ( '' === trim( $line ) ) {
				continue;
			}
			$rows[] = array_map( 'trim', $tabs ? explode( "\t", $line ) : str_getcsv( $line ) );
		}
		return $rows;
	}

	/** Rows of the first sheet of an .xlsx file (dates come back as Y-m-d). */
	public static function read_xlsx( $file ) {
		if ( ! class_exists( 'ZipArchive' ) ) {
			return array();
		}
		$zip = new ZipArchive();
		if ( true !== $zip->open( $file ) ) {
			return array();
		}
		$shared = array();
		$xml    = $zip->getFromName( 'xl/sharedStrings.xml' );
		if ( $xml ) {
			$sx = @simplexml_load_string( $xml ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			foreach ( $sx ? $sx->si : array() as $si ) {
				$t = '';
				if ( isset( $si->t ) ) {
					$t = (string) $si->t;
				}
				foreach ( $si->r as $r ) {
					$t .= (string) $r->t;
				}
				$shared[] = $t;
			}
		}
		$sheet = $zip->getFromName( 'xl/worksheets/sheet1.xml' );
		$zip->close();
		$sx = $sheet ? @simplexml_load_string( $sheet ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( ! $sx ) {
			return array();
		}
		$rows = array();
		foreach ( $sx->sheetData->row as $row ) {
			$cells = array();
			foreach ( $row->c as $c ) {
				$ref = (string) $c['r'];
				$col = 0;
				foreach ( str_split( preg_replace( '/\d+/', '', $ref ) ) as $ch ) {
					$col = $col * 26 + ( ord( $ch ) - 64 );
				}
				$type = (string) $c['t'];
				$v    = isset( $c->v ) ? (string) $c->v : ( isset( $c->is->t ) ? (string) $c->is->t : '' );
				if ( 's' === $type ) {
					$v = isset( $shared[ (int) $v ] ) ? $shared[ (int) $v ] : '';
				} elseif ( '' === $type && is_numeric( $v ) && (float) $v > 20000 && (float) $v < 80000 && $col <= 1 ) {
					$v = gmdate( 'Y-m-d', (int) round( ( (float) $v - 25569 ) * DAY_IN_SECONDS ) ); // Excel date number.
				}
				$cells[ max( 0, $col - 1 ) ] = trim( $v );
			}
			if ( $cells ) {
				ksort( $cells );
				$line = array();
				for ( $k = 0; $k <= max( array_keys( $cells ) ); $k++ ) {
					$line[] = isset( $cells[ $k ] ) ? $cells[ $k ] : '';
				}
				$rows[] = $line;
			}
		}
		return $rows;
	}

	/**
	 * Holiday rows from a table: Date | Holiday | Region (a heading row is skipped). Each row:
	 * date, title, states, region (as typed), ok, problem.
	 */
	public static function parse_holidays( array $rows ) {
		$out = array();
		foreach ( $rows as $cells ) {
			$cells = array_values( array_map( 'strval', $cells ) );
			if ( count( array_filter( $cells, 'strlen' ) ) < 2 ) {
				continue;
			}
			$first = strtolower( trim( $cells[0] ) );
			if ( in_array( $first, array( 'date', 'tarikh', 'day' ), true ) ) {
				continue; // Heading row.
			}
			$date   = self::parse_date( $cells[0] );
			$title  = isset( $cells[1] ) ? sanitize_text_field( $cells[1] ) : '';
			$region = isset( $cells[2] ) ? trim( $cells[2] ) : '';
			list( $states, $bad ) = self::parse_states( $region );
			$problem = '';
			if ( '' === $date ) {
				/* translators: %s: what was typed */
				$problem = sprintf( __( '"%s" is not a date (use 31/12/2027)', 'neurohr-members' ), $cells[0] );
			} elseif ( '' === $title ) {
				$problem = __( 'No holiday name', 'neurohr-members' );
			} elseif ( $bad ) {
				/* translators: %s: words */
				$problem = sprintf( __( '"%s" is not a state', 'neurohr-members' ), implode( '", "', $bad ) );
			}
			$out[] = array( 'date' => $date, 'title' => $title, 'states' => $states, 'region' => $region, 'ok' => '' === $problem, 'problem' => $problem );
		}
		return $out;
	}

	/** One-date public holidays (these are what the Public Holidays tab and uploads manage). */
	public static function is_holiday_entry( array $d ) {
		return 'holiday' === $d['type'] && 'once' === $d['repeat'];
	}

	/** Holidays of a year, by date. */
	public static function holidays_of( $year ) {
		$out = array();
		foreach ( self::all() as $d ) {
			if ( self::is_holiday_entry( $d ) && (int) substr( $d['date'], 0, 4 ) === (int) $year ) {
				$out[] = $d;
			}
		}
		usort(
			$out,
			function ( $a, $b ) {
				return strcmp( $a['date'] . $a['title'], $b['date'] . $b['title'] );
			}
		);
		return $out;
	}

	/** Years that have holidays, newest last. */
	public static function holiday_years() {
		$years = array();
		foreach ( self::all() as $d ) {
			if ( self::is_holiday_entry( $d ) ) {
				$years[ (int) substr( $d['date'], 0, 4 ) ] = 1;
			}
		}
		ksort( $years );
		return array_keys( $years );
	}

	/** Deletes these dates at once; returns how many. */
	public static function delete_many( array $ids ) {
		$all = self::all();
		$n   = 0;
		foreach ( $ids as $id ) {
			$id = preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $id ) );
			if ( isset( $all[ $id ] ) ) {
				unset( $all[ $id ] );
				$n++;
			}
		}
		self::store( $all );
		return $n;
	}

	/**
	 * Saves good holiday rows. $replace: the holidays of every year in the list are removed first
	 * (other years and other dates stay). Add: a row with the same date and name is skipped.
	 * Returns [ saved, skipped ].
	 */
	public static function save_holidays( array $rows, $replace = true ) {
		$all   = self::all();
		$years = array();
		foreach ( $rows as $r ) {
			if ( $r['ok'] ) {
				$years[ substr( $r['date'], 0, 4 ) ] = 1;
			}
		}
		if ( $replace ) {
			foreach ( $all as $id => $d ) {
				if ( self::is_holiday_entry( $d ) && isset( $years[ substr( $d['date'], 0, 4 ) ] ) ) {
					unset( $all[ $id ] );
				}
			}
		}
		$have = array();
		foreach ( $all as $d ) {
			$have[ $d['date'] . '|' . strtolower( $d['title'] ) ] = 1;
		}
		$saved   = 0;
		$skipped = 0;
		foreach ( $rows as $r ) {
			if ( ! $r['ok'] ) {
				continue;
			}
			$key = $r['date'] . '|' . strtolower( $r['title'] );
			if ( isset( $have[ $key ] ) ) {
				$skipped++;
				continue;
			}
			$d                = self::clean( array( 'title' => $r['title'], 'type' => 'holiday', 'repeat' => 'once', 'date' => $r['date'], 'before' => 30, 'states' => $r['states'] ) );
			$d['id']          = 'd' . substr( md5( uniqid( '', true ) . $key ), 0, 10 );
			$all[ $d['id'] ]  = $d;
			$have[ $key ]     = 1;
			$saved++;
		}
		self::store( $all );
		return array( $saved, $skipped );
	}

	/** Default "start showing … days before" per type. */
	public static function default_before( $type ) {
		$map = array( 'deadline' => 20, 'holiday' => 30, 'law' => 60, 'event' => 14, 'custom' => 14 );
		return isset( $map[ $type ] ) ? $map[ $type ] : 30;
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

	public static function parse_date( $s ) {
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
