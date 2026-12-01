<?php
/**
 * "Follow Tina": a small button pinned to the bottom right of every page. It opens a panel with her
 * four accounts and a way into Monthly Crumbs. Plain <details>, so it works without JavaScript; ltef.js
 * adds closing on Escape or a tap outside, and jumps to the signup form when the page has one.
 *
 * @package LTEF
 */

defined( 'ABSPATH' ) || exit;

/** Tina's accounts for the button: [ url, platform, handle ]. Same profiles as the schema and her page. */
function ltef_follow_accounts() {
	return array(
		array( 'https://www.instagram.com/livetoeatfood/', 'Instagram', '@livetoeatfood' ),
		array( 'https://www.tiktok.com/@livetoeatfoodie', 'TikTok', '@livetoeatfoodie' ),
		array( 'https://www.youtube.com/@LiveToEatFoodie', 'YouTube', '@LiveToEatFoodie' ),
		array( 'https://www.facebook.com/tina.vo.54379236', 'Facebook', 'Tina Vo' ),
	);
}

function ltef_follow_html() {
	$links = '';
	foreach ( ltef_follow_accounts() as $a ) {
		$links .= '<li><a class="follow-fab__acct follow-fab__acct--' . esc_attr( strtolower( $a[1] ) ) . '" href="' . esc_url( $a[0] ) . '" target="_blank" rel="me noopener"><span class="follow-fab__plat">' . esc_html( $a[1] ) . '</span><span class="follow-fab__handle">' . esc_html( $a[2] ) . '</span><span class="vh"> (opens a new tab)</span></a></li>';
	}
	$crumbs = home_url( '/#crumbs-signup' );
	return '<details class="follow-fab" data-follow-fab>'
		. '<summary class="follow-fab__btn" aria-label="Follow Tina and get Monthly Crumbs">' . ltef_icon( 'heart' ) . '<span class="follow-fab__label">Follow Tina</span><span class="follow-fab__x" aria-hidden="true"></span></summary>'
		. '<div class="follow-fab__panel">'
		. '<p class="follow-fab__h">Follow Tina</p>'
		. '<ul class="follow-fab__list" role="list">' . $links . '</ul>'
		. '<div class="follow-fab__crumbs"><p class="follow-fab__h">Monthly Crumbs</p><p class="follow-fab__sub">Her best bites and the month’s Woo-pons, in one email on the first Sunday of the month.</p>'
		. '<a class="ltef-btn ltef-btn--sm follow-fab__signup" href="' . esc_url( $crumbs ) . '" data-follow-signup>Get Monthly Crumbs</a></div>'
		. '</div></details>';
}

add_action(
	'wp_footer',
	function () {
		if ( is_admin() || is_feed() || is_embed() ) {
			return;
		}
		echo ltef_follow_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped as built.
	},
	20
);
