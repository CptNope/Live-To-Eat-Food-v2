<?php
/**
 * Tina's review queue and the settings (prices, where notifications go, the private don't-work-with list).
 *
 * @package LTEF
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', 'ltef_admin_menu' );
function ltef_admin_menu() {
	$count = ltef_pending_count();
	add_menu_page( 'Review queue', 'Review queue' . ( $count ? ' <span class="awaiting-mod">' . (int) $count . '</span>' : '' ), 'edit_others_posts', 'ltef-review', 'ltef_review_page', 'dashicons-yes-alt', 3 );
	add_submenu_page( 'ltef-review', 'Review queue', 'Waiting for Tina', 'edit_others_posts', 'ltef-review', 'ltef_review_page' );
	add_submenu_page( 'ltef-review', 'Live to Eat Food settings', 'Settings', 'manage_options', 'ltef-settings', 'ltef_settings_page' );
}

function ltef_review_types() {
	return array( 'ltef_woopon' => 'Woo-pon', 'ltef_event' => 'Event', 'ltef_job' => 'Job post', 'ltef_dish' => 'New dish', 'ltef_special' => 'Daily deal', 'ltef_testimonial' => 'Testimonial', 'ltef_place' => 'Place', 'ltef_supporter' => 'Local supporter', 'ltef_submission' => 'Message' );
}

function ltef_pending_count() {
	$n = 0;
	foreach ( array_keys( ltef_review_types() ) as $t ) {
		$c  = wp_count_posts( $t );
		$n += isset( $c->pending ) ? (int) $c->pending : 0;
	}
	return $n;
}

function ltef_review_page() {
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		return;
	}
	$items = get_posts( array( 'post_type' => array_keys( ltef_review_types() ), 'post_status' => 'pending', 'numberposts' => 200, 'orderby' => 'date', 'order' => 'ASC' ) );
	$done  = isset( $_GET['ltef_done'] ) ? sanitize_key( wp_unslash( $_GET['ltef_done'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	echo '<div class="wrap ltef-review"><h1>Waiting for Tina</h1>';
	echo '<p class="ltef-lede">Everything people send in waits here. Nothing goes on the site until it’s approved. Aim to reply within ' . (int) ltef_setting( 'reply_days' ) . ' days: the site promises that.</p>';
	if ( $done ) {
		$note = isset( $_GET['ltef_note'] ) ? sanitize_text_field( rawurldecode( wp_unslash( $_GET['ltef_note'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$text = array( 'approved' => 'Approved. It’s live now (messages are marked done).', 'waiting' => 'Not live yet.', 'matched' => '', 'replied' => '', 'unsent' => '' )[ $done ] ?? 'Declined and moved to the trash. It can be restored from there. Any card hold was released.';
		echo '<div class="notice notice-' . ( in_array( $done, array( 'waiting', 'unsent' ), true ) ? 'warning' : 'success' ) . ' is-dismissible"><p>' . esc_html( trim( $text . ' ' . $note ) ) . '</p></div>';
	}
	if ( function_exists( 'ltef_totry_box' ) ) {
		echo ltef_totry_box(); // escaped there
	}
	if ( ! $items ) {
		printf(
			'<div class="ltef-empty"><img src="%s" alt=""><p><strong>All caught up.</strong>New submissions land here, and each one is emailed to you as it comes in.</p></div></div>',
			esc_url( ltef_brand_asset( 'img/stickers/lemon.svg' ) )
		);
		return;
	}
	echo '<ol class="ltef-queue">';
	foreach ( $items as $p ) {
		$fields = get_post_meta( $p->ID, 'ltef_fields', true );
		$flags  = array(); // [ chip modifier, html ]
		if ( get_post_meta( $p->ID, 'ltef_flag_blocklist', true ) ) {
			$flags[] = array( 'warn', 'On your don’t-work-with list' );
		}
		if ( 'ltef_woopon' === $p->post_type ) {
			$tier = ltef_meta( $p->ID, 'tier' );
			$t    = array( 'free' => 'Free trial: check it’s their first', 'weekly' => 'Weekly: ' . ltef_money( ltef_setting( 'woopon_weekly' ) ) . ' a week', 'vip' => 'VIP: ' . ltef_money( ltef_setting( 'woopon_vip' ) ), 'partner' => 'Partner code' )[ $tier ] ?? '';
			if ( $t ) {
				$flags[] = array( 'partner' === $tier || 'free' === $tier ? '' : 'paid', esc_html( $t ) );
			}
			if ( 'vip' === $tier ) {
				if ( function_exists( 'ltef_vip_flag' ) ) {
					$flags[] = ltef_vip_flag( $p->ID ); // escaped there
				}
				$flyer   = (int) ltef_meta( $p->ID, 'flyer' );
				$flags[] = $flyer ? array( '', '<a href="' . esc_url( wp_get_attachment_url( $flyer ) ) . '" target="_blank" rel="noopener">See the flyer</a>' ) : array( 'warn', 'No flyer' );
			}
		}
		if ( 'ltef_event' === $p->post_type && (int) ltef_meta( $p->ID, 'flyer' ) ) {
			$flags[] = array( '', '<a href="' . esc_url( wp_get_attachment_url( (int) ltef_meta( $p->ID, 'flyer' ) ) ) . '" target="_blank" rel="noopener">See the flyer</a>' );
		}
		if ( 'ltef_event' === $p->post_type && ltef_meta( $p->ID, 'premium' ) ) {
			$flags[] = array( 'paid', 'Premium listing: ' . esc_html( ltef_money( ltef_setting( 'event_premium' ) ) ) . ' a month' );
		}
		if ( 'ltef_job' === $p->post_type ) {
			$flags[] = array( 'paid', 'Job post: ' . esc_html( ltef_money( ltef_setting( 'job_post' ) ) ) . ' a month' );
		}
		if ( 'ltef_dish' === $p->post_type ) {
			$flags[] = array( 'paid', 'New dish: ' . esc_html( ltef_money( ltef_setting( 'dish_price' ) ) ) . ' for ' . (int) ( LTEF_DISH_DAYS / 7 ) . ' weeks on Explore, from the day you approve it' );
			$dp      = (int) ltef_meta( $p->ID, 'place' );
			$flags[] = $dp ? array( '', 'Links to <a href="' . esc_url( get_permalink( $dp ) ) . '" target="_blank" rel="noopener">' . esc_html( get_the_title( $dp ) ) . '</a>' ) : array( 'warn', 'No place on the site matched. Pick one under Edit first, or it shows without a link.' );
		}
		$payflag = function_exists( 'ltef_pay_flag' ) ? ltef_pay_flag( $p->ID ) : '';
		if ( $payflag ) {
			$flags[] = array( 'pay', $payflag ); // built from fixed strings and an amount
		}
		if ( 'ltef_special' === $p->post_type && function_exists( 'ltef_special_flags' ) ) {
			$flags = array_merge( $flags, ltef_special_flags( $p->ID ) ); // escaped there
		}
		if ( 'ltef_supporter' === $p->post_type && function_exists( 'ltef_supporter_flags' ) ) {
			$flags = array_merge( $flags, ltef_supporter_flags( $p->ID ) ); // escaped there
		}
		if ( 'claim' === get_post_meta( $p->ID, 'ltef_form', true ) && function_exists( 'ltef_owner_claim_flags' ) ) {
			$flags = array_merge( $flags, ltef_owner_claim_flags( $p->ID ) ); // escaped there
		}
		if ( function_exists( 'ltef_reply_flags' ) ) {
			$flags = array_merge( $flags, ltef_reply_flags( $p->ID ) ); // escaped there
		}
		$photo = (int) get_post_meta( $p->ID, 'ltef_photo', true );
		if ( $photo ) {
			$flags[] = array( '', '<a href="' . esc_url( wp_get_attachment_url( $photo ) ) . '" target="_blank" rel="noopener">See the photo</a>' );
		}
		$details = '';
		if ( is_array( $fields ) ) {
			$defs = ltef_fields( $p->post_type );
			$show = function ( $k, $v ) use ( $defs, $p ) {
				if ( is_bool( $v ) ) {
					return $v ? 'yes' : 'no';
				}
				$label = isset( $defs[ $k ] ) && 'select' === $defs[ $k ][1] ? ltef_field_label( $p->post_type, $k, $v ) : '';
				return '' !== $label ? $label : (string) $v;
			};
			// Form fields saved under another name: the title, and a few renamed fields.
			$titles  = array( 'ltef_woopon' => 'deal', 'ltef_event' => 'name', 'ltef_dish' => 'dish', 'ltef_job' => 'role' );
			$renamed = array(
				'ltef_event'     => array( 'price' => 'price_text', 'submitter' => 'submitted_by' ),
				'ltef_dish'      => array( 'price' => 'price_text' ),
				'ltef_job'       => array( 'how' => 'how_to_apply' ),
				'ltef_supporter' => array( 'name' => 'contact_name', 'email' => 'contact_email', 'phone' => 'contact_phone' ),
			);
			foreach ( $fields as $k => $val ) {
				if ( is_array( $val ) ) {
					continue;
				}
				// Show what it says now: the form's copy is what was sent, but Tina may have changed it since (Edit).
				$sent = $val;
				$mk   = $renamed[ $p->post_type ][ $k ] ?? $k;
				if ( ( $titles[ $p->post_type ] ?? '' ) === $k ) {
					$val = $p->post_title;
				} elseif ( isset( $defs[ $mk ] ) && 'attachment' !== $defs[ $mk ][1] && metadata_exists( 'post', $p->ID, 'ltef_' . $mk ) ) {
					$val = get_post_meta( $p->ID, 'ltef_' . $mk, true );
					$val = 'checkbox' === $defs[ $mk ][1] ? (bool) $val : $val;
				}
				if ( ( '' === $val || null === $val ) && ( '' === $sent || null === $sent ) ) {
					continue;
				}
				$now     = $show( $mk, $val );
				$was     = $show( $mk, $sent );
				$details .= '<dt>' . esc_html( isset( $defs[ $mk ] ) ? $defs[ $mk ][0] : ucfirst( str_replace( '_', ' ', $k ) ) ) . '</dt><dd>' . esc_html( '' !== $now ? $now : '—' ) . ( $now !== $was ? ' <span class="description">' . esc_html( '(sent as ' . ( '' !== $was ? $was : 'blank' ) . ')' ) . '</span>' : '' ) . '</dd>';
			}
		}
		$chips = '';
		foreach ( $flags as $f ) {
			$chips .= '<li><span class="ltef-chip' . ( $f[0] ? ' ltef-chip--' . $f[0] : '' ) . '">' . $f[1] . '</span></li>'; // already escaped
		}
		$url = function ( $act ) use ( $p ) {
			return wp_nonce_url( admin_url( 'admin-post.php?action=ltef_review&do=' . $act . '&post=' . $p->ID ), 'ltef_review_' . $p->ID );
		};
		printf(
			'<li class="ltef-card" aria-labelledby="ltef-q-%9$d"><header class="ltef-card__head"><span class="ltef-chip ltef-chip--kind">%1$s</span><h2 class="ltef-card__title" id="ltef-q-%9$d">%2$s</h2><span class="ltef-card__when">Sent %3$s</span></header>%5$s%11$s<dl class="ltef-card__details">%4$s</dl><div class="ltef-card__actions"><a class="button button-primary" href="%6$s">Approve</a><a class="button" href="%7$s">Edit first</a>%12$s<details class="ltef-decline"><summary>Decline</summary><form method="post" action="%8$s"><input type="hidden" name="action" value="ltef_review"><input type="hidden" name="do" value="decline"><input type="hidden" name="post" value="%9$d">%10$s<label class="screen-reader-text" for="why-%9$d">Private reason</label><input id="why-%9$d" type="text" name="why" placeholder="Private reason (optional)"><label class="ltef-check"><input type="checkbox" name="block" value="1"> Add to the don’t-work-with list</label><button class="button">Decline and move to trash</button></form></details></div>%13$s</li>',
			esc_html( ltef_review_types()[ $p->post_type ] ),
			esc_html( $p->post_title ),
			esc_html( human_time_diff( strtotime( $p->post_date ), current_time( 'timestamp' ) ) . ' ago' ), // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
			$details ? $details : '<dt>Details</dt><dd>None sent</dd>', // already escaped
			$chips ? '<ul class="ltef-card__flags">' . $chips . '</ul>' : '', // already escaped
			esc_url( $url( 'approve' ) ),
			esc_url( get_edit_post_link( $p->ID ) ? get_edit_post_link( $p->ID ) : '#' ),
			esc_url( admin_url( 'admin-post.php' ) ),
			$p->ID,
			wp_nonce_field( 'ltef_review_' . $p->ID, '_wpnonce', true, false ),
			'claim' === get_post_meta( $p->ID, 'ltef_form', true ) && function_exists( 'ltef_owner_claim_match_form' ) ? ltef_owner_claim_match_form( $p->ID ) : '', // escaped there
			( function_exists( 'ltef_pay_open' ) && ltef_pay_open( $p->ID ) ) || 'ltef_supporter' === $p->post_type ? '<a class="button" href="' . esc_url( $url( 'free' ) ) . '">Approve free</a>' : '',
			function_exists( 'ltef_reply_form' ) ? ltef_reply_form( $p ) : '' // escaped there
		);
	}
	echo '</ol></div>';
}

add_action( 'admin_post_ltef_review', 'ltef_handle_review' );
function ltef_handle_review() {
	$id = isset( $_REQUEST['post'] ) ? absint( $_REQUEST['post'] ) : 0;
	check_admin_referer( 'ltef_review_' . $id );
	if ( ! $id || ! current_user_can( 'edit_post', $id ) ) {
		wp_die( 'Not allowed.' );
	}
	$do = isset( $_REQUEST['do'] ) ? sanitize_key( wp_unslash( $_REQUEST['do'] ) ) : '';
	$note = '';
	if ( 'free' === $do && 'ltef_supporter' === get_post_type( $id ) && function_exists( 'ltef_supporter_comp' ) ) {
		ltef_supporter_comp( $id );
		$do   = 'approve';
		$note = 'Approved free: they’re on the supporters list now, with no charge.';
	} elseif ( 'free' === $do ) {
		list( $ok, $note ) = 'ltef_woopon' === get_post_type( $id ) && function_exists( 'ltef_vip_can_approve' ) ? ltef_vip_can_approve( $id ) : array( true, '' );
		if ( $ok && function_exists( 'ltef_stripe_comp' ) ) {
			ltef_stripe_comp( $id );
			wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
			$do   = 'approve';
			$note = 'Approved free: nothing was charged, and any card hold was released.';
		} else {
			$do = 'waiting';
		}
	} elseif ( 'approve' === $do ) {
		if ( 'claim' === get_post_meta( $id, 'ltef_form', true ) && function_exists( 'ltef_owner_on_approve' ) ) {
			list( $publish, $note ) = ltef_owner_on_approve( $id );
		} elseif ( 'ltef_supporter' === get_post_type( $id ) && function_exists( 'ltef_supporter_on_approve' ) ) {
			list( $publish, $note ) = ltef_supporter_on_approve( $id );
		} elseif ( 'ltef_special' === get_post_type( $id ) && function_exists( 'ltef_special_ready' ) ) {
			list( $publish, $note ) = ltef_special_ready( $id );
		} elseif ( 'ltef_woopon' === get_post_type( $id ) && function_exists( 'ltef_vip_can_approve' ) && ! ltef_vip_can_approve( $id )[0] ) {
			list( $publish, $note ) = ltef_vip_can_approve( $id );
		} else {
			list( $publish, $note ) = function_exists( 'ltef_stripe_on_approve' ) ? ltef_stripe_on_approve( $id ) : array( true, '' );
		}
		if ( $publish ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
			if ( ! empty( $GLOBALS['ltef_live_emailed'][ $id ] ) ) {
				$note = trim( $note . ' An email telling them it’s live went to ' . $GLOBALS['ltef_live_emailed'][ $id ] . '.' );
			}
		} else {
			$do = 'waiting';
		}
	} elseif ( 'decline' === $do ) {
		if ( function_exists( 'ltef_stripe_on_decline' ) ) {
			ltef_stripe_on_decline( $id );
		}
		$why = isset( $_POST['why'] ) ? sanitize_text_field( wp_unslash( $_POST['why'] ) ) : '';
		update_post_meta( $id, 'ltef_declined_why', $why );
		if ( ! empty( $_POST['block'] ) ) {
			$fields = get_post_meta( $id, 'ltef_fields', true );
			$name   = is_array( $fields ) ? ( $fields['business'] ?? ( $fields['place'] ?? '' ) ) : '';
			if ( $name ) {
				$s                   = ltef_settings();
				$s['dont_work_with'] = trim( $s['dont_work_with'] . "\n" . $name );
				update_option( 'ltef_settings', $s, false );
			}
		}
		wp_trash_post( $id );
	}
	wp_safe_redirect( add_query_arg( array( 'ltef_done' => array( 'approve' => 'approved', 'waiting' => 'waiting' )[ $do ] ?? 'declined', 'ltef_note' => rawurlencode( $note ) ), admin_url( 'admin.php?page=ltef-review' ) ) );
	exit;
}

add_action( 'admin_init', 'ltef_register_settings' );
function ltef_register_settings() {
	register_setting(
		'ltef_settings',
		'ltef_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => function ( $in ) {
				$out = ltef_settings();
				foreach ( array( 'woopon_weekly', 'woopon_free', 'woopon_vip', 'vip_limit', 'event_premium', 'job_post', 'dish_price', 'enhanced_low', 'enhanced_high', 'enhanced_price', 'ad_explore', 'ad_roulette', 'ad_home2', 'reply_days' ) as $k ) {
					if ( isset( $in[ $k ] ) ) {
						$out[ $k ] = max( 0, (float) $in[ $k ] );
					}
				}
				$out['notify_email']   = ltef_email_list( $in['notify_email'] ?? '' );
				$out['dont_work_with'] = sanitize_textarea_field( $in['dont_work_with'] ?? '' );
				if ( array_key_exists( 'turnstile_site', $in ) ) {
					$was                    = array( $out['turnstile_site'], $out['turnstile_secret'] );
					$out['turnstile_site']  = sanitize_text_field( $in['turnstile_site'] );
					$new_secret             = sanitize_text_field( $in['turnstile_secret'] ?? '' );
					$out['turnstile_secret'] = ! empty( $in['turnstile_forget'] ) ? '' : ( '' !== $new_secret ? $new_secret : $out['turnstile_secret'] );
					if ( ! empty( $in['turnstile_forget'] ) ) {
						$out['turnstile_site'] = '';
					}
					$out['turnstile_login'] = empty( $in['turnstile_login'] ) ? 0 : 1;
					if ( array( $out['turnstile_site'], $out['turnstile_secret'] ) !== $was ) {
						$out['turnstile_ok'] = 0;
					}
					$token = isset( $_POST['cf-turnstile-response'] ) ? sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- options.php checked the nonce
					if ( '' !== $out['turnstile_site'] && '' !== $out['turnstile_secret'] && '' !== $token ) {
						$ok                  = ltef_turnstile_verify( $token, $out['turnstile_secret'] );
						$out['turnstile_ok'] = is_wp_error( $ok ) ? 0 : 1;
						add_settings_error( 'ltef_settings', 'ltef_turnstile', is_wp_error( $ok ) ? 'Cloudflare turned the spam check down (' . implode( ', ', (array) $ok->get_error_data() ) . '). Check both keys are from the same Turnstile widget.' : 'Spam check works: Cloudflare accepted it.', is_wp_error( $ok ) ? 'error' : 'success' );
					}
				}
				return $out;
			},
		)
	);
}

function ltef_settings_page() {
	$s = ltef_settings();
	echo '<div class="wrap"><h1>Live to Eat Food settings</h1><p class="ltef-lede">Where submissions go, how fast you reply, the private don’t-work-with list, and the spam check.</p>';
	settings_errors();
	echo '<form method="post" action="options.php">';
	settings_fields( 'ltef_settings' );
	echo '<table class="form-table" role="presentation">';
	$num = function ( $k, $label, $help ) use ( $s ) {
		printf( '<tr><th scope="row"><label for="ltef-%1$s">%2$s</label></th><td><input type="number" step="1" min="0" id="ltef-%1$s" name="ltef_settings[%1$s]" value="%3$s" class="small-text"> <span class="description">%4$s</span></td></tr>', esc_attr( $k ), esc_html( $label ), esc_attr( $s[ $k ] ), esc_html( $help ) );
	};
	printf( '<tr><th scope="row"><label for="ltef-notify">Send new submissions to</label></th><td><input type="text" id="ltef-notify" name="ltef_settings[notify_email]" value="%s" class="large-text" autocomplete="off"><p class="description">One or more addresses, separated by commas. Everyone here gets each new submission.</p></td></tr>', esc_attr( $s['notify_email'] ) );
	$num( 'reply_days', 'Reply within (days)', 'The site promises this.' );
	echo '<tr><th scope="row">Prices</th><td><a href="' . esc_url( admin_url( 'admin.php?page=ltef-money&tab=settings' ) ) . '">Edit prices under Money</a></td></tr>';
	printf( '<tr><th scope="row"><label for="ltef-dww">Don’t-work-with list</label></th><td><textarea id="ltef-dww" name="ltef_settings[dont_work_with]" rows="6" class="large-text">%s</textarea><p class="description"><strong>Private.</strong> One business per line. Never shown on the site; submissions that match are flagged in the review queue.</p></td></tr>', esc_textarea( $s['dont_work_with'] ) );
	echo '</table>';
	ltef_turnstile_settings_rows( $s );
	submit_button( 'Save settings' );
	echo '</form></div>';
}

/** The spam check (Cloudflare Turnstile) part of Settings. */
function ltef_turnstile_settings_rows( $s ) {
	$on = ltef_turnstile_on();
	echo '<h2 id="spam-check">Spam check</h2>';
	if ( ! $on ) {
		echo '<p class="ltef-lede">Off. Cloudflare Turnstile checks that a person is sending each form, usually without asking them anything. In Cloudflare, open <strong>Turnstile → Add widget</strong> for livetoeatfoodie.com, then paste both keys here.</p>';
	} elseif ( $s['turnstile_ok'] ) {
		echo '<p class="ltef-lede"><span class="ltef-chip ltef-chip--pay">On</span> Every form on the site is checked' . ( ltef_turnstile_login_on() ? ', and so is the sign-in page.' : '.' ) . '</p>';
	} else {
		echo '<p class="ltef-lede"><span class="ltef-chip ltef-chip--test">Not checking yet</span> Keys saved. Once the check below shows a tick, press <strong>Save settings</strong>: when Cloudflare accepts it, every form starts being checked.</p>';
	}
	echo '<table class="form-table" role="presentation">';
	printf( '<tr><th scope="row"><label for="ltef-ts-site">Site key</label></th><td><input type="text" id="ltef-ts-site" name="ltef_settings[turnstile_site]" value="%s" class="regular-text" autocomplete="off" spellcheck="false"><p class="description">Public: it’s in every form’s page.</p></td></tr>', esc_attr( $s['turnstile_site'] ) );
	printf( '<tr><th scope="row"><label for="ltef-ts-secret">Secret key</label></th><td><input type="password" id="ltef-ts-secret" name="ltef_settings[turnstile_secret]" value="" class="regular-text" autocomplete="new-password" placeholder="%s"><p class="description">%s</p>%s</td></tr>', esc_attr( $s['turnstile_secret'] ? 'Saved' : '' ), $s['turnstile_secret'] ? 'Saved on the server and never shown again. Paste a new one to replace it.' : 'Kept on the server and never shown again.', $s['turnstile_secret'] ? '<p><label><input type="checkbox" name="ltef_settings[turnstile_forget]" value="1"> Remove both keys and turn the check off</label></p>' : '' );
	if ( $on ) {
		echo '<tr><th scope="row">Check it works</th><td>' . ltef_turnstile_widget( 'settings', 'always' ) . '<p class="description">When this shows a tick, press Save settings. Cloudflare confirms the keys belong together.</p></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_attr
	}
	printf( '<tr><th scope="row">Sign-in page</th><td><label><input type="checkbox" name="ltef_settings[turnstile_login]" value="1"%s> Check the sign-in and lost-password pages too</label><p class="description">Starts only after a check passes here, so a wrong key can’t lock you out.</p></td></tr>', checked( ! empty( $s['turnstile_login'] ), true, false ) );
	echo '</table>';
}

/** Private contact details stay out of the public REST API and search. */
add_filter(
	'is_protected_meta',
	function ( $protected, $key ) {
		return in_array( $key, array( 'ltef_contact_phone', 'ltef_contact_email', 'ltef_fields', 'ltef_flag_blocklist', 'ltef_declined_why' ), true ) ? true : $protected;
	},
	10,
	2
);

/** Events list: a When column, so events with the same name (or one over several days) are easy to tell apart. */
add_filter(
	'manage_ltef_event_posts_columns',
	function ( $cols ) {
		$out = array();
		foreach ( $cols as $k => $v ) {
			$out[ $k ] = $v;
			if ( 'title' === $k ) {
				$out['ltef_when'] = 'When';
			}
		}
		return $out;
	}
);
add_action(
	'manage_ltef_event_posts_custom_column',
	function ( $col, $post_id ) {
		if ( 'ltef_when' !== $col ) {
			return;
		}
		$dates = function_exists( 'ltef_event_dates' ) ? ltef_event_dates( $post_id ) : (string) ltef_meta( $post_id, 'date' );
		echo esc_html( '' !== $dates ? $dates : '—' );
		$time = (string) ltef_meta( $post_id, 'time' );
		if ( '' !== $time ) {
			echo '<br><span class="description">' . esc_html( $time ) . '</span>';
		}
	},
	10,
	2
);
