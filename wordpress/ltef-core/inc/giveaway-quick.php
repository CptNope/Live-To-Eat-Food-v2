<?php
/**
 * Giveaways, the quick way: paste Tina's post and its caption, pick the business, done.
 *
 * Above the Giveaways list in wp-admin. The caption is read for the prize ("GIVEAWAY: …"), the numbered
 * entry steps and the winner day ("Winner will be selected on 12/11/26"), all kept in her words. A business
 * picked once is remembered by its @handle, so the next giveaway from them finds it without picking.
 * Also here: a Dates and a Winner column on the list, so ended giveaways that still need a winner stand out.
 *
 * @package LTEF
 */

defined( 'ABSPATH' ) || exit;

/** Emoji and their joiners, which the caption is full of. */
function ltef_gw_strip_emoji( $s ) {
	$s = preg_replace( '/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}\x{200D}\x{20E3}]/u', '', (string) $s );
	return trim( preg_replace( '/\s{2,}/u', ' ', $s ), " \t-–—:" );
}

/**
 * Read a giveaway caption. Returns title (with @handles still in it), handles, how (steps), end (Y-m-d), rules.
 *
 * @param string $text The caption as pasted.
 */
function ltef_gw_parse( $text ) {
	$out   = array( 'title' => '', 'handles' => array(), 'how' => array(), 'end' => '', 'rules' => '' );
	$lines = array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $text ) );
	foreach ( $lines as $l ) {
		if ( '' === $out['title'] && preg_match( '/giveaway\s*[:\-–—]\s*(.+)$/iu', $l, $m ) ) {
			$out['title'] = ltef_gw_strip_emoji( $m[1] );
			continue;
		}
		if ( preg_match( '/^\(?\d{1,2}\s*[.)]\s*(.+)$/u', $l, $m ) ) {
			$step = ltef_gw_strip_emoji( $m[1] );
			if ( '' !== $step ) {
				$out['how'][] = $step;
			}
			continue;
		}
		if ( '' === $out['end'] && preg_match( '/[^.!\n]*\b(winner|winners)\b[^.!\n]*?(\d{1,2})\/(\d{1,2})(?:\/(\d{2,4}))?[^.!\n]*[.!]?/iu', $l, $m ) ) {
			$y = isset( $m[4] ) && '' !== $m[4] ? (int) $m[4] : (int) wp_date( 'Y' );
			$y = $y < 100 ? 2000 + $y : $y;
			if ( checkdate( (int) $m[2], (int) $m[3], $y ) ) {
				$out['end']   = sprintf( '%04d-%02d-%02d', $y, (int) $m[2], (int) $m[3] );
				$out['rules'] = ltef_gw_strip_emoji( trim( $m[0] ) );
			}
		}
	}
	if ( $out['title'] && preg_match_all( '/@([A-Za-z0-9._]+)/', $out['title'], $hm ) ) {
		$out['handles'] = array_values( array_diff( array_map( 'strtolower', $hm[1] ), array( 'livetoeatfood', 'livetoeatfoodie' ) ) );
	}
	return $out;
}

/** The place remembered for an Instagram @handle, or 0. */
function ltef_gw_place_for_handle( $handle ) {
	$ids = get_posts( array( 'post_type' => 'ltef_place', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => 'ltef_ig_handle', 'meta_value' => strtolower( $handle ) ) );
	return $ids ? (int) $ids[0] : 0;
}

/** The quick-add box, above the Giveaways list. */
add_action(
	'all_admin_notices',
	function () {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'edit-ltef_giveaway' !== $screen->id || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		if ( isset( $_GET['ltef_gw'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$id   = (int) $_GET['ltef_gw']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$miss = isset( $_GET['ltef_gw_miss'] ) ? sanitize_text_field( wp_unslash( $_GET['ltef_gw_miss'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$live = 'publish' === get_post_status( $id );
			echo '<div class="notice notice-' . ( $miss ? 'warning' : 'success' ) . ' is-dismissible"><p><strong>' . esc_html( $live ? 'Added and live: ' : 'Saved as a draft: ' ) . esc_html( get_the_title( $id ) ) . '.</strong> '
				. ( $miss ? esc_html( 'The caption didn’t have ' . $miss . ' it could read, so please fill that in. ' ) : '' )
				. '<a href="' . esc_url( get_edit_post_link( $id ) ) . '">Check or edit it</a></p></div>';
		}
		$places = get_posts( array( 'post_type' => 'ltef_place', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'post_status' => 'publish' ) );
		?>
		<details class="ltef-gw-quick" open style="margin:16px 0;padding:14px 18px;background:#fff;border:1px solid #c3c4c7;border-radius:6px;max-width:900px">
			<summary style="cursor:pointer;font-weight:600;font-size:14px">Quick add from Tina’s post</summary>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" style="display:grid;gap:12px;margin-top:12px">
				<input type="hidden" name="action" value="ltef_gw_quick">
				<?php wp_nonce_field( 'ltef_gw_quick' ); ?>
				<label><strong>Link to her post</strong> (the one people enter on)<br><input type="url" name="link" required class="large-text" placeholder="https://www.instagram.com/p/…"></label>
				<label><strong>Her caption</strong>, copied whole. The prize comes from the “GIVEAWAY:” line, the steps from the numbered lines, and the closing day from “Winner will be selected on …”.<br><textarea name="caption" rows="8" class="large-text" required></textarea></label>
				<div style="display:flex;flex-wrap:wrap;gap:12px 24px">
					<label><strong>The business</strong><br><select name="place"><option value="0">Find it from the @handle</option>
					<?php
					foreach ( $places as $p ) {
						printf( '<option value="%d">%s</option>', (int) $p->ID, esc_html( $p->post_title ) );
					}
					?>
					</select><br><span class="description">Pick it once; after that the @handle finds it.</span></label>
					<label><strong>Business name</strong> (if it isn’t on the site)<br><input type="text" name="donor" class="regular-text"></label>
					<label><strong>Starts</strong><br><input type="date" name="start" value="<?php echo esc_attr( ltef_today() ); ?>"></label>
					<label><strong>Her giveaway picture</strong> (optional)<br><input type="file" name="photo" accept="image/*"></label>
				</div>
				<p style="margin:0"><button class="button button-primary" name="go" value="publish">Add it to the site</button> <button class="button" name="go" value="draft">Save as a draft</button></p>
			</form>
		</details>
		<?php
	}
);

add_action(
	'admin_post_ltef_gw_quick',
	function () {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'ltef_gw_quick' );
		$caption = isset( $_POST['caption'] ) ? sanitize_textarea_field( wp_unslash( $_POST['caption'] ) ) : '';
		$link    = isset( $_POST['link'] ) ? esc_url_raw( wp_unslash( $_POST['link'] ) ) : '';
		$place   = isset( $_POST['place'] ) ? absint( $_POST['place'] ) : 0;
		$donor   = isset( $_POST['donor'] ) ? sanitize_text_field( wp_unslash( $_POST['donor'] ) ) : '';
		$start   = isset( $_POST['start'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', wp_unslash( $_POST['start'] ) ) ? sanitize_text_field( wp_unslash( $_POST['start'] ) ) : ltef_today();
		$go      = isset( $_POST['go'] ) && 'draft' === $_POST['go'] ? 'draft' : 'publish';
		$g       = ltef_gw_parse( $caption );

		$handle = $g['handles'] ? $g['handles'][0] : '';
		if ( ! $place && $handle ) {
			$place = ltef_gw_place_for_handle( $handle );
		}
		if ( $place && $handle && 'ltef_place' === get_post_type( $place ) ) {
			update_post_meta( $place, 'ltef_ig_handle', $handle );
		}
		$name  = $donor ? $donor : ( $place ? html_entity_decode( get_the_title( $place ), ENT_QUOTES, 'UTF-8' ) : '' );
		$title = $g['title'];
		if ( $title && $handle && $name ) {
			$title = preg_replace( '/@' . preg_quote( $handle, '/' ) . '\b/i', $name, $title );
		}

		$miss = array();
		if ( '' === $title ) {
			$miss[] = 'the prize';
		}
		if ( ! $g['how'] ) {
			$miss[] = 'the steps to enter';
		}
		if ( '' === $g['end'] ) {
			$miss[] = 'the closing day';
		}
		$status = $miss ? 'draft' : $go;
		$id     = wp_insert_post(
			array(
				'post_type'   => 'ltef_giveaway',
				'post_status' => $status,
				'post_title'  => $title ? $title : 'New giveaway',
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			wp_die( esc_html( $id->get_error_message() ) );
		}
		$meta = array(
			'donor' => $donor ? $donor : ( $place ? '' : $name ),
			'place' => $place ? $place : '',
			'start' => $start,
			'end'   => $g['end'],
			'link'  => $link,
			'how'   => implode( "\n", $g['how'] ),
			'rules' => $g['rules'],
		);
		foreach ( $meta as $k => $v ) {
			if ( '' !== (string) $v ) {
				update_post_meta( $id, 'ltef_' . $k, $v );
			}
		}
		if ( ! empty( $_FILES['photo']['name'] ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$att = media_handle_upload( 'photo', $id, array( 'post_title' => $title ) );
			if ( ! is_wp_error( $att ) ) {
				set_post_thumbnail( $id, $att );
			}
		}
		if ( 'publish' === $status && function_exists( 'ltef_money_clear_page_cache' ) ) {
			ltef_money_clear_page_cache();
		}
		$args = array( 'post_type' => 'ltef_giveaway', 'ltef_gw' => $id );
		if ( $miss ) {
			$args['ltef_gw_miss'] = implode( ', ', $miss );
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'edit.php' ) ) );
		exit;
	}
);

/** Dates and Winner columns on the Giveaways list. */
add_filter(
	'manage_ltef_giveaway_posts_columns',
	function ( $cols ) {
		$date = $cols['date'] ?? null;
		unset( $cols['date'] );
		$cols['ltef_gw_dates']  = 'Runs';
		$cols['ltef_gw_winner'] = 'Winner';
		if ( $date ) {
			$cols['date'] = $date;
		}
		return $cols;
	}
);
add_action(
	'manage_ltef_giveaway_posts_custom_column',
	function ( $col, $id ) {
		if ( 'ltef_gw_dates' === $col ) {
			$state = ltef_giveaway_state( $id );
			$start = ltef_meta( $id, 'start' );
			$end   = ltef_meta( $id, 'end' );
			echo esc_html( ( $start ? ltef_giveaway_day( $start ) : '?' ) . ' – ' . ( $end ? ltef_giveaway_day( $end ) : '?' ) ) . '<br><span class="description">' . esc_html( array( 'soon' => 'Coming up', 'running' => 'Open now', 'ended' => 'Ended' )[ $state ] ) . '</span>';
		}
		if ( 'ltef_gw_winner' === $col ) {
			$w = (string) ltef_meta( $id, 'winner' );
			if ( $w ) {
				echo esc_html( $w );
			} elseif ( 'ended' === ltef_giveaway_state( $id ) ) {
				echo '<a href="' . esc_url( get_edit_post_link( $id ) ) . '" style="color:#b32d2e;font-weight:600">Add the winner</a>';
			} else {
				echo '—';
			}
		}
	},
	10,
	2
);
