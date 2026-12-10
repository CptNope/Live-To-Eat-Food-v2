<?php
/**
 * Opening hours. Owners and Tina type them as a sentence ("Tue–Sun 11–9, closed Mon"). This reads
 * that sentence into one line per day for the listing. When part of it can't be read (a seasonal
 * note, two locations), the days it can't place say so, and the sentence is shown as written too.
 *
 * @package LTEF_Core
 */

defined( 'ABSPATH' ) || exit;

/** Mon..Sun, the order the listing shows them in. */
function ltef_hours_day_names() {
	return array( 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun' );
}

/** "11", "5:30p" → array( hour, minute, 'a'|'p'|'' ). */
function ltef_hours_time( $t ) {
	return preg_match( '/^(\d{1,2})(?::(\d{2}))?([ap])?$/', trim( $t ), $m ) ? array( (int) $m[1], (int) ( $m[2] ?? 0 ), $m[3] ?? '' ) : null;
}

/** Minutes after midnight for an opening and closing time, filling in am/pm the way people mean it. */
function ltef_hours_range( $from, $to ) {
	$a = ltef_hours_time( $from );
	$b = ltef_hours_time( $to );
	if ( ! $a || ! $b || $a[0] > 12 || $b[0] > 12 || $a[1] > 59 || $b[1] > 59 ) {
		return null;
	}
	if ( '' === $a[2] && '' === $b[2] ) {
		$a[2] = ( $a[0] >= 7 && $a[0] <= 11 ) ? 'a' : 'p'; // 11–9 is 11am; 12–9 is noon; 5–10 is dinner.
		$b[2] = ( 12 === $b[0] && 'p' === $a[2] && 12 !== $a[0] ) ? 'a' : 'p';
	} elseif ( '' === $a[2] ) {
		$a[2] = ( $a[0] % 12 ) < ( $b[0] % 12 ) || 12 === $a[0] ? $b[2] : ( 'p' === $b[2] ? 'a' : 'p' ); // "11-6pm", "4-9pm"
	} elseif ( '' === $b[2] ) {
		$b[2] = ( $b[0] % 12 ) <= ( $a[0] % 12 ) ? ( 'a' === $a[2] ? 'p' : 'a' ) : $a[2]; // "11am-9"
	}
	$min = function ( $t ) {
		return ( $t[0] % 12 + ( 'p' === $t[2] ? 12 : 0 ) ) * 60 + $t[1];
	};
	return array( $min( $a ), $min( $b ) );
}

/** "11am", "5:30pm", "noon", "midnight". */
function ltef_hours_fmt( $min ) {
	$min = ( (int) $min ) % 1440;
	if ( 0 === $min ) {
		return 'midnight';
	}
	if ( 720 === $min ) {
		return 'noon';
	}
	$h = intdiv( $min, 60 );
	$m = $min % 60;
	return ( $h % 12 ? $h % 12 : 12 ) . ( $m ? ':' . sprintf( '%02d', $m ) : '' ) . ( $h >= 12 ? 'pm' : 'am' );
}

/** Day index 0 (Mon) to 6 (Sun) from "tues", "Weds", "thur". */
function ltef_hours_day_index( $word ) {
	$k = substr( strtolower( $word ), 0, 2 );
	$i = array_search( $k, array( 'mo', 'tu', 'we', 'th', 'fr', 'sa', 'su' ), true );
	return false === $i ? null : $i;
}

/**
 * Read an hours sentence. Returns array( 'days' => [0..6 => array( open, close ) | 'closed' | null], 'complete' => bool ),
 * or null when it can't read any day at all.
 */
function ltef_hours_parse( $text ) {
	$s = strtolower( html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' ) );
	$s = str_replace( array( '–', '—', '‒', '−' ), '-', $s );
	$s = preg_replace( '/\bnoon\b/', '12p', $s );
	$s = preg_replace( '/\bmidnight\b/', '12a', $s );
	$s = preg_replace( '/[()]/', ' ', $s );
	$s = preg_replace( '/\b(?:every\s*day|everyday|daily|7 days(?: a week)?|all week)\b/', 'mon-sun', $s );
	$s = preg_replace( '/(\d)\s*([ap])\.?\s*m\b\.?/', '$1$2', $s );
	$s = preg_replace( '/(\d)\s+([ap])\b/', '$1$2', $s );

	$day   = '(?:monday|mon|tuesday|tues|tue|wednesday|weds|wens|wed|thursday|thurs|thur|thu|friday|fri|saturday|sat|sunday|sun)s?\b\.?';
	$span  = $day . '(?:\s*(?:-|to|thru|through)\s*' . $day . ')?';
	$spec  = $span . '(?:\s*(?:,|&|and|\/|\+)\s*' . $span . ')*';
	$time  = '\d{1,2}(?::\d{2})?[ap]?';
	$regex = '/(closed\s+(?:on\s+)?)?\b(' . $spec . ')\s*:?\s*(?:(' . $time . ')\s*(?:-|to|till|until)\s*(' . $time . ')\b|(closed))?/';
	if ( ! preg_match_all( $regex, $s, $all, PREG_SET_ORDER ) ) {
		return null;
	}
	$days   = array_fill( 0, 7, null );
	$shut   = array(); // Days said to be closed win over a range that runs across them ("Mon to Thu 4-9, closed Tue").
	$read   = false;
	foreach ( $all as $m ) {
		$closed = '' !== ( $m[1] ?? '' ) || '' !== ( $m[5] ?? '' );
		$range  = ( '' !== ( $m[3] ?? '' ) ) ? ltef_hours_range( $m[3], $m[4] ) : null;
		if ( ! $closed && ! $range ) {
			continue; // A day named with no hours ("open Sundays in December"): leave it to the note.
		}
		$idx = array();
		foreach ( preg_split( '/\s*(?:,|&|\band\b|\/|\+)\s*/', $m[2] ) as $part ) {
			$ends = preg_split( '/\s*(?:-|\bto\b|\bthru\b|\bthrough\b)\s*/', trim( $part ) );
			$from = ltef_hours_day_index( $ends[0] );
			$to   = isset( $ends[1] ) ? ltef_hours_day_index( $ends[1] ) : $from;
			if ( null === $from || null === $to ) {
				continue;
			}
			for ( $i = $from, $n = 0; $n < 7; $i = ( $i + 1 ) % 7, $n++ ) {
				$idx[] = $i;
				if ( $i === $to ) {
					break;
				}
			}
		}
		foreach ( $idx as $i ) {
			if ( $closed && ! $range ) {
				$shut[] = $i;
			} else {
				$days[ $i ] = $range;
			}
			$read = true;
		}
	}
	if ( ! $read ) {
		return null;
	}
	foreach ( $shut as $i ) {
		$days[ $i ] = 'closed';
	}
	return array(
		'days'     => $days,
		'complete' => ! in_array( null, $days, true ),
	);
}

/** One day's hours as words. */
function ltef_hours_day_text( $d ) {
	if ( 'closed' === $d ) {
		return 'Closed';
	}
	return null === $d ? 'Not listed' : ltef_hours_fmt( $d[0] ) . '–' . ltef_hours_fmt( $d[1] );
}

/** Days next to each other with the same hours, together: array( array( 'Mon–Thu', '11am–10pm', [0,1,2,3], value ), … ). */
function ltef_hours_groups( $days ) {
	$names  = ltef_hours_day_names();
	$groups = array();
	foreach ( $days as $i => $d ) {
		$last = count( $groups ) - 1;
		if ( $last >= 0 && $groups[ $last ][3] === $d ) {
			$groups[ $last ][2][] = $i;
		} else {
			$groups[] = array( '', ltef_hours_day_text( $d ), array( $i ), $d );
		}
	}
	foreach ( $groups as &$g ) {
		$first = $names[ $g[2][0] ];
		$end   = $names[ end( $g[2] ) ];
		$g[0]  = 7 === count( $g[2] ) ? 'Every day' : ( 1 === count( $g[2] ) ? $first : $first . ( 2 === count( $g[2] ) ? ', ' : '–' ) . $end );
	}
	unset( $g );
	return $groups;
}

/** "Mon–Thu 11am–10pm; Fri–Sat 11am–2am; Sun 11am–10pm." for a sentence, or the hours as typed when they can't all be read. */
function ltef_hours_sentence( $text ) {
	$p = ltef_hours_parse( $text );
	if ( ! $p || ! $p['complete'] ) {
		return trim( (string) preg_replace( '/\s*[\r\n]+\s*/', '; ', (string) $text ) );
	}
	return implode( '; ', array_map( function ( $g ) { return $g[0] . ' ' . ( 'Closed' === $g[1] ? 'closed' : $g[1] ); }, ltef_hours_groups( $p['days'] ) ) );
}

/**
 * The hours on a place page: a small table, one line per run of days, with today picked out and
 * "Open now" worked out in the visitor's browser (the page itself is cached).
 */
function ltef_hours_html( $text, $checked = '' ) {
	$text    = trim( (string) $text );
	$checked = $checked ? ' <span class="hours__checked">Checked ' . esc_html( date_i18n( 'M j', strtotime( $checked ) ) ) . '</span>' : '';
	$p       = ltef_hours_parse( $text );
	if ( ! $p ) {
		return '<span class="hours__text">' . esc_html( $text ) . '</span>' . $checked;
	}
	$rows = '';
	foreach ( ltef_hours_groups( $p['days'] ) as $g ) {
		$d     = $g[3];
		$data  = is_array( $d ) ? ' data-open="' . (int) $d[0] . '" data-close="' . (int) $d[1] . '"' : ( 'closed' === $d ? ' data-closed="1"' : '' );
		$rows .= '<tr data-days="' . esc_attr( implode( ',', $g[2] ) ) . '"' . $data . ( null === $d ? ' class="is-unknown"' : '' ) . '><th scope="row">' . esc_html( $g[0] ) . '</th><td>' . esc_html( $g[1] ) . '</td></tr>';
	}
	$note = $p['complete'] ? '' : '<p class="hours__as-written">As listed: ' . esc_html( $text ) . '</p>';
	return '<div class="hours"><p class="hours__now" hidden></p><table class="hours__table"><tbody>' . $rows . '</tbody></table>' . $note . ( $checked ? '<p class="hours__foot">' . trim( $checked ) . '</p>' : '' ) . '</div>';
}
