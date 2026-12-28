<?php
/**
 * Monthly Crumbs, written and sent from the site.
 *
 * Review queue → Monthly Crumbs holds one issue per month. Tina writes her parts (her month, her best
 * bites with photos, anything coming up of hers); the site fills in the rest from what it already knows
 * (every place she posted that month, the live Woo-pons, giveaways, events, new guides and supporters).
 * From the same screen: preview the email, send a test, save it to Brevo as a draft, schedule it, or
 * send it. Nothing reaches the list until someone presses Schedule or Send now and ticks the box.
 *
 * @package LTEF
 */

defined( 'ABSPATH' ) || exit;

const LTEF_CRUMBS_BITES = 12;

add_action(
	'init',
	function () {
		register_post_type(
			'ltef_crumbs',
			array(
				'labels'       => array_merge(
					ltef_labels( 'Monthly Crumbs issue', 'Monthly Crumbs' ),
					array( 'add_new_item' => 'New Monthly Crumbs issue', 'edit_item' => 'Monthly Crumbs issue', 'all_items' => 'Monthly Crumbs' )
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => false,
				'show_in_rest' => false,
				'supports'     => array( 'title', 'revisions' ),
				'description'  => 'One email a month to the Monthly Crumbs list, written here and sent through Brevo.',
			)
		);
	}
);

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'ltef-review', 'Monthly Crumbs', 'Monthly Crumbs', 'edit_others_posts', 'edit.php?post_type=ltef_crumbs' );
	},
	21
);

/* Keep Review queue open in the menu while on these screens. */
add_filter(
	'parent_file',
	function ( $file ) {
		$s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $s && 'ltef_crumbs' === $s->post_type ? 'ltef-review' : $file;
	}
);
add_filter(
	'submenu_file',
	function ( $file ) {
		$s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $s && 'ltef_crumbs' === $s->post_type ? 'edit.php?post_type=ltef_crumbs' : $file;
	}
);

/* ------------------------------------------------------------------ The issue's data */

/** The next first-Sunday-of-a-month on or after $ymd (or today). */
function ltef_crumbs_next_sunday( $ymd = '' ) {
	$base = $ymd ? $ymd : ltef_today();
	$sun  = function ( $first ) {
		$dow = (int) gmdate( 'w', strtotime( $first . ' 12:00' ) );
		return gmdate( 'Y-m-d', strtotime( $first . ' 12:00 +' . ( ( 7 - $dow ) % 7 ) . ' days' ) );
	};
	$this_month = $sun( substr( $base, 0, 7 ) . '-01' );
	return $this_month >= $base ? $this_month : $sun( gmdate( 'Y-m-01', strtotime( substr( $base, 0, 7 ) . '-15 12:00 +1 month' ) ) );
}

/** Saved fields for an issue, with defaults for a new one. */
function ltef_crumbs_data( $id ) {
	$saved = get_post_meta( $id, 'ltef_crumbs', true );
	$send  = ltef_crumbs_next_sunday();
	$d     = wp_parse_args(
		is_array( $saved ) ? $saved : array(),
		array(
			'send_date'   => $send,
			'send_time'   => '09:00',
			'month'       => gmdate( 'Y-m', strtotime( $send . ' 12:00 -1 month' ) ),
			'subject'     => '',
			'preview'     => '',
			'intro'       => '',
			'bites'       => array(),
			'readers'     => 'Tried a place because of Tina? Send us your bite. Tag #livetoeatfood on Instagram or TikTok, or upload it on the site. Your handle goes on every photo, and we ask before we share it.',
			'skip_places' => array(),
			'also_posted' => '',
			'coming'      => '',
			'shout'       => '',
			'ad_name'     => '',
			'ad_text'     => '',
			'ad_link'     => '',
			'show'        => array( 'posted' => 1, 'woopons' => 1, 'giveaways' => 1, 'events' => 1, 'guides' => 1, 'supporters' => 1 ),
			'campaign'    => 0,
		)
	);
	$bites = array();
	foreach ( (array) $d['bites'] as $b ) {
		$bites[] = wp_parse_args( (array) $b, array( 'img' => 0, 'dish' => '', 'place' => 0, 'line' => '' ) );
	}
	$d['bites'] = $bites;
	return $d;
}

/** Bites with at least a dish or a photo. */
function ltef_crumbs_bites( $d ) {
	return array_values( array_filter( $d['bites'], function ( $b ) { return '' !== trim( $b['dish'] ) || (int) $b['img']; } ) );
}

/** "December 2026" from the send date. */
function ltef_crumbs_label( $d ) {
	return wp_date( 'F Y', strtotime( $d['send_date'] . ' 12:00' ) );
}

/** Places Tina posted in the issue's month (her "Month she posted"), A–Z. */
function ltef_crumbs_month_places( $month ) {
	if ( ! preg_match( '/^\d{4}-\d{2}$/', (string) $month ) ) {
		return array();
	}
	$base  = array( 'post_type' => 'ltef_place', 'post_status' => 'publish', 'numberposts' => -1 );
	$first = get_posts( $base + array( 'meta_key' => 'ltef_tina_date', 'meta_value' => $month ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	// Return visits: a line in "More videos" from that month counts too.
	$more  = get_posts( $base + array( 'meta_query' => array( array( 'key' => 'ltef_more_videos', 'value' => $month, 'compare' => 'LIKE' ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	$out   = array();
	foreach ( $first as $p ) {
		$out[ $p->ID ] = $p;
	}
	foreach ( $more as $p ) {
		foreach ( ltef_more_videos( $p->ID ) as $v ) {
			if ( substr( (string) $v['month'], 0, 7 ) === $month ) {
				$out[ $p->ID ] = $p;
				break;
			}
		}
	}
	uasort( $out, function ( $a, $b ) { return strcasecmp( $a->post_title, $b->post_title ); } );
	return array_values( $out );
}

/** Woo-pons still good on the send date. */
function ltef_crumbs_woopons( $send ) {
	$out = array();
	foreach ( get_posts( array( 'post_type' => 'ltef_woopon', 'post_status' => 'publish', 'numberposts' => -1 ) ) as $p ) {
		$start = (string) ltef_meta( $p->ID, 'start' );
		$end   = (string) ltef_meta( $p->ID, 'end' );
		if ( ( $end && $end < $send ) || ( $start && $start > $send ) ) {
			continue;
		}
		$out[] = $p;
	}
	return $out;
}

/** Giveaways open on the send date, or starting within a month of it. */
function ltef_crumbs_giveaways( $send ) {
	$until = gmdate( 'Y-m-d', strtotime( $send . ' 12:00 +31 days' ) );
	$out   = array();
	foreach ( get_posts( array( 'post_type' => 'ltef_giveaway', 'post_status' => 'publish', 'numberposts' => -1 ) ) as $p ) {
		$start = (string) ltef_meta( $p->ID, 'start' );
		$end   = (string) ltef_meta( $p->ID, 'end' );
		if ( ( $end && $end < $send ) || ( $start && $start > $until ) ) {
			continue;
		}
		$out[] = $p;
	}
	return $out;
}

/**
 * Events in the month after the send date: ones that start in it, and ones already on that end in it.
 * Long-running ones (a weekly class through summer) are left out. Soonest first, ten at most.
 */
function ltef_crumbs_events( $send ) {
	$until = gmdate( 'Y-m-d', strtotime( $send . ' 12:00 +31 days' ) );
	$out   = array();
	foreach ( get_posts( array( 'post_type' => 'ltef_event', 'post_status' => 'publish', 'numberposts' => -1 ) ) as $p ) {
		$start = (string) ltef_meta( $p->ID, 'date' );
		$end   = (string) ltef_meta( $p->ID, 'end_date' );
		$in    = $start >= $send && $start <= $until;
		$on    = $start && $start < $send && $end >= $send && $end <= $until;
		if ( $in || $on ) {
			$out[ $start . '-' . $p->ID ] = $p;
		}
	}
	ksort( $out );
	return array_slice( array_values( $out ), 0, 10 );
}

/** Guides (posts) published in the issue's month. */
function ltef_crumbs_guides( $month ) {
	if ( ! preg_match( '/^(\d{4})-(\d{2})$/', (string) $month, $m ) ) {
		return array();
	}
	return get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 10, 'date_query' => array( array( 'year' => (int) $m[1], 'month' => (int) $m[2] ) ) ) );
}

/* ------------------------------------------------------------------ The email */

/** Plain text from Tina as email paragraphs: links clickable, line breaks kept. */
function ltef_crumbs_paras( $text, $style = '' ) {
	$text = trim( str_replace( "\r\n", "\n", (string) $text ) );
	if ( '' === $text ) {
		return '';
	}
	$html = esc_html( $text );
	// [words](https://…) becomes a link on the words.
	$html = preg_replace_callback(
		'#\[([^\]\n]+)\]\((https?://[^\s)]+)\)#i',
		function ( $m ) {
			return '<a href="' . esc_url( html_entity_decode( $m[2], ENT_QUOTES, 'UTF-8' ) ) . '" style="color:#B3311A">' . $m[1] . '</a>';
		},
		$html
	);
	$html = preg_replace_callback(
		'#(?<!href=")\bhttps?://(?:(?!&gt;)[^\s<"])+#i',
		function ( $m ) {
			$url   = rtrim( $m[0], '.,);:!?' );
			$after = substr( $m[0], strlen( $url ) );
			return '<a href="' . esc_url( html_entity_decode( $url, ENT_QUOTES, 'UTF-8' ) ) . '" style="color:#B3311A">' . $url . '</a>' . $after;
		},
		$html
	);
	$out = '';
	foreach ( preg_split( "/\n{2,}/", $html ) as $p ) {
		$out .= '<p style="margin:0 0 14px;' . $style . '">' . nl2br( $p, false ) . '</p>';
	}
	return $out;
}

function ltef_crumbs_h2( $text ) {
	return '<h2 style="margin:0 0 14px;font-family:Georgia,\'Times New Roman\',serif;font-size:24px;line-height:1.2;color:#1E3B2A">' . esc_html( $text ) . '</h2>';
}

/** One section block: white card on the oat background. */
function ltef_crumbs_section( $inner, $bg = '#FFFFFF' ) {
	return '<tr><td style="padding:0 0 16px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:' . $bg . ';border-radius:14px"><tr><td style="padding:24px 24px 12px">' . $inner . '</td></tr></table></td></tr>';
}

function ltef_crumbs_link( $url, $text ) {
	return '<a href="' . esc_url( $url ) . '" style="color:#B3311A;text-decoration:underline">' . esc_html( $text ) . '</a>';
}

function ltef_crumbs_button( $url, $text ) {
	return '<p style="margin:4px 0 14px"><a href="' . esc_url( $url ) . '" style="display:inline-block;background:#1E3B2A;color:#FFFFFF;text-decoration:none;font-weight:bold;padding:11px 18px;border-radius:999px">' . esc_html( $text ) . '</a></p>';
}

/** 'paid' or 'hosted' when any of Tina's visits to the place in that month was, else ''. Bites say so, like her pages do. */
function ltef_crumbs_visit_kind( $place_id, $month ) {
	$kinds = array();
	if ( substr( (string) ltef_meta( $place_id, 'tina_date' ), 0, 7 ) === $month ) {
		$kinds[] = ltef_meta( $place_id, 'paid' ) ? 'paid' : ( ltef_meta( $place_id, 'hosted' ) ? 'hosted' : '' );
	}
	foreach ( ltef_more_videos( $place_id ) as $v ) {
		if ( substr( (string) $v['month'], 0, 7 ) === $month ) {
			$kinds[] = (string) $v['kind'];
		}
	}
	return in_array( 'paid', $kinds, true ) ? 'paid' : ( in_array( 'hosted', $kinds, true ) ? 'hosted' : '' );
}

/** "Chef Jiang, Springfield" with the place linked. */
function ltef_crumbs_place_line( $place_id ) {
	if ( ! $place_id || 'publish' !== get_post_status( $place_id ) ) {
		return '';
	}
	$name = html_entity_decode( get_the_title( $place_id ), ENT_QUOTES, 'UTF-8' );
	$town = trim( (string) ltef_meta( $place_id, 'town' ) );
	return ltef_crumbs_link( get_permalink( $place_id ), $name ) . esc_html( ', ' . ( $town ? $town : 'Worcester' ) );
}

/**
 * The whole email. $mode: 'brevo' (the real one, with Brevo's unsubscribe and web-copy tags),
 * 'test' (a test send: tags swapped for site links) or 'preview' (in the browser).
 */
function ltef_crumbs_html( $id, $mode = 'brevo' ) {
	$d     = ltef_crumbs_data( $id );
	$send  = $d['send_date'];
	$show  = (array) $d['show'];
	$label = ltef_crumbs_label( $d );
	$rows  = '';

	// Tina's month.
	if ( '' !== trim( $d['intro'] ) ) {
		$rows .= ltef_crumbs_section( ltef_crumbs_h2( 'Tina’s month' ) . ltef_crumbs_paras( $d['intro'] ) );
	}

	// Her best bites, two to a row.
	$bites = ltef_crumbs_bites( $d );
	if ( $bites ) {
		$cells = array();
		foreach ( $bites as $b ) {
			$place = (int) $b['place'];
			$url   = $place && 'publish' === get_post_status( $place ) ? get_permalink( $place ) : '';
			$img   = (int) $b['img'] ? wp_get_attachment_image_url( (int) $b['img'], 'large' ) : '';
			$kind  = $place ? ltef_crumbs_visit_kind( $place, $d['month'] ) : '';
			$deal  = $kind ? ' <span style="display:inline-block;font-size:12px;font-weight:bold;color:#46583E;background:#EEF3E6;padding:1px 7px;border-radius:999px">' . ( 'paid' === $kind ? 'Paid visit' : 'Hosted visit' ) . '</span>' : '';
			$alt   = trim( $b['dish'] . ( $place ? ', ' . html_entity_decode( get_the_title( $place ), ENT_QUOTES, 'UTF-8' ) : '' ) );
			$pic   = $img ? '<img src="' . esc_url( $img ) . '" alt="' . esc_attr( $alt ) . '" width="262" style="display:block;width:100%;max-width:262px;height:auto;border-radius:10px;border:0">' : '';
			$c     = ( $pic ? ( $url ? '<a href="' . esc_url( $url ) . '">' . $pic . '</a>' : $pic ) : '' )
				. '<p style="margin:10px 0 2px;font-weight:bold;font-size:17px;color:#1E3B2A">' . esc_html( $b['dish'] ) . '</p>'
				. ( $place ? '<p style="margin:0 0 6px;font-size:15px">' . ltef_crumbs_place_line( $place ) . $deal . '</p>' : '' )
				. ( '' !== trim( $b['line'] ) ? '<p style="margin:0 0 6px;font-size:15px;font-style:italic">“' . esc_html( trim( $b['line'] ) ) . '”</p>' : '' );
			$cells[] = '<td class="crumbs-col" width="50%" valign="top" style="padding:0 8px 18px">' . $c . '</td>';
		}
		$grid = '';
		foreach ( array_chunk( $cells, 2 ) as $pair ) {
			$grid .= '<tr>' . implode( '', $pair ) . ( 1 === count( $pair ) ? '<td class="crumbs-col" width="50%" style="padding:0 8px 18px"></td>' : '' ) . '</tr>';
		}
		$n     = count( $bites );
		$rows .= ltef_crumbs_section( ltef_crumbs_h2( 3 === $n ? 'Her 3 best bites' : 'Tina’s best bites of ' . wp_date( 'F', strtotime( $d['month'] . '-15 12:00' ) ) ) . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 -8px">' . $grid . '</table>' );
	}

	// Shoutouts: thank-yous to businesses, written for the issue.
	if ( '' !== trim( $d['shout'] ) ) {
		$rows .= ltef_crumbs_section( ltef_crumbs_h2( 'Shoutouts' ) . ltef_crumbs_paras( $d['shout'] ), '#FDEBDD' );
	}

	// Readers.
	if ( '' !== trim( $d['readers'] ) ) {
		$rows .= ltef_crumbs_section( ltef_crumbs_h2( 'Your bites' ) . ltef_crumbs_paras( $d['readers'] ) . ltef_crumbs_button( home_url( '/your-bites/' ), 'Send your bite' ), '#FFF6CF' );
	}

	// Everywhere she posted.
	if ( ! empty( $show['posted'] ) ) {
		$skip  = array_map( 'intval', (array) $d['skip_places'] );
		$items = array();
		foreach ( ltef_crumbs_month_places( $d['month'] ) as $p ) {
			if ( ! in_array( $p->ID, $skip, true ) ) {
				$items[] = ltef_crumbs_place_line( $p->ID );
			}
		}
		if ( $items || '' !== trim( $d['also_posted'] ) ) {
			$month = wp_date( 'F', strtotime( $d['month'] . '-15 12:00' ) );
			$rows .= ltef_crumbs_section(
				ltef_crumbs_h2( 'Everywhere she posted in ' . $month )
				. ( $items ? '<p style="margin:0 0 14px;line-height:1.7">' . implode( ' &nbsp;·&nbsp; ', $items ) . '</p>' : '' )
				. ltef_crumbs_paras( $d['also_posted'] )
			);
		}
	}

	// Woo-pons.
	if ( ! empty( $show['woopons'] ) ) {
		$woo     = ltef_crumbs_woopons( $send );
		$partner = false;
		$list    = '';
		foreach ( $woo as $w ) {
			$biz      = (string) ltef_meta( $w->ID, 'business' );
			$place    = (int) ltef_meta( $w->ID, 'place' );
			$biz      = '' !== $biz ? $biz : ( $place ? html_entity_decode( get_the_title( $place ), ENT_QUOTES, 'UTF-8' ) : '' );
			$code     = (string) ltef_meta( $w->ID, 'code' );
			$where    = (string) ltef_meta( $w->ID, 'where' );
			$conn     = (string) ltef_meta( $w->ID, 'connection' );
			$partner  = $partner || 'partner' === ltef_meta( $w->ID, 'tier' );
			$list    .= '<tr><td style="padding:0 0 14px">'
				. '<p style="margin:0 0 4px;font-size:17px"><strong>' . esc_html( $biz ) . '</strong> · ' . ltef_crumbs_link( get_permalink( $w->ID ), html_entity_decode( get_the_title( $w->ID ), ENT_QUOTES, 'UTF-8' ) ) . '</p>'
				. ( $code ? '<p style="margin:0 0 4px">Code <span style="display:inline-block;font-family:Menlo,Consolas,monospace;font-weight:bold;background:#FFE586;padding:2px 8px;border-radius:6px">' . esc_html( $code ) . '</span>' . ( $where ? ' · ' . esc_html( $where ) : '' ) . '</p>' : ( $where ? '<p style="margin:0 0 4px">' . esc_html( $where ) . '</p>' : '' ) )
				. ( $conn ? '<p style="margin:0;font-size:14px;color:#46583E">' . esc_html( $conn ) . '</p>' : '' )
				. '</td></tr>';
		}
		if ( $list ) {
			$rows .= ltef_crumbs_section(
				ltef_crumbs_h2( 'This month’s Woo-pons' )
				. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">' . $list . '</table>'
				. ( $partner ? '<p style="margin:0 0 14px;font-size:14px;color:#46583E">Partner codes are Tina’s own, and she may earn from them.</p>' : '' )
				. '<p style="margin:0 0 14px">' . ltef_crumbs_link( home_url( '/woo-pons/' ), 'All Woo-pons' ) . '</p>'
			);
		}
	}

	// Coming up.
	$up = '';
	if ( ! empty( $show['giveaways'] ) && function_exists( 'ltef_giveaway_crumbs_text' ) ) {
		foreach ( ltef_crumbs_giveaways( $send ) as $g ) {
			$link  = (string) ltef_meta( $g->ID, 'link' );
			$end   = (string) ltef_meta( $g->ID, 'end' );
			$donor = function_exists( 'ltef_giveaway_donor' ) ? wp_strip_all_tags( ltef_giveaway_donor( $g->ID ) ) : '';
			$pf    = function_exists( 'ltef_giveaway_platform' ) ? ltef_giveaway_platform( $g->ID ) : '';
			$up   .= '<p style="margin:0 0 14px;padding:12px 14px;background:#FFE586;border-radius:10px"><strong>Giveaway:</strong> ' . esc_html( html_entity_decode( get_the_title( $g->ID ), ENT_QUOTES, 'UTF-8' ) ) . ( $donor ? ' (' . esc_html( lcfirst( $donor ) ) . ')' : '' ) . '. '
				. ( $link ? ltef_crumbs_link( $link, 'Enter on ' . ( $pf ? $pf : 'her post' ) ) : 'Enter on her post' ) . ( $end ? esc_html( ' by ' . wp_date( 'M j', strtotime( $end . ' 12:00' ) ) ) : '' ) . '. '
				. ltef_crumbs_link( home_url( '/giveaways/' ), 'How to enter and the fine print' ) . '</p>';
		}
	}
	if ( ! empty( $show['events'] ) ) {
		$ev = '';
		foreach ( ltef_crumbs_events( $send ) as $e ) {
			$start = (string) ltef_meta( $e->ID, 'date' );
			$end   = (string) ltef_meta( $e->ID, 'end_date' );
			$when  = $start < $send && $end ? 'Through ' . wp_date( 'M j', strtotime( $end . ' 12:00' ) ) : wp_date( 'D, M j', strtotime( $start . ' 12:00' ) ) . ( $end && $end !== $start ? '–' . wp_date( 'M j', strtotime( $end . ' 12:00' ) ) : '' );
			$venue = (string) ltef_meta( $e->ID, 'venue' );
			$ev   .= '<tr><td valign="top" style="padding:0 12px 10px 0;white-space:nowrap;font-weight:bold;font-size:15px">' . esc_html( $when ) . '</td><td valign="top" style="padding:0 0 10px;font-size:15px">' . ltef_crumbs_link( get_permalink( $e->ID ), html_entity_decode( get_the_title( $e->ID ), ENT_QUOTES, 'UTF-8' ) ) . ( $venue ? '<br><span style="color:#46583E">' . esc_html( html_entity_decode( $venue, ENT_QUOTES, 'UTF-8' ) ) . '</span>' : '' ) . '</td></tr>';
		}
		if ( $ev ) {
			$up .= '<p style="margin:0 0 8px;font-weight:bold">Around town</p><table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 6px">' . $ev . '</table><p style="margin:0 0 14px">' . ltef_crumbs_link( home_url( '/events/' ), 'All events' ) . '</p>';
		}
	}
	if ( ! empty( $show['guides'] ) ) {
		$gl = array();
		foreach ( ltef_crumbs_guides( $d['month'] ) as $g ) {
			$gl[] = ltef_crumbs_link( get_permalink( $g->ID ), html_entity_decode( get_the_title( $g->ID ), ENT_QUOTES, 'UTF-8' ) );
		}
		if ( $gl ) {
			$up .= '<p style="margin:0 0 6px;font-weight:bold">New guides on the site</p><p style="margin:0 0 14px;line-height:1.7">' . implode( ' &nbsp;·&nbsp; ', $gl ) . '</p>';
		}
	}
	$up .= ltef_crumbs_paras( $d['coming'] );
	if ( '' !== $up ) {
		$rows .= ltef_crumbs_section( ltef_crumbs_h2( 'Coming up' ) . $up );
	}

	// Paid ad: always labeled.
	if ( '' !== trim( $d['ad_text'] ) ) {
		$rows .= ltef_crumbs_section(
			'<p style="margin:0 0 8px;font-size:12px;font-weight:bold;letter-spacing:.08em;text-transform:uppercase;color:#46583E">Paid ad</p>'
			. ( '' !== trim( $d['ad_name'] ) ? '<p style="margin:0 0 8px;font-size:18px;font-weight:bold">' . esc_html( $d['ad_name'] ) . '</p>' : '' )
			. ltef_crumbs_paras( $d['ad_text'] )
			. ( $d['ad_link'] ? ltef_crumbs_button( $d['ad_link'], 'Learn more' ) : '' ),
			'#EFEADB'
		);
	}

	// Supporters.
	if ( ! empty( $show['supporters'] ) && function_exists( 'ltef_supporter_crumbs_text' ) ) {
		$t = ltef_supporter_crumbs_text();
		if ( $t ) {
			$rows .= ltef_crumbs_section( ltef_crumbs_paras( $t, 'font-size:15px' ), '#DCEFC8' );
		}
	}

	// Footer.
	$follow = array();
	if ( function_exists( 'ltef_follow_accounts' ) ) {
		foreach ( ltef_follow_accounts() as $a ) {
			$follow[] = ltef_crumbs_link( $a[0], $a[1] );
		}
	}
	$unsub   = 'brevo' === $mode ? '{{ unsubscribe }}' : home_url( '/crumbs/' );
	$mirror  = 'brevo' === $mode ? '{{ mirror }}' : '';
	$address = trim( (string) ( ltef_brevo()['address'] ?? '' ) );
	$foot    = '<tr><td style="padding:8px 8px 0;font-size:13px;line-height:1.6;color:#46583E;text-align:center">'
		. ( $follow ? '<p style="margin:0 0 10px">Follow Tina: ' . implode( ' · ', $follow ) . '</p>' : '' )
		. '<p style="margin:0 0 10px">You’re getting this because you signed up for Monthly Crumbs at ' . ltef_crumbs_link( home_url( '/' ), 'livetoeatfoodie.com' ) . '. Reply any time: it goes to Tina.</p>'
		. ( $address ? '<p style="margin:0 0 10px">Live to Eat Food · ' . esc_html( $address ) . '</p>' : '' )
		. '<p style="margin:0 0 10px"><a href="' . ( 'brevo' === $mode ? $unsub : esc_url( $unsub ) ) . '" style="color:#46583E">Unsubscribe</a>' . ( $mirror ? ' · <a href="' . $mirror . '" style="color:#46583E">View it in your browser</a>' : '' ) . '</p>'
		. '</td></tr>';

	$preview = trim( $d['preview'] );
	$head    = '<tr><td style="padding:28px 24px 22px;background:#FFF6CF;border-radius:14px;text-align:center">'
		. '<p style="margin:0 0 6px;font-size:13px;font-weight:bold;letter-spacing:.1em;text-transform:uppercase;color:#46583E">' . esc_html( $label ) . '</p>'
		. '<p style="margin:0 0 6px;font-family:Georgia,\'Times New Roman\',serif;font-size:40px;line-height:1.05;font-weight:bold;color:#1E3B2A">Monthly Crumbs</p>'
		. '<p style="margin:0;font-size:16px">Tina’s best bites and the month’s deals, from ' . ltef_crumbs_link( home_url( '/' ), 'Live to Eat Food' ) . '</p>'
		. '</td></tr><tr><td style="height:16px;line-height:16px;font-size:0">&nbsp;</td></tr>';

	return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . esc_html( 'Monthly Crumbs · ' . $label ) . '</title>'
		. '<style>@media (max-width:560px){.crumbs-col{display:block!important;width:100%!important;box-sizing:border-box}.crumbs-col img{max-width:100%!important}}</style></head>'
		. '<body style="margin:0;padding:0;background:#EFEADB">'
		. ( $preview ? '<div style="display:none;max-height:0;overflow:hidden;opacity:0">' . esc_html( $preview ) . str_repeat( '&#847;&zwnj;&nbsp;', 40 ) . '</div>' : '' )
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#EFEADB"><tr><td align="center" style="padding:20px 12px 32px">'
		. '<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:1.5;color:#1E3B2A">'
		. $head . $rows . $foot
		. '</table></td></tr></table></body></html>';
}

/* ------------------------------------------------------------------ Brevo */

/** The issue's Brevo campaign: [ status, scheduledAt, sentDate ] or null (none yet / can't reach Brevo). */
function ltef_crumbs_campaign( $id ) {
	$cid = (int) ltef_crumbs_data( $id )['campaign'];
	if ( ! $cid ) {
		return null;
	}
	$res = ltef_brevo_api( 'GET', 'emailCampaigns/' . $cid . '?statistics=globalStats' );
	if ( is_wp_error( $res ) || 200 !== $res[0] ) {
		return array( 'status' => 'unknown', 'error' => ltef_brevo_error( $res ) );
	}
	$g = $res[1]['statistics']['globalStats'] ?? array();
	return array(
		'status'      => (string) ( $res[1]['status'] ?? '' ),
		'scheduledAt' => (string) ( $res[1]['scheduledAt'] ?? '' ),
		'sentDate'    => (string) ( $res[1]['sentDate'] ?? '' ),
		'delivered'   => (int) ( $g['delivered'] ?? 0 ),
		'opens'       => (int) ( $g['uniqueViews'] ?? 0 ),
		'clicks'      => (int) ( $g['uniqueClicks'] ?? 0 ),
	);
}

/** How many people are on the Monthly Crumbs list, or null. */
function ltef_crumbs_list_size() {
	$b = ltef_brevo();
	if ( ! $b['list_id'] ) {
		return null;
	}
	$res = ltef_brevo_api( 'GET', 'contacts/lists/' . (int) $b['list_id'] );
	return is_wp_error( $res ) || 200 !== $res[0] ? null : (int) ( $res[1]['uniqueSubscribers'] ?? $res[1]['totalSubscribers'] ?? 0 );
}

/** Create or update the issue's Brevo campaign as a draft. True, or the reason it didn't work. */
function ltef_crumbs_push( $id ) {
	$b = ltef_brevo();
	$d = ltef_crumbs_data( $id );
	if ( ! $b['key'] || ! $b['list_id'] ) {
		return 'Brevo isn’t connected yet (Review queue → Email).';
	}
	if ( '' === trim( $d['subject'] ) ) {
		return 'Add a subject line first.';
	}
	$body = array(
		'name'        => 'Monthly Crumbs · ' . ltef_crumbs_label( $d ),
		'subject'     => $d['subject'],
		'previewText' => $d['preview'],
		'sender'      => array( 'name' => $b['from_name'], 'email' => $b['from_email'] ),
		'replyTo'     => $b['from_email'],
		'htmlContent' => ltef_crumbs_html( $id, 'brevo' ),
		'recipients'  => array( 'listIds' => array( (int) $b['list_id'] ) ),
		'mirrorActive' => true,
	);
	if ( $d['campaign'] ) {
		$c = ltef_crumbs_campaign( $id );
		if ( $c && in_array( $c['status'], array( 'sent', 'in_process' ), true ) ) {
			return 'This issue has already gone out, so Brevo won’t take changes.';
		}
		if ( $c && 'queued' === $c['status'] ) {
			return 'It’s scheduled. Cancel the schedule first, then save your changes.';
		}
		$res = ltef_brevo_api( 'PUT', 'emailCampaigns/' . (int) $d['campaign'], $body );
		if ( ! is_wp_error( $res ) && 204 === $res[0] ) {
			return true;
		}
		if ( is_wp_error( $res ) || 404 !== $res[0] ) {
			return ltef_brevo_error( $res );
		}
		// Deleted in Brevo: make a new one.
	}
	$res = ltef_brevo_api( 'POST', 'emailCampaigns', $body );
	if ( is_wp_error( $res ) || 201 !== $res[0] || empty( $res[1]['id'] ) ) {
		return ltef_brevo_error( $res );
	}
	$d['campaign'] = (int) $res[1]['id'];
	update_post_meta( $id, 'ltef_crumbs', $d );
	return true;
}

/** "2026-12-06T09:00:00-05:00" in the site's time zone. */
function ltef_crumbs_when( $d ) {
	$dt = date_create_immutable( $d['send_date'] . ' ' . ( $d['send_time'] ? $d['send_time'] : '09:00' ), wp_timezone() );
	return $dt ? $dt->format( 'c' ) : '';
}

/** Runs one button from the Send box. Returns the message to show. */
function ltef_crumbs_do( $id, $do ) {
	$d = ltef_crumbs_data( $id );
	if ( 'test' === $do ) {
		$to = isset( $_POST['ltef_crumbs_test_to'] ) ? ltef_email_list( wp_unslash( $_POST['ltef_crumbs_test_to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked in save
		if ( '' === $to ) {
			return 'Add an email address for the test.';
		}
		update_user_meta( get_current_user_id(), 'ltef_crumbs_test_to', $to );
		$subject = '[Test] ' . ( '' !== trim( $d['subject'] ) ? $d['subject'] : 'Monthly Crumbs' );
		$sent    = wp_mail( $to, $subject, ltef_crumbs_html( $id, 'test' ), array( 'Content-Type: text/html; charset=UTF-8' ) );
		return $sent ? 'Test sent to ' . $to . '. Only the test went out; nobody on the list got it.' : 'The test didn’t send. Check Review queue → Email.';
	}
	if ( 'push' === $do ) {
		$ok = ltef_crumbs_push( $id );
		return true === $ok ? 'Saved to Brevo as a draft. Nothing has been sent.' : 'Not saved to Brevo: ' . $ok;
	}
	if ( 'schedule' === $do || 'send' === $do ) {
		if ( empty( $_POST['ltef_crumbs_sure'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in save
			return 'Nothing sent. Tick the box that says it’s ready first.';
		}
		$ok = ltef_crumbs_push( $id );
		if ( true !== $ok ) {
			return 'Nothing sent: ' . $ok;
		}
		$cid = (int) ltef_crumbs_data( $id )['campaign'];
		if ( 'schedule' === $do ) {
			$when = ltef_crumbs_when( $d );
			if ( strtotime( $when ) < time() + 10 * MINUTE_IN_SECONDS ) {
				return 'That send time has passed or is too close. Pick a later one, or use Send now.';
			}
			$res = ltef_brevo_api( 'PUT', 'emailCampaigns/' . $cid, array( 'scheduledAt' => $when ) );
			return ! is_wp_error( $res ) && 204 === $res[0] ? 'Scheduled for ' . wp_date( 'l, F j \a\t g:ia', strtotime( $when ) ) . '.' : 'Not scheduled: ' . ltef_brevo_error( $res );
		}
		$res = ltef_brevo_api( 'POST', 'emailCampaigns/' . $cid . '/sendNow' );
		return ! is_wp_error( $res ) && 204 === $res[0] ? 'Sent. Brevo is delivering it to the list now.' : 'Not sent: ' . ltef_brevo_error( $res );
	}
	if ( 'unschedule' === $do && $d['campaign'] ) {
		$res = ltef_brevo_api( 'PUT', 'emailCampaigns/' . (int) $d['campaign'] . '/status', array( 'status' => 'suspended' ) );
		return ! is_wp_error( $res ) && 204 === $res[0] ? 'Schedule canceled. It’s a draft in Brevo again; nothing was sent.' : 'Couldn’t cancel: ' . ltef_brevo_error( $res );
	}
	return '';
}

/* ------------------------------------------------------------------ The editing screen */

add_action(
	'add_meta_boxes_ltef_crumbs',
	function () {
		add_meta_box( 'ltef-crumbs-issue', 'The issue', 'ltef_crumbs_box', 'ltef_crumbs', 'normal', 'high' );
		add_meta_box( 'ltef-crumbs-send', 'Preview and send', 'ltef_crumbs_send_box', 'ltef_crumbs', 'side', 'high' );
		// WordPress's Publish box (visibility, "Publish") means nothing for an email; the box above has Save.
		remove_meta_box( 'submitdiv', 'ltef_crumbs', 'side' );
	}
);

add_filter(
	'enter_title_here',
	function ( $t, $post ) {
		return 'ltef_crumbs' === $post->post_type ? 'Name this issue, like December 2026' : $t;
	},
	10,
	2
);

function ltef_crumbs_box( $post ) {
	$d = ltef_crumbs_data( $post->ID );
	wp_nonce_field( 'ltef_crumbs_save', 'ltef_crumbs_nonce' );
	$f   = function ( $k ) { return 'ltef_crumbs[' . $k . ']'; };
	$tr  = function ( $label, $field, $help = '' ) {
		return '<tr><th scope="row">' . $label . '</th><td>' . $field . ( $help ? '<p class="description">' . $help . '</p>' : '' ) . '</td></tr>';
	};
	$out  = '<p class="description" style="margin-top:8px">Write Tina’s parts here. The rest fills in from the site when the email is built. <strong>Tina</strong> marks what only she should write.</p>';
	$out .= '<table class="form-table" role="presentation">';
	$out .= $tr( '<label for="lc-sd">Send on</label>', '<input type="date" id="lc-sd" name="' . $f( 'send_date' ) . '" value="' . esc_attr( $d['send_date'] ) . '"> at <input type="time" name="' . $f( 'send_time' ) . '" value="' . esc_attr( $d['send_time'] ) . '" aria-label="Send time">', 'The signup form promises the first Sunday of the month. Events and giveaways are picked for the month after this date.' );
	$out .= $tr( '<label for="lc-mo">Month it covers</label>', '<input type="month" id="lc-mo" name="' . $f( 'month' ) . '" value="' . esc_attr( $d['month'] ) . '">', 'For “Everywhere she posted” and new guides.' );
	$out .= $tr( '<label for="lc-su">Subject line</label>', '<input type="text" id="lc-su" name="' . $f( 'subject' ) . '" value="' . esc_attr( $d['subject'] ) . '" class="large-text">' );
	$out .= $tr( '<label for="lc-pv">Preview text</label>', '<input type="text" id="lc-pv" name="' . $f( 'preview' ) . '" value="' . esc_attr( $d['preview'] ) . '" class="large-text">', 'The grey line inboxes show after the subject.' );
	$out .= $tr( '<label for="lc-in">Tina’s month</label>', '<textarea id="lc-in" name="' . $f( 'intro' ) . '" rows="6" class="large-text">' . esc_textarea( $d['intro'] ) . '</textarea>', '<strong>Tina.</strong> A few lines in her own words. A blank line starts a new paragraph.' );
	$out .= '</table>';

	// Bites.
	$places = get_posts( array( 'post_type' => 'ltef_place', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'fields' => 'ids' ) );
	$out   .= '<h3 style="margin:20px 0 4px">Tina’s best bites</h3><p class="description">Her picks: a photo, the dish, and the place on the site. The line under it is optional and must be hers. Empty rows are left out.</p>';
	$out   .= '<table class="widefat striped ltef-crumbs-bites" style="margin-top:8px"><thead><tr><th style="width:120px">Photo</th><th style="width:30%">Dish</th><th style="width:22%">Place</th><th>Her line (optional)</th></tr></thead><tbody>';
	for ( $i = 0; $i < LTEF_CRUMBS_BITES; $i++ ) {
		$b     = $d['bites'][ $i ] ?? array( 'img' => 0, 'dish' => '', 'place' => 0, 'line' => '' );
		$thumb = (int) $b['img'] ? wp_get_attachment_image_url( (int) $b['img'], 'thumbnail' ) : '';
		$opts  = '<option value="0">Choose a place</option>';
		foreach ( $places as $pid ) {
			$opts .= '<option value="' . (int) $pid . '"' . selected( (int) $b['place'], $pid, false ) . '>' . esc_html( html_entity_decode( get_the_title( $pid ), ENT_QUOTES, 'UTF-8' ) ) . '</option>';
		}
		$n    = 'ltef_crumbs[bites][' . $i . ']';
		$out .= '<tr><td><div class="lc-pic" data-lc-pic>'
			. '<img src="' . esc_url( $thumb ) . '" alt="" style="width:96px;height:96px;object-fit:cover;border-radius:6px;display:' . ( $thumb ? 'block' : 'none' ) . '">'
			. '<input type="hidden" name="' . $n . '[img]" value="' . (int) $b['img'] . '">'
			. '<button type="button" class="button button-small" data-lc-choose>' . ( $thumb ? 'Change' : 'Choose photo' ) . '</button> '
			. '<button type="button" class="button-link" data-lc-clear style="display:' . ( $thumb ? 'inline' : 'none' ) . '">Remove</button></div></td>'
			. '<td><input type="text" name="' . $n . '[dish]" value="' . esc_attr( $b['dish'] ) . '" class="widefat" aria-label="Dish ' . ( $i + 1 ) . '"></td>'
			. '<td><select name="' . $n . '[place]" style="max-width:100%" aria-label="Place ' . ( $i + 1 ) . '">' . $opts . '</select></td>'
			. '<td><input type="text" name="' . $n . '[line]" value="' . esc_attr( $b['line'] ) . '" class="widefat" aria-label="Tina’s line ' . ( $i + 1 ) . '"></td></tr>';
	}
	$out .= '</tbody></table>';

	$out .= '<table class="form-table" role="presentation">';
	$out .= $tr( '<label for="lc-rd">Your bites</label>', '<textarea id="lc-rd" name="' . $f( 'readers' ) . '" rows="3" class="large-text">' . esc_textarea( $d['readers'] ) . '</textarea>', 'Readers’ photos, credited, or a call for them. Leave empty to skip the section.' );

	// Everywhere she posted.
	$month_places = ltef_crumbs_month_places( $d['month'] );
	$skip         = array_map( 'intval', (array) $d['skip_places'] );
	$boxes        = '';
	foreach ( $month_places as $p ) {
		$boxes .= '<label style="display:inline-block;min-width:240px;margin:0 12px 6px 0"><input type="checkbox" name="ltef_crumbs[keep_places][]" value="' . (int) $p->ID . '"' . checked( ! in_array( $p->ID, $skip, true ), true, false ) . '> ' . esc_html( html_entity_decode( get_the_title( $p->ID ), ENT_QUOTES, 'UTF-8' ) ) . '</label>';
	}
	$boxes .= '<input type="hidden" name="ltef_crumbs[month_places]" value="' . esc_attr( implode( ',', wp_list_pluck( $month_places, 'ID' ) ) ) . '">';
	$out   .= $tr(
		'Everywhere she posted',
		'<label><input type="checkbox" name="ltef_crumbs[show][posted]" value="1"' . checked( ! empty( $d['show']['posted'] ), true, false ) . '> Include</label><div style="margin-top:8px">' . ( $month_places ? $boxes : '<em>No places on the site have this month as “Month she posted”.</em>' . $boxes ) . '</div>'
		. '<textarea name="' . $f( 'also_posted' ) . '" rows="2" class="large-text" placeholder="Anything else she posted that isn’t on the site yet">' . esc_textarea( $d['also_posted'] ) . '</textarea>',
		'From each place’s “Month she posted”. Untick any to leave out. Save to refresh the list after changing the month.'
	);
	$out .= $tr( '<label for="lc-sh">Shoutouts</label>', '<textarea id="lc-sh" name="' . $f( 'shout' ) . '" rows="3" class="large-text">' . esc_textarea( $d['shout'] ) . '</textarea>', 'A thank-you to businesses, shown after her best bites. Write [Business name](https://link) to link a name. Tina approves it in the test. If a business paid for the mention, say so in the text.' );
	$out .= $tr( '<label for="lc-cu">Coming up, from Tina</label>', '<textarea id="lc-cu" name="' . $f( 'coming' ) . '" rows="3" class="large-text">' . esc_textarea( $d['coming'] ) . '</textarea>', '<strong>Tina.</strong> Her own plans: a visit, a collab, an event she’ll be at. Shown after the events.' );
	$autos = array( 'woopons' => 'Woo-pons still good on the send date', 'giveaways' => 'Giveaways open then', 'events' => 'Events in the month after sending (ten at most)', 'guides' => 'Guides published that month', 'supporters' => 'Thank-you to local supporters' );
	$ab    = '';
	foreach ( $autos as $k => $label ) {
		$ab .= '<label style="display:block;margin-bottom:4px"><input type="checkbox" name="ltef_crumbs[show][' . $k . ']" value="1"' . checked( ! empty( $d['show'][ $k ] ), true, false ) . '> ' . esc_html( $label ) . '</label>';
	}
	$out .= $tr( 'Filled in from the site', $ab, 'Each section is left out when there’s nothing for it.' );
	$out .= $tr(
		'Paid ad',
		'<input type="text" name="' . $f( 'ad_name' ) . '" value="' . esc_attr( $d['ad_name'] ) . '" class="regular-text" placeholder="Business name" aria-label="Ad business name"> <input type="url" name="' . $f( 'ad_link' ) . '" value="' . esc_attr( $d['ad_link'] ) . '" class="regular-text" placeholder="https://" aria-label="Ad link">'
		. '<textarea name="' . $f( 'ad_text' ) . '" rows="3" class="large-text" placeholder="Their ad, as they sent it" aria-label="Ad text" style="margin-top:6px">' . esc_textarea( $d['ad_text'] ) . '</textarea>',
		'Only once it’s paid. It’s labeled “Paid ad” in the email.'
	);
	$out .= '</table>';
	echo $out; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped as built.
}

function ltef_crumbs_send_box( $post ) {
	$d     = ltef_crumbs_data( $post->ID );
	$b     = ltef_brevo();
	$c     = ltef_crumbs_campaign( $post->ID );
	$state = $c ? $c['status'] : '';
	$done  = in_array( $state, array( 'sent', 'in_process' ), true );
	$prev  = wp_nonce_url( admin_url( 'admin-post.php?action=ltef_crumbs_preview&id=' . $post->ID ), 'ltef_crumbs_preview_' . $post->ID );
	$btn   = function ( $do, $label, $cls = 'button' ) {
		return '<button type="submit" class="' . $cls . '" name="ltef_crumbs_do" value="' . esc_attr( $do ) . '">' . esc_html( $label ) . '</button>';
	};

	echo '<p>' . $btn( 'save', 'Save', 'button button-primary' ) . ' <a class="button" href="' . esc_url( $prev ) . '" target="_blank" rel="noopener">Preview the email</a></p><p class="description">Saving keeps it on the site only. The preview shows the last saved version.</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

	$status = 'Not in Brevo yet.';
	if ( $c && 'unknown' === $state ) {
		$status = 'Couldn’t check Brevo: ' . $c['error'];
	} elseif ( $c ) {
		$names  = array( 'draft' => 'Draft in Brevo. Nothing sent.', 'suspended' => 'Draft in Brevo. Nothing sent.', 'queued' => 'Scheduled', 'in_process' => 'Sending now', 'sent' => 'Sent' );
		$status = $names[ $state ] ?? ucfirst( $state );
		if ( 'queued' === $state && $c['scheduledAt'] ) {
			$status .= ' for ' . wp_date( 'D, M j \a\t g:ia', strtotime( $c['scheduledAt'] ) ) . '.';
		}
		if ( 'sent' === $state ) {
			$status .= ( $c['sentDate'] ? ' ' . wp_date( 'M j \a\t g:ia', strtotime( $c['sentDate'] ) ) : '' ) . sprintf( '. Delivered to %d, opened by %d, %d clicked.', $c['delivered'], $c['opens'], $c['clicks'] );
		}
	}
	echo '<p><strong>Status:</strong> ' . esc_html( $status ) . '</p>';

	if ( ! $b['key'] || ! $b['list_id'] ) {
		echo '<p>Connect Brevo under <a href="' . esc_url( admin_url( 'admin.php?page=ltef-email' ) ) . '">Review queue → Email</a> to send from here.</p>';
		return;
	}
	if ( $done ) {
		return;
	}

	$test_to = (string) get_user_meta( get_current_user_id(), 'ltef_crumbs_test_to', true );
	$test_to = '' !== $test_to ? $test_to : wp_get_current_user()->user_email;
	echo '<hr><p><label for="lc-tt"><strong>Send a test</strong></label><br><input type="text" id="lc-tt" name="ltef_crumbs_test_to" value="' . esc_attr( $test_to ) . '" class="widefat"></p>'
		. '<p>' . $btn( 'test', 'Save and send test' ) . '</p><p class="description">Only to these addresses. Commas for several.</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

	echo '<hr><p>' . $btn( 'push', 'queued' === $state ? 'Save' : 'Save to Brevo as a draft' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	if ( 'queued' === $state ) {
		echo '<p>' . $btn( 'unschedule', 'Cancel the schedule' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		return;
	}
	$n = ltef_crumbs_list_size();
	echo '<hr><p><strong>Send it</strong></p><p><label><input type="checkbox" name="ltef_crumbs_sure" value="1"> Tina has read the test and it’s ready to go to ' . esc_html( null === $n ? 'the Monthly Crumbs list' : sprintf( '%d %s', $n, 1 === $n ? 'person' : 'people' ) ) . '</label></p>'
		. '<p>' . $btn( 'schedule', 'Schedule for ' . wp_date( 'M j, g:ia', strtotime( ltef_crumbs_when( $d ) ) ), 'button button-primary' ) . '</p>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		. '<p>' . $btn( 'send', 'Send now' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/* Save the fields, then run whichever Send box button was pressed. */
add_action(
	'save_post_ltef_crumbs',
	function ( $id ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $id ) ) {
			return;
		}
		if ( ! isset( $_POST['ltef_crumbs_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['ltef_crumbs_nonce'] ), 'ltef_crumbs_save' ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		$in  = isset( $_POST['ltef_crumbs'] ) && is_array( $_POST['ltef_crumbs'] ) ? wp_unslash( $_POST['ltef_crumbs'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each field sanitized below.
		$old = ltef_crumbs_data( $id );
		$txt = function ( $k ) use ( $in ) { return isset( $in[ $k ] ) ? sanitize_textarea_field( $in[ $k ] ) : ''; };
		$one = function ( $k ) use ( $in ) { return isset( $in[ $k ] ) ? sanitize_text_field( $in[ $k ] ) : ''; };
		$d   = array(
			'send_date'   => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $one( 'send_date' ) ) ? $one( 'send_date' ) : $old['send_date'],
			'send_time'   => preg_match( '/^\d{2}:\d{2}$/', $one( 'send_time' ) ) ? $one( 'send_time' ) : '09:00',
			'month'       => preg_match( '/^\d{4}-\d{2}$/', $one( 'month' ) ) ? $one( 'month' ) : $old['month'],
			'subject'     => $one( 'subject' ),
			'preview'     => $one( 'preview' ),
			'intro'       => $txt( 'intro' ),
			'bites'       => array(),
			'readers'     => $txt( 'readers' ),
			'also_posted' => $txt( 'also_posted' ),
			'coming'      => $txt( 'coming' ),
			'shout'       => $txt( 'shout' ),
			'ad_name'     => $one( 'ad_name' ),
			'ad_text'     => $txt( 'ad_text' ),
			'ad_link'     => isset( $in['ad_link'] ) ? esc_url_raw( $in['ad_link'] ) : '',
			'show'        => array(),
			'campaign'    => (int) $old['campaign'],
		);
		foreach ( array( 'posted', 'woopons', 'giveaways', 'events', 'guides', 'supporters' ) as $k ) {
			$d['show'][ $k ] = empty( $in['show'][ $k ] ) ? 0 : 1;
		}
		foreach ( array_slice( (array) ( $in['bites'] ?? array() ), 0, LTEF_CRUMBS_BITES ) as $b ) {
			$d['bites'][] = array(
				'img'   => absint( $b['img'] ?? 0 ),
				'dish'  => sanitize_text_field( $b['dish'] ?? '' ),
				'place' => absint( $b['place'] ?? 0 ),
				'line'  => sanitize_text_field( $b['line'] ?? '' ),
			);
		}
		// Places unticked from the list that was on screen; ones from other months stay as they were.
		$shown = array_filter( array_map( 'absint', explode( ',', (string) ( $in['month_places'] ?? '' ) ) ) );
		$keep  = array_map( 'absint', (array) ( $in['keep_places'] ?? array() ) );
		$skip  = array_diff( array_map( 'intval', (array) $old['skip_places'] ), $shown );
		$d['skip_places'] = array_values( array_unique( array_merge( $skip, array_diff( $shown, $keep ) ) ) );
		update_post_meta( $id, 'ltef_crumbs', $d );

		$do = isset( $_POST['ltef_crumbs_do'] ) ? sanitize_key( $_POST['ltef_crumbs_do'] ) : '';
		if ( $do ) {
			$msg = ltef_crumbs_do( $id, $do );
			if ( $msg ) {
				set_transient( 'ltef_crumbs_msg_' . get_current_user_id(), $msg, 120 );
			}
		}
	}
);

add_action(
	'admin_notices',
	function () {
		$s = get_current_screen();
		if ( ! $s || 'ltef_crumbs' !== $s->post_type ) {
			return;
		}
		$key = 'ltef_crumbs_msg_' . get_current_user_id();
		$msg = get_transient( $key );
		if ( $msg ) {
			delete_transient( $key );
			echo '<div class="notice notice-info is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
		}
	}
);

/* "Post updated." means nothing here; the notice above says what happened. */
add_filter(
	'post_updated_messages',
	function ( $m ) {
		$m['ltef_crumbs'] = array_fill( 0, 11, 'Saved.' );
		$m['ltef_crumbs'][0] = '';
		return $m;
	}
);

/* The preview: the email exactly as built, in its own tab. */
add_action(
	'admin_post_ltef_crumbs_preview',
	function () {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		check_admin_referer( 'ltef_crumbs_preview_' . $id );
		if ( ! $id || 'ltef_crumbs' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( 'Not allowed.' );
		}
		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		echo ltef_crumbs_html( $id, 'preview' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped as built.
		exit;
	}
);

/* The photo picker for bites. */
add_action(
	'admin_enqueue_scripts',
	function () {
		$s = get_current_screen();
		if ( ! $s || 'ltef_crumbs' !== $s->post_type || 'post' !== $s->base ) {
			return;
		}
		wp_enqueue_media();
		// No browser autosave here: the host blocks its check-ins, which shows a false "Connection lost".
		wp_dequeue_script( 'autosave' );
		wp_add_inline_script(
			'media-editor',
			"jQuery(function($){var frame,cell;$(document).on('click','[name=ltef_crumbs_do]',function(){ $(window).off('beforeunload.edit-post');window.onbeforeunload=null;});$(document).on('click','[data-lc-choose]',function(e){e.preventDefault();cell=$(this).closest('[data-lc-pic]');if(!frame){frame=wp.media({title:'Choose the photo',button:{text:'Use this photo'},library:{type:'image'},multiple:false});frame.on('select',function(){var a=frame.state().get('selection').first().toJSON();var u=(a.sizes&&a.sizes.thumbnail?a.sizes.thumbnail.url:a.url);cell.find('input').val(a.id);cell.find('img').attr('src',u).show();cell.find('[data-lc-choose]').text('Change');cell.find('[data-lc-clear]').show();});}frame.open();});$(document).on('click','[data-lc-clear]',function(e){e.preventDefault();var c=$(this).closest('[data-lc-pic]');c.find('input').val(0);c.find('img').hide().attr('src','');c.find('[data-lc-choose]').text('Choose photo');$(this).hide();});});"
		);
	}
);

/* The list screen: when each issue goes out. */
add_filter(
	'manage_ltef_crumbs_posts_columns',
	function ( $cols ) {
		return array( 'cb' => $cols['cb'], 'title' => 'Issue', 'ltef_send' => 'Goes out', 'ltef_brevo' => 'In Brevo' );
	}
);
add_action(
	'manage_ltef_crumbs_posts_custom_column',
	function ( $col, $id ) {
		$d = ltef_crumbs_data( $id );
		if ( 'ltef_send' === $col ) {
			echo esc_html( wp_date( 'D, M j', strtotime( $d['send_date'] . ' 12:00' ) ) );
		} elseif ( 'ltef_brevo' === $col ) {
			echo esc_html( $d['campaign'] ? 'Yes' : 'Not yet' );
		}
	},
	10,
	2
);
