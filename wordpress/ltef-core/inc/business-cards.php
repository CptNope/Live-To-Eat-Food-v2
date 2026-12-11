<?php
/**
 * Business cards: three designs for Tina to choose from, with print-ready files.
 * Files are built by tools/business-cards/build.js into assets/business-cards/.
 *
 * @package ltef-core
 */

defined( 'ABSPATH' ) || exit;

/** The three designs, in the order they show. */
function ltef_card_designs() {
	return array(
		'a' => array(
			'name' => 'Lemon sheet',
			'what' => 'The site’s own front door: the stacked wordmark on lemon, your name and contacts on butter with the QR code in a white panel.',
		),
		'b' => array(
			'name' => 'Sticker sheet',
			'what' => 'Bold: the white wordmark on basil green with the site’s food stickers peeking in from the edges. The back is lemon, with the QR code on a tilted sticker and “scan me!” in your handwriting font.',
		),
		'c' => array(
			'name' => 'Tina up front',
			'what' => 'Your photo eating sushi on the front, with your name big on peach. The back is basil green with the QR code and contacts.',
		),
	);
}

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'ltef-review', 'Business cards', 'Business cards', 'edit_others_posts', 'ltef-business-cards', 'ltef_cards_page' );
	},
	30
);

add_action(
	'admin_post_ltef_card_choose',
	function () {
		check_admin_referer( 'ltef_card_choose' );
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( 'Not allowed.' );
		}
		$designs = ltef_card_designs();
		$pick    = isset( $_POST['card'] ) ? sanitize_key( wp_unslash( $_POST['card'] ) ) : '';
		$back    = admin_url( 'admin.php?page=ltef-business-cards' );
		if ( 'clear' === $pick ) {
			delete_option( 'ltef_business_card' );
			wp_safe_redirect( add_query_arg( 'ltef_done', 'cleared', $back ) );
			exit;
		}
		if ( ! isset( $designs[ $pick ] ) ) {
			wp_safe_redirect( $back );
			exit;
		}
		$user = wp_get_current_user();
		update_option(
			'ltef_business_card',
			array(
				'card' => $pick,
				'by'   => (int) $user->ID,
				'at'   => time(),
			),
			false
		);
		$to = function_exists( 'ltef_setting' ) ? (string) ltef_setting( 'notify_email' ) : '';
		if ( $to ) {
			$who = $user->display_name ? $user->display_name : $user->user_login;
			wp_mail(
				$to,
				'Business card chosen: ' . $designs[ $pick ]['name'],
				$who . ' chose the ' . $designs[ $pick ]['name'] . " business card.\n\nPrint file (PDF, front then back): " . LTEF_URL . 'assets/business-cards/card-' . $pick . ".pdf\n\nSee all three: " . $back . "\n"
			);
		}
		wp_safe_redirect( add_query_arg( 'ltef_done', 'chosen', $back ) );
		exit;
	}
);

function ltef_cards_page() {
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		return;
	}
	$designs = ltef_card_designs();
	$chosen  = get_option( 'ltef_business_card' );
	$pick    = is_array( $chosen ) && isset( $designs[ $chosen['card'] ?? '' ] ) ? $chosen['card'] : '';
	$dir     = LTEF_URL . 'assets/business-cards/';
	$ver     = '?v=' . rawurlencode( LTEF_VERSION );
	$done    = isset( $_GET['ltef_done'] ) ? sanitize_key( wp_unslash( $_GET['ltef_done'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	echo '<style>
	.ltef-bcards{display:grid;gap:28px;max-width:1180px;margin-top:20px}
	.ltef-bcard{background:#fff;border:1px solid #dcdcde;border-radius:20px;padding:22px 24px;display:grid;gap:16px}
	.ltef-bcard.is-chosen{border:3px solid #1e3b2a;box-shadow:0 0 0 5px #ffe586}
	.ltef-bcard h2{margin:0;font-size:20px;display:flex;gap:10px;align-items:center;flex-wrap:wrap}
	.ltef-bcard__pick{background:#1e3b2a;color:#fff6cf;border-radius:999px;padding:3px 12px;font-size:13px;font-weight:600}
	.ltef-bcard p{margin:0;max-width:70ch}
	.ltef-bcard__sides{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px}
	.ltef-bcard__sides figure{margin:0}
	.ltef-bcard__sides img{display:block;width:100%;height:auto;border-radius:12px;box-shadow:0 1px 2px rgba(30,59,42,.25),0 6px 18px rgba(30,59,42,.12)}
	.ltef-bcard__sides figcaption{margin-top:6px;color:#50575e}
	.ltef-bcard__do{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
	.ltef-order{max-width:1180px;margin-top:28px;background:#fff;border:1px solid #dcdcde;border-radius:20px;padding:18px 24px}
	.ltef-order ol{margin:10px 0 0 20px}.ltef-order li{margin:6px 0;max-width:80ch}
	</style>';

	echo '<div class="wrap ltef-review"><h1>Business cards</h1>';
	echo '<p class="ltef-lede">Three designs in the site’s colors and fonts. Each one has your name, the site, your email, Instagram, TikTok, YouTube and Facebook, and a QR code that opens livetoeatfoodie.com (checked by scanning it). Choose the one you like and it’s marked here for ordering.</p>';
	if ( 'chosen' === $done ) {
		echo '<div class="notice notice-success is-dismissible"><p>Card chosen. The print file is ready below.</p></div>';
	} elseif ( 'cleared' === $done ) {
		echo '<div class="notice notice-success is-dismissible"><p>Choice cleared.</p></div>';
	}
	if ( $pick ) {
		$u = get_userdata( (int) $chosen['by'] );
		echo '<p><strong>Chosen: ' . esc_html( $designs[ $pick ]['name'] ) . '</strong>' . ( $u ? ', by ' . esc_html( $u->display_name ) : '' ) . ' on ' . esc_html( wp_date( 'M j, Y', (int) $chosen['at'] ) ) . '.</p>';
	}

	echo '<div class="ltef-bcards">';
	foreach ( $designs as $k => $d ) {
		$is = $k === $pick;
		echo '<section class="ltef-bcard' . ( $is ? ' is-chosen' : '' ) . '" aria-labelledby="ltef-card-' . esc_attr( $k ) . '">';
		echo '<h2 id="ltef-card-' . esc_attr( $k ) . '">' . esc_html( $d['name'] ) . ( $is ? ' <span class="ltef-bcard__pick">Your pick</span>' : '' ) . '</h2>';
		echo '<p>' . esc_html( $d['what'] ) . '</p>';
		echo '<div class="ltef-bcard__sides">';
		foreach ( array( 'front' => 'Front', 'back' => 'Back' ) as $side => $label ) {
			echo '<figure><img src="' . esc_url( $dir . 'card-' . $k . '-' . $side . '.png' . $ver ) . '" width="1125" height="675" loading="lazy" alt="' . esc_attr( $d['name'] . ' business card, ' . strtolower( $label ) ) . '"><figcaption>' . esc_html( $label ) . ' (the outer edge is bleed and gets trimmed off)</figcaption></figure>';
		}
		echo '</div><div class="ltef-bcard__do">';
		if ( ! $is ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="ltef_card_choose"><input type="hidden" name="card" value="' . esc_attr( $k ) . '">' . wp_nonce_field( 'ltef_card_choose', '_wpnonce', true, false ) . '<button class="button button-primary">Choose ' . esc_html( $d['name'] ) . '</button></form>';
		}
		echo '<a class="button' . ( $is ? ' button-primary' : '' ) . '" href="' . esc_url( $dir . 'card-' . $k . '.pdf' . $ver ) . '" download>Download print PDF</a>';
		echo '<a href="' . esc_url( $dir . 'card-' . $k . '-front.png' ) . '" download>Front PNG</a> <a href="' . esc_url( $dir . 'card-' . $k . '-back.png' ) . '" download>Back PNG</a>';
		if ( $is ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="ltef_card_choose"><input type="hidden" name="card" value="clear">' . wp_nonce_field( 'ltef_card_choose', '_wpnonce', true, false ) . '<button class="button-link">Clear my choice</button></form>';
		}
		echo '</div></section>';
	}
	echo '</div>';

	echo '<section class="ltef-order" aria-labelledby="ltef-order-h"><h2 id="ltef-order-h">Ordering the cards</h2><ol>'
		. '<li>Download the print PDF of the card you chose. Page 1 is the front, page 2 the back.</li>'
		. '<li>At a printer like Vistaprint or MOO, pick a standard US business card (3.5 × 2 in) and choose to upload your own full design.</li>'
		. '<li>Upload the PDF (or the front and back PNGs, which are 300 dpi). The files are 3.75 × 2.25 in: the extra 0.125 in on each side is bleed that gets trimmed, so colors run to the edge.</li>'
		. '<li>Check the proof: nothing important should sit near the trim line. Scan the QR code on the proof with your phone before you pay.</li>'
		. '</ol></section>';
	echo '</div>';
}
