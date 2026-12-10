<?php
/**
 * A week before Monthly Crumbs goes out (the first Sunday of the month), the site emails Tina what's
 * left to write for that issue, with a link straight to it. Once per issue; a copy goes to the site's
 * notification address so Jeremy sees it too.
 *
 * @package LTEF
 */

defined( 'ABSPATH' ) || exit;

/** Tina's inbox for the reminder. */
function ltef_crumbs_reminder_to() {
	return (string) apply_filters( 'ltef_crumbs_reminder_to', 'tina@livetoeatfoodie.com' );
}

/** The issue saved for a send date, or 0. */
function ltef_crumbs_issue_for( $send ) {
	foreach ( get_posts( array( 'post_type' => 'ltef_crumbs', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'numberposts' => 24, 'orderby' => 'date', 'order' => 'DESC', 'fields' => 'ids' ) ) as $id ) {
		if ( ltef_crumbs_data( $id )['send_date'] === $send ) {
			return (int) $id;
		}
	}
	return 0;
}

/** The reminder for the issue going out on $send: array( subject, message ). */
function ltef_crumbs_reminder( $send ) {
	$day   = wp_date( 'l, F j', strtotime( $send . ' 12:00' ) );
	$id    = ltef_crumbs_issue_for( $send );
	$month = gmdate( 'Y-m', strtotime( $send . ' 12:00 -1 month' ) );
	$lines = array( 'Hi Tina,', '', 'Monthly Crumbs goes out next ' . $day . '. Here’s where it stands.', '' );
	if ( ! $id ) {
		$lines[] = 'The issue isn’t started yet. Start it here:';
		$lines[] = admin_url( 'post-new.php?post_type=ltef_crumbs' );
	} else {
		$d       = ltef_crumbs_data( $id );
		$month   = $d['month'];
		$bites   = count( ltef_crumbs_bites( $d ) );
		$lines[] = 'Your parts:';
		$lines[] = '- Your month (the intro): ' . ( '' !== trim( $d['intro'] ) ? 'written' : 'not written yet' );
		$lines[] = '- Your best bites: ' . ( $bites ? $bites . ' of ' . LTEF_CRUMBS_BITES . ' picked' : 'none picked yet' ) . ' (a photo, the dish and the place)';
		$lines[] = '- Coming up from you: ' . ( '' !== trim( $d['coming'] ) ? 'written' : 'empty, and fine to leave empty' );
		$lines[] = '- Subject line: ' . ( '' !== trim( $d['subject'] ) ? '“' . $d['subject'] . '”' : 'not set yet' );
		$lines[] = '';
		$lines[] = 'Open the issue: ' . admin_url( 'post.php?post=' . $id . '&action=edit' );
	}
	$places  = count( ltef_crumbs_month_places( $month ) );
	$lines[] = '';
	$lines[] = 'The site fills in the rest by itself: ' . ( $places ? 'the ' . $places . ' place' . ( 1 === $places ? '' : 's' ) . ' you posted in ' . wp_date( 'F', strtotime( $month . '-15 12:00' ) ) : 'the places you posted that month' ) . ', the live Woo-pons, giveaways, events and new guides.';
	$lines[] = 'When it’s ready, use Preview and send on the issue to schedule it for ' . $day . '.';
	$lines[] = '';
	$lines[] = 'Live to Eat Food';
	return array( 'Monthly Crumbs goes out ' . wp_date( 'M j', strtotime( $send . ' 12:00' ) ) . ': one week to go', implode( "\n", $lines ) );
}

/** Send the reminder for $send now. Returns true when sent. */
function ltef_crumbs_send_reminder( $send ) {
	list( $subject, $message ) = ltef_crumbs_reminder( $send );
	$cc      = function_exists( 'ltef_setting' ) ? (string) ltef_setting( 'notify_email' ) : '';
	$headers = ( $cc && is_email( $cc ) && strtolower( $cc ) !== strtolower( ltef_crumbs_reminder_to() ) ) ? array( 'Cc: ' . $cc ) : array();
	return wp_mail( ltef_crumbs_reminder_to(), $subject, $message, $headers );
}

/* Every morning at 9: if the next issue is a week or less away and Tina hasn't had its reminder, send it. */
add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'ltef_crumbs_reminder_daily' ) ) {
			$nine = new DateTime( 'today 09:00', wp_timezone() );
			if ( $nine->getTimestamp() < time() ) {
				$nine->modify( '+1 day' );
			}
			wp_schedule_event( $nine->getTimestamp(), 'daily', 'ltef_crumbs_reminder_daily' );
		}
	}
);
add_action(
	'ltef_crumbs_reminder_daily',
	function () {
		$today = ltef_today();
		$send  = ltef_crumbs_next_sunday( $today );
		if ( $send <= $today || $send > gmdate( 'Y-m-d', strtotime( $today . ' 12:00 +7 days' ) ) ) {
			return; // Sent on the day itself, or more than a week away.
		}
		if ( get_option( 'ltef_crumbs_reminded' ) === $send ) {
			return;
		}
		if ( ltef_crumbs_send_reminder( $send ) ) {
			update_option( 'ltef_crumbs_reminded', $send, false );
		}
	}
);
