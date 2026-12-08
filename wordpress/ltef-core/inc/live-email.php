<?php
/**
 * "It's live" email: when something sent in through a form goes live, the person who sent it gets told.
 *
 * Covers events, Woo-pons, job posts, new dishes, daily deals and testimonials. It goes out the first time the
 * post is published, whether Tina approved it in the review queue, a held card was charged, or a pay link was
 * paid later. Once only, to the email on the form, with Tina as Reply-To. Logged on the item like a reply, so
 * the review queue shows it went. Claims, supporters and ads have their own emails and aren't covered here.
 *
 * @package LTEF
 */

defined( 'ABSPATH' ) || exit;

/** What each kind is called in the email, and where to send people when the post has no page of its own. */
function ltef_live_email_kinds() {
	return array(
		'ltef_event'       => array( 'event', '/events/' ),
		'ltef_woopon'      => array( 'Woo-pon', '/woo-pons/' ),
		'ltef_job'         => array( 'job post', '/jobs/' ),
		'ltef_dish'        => array( 'new dish', '/explore/' ),
		'ltef_special'     => array( 'daily deal', '/daily-deals/' ),
		'ltef_testimonial' => array( 'testimonial', '/for-restaurants/' ),
	);
}

/** "Sat, Dec 20" from Y-m-d. */
function ltef_live_email_day( $ymd ) {
	$t = strtotime( (string) $ymd );
	return $t ? wp_date( 'D, M j', $t ) : '';
}

/**
 * Send the email for a post, once. Returns the address it went to, or ''.
 *
 * @param int $post_id The post that just went live.
 */
function ltef_live_email_send( $post_id ) {
	$type  = get_post_type( $post_id );
	$kinds = ltef_live_email_kinds();
	if ( ! isset( $kinds[ $type ] ) || ! get_post_meta( $post_id, 'ltef_form', true ) || get_post_meta( $post_id, 'ltef_live_mailed', true ) ) {
		return '';
	}
	$to = function_exists( 'ltef_reply_to_address' ) ? ltef_reply_to_address( $post_id ) : '';
	if ( ! $to ) {
		return '';
	}
	list( $kind, $fallback ) = $kinds[ $type ];
	$title  = html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' );
	$link   = is_post_type_viewable( $type ) ? get_permalink( $post_id ) : home_url( $fallback );
	$fields = (array) get_post_meta( $post_id, 'ltef_fields', true );
	$name   = trim( (string) ( $fields['name'] ?? ( $fields['submitter'] ?? '' ) ) );
	$first  = $name ? strtok( $name, ' ' ) : '';

	$when = '';
	if ( 'ltef_event' === $type && ltef_meta( $post_id, 'date' ) ) {
		$end  = ltef_meta( $post_id, 'end_date' );
		$when = 'Date: ' . ltef_live_email_day( ltef_meta( $post_id, 'date' ) ) . ( $end ? ' to ' . ltef_live_email_day( $end ) : '' ) . '.';
	} elseif ( 'ltef_woopon' === $type && ltef_meta( $post_id, 'end' ) ) {
		$when = 'It runs until ' . ltef_live_email_day( ltef_meta( $post_id, 'end' ) ) . '.';
	} elseif ( in_array( $type, array( 'ltef_job', 'ltef_dish' ), true ) && ltef_meta( $post_id, 'until' ) ) {
		$when = 'It stays up until ' . ltef_live_email_day( ltef_meta( $post_id, 'until' ) ) . '.';
	}
	$pay  = function_exists( 'ltef_pay' ) ? ltef_pay( $post_id ) : null;
	$paid = $pay && 'paid' === ( $pay['status'] ?? '' ) ? 'Your payment went through. Stripe emails the receipt separately.' : '';

	$lines = array_filter(
		array(
			'Hi' . ( $first ? ' ' . $first : '' ) . ',',
			'',
			'Good news: Tina approved your ' . $kind . ', and it’s live on Live to Eat Food now.',
			'',
			$title,
			$link,
			$when ? '' : null,
			$when ? $when : null,
			$paid ? '' : null,
			$paid ? $paid : null,
			'',
			'Anything to fix? Just reply to this email.',
			'',
			'Live to Eat Food',
			home_url( '/' ),
		),
		function ( $l ) {
			return null !== $l;
		}
	);
	$subject = 'It’s live: ' . $title;
	$message = implode( "\n", $lines );
	$sent    = wp_mail( $to, $subject, $message, array( 'Reply-To: Tina at Live to Eat Food <tina@livetoeatfoodie.com>' ) );
	if ( ! $sent ) {
		return '';
	}
	update_post_meta( $post_id, 'ltef_live_mailed', time() );
	$from  = function_exists( 'ltef_brevo' ) ? strtolower( (string) ltef_brevo()['from_email'] ) : '';
	$log   = array_values( array_filter( (array) get_post_meta( $post_id, 'ltef_replies', true ), 'is_array' ) );
	$log[] = array( 'at' => time(), 'from' => $from ? $from : 'the site', 'to' => $to, 'cc' => array(), 'subject' => $subject, 'message' => $message, 'by' => 0, 'auto' => true );
	update_post_meta( $post_id, 'ltef_replies', $log );
	return $to;
}

add_action(
	'transition_post_status',
	function ( $new, $old, $post ) {
		if ( 'publish' === $new && 'publish' !== $old && isset( ltef_live_email_kinds()[ $post->post_type ] ) ) {
			$to = ltef_live_email_send( $post->ID );
			if ( $to ) {
				$GLOBALS['ltef_live_emailed'][ $post->ID ] = $to;
			}
		}
	},
	10,
	3
);

/** Once: posts already live before this email existed count as told, so republishing one later doesn't send it. */
add_action(
	'admin_init',
	function () {
		if ( get_option( 'ltef_live_email_seeded' ) ) {
			return;
		}
		$ids = get_posts( array( 'post_type' => array_keys( ltef_live_email_kinds() ), 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => 'ltef_form' ) );
		foreach ( $ids as $id ) {
			if ( ! get_post_meta( $id, 'ltef_live_mailed', true ) ) {
				update_post_meta( $id, 'ltef_live_mailed', 'before' );
			}
		}
		update_option( 'ltef_live_email_seeded', time(), false );
	}
);
