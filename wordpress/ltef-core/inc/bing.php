<?php
/**
 * Bing keywords: what people search on Bing that shows this site, and how often Bing users search our target
 * keywords. Both come from the free Bing Webmaster Tools API with the account's own API key.
 *
 * The key is pasted into this page by a person, stored as an option that isn't autoloaded, and never shown again
 * (only its last four characters). Searches that show the site come in once a day; search volume for the tracked
 * keywords once a week. Sits beside the Rank Tracker (Google) in the Search Intel menu.
 *
 * @package LTEF
 */

defined( 'ABSPATH' ) || exit;

const LTEF_BING_API = 'https://ssl.bing.com/webmaster/api.svc/json/';

/** The stored key, or ''. */
function ltef_bing_key() {
	return (string) get_option( 'ltef_bing_key', '' );
}

/** The site as Bing knows it. */
function ltef_bing_site() {
	return home_url( '/' );
}

/**
 * Call the API. Returns the array under "d", or a WP_Error.
 *
 * @param string $method API method, like GetQueryStats.
 * @param array  $args   Query arguments, without the key.
 */
function ltef_bing_call( $method, $args = array() ) {
	$key = ltef_bing_key();
	if ( '' === $key ) {
		return new WP_Error( 'ltef_bing', 'No Bing API key yet.' );
	}
	$url = add_query_arg( array_map( 'rawurlencode', $args + array( 'apikey' => $key ) ), LTEF_BING_API . $method );
	$res = wp_remote_get( $url, array( 'timeout' => 20 ) );
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	$code = (int) wp_remote_retrieve_response_code( $res );
	$body = json_decode( (string) wp_remote_retrieve_body( $res ), true );
	if ( 200 !== $code || ! is_array( $body ) || ! array_key_exists( 'd', $body ) ) {
		$msg = is_array( $body ) ? (string) ( $body['Message'] ?? ( $body['ErrorCode'] ?? '' ) ) : '';
		return new WP_Error( 'ltef_bing', 'Bing answered ' . $code . ( $msg ? ': ' . $msg : '.' ) );
	}
	return is_array( $body['d'] ) ? $body['d'] : array();
}

/** Bing's "/Date(1720854000000)/" as Y-m-d. */
function ltef_bing_date( $raw ) {
	return preg_match( '/Date\((-?\d+)/', (string) $raw, $m ) ? gmdate( 'Y-m-d', (int) ( (int) $m[1] / 1000 ) ) : '';
}

/** Daily: the searches that showed the site, kept for 6 months. Returns a row count or a WP_Error. */
function ltef_bing_fetch_queries() {
	$rows = ltef_bing_call( 'GetQueryStats', array( 'siteUrl' => ltef_bing_site() ) );
	if ( is_wp_error( $rows ) ) {
		update_option( 'ltef_bing_error', $rows->get_error_message(), false );
		return $rows;
	}
	$keep = array();
	$from = gmdate( 'Y-m-d', strtotime( '-183 days' ) );
	foreach ( $rows as $r ) {
		$day = ltef_bing_date( $r['Date'] ?? '' );
		if ( ! $day || $day < $from ) {
			continue;
		}
		$keep[] = array(
			'day' => $day,
			'q'   => mb_strtolower( trim( (string) ( $r['Query'] ?? '' ) ) ),
			'imp' => (int) ( $r['Impressions'] ?? 0 ),
			'clk' => (int) ( $r['Clicks'] ?? 0 ),
			'pos' => (float) ( $r['AvgImpressionPosition'] ?? 0 ),
		);
	}
	update_option( 'ltef_bing_queries', $keep, false );
	update_option( 'ltef_bing_queries_at', time(), false );
	delete_option( 'ltef_bing_error' );
	return count( $keep );
}

/** The keywords to get search volume for: the Rank Tracker's list, minus "place name + town" ones (up to 60). */
function ltef_bing_volume_keywords() {
	$jat    = (array) get_option( 'jat_search_intel_settings', array() );
	$list   = array_values( array_filter( array_map( 'trim', (array) ( $jat['tracked_keywords'] ?? array() ) ) ) );
	$places = array();
	foreach ( get_posts( array( 'post_type' => 'ltef_place', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
		$places[ mb_strtolower( (string) get_post_meta( $id, '_jat_search_intel_focus_keyword', true ) ) ] = true;
	}
	$out = array();
	foreach ( $list as $k ) {
		$k = mb_strtolower( $k );
		if ( '' !== $k && ! isset( $places[ $k ] ) ) {
			$out[] = $k;
		}
	}
	return array_slice( array_values( array_unique( $out ) ), 0, 60 );
}

/** Weekly: Bing search volume for each target keyword (US, English). Returns a count or a WP_Error. */
function ltef_bing_fetch_volume() {
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 180 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}
	$out = array();
	foreach ( ltef_bing_volume_keywords() as $k ) {
		$rows = ltef_bing_call( 'GetKeywordStats', array( 'q' => $k, 'country' => 'us', 'language' => 'en-US' ) );
		if ( is_wp_error( $rows ) ) {
			if ( ! $out ) {
				update_option( 'ltef_bing_error', $rows->get_error_message(), false );
				return $rows;
			}
			continue;
		}
		$weeks = array_slice( $rows, -13 );
		$imp   = array_map( function ( $r ) { return (int) ( $r['Impressions'] ?? 0 ); }, $weeks );
		$broad = array_map( function ( $r ) { return (int) ( $r['BroadImpressions'] ?? 0 ); }, $weeks );
		$out[ $k ] = array(
			'last'  => $imp ? end( $imp ) : 0,
			'avg'   => $imp ? (int) round( array_sum( $imp ) / count( $imp ) ) : 0,
			'broad' => $broad ? (int) round( array_sum( $broad ) / count( $broad ) ) : 0,
			'weeks' => count( $weeks ),
		);
	}
	update_option( 'ltef_bing_volume', $out, false );
	update_option( 'ltef_bing_volume_at', time(), false );
	return count( $out );
}

add_action( 'ltef_bing_daily', 'ltef_bing_fetch_queries' );
add_action( 'ltef_bing_weekly', 'ltef_bing_fetch_volume' );
add_action(
	'init',
	function () {
		if ( '' === ltef_bing_key() ) {
			return;
		}
		if ( ! wp_next_scheduled( 'ltef_bing_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'ltef_bing_daily' );
		}
		if ( ! wp_next_scheduled( 'ltef_bing_weekly' ) ) {
			wp_schedule_event( time() + 2 * HOUR_IN_SECONDS, 'weekly', 'ltef_bing_weekly' );
		}
	}
);

/**
 * Searches that showed the site, summed over a window: query => imp, clk, pos (impression-weighted).
 *
 * @param string $from First day, Y-m-d.
 * @param string $to   Last day, Y-m-d.
 */
function ltef_bing_sum( $from, $to ) {
	$sum = array();
	foreach ( (array) get_option( 'ltef_bing_queries', array() ) as $r ) {
		if ( $r['day'] < $from || $r['day'] > $to || '' === $r['q'] ) {
			continue;
		}
		$s           = $sum[ $r['q'] ] ?? array( 'imp' => 0, 'clk' => 0, 'w' => 0.0 );
		$s['imp']   += $r['imp'];
		$s['clk']   += $r['clk'];
		$s['w']     += $r['pos'] * $r['imp'];
		$sum[ $r['q'] ] = $s;
	}
	foreach ( $sum as $q => $s ) {
		$sum[ $q ]['pos'] = $s['imp'] ? round( $s['w'] / $s['imp'], 1 ) : 0;
	}
	return $sum;
}

add_action(
	'admin_menu',
	function () {
		$parent = class_exists( '\JAT_Search_Intel\Rank_Tracker' ) ? 'jat-search-intel' : 'tools.php';
		add_submenu_page( $parent, 'Bing keywords', 'Bing keywords', 'manage_options', 'ltef-bing', 'ltef_bing_page' );
	},
	32
);

add_action(
	'admin_post_ltef_bing',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'ltef_bing' );
		$do   = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		$note = '';
		if ( 'save' === $do ) {
			$key = isset( $_POST['key'] ) ? preg_replace( '/[^A-Za-z0-9]/', '', wp_unslash( $_POST['key'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			if ( strlen( $key ) < 16 ) {
				$note = 'That doesn’t look like a Bing API key. Nothing was saved.';
			} else {
				update_option( 'ltef_bing_key', $key, false );
				$n    = ltef_bing_fetch_queries();
				$note = is_wp_error( $n ) ? 'Key saved, but Bing said: ' . $n->get_error_message() : 'Key saved. ' . (int) $n . ' Bing search rows came in. Search volume is next: click "Get search volume".';
			}
		} elseif ( 'remove' === $do ) {
			delete_option( 'ltef_bing_key' );
			wp_clear_scheduled_hook( 'ltef_bing_daily' );
			wp_clear_scheduled_hook( 'ltef_bing_weekly' );
			$note = 'Key removed. Nothing more will be fetched.';
		} elseif ( 'fetch' === $do ) {
			$n    = ltef_bing_fetch_queries();
			$note = is_wp_error( $n ) ? 'Bing said: ' . $n->get_error_message() : (int) $n . ' Bing search rows came in.';
		} elseif ( 'volume' === $do ) {
			$n    = ltef_bing_fetch_volume();
			$note = is_wp_error( $n ) ? 'Bing said: ' . $n->get_error_message() : 'Search volume came in for ' . (int) $n . ' keywords.';
		}
		wp_safe_redirect( add_query_arg( array( 'page' => 'ltef-bing', 'ltef_note' => rawurlencode( $note ) ), admin_url( 'admin.php' ) ) );
		exit;
	}
);

/** One button posting to the handler. */
function ltef_bing_button( $do, $label, $primary = false ) {
	return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin:0 8px 8px 0">'
		. wp_nonce_field( 'ltef_bing', '_wpnonce', true, false )
		. '<input type="hidden" name="action" value="ltef_bing"><input type="hidden" name="do" value="' . esc_attr( $do ) . '">'
		. '<button class="button' . ( $primary ? ' button-primary' : '' ) . '">' . esc_html( $label ) . '</button></form>';
}

function ltef_bing_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$key  = ltef_bing_key();
	$note = isset( $_GET['ltef_note'] ) ? sanitize_text_field( wp_unslash( $_GET['ltef_note'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	echo '<div class="wrap"><h1>Bing keywords</h1>';
	echo '<p>What people search on Bing that shows Live to Eat Food, and how often Bing users search our target keywords. From the free Bing Webmaster Tools API. Google positions are on the Rank Tracker.</p>';
	if ( $note ) {
		echo '<div class="notice notice-info"><p>' . esc_html( $note ) . '</p></div>';
	}
	$err = (string) get_option( 'ltef_bing_error', '' );
	if ( $err && $key ) {
		echo '<div class="notice notice-warning"><p>Last fetch: ' . esc_html( $err ) . '</p></div>';
	}

	if ( ! $key ) {
		echo '<h2>Connect Bing</h2><ol><li>In Bing Webmaster Tools, open Settings (the gear), then API access, then Generate Key.</li><li>Copy the key and paste it here. It is stored on this site only and never shown again.</li></ol>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'ltef_bing', '_wpnonce', true, false )
			. '<input type="hidden" name="action" value="ltef_bing"><input type="hidden" name="do" value="save">'
			. '<p><label for="ltef-bing-key"><strong>Bing API key</strong></label><br><input id="ltef-bing-key" type="password" name="key" class="regular-text" autocomplete="off" spellcheck="false" required></p>'
			. '<p><button class="button button-primary">Save key and fetch</button></p></form></div>';
		return;
	}

	echo '<p>Connected with the key ending <code>' . esc_html( substr( $key, -4 ) ) . '</code> for <code>' . esc_html( ltef_bing_site() ) . '</code>. Searches update daily, search volume weekly.</p>';
	echo '<p>' . ltef_bing_button( 'fetch', 'Fetch searches now', true ) . ltef_bing_button( 'volume', 'Get search volume' ) . ltef_bing_button( 'remove', 'Remove key' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

	// Searches that showed the site, last 28 days against the 28 before.
	$rows = (array) get_option( 'ltef_bing_queries', array() );
	$last = $rows ? max( array_column( $rows, 'day' ) ) : '';
	echo '<h2>Bing searches that showed the site</h2>';
	if ( ! $last ) {
		echo '<p>Nothing yet. Bing shares this once the site has some impressions; click "Fetch searches now" to check.</p>';
	} else {
		$to    = $last;
		$from  = gmdate( 'Y-m-d', strtotime( $to . ' -27 days' ) );
		$pto   = gmdate( 'Y-m-d', strtotime( $from . ' -1 day' ) );
		$pfrom = gmdate( 'Y-m-d', strtotime( $pto . ' -27 days' ) );
		$now   = ltef_bing_sum( $from, $to );
		$prev  = ltef_bing_sum( $pfrom, $pto );
		uasort( $now, function ( $a, $b ) { return $b['imp'] - $a['imp']; } );
		echo '<p class="description">' . esc_html( wp_date( 'M j', strtotime( $from ) ) . ' – ' . wp_date( 'M j, Y', strtotime( $to ) ) ) . '. Position is Bing’s average where the site showed; lower is better.</p>';
		echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>Search</th><th>Position</th><th>Change</th><th>Clicks</th><th>Impressions</th></tr></thead><tbody>';
		foreach ( array_slice( $now, 0, 150, true ) as $q => $s ) {
			$was = isset( $prev[ $q ] ) && $prev[ $q ]['pos'] ? $prev[ $q ]['pos'] : 0;
			$chg = $was && $s['pos'] ? round( $was - $s['pos'], 1 ) : null;
			echo '<tr><td>' . esc_html( $q ) . '</td><td>' . esc_html( $s['pos'] ? number_format( $s['pos'], 1 ) : '—' ) . '</td><td>' . ( null === $chg ? '—' : ( $chg > 0 ? '<span style="color:#008a20">▲ ' . esc_html( $chg ) . '</span>' : ( $chg < 0 ? '<span style="color:#b32d2e">▼ ' . esc_html( abs( $chg ) ) . '</span>' : '0' ) ) ) . '</td><td>' . (int) $s['clk'] . '</td><td>' . (int) $s['imp'] . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</tbody></table>';
	}

	// Search volume for the target keywords.
	$vol = (array) get_option( 'ltef_bing_volume', array() );
	echo '<h2>How often Bing users search our target keywords</h2>';
	if ( ! $vol ) {
		echo '<p>Not fetched yet. Click "Get search volume". It checks the Rank Tracker’s keywords, leaving out the place names.</p>';
	} else {
		$seen = ltef_bing_sum( gmdate( 'Y-m-d', strtotime( '-90 days' ) ), gmdate( 'Y-m-d' ) );
		uasort( $vol, function ( $a, $b ) { return $b['avg'] - $a['avg']; } );
		echo '<p class="description">US searches a week on Bing, averaged over the last ' . esc_html( (string) max( array_column( $vol, 'weeks' ) ) ) . ' weeks. “Broad” also counts longer searches that contain the words. Bing gives no number for keywords searched too rarely. Updated ' . esc_html( wp_date( 'M j', (int) get_option( 'ltef_bing_volume_at' ) ) ) . '.</p>';
		echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>Keyword</th><th>Searches a week</th><th>Broad</th><th>Last week</th><th>Site shows on Bing (90 days)</th></tr></thead><tbody>';
		foreach ( $vol as $k => $v ) {
			$s = $seen[ $k ] ?? null;
			$few = empty( $v['weeks'] );
			echo '<tr><td>' . esc_html( $k ) . '</td><td>' . ( $few ? '<span class="description">Too few to report</span>' : (int) $v['avg'] ) . '</td><td>' . ( $few ? '—' : (int) $v['broad'] ) . '</td><td>' . ( $few ? '—' : (int) $v['last'] ) . '</td><td>' . ( $s ? esc_html( 'Yes, position ' . number_format( $s['pos'], 1 ) ) : 'Not yet' ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
	echo '</div>';
}
