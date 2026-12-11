<?php
/**
 * Claim invites: after Tina posts about a place, or a place gives something away with her, ask the
 * business to claim its free listing. Places → Claim invites lists the ones worth asking (a visit in the
 * last two months or a giveaway in the last month, nobody owns the listing yet, no claim waiting, not asked
 * in the last six months). Save a business email on one and its invite goes out by itself a week after
 * Tina's video posted (or a week after the giveaway started); Send now skips the wait. Tina is the Reply-To
 * and every invite is logged on the place. Places with only an Instagram get the same words to copy into a DM.
 * A place with no email saved is never emailed.
 *
 * @package LTEF
 */

defined( 'ABSPATH' ) || exit;

const LTEF_INVITE_AGAIN_DAYS = 180;

/** The link that opens the claim form with this place picked. */
function ltef_claim_url( $place_id ) {
	return add_query_arg( 'claim', (int) $place_id, home_url( '/for-restaurants/' ) ) . '#claim';
}

/** Whether a claim for the place is waiting or was ever sent. */
function ltef_claim_sent( $place_id ) {
	return (bool) get_posts(
		array(
			'post_type'   => 'ltef_submission',
			'post_status' => array( 'publish', 'pending', 'draft', 'private', 'future' ),
			'numberposts' => 1,
			'fields'      => 'ids',
			'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array( 'key' => 'ltef_form', 'value' => 'claim' ),
				array( 'key' => 'ltef_claim_place', 'value' => (int) $place_id ),
			),
		)
	);
}

/**
 * Places worth inviting, newest reason first: [ place_id => array( 'why' => 'visit'|'giveaway', 'when' => 'Y-m-d', 'giveaway' => id ) ].
 */
function ltef_claim_candidates() {
	$out    = array();
	$cutoff = gmdate( 'Y-m', strtotime( ltef_today() . ' 12:00 -2 months' ) );
	foreach ( get_posts( array( 'post_type' => 'ltef_place', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => 'ltef_tina_date', 'meta_compare' => '>=', 'meta_value' => $cutoff ) ) as $id ) { // phpcs:ignore WordPress.DB.SlowDBQuery
		list( , $last ) = ltef_place_visits( $id );
		$out[ $id ]     = array( 'why' => 'visit', 'when' => ( $last ? $last : (string) ltef_meta( $id, 'tina_date' ) ) . '-01', 'giveaway' => 0 );
	}
	// Repeat visits: the newest video can be in "more videos" while the main one is older.
	foreach ( get_posts( array( 'post_type' => 'ltef_place', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => 'ltef_more_videos', 'meta_compare' => '!=', 'meta_value' => '' ) ) as $id ) { // phpcs:ignore WordPress.DB.SlowDBQuery
		list( , $last ) = ltef_place_visits( $id );
		if ( $last && $last >= $cutoff && ! isset( $out[ $id ] ) ) {
			$out[ $id ] = array( 'why' => 'visit', 'when' => $last . '-01', 'giveaway' => 0 );
		}
	}
	if ( function_exists( 'ltef_giveaways' ) ) {
		$since = gmdate( 'Y-m-d', strtotime( ltef_today() . ' 12:00 -30 days' ) );
		foreach ( ltef_giveaways( array( 'running', 'soon', 'ended' ) ) as $g ) {
			$place = (int) ltef_meta( $g->ID, 'place' );
			$start = (string) ltef_meta( $g->ID, 'start' );
			if ( $place && ( '' === $start || $start >= $since || 'ended' !== ltef_giveaway_state( $g->ID ) ) ) {
				$out[ $place ] = array( 'why' => 'giveaway', 'when' => $start ? $start : ltef_today(), 'giveaway' => $g->ID );
			}
		}
	}
	foreach ( array_keys( $out ) as $id ) {
		$asked = (int) get_post_meta( $id, 'ltef_claim_invited', true );
		if ( 'publish' !== get_post_status( $id )
			|| ( function_exists( 'ltef_place_closed' ) && ltef_place_closed( $id ) )
			|| ltef_tina_owns( $id )
			|| ( function_exists( 'ltef_owner_emails' ) && ltef_owner_emails( $id ) )
			|| ltef_claim_sent( $id )
			|| ( $asked && $asked > time() - LTEF_INVITE_AGAIN_DAYS * DAY_IN_SECONDS ) ) {
			unset( $out[ $id ] );
		}
	}
	uasort( $out, function ( $a, $b ) { return strcmp( $b['when'], $a['when'] ); } );
	return $out;
}

const LTEF_INVITE_WAIT_DAYS = 7;

/* When a place gets a new video, note the time, so its invite can wait a week from then. */
foreach ( array( 'added_post_meta', 'updated_post_meta' ) as $ltef_hook ) {
	add_action(
		$ltef_hook,
		function ( $mid, $post_id, $key, $value ) {
			if ( in_array( $key, array( 'ltef_tina_video', 'ltef_more_videos' ), true ) && '' !== trim( (string) $value ) && 'ltef_place' === get_post_type( $post_id ) ) {
				update_post_meta( $post_id, 'ltef_video_added', time() );
			}
		},
		10,
		4
	);
}

/**
 * When Tina's newest video from a place went up (a timestamp): the latest of the time one was added
 * here, the date inside a TikTok link (TikTok ids carry it) and the 1st of the month she last posted.
 */
function ltef_place_video_time( $place_id ) {
	$best = (int) get_post_meta( $place_id, 'ltef_video_added', true );
	$urls = (string) ltef_meta( $place_id, 'tina_video' ) . ' ' . (string) ltef_meta( $place_id, 'more_videos' );
	if ( PHP_INT_SIZE >= 8 && preg_match_all( '#tiktok\.com/@[\w.]+/(?:video|photo)/(\d{15,20})#', $urls, $m ) ) {
		foreach ( $m[1] as $id ) {
			$best = max( $best, (int) $id >> 32 );
		}
	}
	$best = $best < time() + DAY_IN_SECONDS ? $best : 0;
	// An older TikTok can sit beside a newer YouTube or Instagram video, so never go earlier than the month she last posted.
	list( , $last ) = ltef_place_visits( $place_id );
	return max( $best, $last ? (int) strtotime( $last . '-01 12:00' ) : 0 );
}

/** When a place's invite is due to go out by itself (a timestamp). */
function ltef_claim_due( $place_id, $reason ) {
	$from = 'giveaway' === $reason['why'] ? (int) strtotime( $reason['when'] . ' 10:00' ) : ltef_place_video_time( $place_id );
	return $from + LTEF_INVITE_WAIT_DAYS * DAY_IN_SECONDS;
}

/* Every hour from 9am to 6pm: send the invites that are due and have an email saved. */
add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'ltef_claim_invites_hourly' ) ) {
			wp_schedule_event( time() + 10 * MINUTE_IN_SECONDS, 'hourly', 'ltef_claim_invites_hourly' );
		}
	}
);
add_action(
	'ltef_claim_invites_hourly',
	function () {
		$hour = (int) wp_date( 'G' );
		if ( $hour < 9 || $hour >= 18 ) {
			return; // Business hours, Worcester time.
		}
		foreach ( ltef_claim_candidates() as $id => $r ) {
			$to = (string) get_post_meta( $id, 'ltef_biz_email', true );
			if ( is_email( $to ) && ltef_claim_due( $id, $r ) <= time() ) {
				ltef_claim_send( $id, $to, $r, 0 );
			}
		}
		delete_transient( 'ltef_claim_count' );
	}
);

/** The invite for a place: array( subject, email body, Instagram DM ). */
function ltef_claim_invite( $place_id, $reason ) {
	$name  = html_entity_decode( get_the_title( $place_id ), ENT_QUOTES, 'UTF-8' );
	$page  = get_permalink( $place_id );
	$claim = ltef_claim_url( $place_id );
	if ( 'giveaway' === $reason['why'] && $reason['giveaway'] ) {
		$subject = 'Thanks for the giveaway: claim ' . $name . '’s free listing on Live to Eat Food';
		$open    = 'Thanks for teaming up with Tina Vo on the giveaway (' . html_entity_decode( get_the_title( $reason['giveaway'] ), ENT_QUOTES, 'UTF-8' ) . '). ' . $name . ' has its own page on Live to Eat Food:';
	} else {
		$subject = 'Tina posted about ' . $name . ': claim your free listing on Live to Eat Food';
		$video   = function_exists( 'ltef_video_sources' ) && ltef_video_sources( $place_id );
		$open    = 'Tina Vo of Live to Eat Food posted about ' . $name . ' in ' . ltef_month_long( substr( $reason['when'], 0, 7 ) ) . '. ' . $name . ' has its own page on the site' . ( $video ? ' with her video' : '' ) . ':';
	}
	$body = implode(
		"\n",
		array(
			'Hi ' . $name . ' team,',
			'',
			$open,
			$page,
			'',
			'The listing is free to claim. Once it’s yours, you can keep your hours, links and menu up to date yourself, and add a short note from the owner.',
			'',
			'Claim it here:',
			$claim,
			'',
			'Before a claim goes through, Tina checks it by calling the number on the listing.',
			'',
			'Any questions? Just reply to this email.',
			'',
			'Live to Eat Food',
			home_url( '/' ),
		)
	);
	$dm = 'Hi ' . $name . '! ' . $name . ' has a page on Live to Eat Food' . ( 'giveaway' === $reason['why'] ? ', thanks for the giveaway with Tina' : ' with Tina’s video' ) . ': ' . $page . "\n\n" . 'It’s free to claim, so you can keep your hours, links and menu up to date yourself: ' . $claim;
	return array( $subject, $body, $dm );
}

/** Send one invite and log it on the place. Returns '' or what went wrong. */
function ltef_claim_send( $place_id, $to, $reason, $by = null ) {
	$to = sanitize_email( $to );
	if ( ! is_email( $to ) ) {
		return 'That email address doesn’t look right.';
	}
	list( $subject, $body ) = ltef_claim_invite( $place_id, $reason );
	if ( ! wp_mail( $to, $subject, $body, array( 'Reply-To: Tina at Live to Eat Food <tina@livetoeatfoodie.com>' ) ) ) {
		return 'The email didn’t send. Check Review queue → Email.';
	}
	update_post_meta( $place_id, 'ltef_biz_email', $to );
	update_post_meta( $place_id, 'ltef_claim_invited', time() );
	$log   = array_values( array_filter( (array) get_post_meta( $place_id, 'ltef_claim_invites', true ), 'is_array' ) );
	$log[] = array( 'at' => time(), 'to' => $to, 'why' => $reason['why'], 'by' => null === $by ? get_current_user_id() : (int) $by, 'auto' => 0 === $by, 'subject' => $subject );
	update_post_meta( $place_id, 'ltef_claim_invites', $log );
	return '';
}

/* ------------------------------------------------------------------ The screen */

add_action(
	'admin_menu',
	function () {
		$n = get_transient( 'ltef_claim_count' );
		if ( false === $n ) {
			$n = count( ltef_claim_candidates() );
			set_transient( 'ltef_claim_count', $n, 15 * MINUTE_IN_SECONDS );
		}
		add_submenu_page( 'edit.php?post_type=ltef_place', 'Claim invites', 'Claim invites' . ( $n ? ' <span class="awaiting-mod">' . (int) $n . '</span>' : '' ), 'edit_others_posts', 'ltef-claim-invites', 'ltef_claim_page' );
	},
	21
);

add_action(
	'admin_post_ltef_claim_invite',
	function () {
		$id = isset( $_POST['place'] ) ? absint( $_POST['place'] ) : 0;
		check_admin_referer( 'ltef_claim_invite_' . $id );
		if ( ! $id || ! current_user_can( 'edit_post', $id ) || 'ltef_place' !== get_post_type( $id ) ) {
			wp_die( 'Not allowed.' );
		}
		$back = admin_url( 'edit.php?post_type=ltef_place&page=ltef-claim-invites' );
		delete_transient( 'ltef_claim_count' );
		$do   = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		if ( 'skip' === $do ) {
			update_post_meta( $id, 'ltef_claim_invited', time() );
			wp_safe_redirect( add_query_arg( 'ltef_done', 'skipped', $back ) );
			exit;
		}
		$c      = ltef_claim_candidates();
		$reason = $c[ $id ] ?? array( 'why' => 'visit', 'when' => ltef_today(), 'giveaway' => 0 );
		$to     = sanitize_email( isset( $_POST['to'] ) ? wp_unslash( $_POST['to'] ) : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_email
		if ( 'save' === $do ) {
			if ( '' === $to ) {
				delete_post_meta( $id, 'ltef_biz_email' );
				wp_safe_redirect( add_query_arg( 'ltef_done', 'cleared', $back ) );
				exit;
			}
			if ( ! is_email( $to ) ) {
				wp_safe_redirect( add_query_arg( 'ltef_err', rawurlencode( 'That email address doesn’t look right.' ), $back ) );
				exit;
			}
			update_post_meta( $id, 'ltef_biz_email', $to );
			wp_safe_redirect( add_query_arg( 'ltef_done', 'saved', $back ) );
			exit;
		}
		$err = ltef_claim_send( $id, $to, $reason );
		wp_safe_redirect( add_query_arg( $err ? array( 'ltef_err' => rawurlencode( $err ) ) : array( 'ltef_done' => 'sent' ), $back ) );
		exit;
	}
);

function ltef_claim_page() {
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		return;
	}
	echo '<div class="wrap ltef-review"><h1>Claim invites</h1>';
	echo '<p class="ltef-lede">Places Tina posted about in the last two months, or that gave something away with her in the last month, whose listing nobody has claimed yet. Save a business email and the invite goes out by itself a week after her video (or a week after the giveaway started), between 9am and 6pm. Send now skips the wait. Places with no email saved are never emailed. Replies go to Tina.</p>';
	$done = isset( $_GET['ltef_done'] ) ? sanitize_key( wp_unslash( $_GET['ltef_done'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$err  = isset( $_GET['ltef_err'] ) ? sanitize_text_field( wp_unslash( $_GET['ltef_err'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $done ) {
		$msgs = array( 'sent' => 'Invite sent and logged on the place.', 'saved' => 'Email saved. The invite goes out on the date shown.', 'cleared' => 'Email removed. Nothing will be sent.', 'skipped' => 'Skipped. It won’t come back for six months.' );
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $msgs[ $done ] ?? 'Done.' ) . '</p></div>';
	}
	if ( $err ) {
		echo '<div class="notice notice-error"><p>' . esc_html( $err ) . '</p></div>';
	}
	$list = ltef_claim_candidates();
	if ( ! $list ) {
		echo '<p>Nobody to invite right now. Places show up here after Tina’s next video or giveaway.</p></div>';
		return;
	}
	echo '<style>
	.ltef-claim{table-layout:fixed}
	.ltef-claim th:nth-child(1){width:17%}.ltef-claim th:nth-child(2){width:21%}.ltef-claim th:nth-child(3){width:30%}.ltef-claim th:nth-child(4){width:32%}
	.ltef-claim td{vertical-align:top;overflow-wrap:anywhere;white-space:normal}
	.ltef-claim td p,.ltef-claim td strong,.ltef-claim__note{white-space:normal}
	.ltef-claim input,.ltef-claim textarea,.ltef-claim pre{box-sizing:border-box;max-width:100%}
	.ltef-claim__form{display:grid;grid-template-columns:minmax(0,1fr);gap:8px;min-width:0}
	.ltef-claim__form input[type=email]{width:100%;max-width:none;min-width:0}
	.ltef-claim__btns{display:flex;flex-wrap:wrap;gap:6px}
	.ltef-claim__note{display:block}
	.ltef-claim details{margin:0 0 10px}
	.ltef-claim summary{cursor:pointer;font-weight:600;width:max-content;max-width:100%}
	.ltef-claim__mail{grid-template-columns:minmax(0,1fr);min-width:0;margin-top:8px;background:#fff;border:1px solid #dcdcde;border-radius:12px;padding:12px 14px;display:grid;gap:8px}
	.ltef-claim__mail p,.ltef-claim__mail pre{margin:0}
	.ltef-claim__mail pre{white-space:pre-wrap;font:inherit;max-height:340px;overflow:auto}
	.ltef-claim__mail textarea{width:100%}
	@media (max-width:1100px){
		.ltef-claim,.ltef-claim tbody,.ltef-claim tr,.ltef-claim td{display:block;width:auto}
		.ltef-claim thead{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}
		.ltef-claim tr{padding:6px 0;border-bottom:1px solid #dcdcde}
		.ltef-claim td{padding:6px 12px}
		.ltef-claim td[data-label]::before{content:attr(data-label);display:block;font-weight:700;font-size:12px;margin-bottom:4px;opacity:.75}
		.ltef-claim__form{max-width:520px}
	}
	</style>';
	echo '<table class="widefat striped ltef-claim"><thead><tr><th scope="col">Place</th><th scope="col">Why now</th><th scope="col">Send to</th><th scope="col">The invite</th></tr></thead><tbody>';
	foreach ( $list as $id => $r ) {
		list( $subject, $body, $dm ) = ltef_claim_invite( $id, $r );
		$why    = 'giveaway' === $r['why'] ? 'Giveaway: ' . html_entity_decode( get_the_title( $r['giveaway'] ), ENT_QUOTES, 'UTF-8' ) . ( function_exists( 'ltef_giveaway_day' ) ? ' (' . ltef_giveaway_day( $r['when'] ) . ')' : '' ) : 'Tina’s video, ' . ltef_month_long( substr( $r['when'], 0, 7 ) );
		$saved  = (string) get_post_meta( $id, 'ltef_biz_email', true );
		$due    = ltef_claim_due( $id, $r );
		$when   = $due > time() ? wp_date( 'D, M j', $due ) : 'within the hour (9am to 6pm)';
		$status = '<span class="description ltef-claim__note">' . ( $saved ? '<strong>Goes out ' . esc_html( $when ) . '</strong> to ' . esc_html( $saved ) . '.' : 'Save an email and it goes out ' . esc_html( $when ) . '.' ) . '</span>';
		$ig     = (string) get_post_meta( $id, 'ltef_ig_handle', true );
		$web    = (string) ltef_meta( $id, 'website' );
		$links  = array();
		if ( $ig ) {
			$links[] = '<a href="' . esc_url( 'https://www.instagram.com/' . rawurlencode( ltrim( $ig, '@' ) ) . '/' ) . '" target="_blank" rel="noopener">@' . esc_html( ltrim( $ig, '@' ) ) . '</a>';
		}
		if ( $web ) {
			$links[] = '<a href="' . esc_url( $web ) . '" target="_blank" rel="noopener">Website</a> (for their email)';
		}
		echo '<tr><td><strong><a href="' . esc_url( get_edit_post_link( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a></strong><br><a href="' . esc_url( get_permalink( $id ) ) . '" target="_blank" rel="noopener">View page</a></td>'
			. '<td data-label="Why now">' . esc_html( $why ) . '</td>'
			. '<td data-label="Send to"><form class="ltef-claim__form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="ltef_claim_invite"><input type="hidden" name="place" value="' . (int) $id . '">' . wp_nonce_field( 'ltef_claim_invite_' . $id, '_wpnonce', true, false )
			. '<label class="screen-reader-text" for="ltef-ci-' . (int) $id . '">Business email for ' . esc_attr( get_the_title( $id ) ) . '</label><input type="email" id="ltef-ci-' . (int) $id . '" name="to" class="regular-text" placeholder="owner@business.com" value="' . esc_attr( (string) get_post_meta( $id, 'ltef_biz_email', true ) ) . '">'
			. '<span class="ltef-claim__btns"><button class="button button-primary" name="do" value="save">Save</button><button class="button" name="do" value="send">Send now</button><button class="button" name="do" value="skip" formnovalidate>Skip</button></span>'
			. $status
			. ( $links ? '<span class="description ltef-claim__note">' . implode( ' · ', $links ) . '</span>' : '' ) . '</form></td>'
			. '<td data-label="The invite"><details><summary>Read the email</summary><div class="ltef-claim__mail"><p><strong>' . esc_html( $subject ) . '</strong></p><pre>' . esc_html( $body ) . '</pre></div></details>'
			. '<details><summary>Instagram message</summary><div class="ltef-claim__mail"><textarea readonly rows="6" onfocus="this.select()" aria-label="Instagram message for ' . esc_attr( get_the_title( $id ) ) . '">' . esc_textarea( $dm ) . '</textarea><p class="description">Click in the box and copy. After you send the DM, press Skip so it leaves the list.</p></div></details></td></tr>';
	}
	echo '</tbody></table></div>';
}
