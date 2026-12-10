<?php
/**
 * Submission forms. Everything sent lands as "pending" in Tina's review queue; nothing publishes itself.
 *
 * @package LTEF
 */

defined( 'ABSPATH' ) || exit;

/**
 * Form definitions: fields are [ name, label, type, required, hint, options ].
 */
function ltef_forms() {
	$s     = ltef_settings();
	$weekly = ltef_money( $s['woopon_weekly'] );
	$vip   = ltef_money( $s['woopon_vip'] );
	$cards = function_exists( 'ltef_stripe_on' ) && ltef_stripe_on();
	$contact_opts = array(
		''         => 'Pick one',
		'home'     => 'Ad spot: home page',
		'home2'    => 'Ad spot: home page, under Tina’s latest visits (' . ltef_money( $s['ad_home2'] ) . ' a month)',
		'rail'     => 'Ad spot: place pages',
		'feed'     => 'Ad spot: top of Explore',
		'roulette' => 'Ad spot: Restaurant Roulette (' . ltef_money( $s['ad_roulette'] ) . ' a month)',
		'guide'    => 'Ad spot: in a guide',
		'sunday'   => 'Paid ad in Monthly Crumbs',
		'vip'      => 'VIP Woo-pon (' . $vip . ')',
		'event'    => 'Premium event listing (' . ltef_money( $s['event_premium'] ) . ' a month)',
		'job'      => 'Job post (' . ltef_money( $s['job_post'] ) . ' a month)',
		'visit'    => 'Paid visit',
		'partner'  => 'Paid partnership',
		'enhanced' => 'Enhanced listing',
		'hosted'   => 'Invite Tina for a hosted visit',
		'prize'    => 'Donate a giveaway prize',
		'other'    => 'Something else',
	);
	return array(
		'woopon'  => array(
			'title'  => 'Send a Woo-pon',
			'intro'  => 'Every field shows on the ticket except your phone, email and flyer.',
			'button' => 'Send the Woo-pon',
			'note'   => $cards ? 'Sent to Tina for review. For a weekly or VIP Woo-pon, Stripe asks for a card next and holds the amount: you’re only charged if Tina approves it. The free trial needs no card.' : 'Sent to Tina for review. Nothing goes live until she approves it.',
			'fields' => array(
				array( 'business', 'Business name', 'text', true, '' ),
				array( 'deal', 'The deal', 'text', true, 'For example: $5 off two large pies, or a free side with any bowl.' ),
				array( 'tier', 'How you’d like to run it', 'select', true, '', array( '' => 'Pick one', 'free' => 'Try it free: ' . (int) $s['woopon_free'] . ' weeks, first time only', 'weekly' => 'Weekly: ' . $weekly . ' a week', 'vip' => 'VIP Woo-pon: ' . $vip . ', in Tina’s monthly video' . ( function_exists( 'ltef_vip_left_text' ) && ltef_vip_left_text() ? ' (' . rtrim( ltef_vip_left_text(), '.' ) . ')' : '' ) ) ),
				array( 'kind', 'What kind of business', 'select', true, '', array( '' => 'Pick one', 'food' => 'Food or drink', 'service' => 'A service', 'online' => 'Online' ) ),
				array( 'start', 'Start date', 'date', true, '' ),
				array( 'end', 'End date', 'date', true, '' ),
				array( 'exclusions', 'Exclusions', 'textarea', true, 'What it doesn’t cover: delivery apps, holidays, other offers, one per table. Write “None” if nothing.' ),
				array( 'fine', 'Fine print', 'textarea', false, 'Anything else people need to know at the counter.' ),
				array( 'flyer', 'Flyer for the video', 'file', 'vip', 'Required for a VIP Woo-pon: Tina shows it in her monthly video. A JPG, PNG or PDF, up to 10 MB; portrait (9:16) fills a phone screen best. Put the deal, your business name and the dates on it.' ),
				array( 'phone', 'Phone to contact', 'tel', true, 'So Tina can call if something needs checking. Never shown.' ),
				array( 'email', 'Email', 'email', true, 'For the confirmation. Never shown.' ),
			),
		),
		'event'   => array(
			'title'  => 'Tell us about it',
			'intro'  => 'Real details only; we check before it goes up.',
			'button' => 'Send the event',
			'fields' => array(
				array( 'name', 'Event name', 'text', true, '' ),
				array( 'date', 'Date', 'date', true, 'The first day, if it runs over several days.' ),
				array( 'end_date', 'Last day', 'date', false, 'Only if it runs over several days.' ),
				array( 'time', 'Time', 'text', true, 'For example: 2–5pm. Different hours each day? Like “Thu 4–8pm, Fri 12–6pm”.' ),
				array( 'venue', 'Where', 'text', true, 'The place and the neighborhood.' ),
				array( 'address', 'Street address', 'text', true, 'Number, street and town, like 93 Shrewsbury St, Worcester. For a park or square, the nearest address or cross streets. Used for directions.' ),
				array( 'kind', 'What kind of event', 'select', true, '', array( '' => 'Pick one', 'food' => 'Food or drink', 'market' => 'Market or fair', 'music' => 'Music or a show', 'art' => 'Art or a class', 'crafts' => 'Arts and crafts', 'fitness' => 'Fitness or wellness', 'retail' => 'Retail or shopping', 'family' => 'Family', 'social' => 'Social or meetup', 'nonprofit' => 'Nonprofit or fundraiser', 'other' => 'Something else' ) ),
				array( 'price', 'Price', 'text', false, 'Free, $35, pay your own way…' ),
				array( 'about', 'What it is', 'textarea', false, 'Two lines is plenty.' ),
				array( 'link', 'Link for details or tickets', 'url', false, '' ),
				array( 'flyer', 'Flyer', 'file', false, 'Optional. A JPG, PNG or PDF, up to 10 MB. It shows on the event page.' ),
				array( 'submitter', 'Your name', 'text', true, 'Shown on the event page as who listed it.' ),
				array( 'affiliation', 'How you’re connected to it', 'select', true, 'Shown with your name, so people know who’s behind the listing.', array( '' => 'Pick one' ) + array( 'organizer' => 'I’m organizing it', 'venue' => 'It’s at my venue or business', 'vendor' => 'I’m a vendor or performer', 'sharing' => 'I’m not involved, just sharing it', 'other' => 'Something else' ) ),
				array( 'tier', 'Listing', 'select', true, $cards ? 'Premium: Stripe asks for a card next and only charges it if Tina approves the listing.' : 'We confirm the price by email before anything is charged.', array( 'free' => 'Free listing', 'premium' => 'Premium listing: ' . ltef_money( $s['event_premium'] ) . ' a month' ) ),
				array( 'phone', 'Phone to contact', 'tel', false, 'Only if we need to check a detail. Never shown.' ),
				array( 'email', 'Your email', 'email', true, 'Only to ask about the event. Never shown.' ),
			),
		),
		'job'     => array(
			'title'  => 'Post a job',
			'intro'  => 'Any local business around Worcester and Central Mass: restaurants, cafés, shops, salons, studios, offices and more. ' . ltef_money( $s['job_post'] ) . ' a month. ' . ( $cards ? 'Stripe asks for a card next and only charges it if Tina approves the post.' : 'We confirm by email before anything is charged.' ),
			'button' => 'Post the job',
			'fields' => array(
				array( 'business', 'Business', 'text', true, '' ),
				array( 'role', 'The job', 'text', true, 'Server, line cook, sales associate, stylist, receptionist…' ),
				array( 'job_kind', 'Kind of job', 'select', true, '', array( '' => 'Pick one' ) + ltef_job_kinds() ),
				array( 'hours_type', 'Hours', 'select', true, '', array( '' => 'Pick one', 'ft' => 'Full-time', 'pt' => 'Part-time', 'seasonal' => 'Seasonal' ) ),
				array( 'pay', 'Pay', 'text', false, 'A range helps people apply.' ),
				array( 'how', 'How to apply', 'text', true, 'An email, a link or “walk in Tuesday 2–4pm”.' ),
				array( 'months', 'How long', 'select', true, '', array( '1' => '1 month: ' . ltef_money( $s['job_post'] ), '2' => '2 months: ' . ltef_money( 2 * $s['job_post'] ), '3' => '3 months: ' . ltef_money( 3 * $s['job_post'] ) ) ),
				array( 'phone', 'Phone to contact', 'tel', true, 'Only to check the post. Never shown.' ),
				array( 'email', 'Email', 'email', true, 'Never shown.' ),
			),
		),
		'suggest' => array(
			'title'  => 'Suggest a spot',
			'intro'  => 'Where should Tina eat next? Owners can suggest their own place too. It goes on her list to try, with everyone else’s, and it can’t be paid for.',
			'button' => 'Send it to Tina',
			'fields' => array(
				array( 'place', 'The place', 'text', true, 'Name and street, if you know it.' ),
				array( 'why', 'What should she order?', 'textarea', false, '' ),
				array( 'email', 'Your email', 'email', false, 'Only if you’d like to hear when she goes.' ),
			),
		),
		'listing' => array(
			'title'  => 'Fix my listing',
			'intro'  => 'Hours, menu, links, an opening or a closing. Being listed is free, forever.',
			'button' => 'Send the fix',
			'fields' => array(
				array( 'business', 'Your business', 'text', true, 'Not on the site yet? Type the name and street.' ),
				array( 'fix', 'What should change', 'textarea', true, 'New hours, a menu link, a dish that’s gone…' ),
				array( 'phone', 'Phone', 'tel', false, 'We confirm it’s yours by calling the number on the listing.' ),
				array( 'email', 'Email', 'email', true, '' ),
			),
		),
		'claim'   => array(
			'title'  => 'Tell us it’s yours',
			'intro'  => 'Keep your phone, website, menu link and hours up to date yourself, add a short note from you and post announcements. Free, like every listing.',
			'button' => 'Send my claim',
			'note'   => 'Tina confirms it’s yours by calling the number on your listing, usually within ' . (int) $s['reply_days'] . ' days. Then we email you a link to set up your login, from tina@livetoeatfoodie.com: if it’s not in your inbox, check Junk or Spam.',
			'fields' => array(
				array( 'place', 'Your business', 'text', true, 'Start typing and pick it from the list. Not on the site yet? Use “Fix my listing” below.' ),
				array( 'name', 'Your name', 'text', true, '' ),
				array( 'role', 'Your role', 'text', false, 'Owner, manager, chef…' ),
				array( 'phone', 'Your phone', 'tel', true, 'In case Tina needs to reach you. Never shown.' ),
				array( 'email', 'Email', 'email', true, 'Your login and password setup go here. Never shown.' ),
				array( 'details', 'Your listing details', 'section', false, 'Optional. Anything you fill in here goes live on your page when Tina approves your claim. Leave a box blank to keep what’s there.' ),
				array( 'listing_phone', 'Phone on your listing', 'tel', false, '' ),
				array( 'website', 'Website', 'text', false, 'Like yourplace.com' ),
				array( 'menu', 'Menu link', 'text', false, 'A page or PDF with your current menu.' ),
				array( 'hours', 'Hours', 'text', false, 'Like: Tue–Sun 11–9, closed Mon.' ),
				array( 'owner_note', 'A note for your page', 'textarea', false, 'Shown as “From the owner”: the patio is open, cash only. Up to 280 characters.' ),
			),
		),
		'special' => array(
			'title'  => 'Send a special',
			'intro'  => 'A deal that comes back every week: tell us the place, the day and the deal. Free. A new dish on your menu goes in New dishes on Explore instead.',
			'button' => 'Send the special',
			'fields' => array(
				array( 'business', 'The place', 'text', true, 'Start typing and pick it from the list.' ),
				array( 'what', 'The special', 'text', true, 'Like BOGO pizza, or half-price wings.' ),
				array( 'when', 'When', 'text', true, 'Every Tuesday, or through Dec 15.' ),
				array( 'email', 'Email', 'email', false, '' ),
			),
		),
		'dish'    => array(
			'title'  => 'Add your new dish',
			'intro'  => ltef_money( $s['dish_price'] ) . ' a dish. It shows in New dishes on Explore for ' . (int) ( LTEF_DISH_DAYS / 7 ) . ' weeks from the day Tina approves it, labeled as a paid listing.',
			'button' => 'Send the dish',
			'note'   => $cards ? 'Sent to Tina for review. Stripe asks for a card next and holds ' . ltef_money( $s['dish_price'] ) . ': you’re only charged if Tina approves it.' : 'Sent to Tina for review. We confirm by email before anything is charged.',
			'fields' => array(
				array( 'business', 'Your business', 'text', true, 'Start typing and pick it from the list, so the dish links to your page.' ),
				array( 'dish', 'The new dish', 'text', true, 'Like: pandan tres leches, or a birria ramen.' ),
				array( 'price', 'Price', 'text', false, 'Like $14.' ),
				array( 'about', 'About it', 'textarea', false, 'One or two lines: what’s in it, when it’s around. Up to ' . LTEF_DISH_ABOUT_MAX . ' characters.' ),
				array( 'photo', 'A photo of it', 'file', false, 'Your own photo of the dish. A JPG or PNG, up to 10 MB.' ),
				array( 'phone', 'Phone to contact', 'tel', false, 'Only if Tina needs to check something. Never shown.' ),
				array( 'email', 'Email', 'email', true, 'For the receipt. Never shown.' ),
			),
		),
		'supporter' => array(
			'title'  => 'Become a local supporter',
			'intro'  => 'Chip in ' . ltef_money( $s['supporter_price'] ) . ' a month to keep Live to Eat Food going. You’re thanked on the site, in the footer and in Tina’s Monthly Crumbs email. It’s a thank-you, not an ad or a review: it never changes what Tina says about anyone.',
			'button' => 'Send it to Tina',
			'note'   => 'Tina checks every sign-up first. Once she says yes, we email you a link to start the monthly plan with Stripe. Nothing is charged before that, and you can cancel any time.',
			'fields' => array(
				array( 'business', 'Your business', 'text', true, 'Start typing and pick it from the list if it’s on the site, so your name links to your page.' ),
				array( 'website', 'Website', 'text', false, 'Like yourplace.com. Your name links here if you’re not on the site.' ),
				array( 'name', 'Your name', 'text', true, '' ),
				array( 'email', 'Email', 'email', true, 'The sign-up link and receipts go here. Never shown.' ),
				array( 'phone', 'Phone', 'tel', false, 'Only if Tina needs to check something. Never shown.' ),
			),
		),
		'testimonial' => array(
			'title'  => 'How did it go?',
			'intro'  => 'Worked with Tina on a visit, a Woo-pon, an event or anything else? Tell people how it went, in your own words.',
			'button' => 'Send it to Tina',
			'note'   => 'Tina reads every one before it goes up, and she may shorten it. Nothing is ever paid for, and we never write one for you.',
			'fields' => array(
				array( 'name', 'Your name', 'text', true, 'Shown with your words.' ),
				array( 'business', 'Your business', 'text', true, 'Shown with your words.' ),
				array( 'role', 'Your role', 'text', false, 'Owner, chef, organizer…' ),
				array( 'worked', 'What you did with Tina', 'select', true, '', array( '' => 'Pick one' ) + ltef_testimonial_kinds() ),
				array( 'quote', 'How did it go?', 'textarea', true, 'A few sentences is perfect. Up to ' . LTEF_TESTIMONIAL_MAX . ' characters.' ),
				array( 'email', 'Email', 'email', true, 'Only if Tina has a question. Never shown.' ),
				array( 'consent', 'Tina can show my name, my business and these words on Live to Eat Food.', 'checkbox', true, '' ),
			),
		),
		'photo'   => array(
			'title'  => 'Share your bite',
			'intro'  => 'A photo of what you ate somewhere Tina posted, or a photo you took with Tina. Credited to you, food first.',
			'button' => 'Send your photo',
			'fields' => array(
				array( 'handle', 'Your name or handle', 'text', true, 'Shown with the photo.' ),
				array( 'place', 'Where it was', 'text', true, '' ),
				array( 'photo', 'The photo', 'file', true, 'A JPG or PNG, up to 10 MB.' ),
				array( 'consent', 'Everyone in the photo is OK with it being posted.', 'checkbox', true, '' ),
				array( 'email', 'Email', 'email', false, 'Only to ask about the photo.' ),
			),
		),
		'signup'  => array(
			'title'  => 'Get Monthly Crumbs',
			'intro'  => 'Worcester’s best food deals and Tina’s latest picks, once a month.',
			'button' => 'Get Monthly Crumbs',
			'note'   => 'One email on the first Sunday of the month, with that month’s Woo-pons inside. Used for the list and nothing else; unsubscribe in one tap.',
			'fields' => array(
				array( 'email', 'Email', 'email', true, '' ),
			),
		),
		'contact' => array(
			'title'  => 'Get in touch',
			'intro'  => 'Tell us what you want to reach and when. We’ll reply with what fits and what it costs.',
			'button' => 'Send',
			'note'   => 'Just want Tina to try your place? That’s editorial: suggest a spot instead. It never goes through this form.',
			'fields' => array(
				array( 'name', 'Your name', 'text', true, '' ),
				array( 'business', 'Business or brand', 'text', true, '' ),
				array( 'email', 'Email', 'email', true, '' ),
				array( 'about', 'Interested in', 'select', true, '', $contact_opts ),
				array( 'budget', 'Budget', 'text', false, 'A range is fine.' ),
				array( 'message', 'What you have in mind', 'textarea', true, 'For a hosted visit: whether you’d cover the meal.' ),
			),
		),
	);
}

/** The form, or its thank-you once sent. */
function ltef_block_submit_form( $attrs ) {
	$key   = sanitize_key( $attrs['form'] ?? 'woopon' );
	$forms = ltef_forms();
	if ( ! isset( $forms[ $key ] ) ) {
		return '';
	}
	$f     = $forms[ $key ];
	$uid   = 'ltef-' . $key;
	$sent  = isset( $_GET['ltef_sent'] ) && sanitize_key( wp_unslash( $_GET['ltef_sent'] ) ) === $key; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$error = isset( $_GET['ltef_error'], $_GET['ltef_form'] ) && sanitize_key( wp_unslash( $_GET['ltef_form'] ) ) === $key ? sanitize_text_field( wp_unslash( $_GET['ltef_error'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $sent ) {
		$days = (int) ltef_setting( 'reply_days' );
		if ( 'testimonial' === $key ) {
			return ltef_wrap( '<div class="panel ltef-sent" id="' . esc_attr( $uid ) . '" tabindex="-1"><p class="h-m">Thank you!</p><p>Tina reads every one, usually within ' . esc_html( $days ) . ' days. Once she approves it, it shows on Live to Eat Food with your name and business.</p></div>' );
		}
		if ( 'signup' === $key ) {
			return ltef_wrap( '<div class="panel ltef-sent" id="' . esc_attr( $uid ) . '" tabindex="-1"><p class="h-m">You’re on the list for Monthly Crumbs.</p><p>The next one lands on the first Sunday of the month.</p></div>' );
		}
		$card = isset( $_GET['ltef_card'] ) ? sanitize_key( wp_unslash( $_GET['ltef_card'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '1' === $card ) {
			return ltef_wrap( '<div class="panel ltef-sent" id="' . esc_attr( $uid ) . '" tabindex="-1"><p class="h-m">Sent, and your card is on hold.</p><p>You’re only charged if Tina approves it, usually within ' . esc_html( $days ) . ' days. If she doesn’t, the hold is released and nothing is charged.</p></div>' );
		}
		if ( '0' === $card ) {
			return ltef_wrap( '<div class="panel ltef-sent" id="' . esc_attr( $uid ) . '" tabindex="-1"><p class="h-m">Sent, without a card.</p><p>That’s fine. Tina reads everything, usually within ' . esc_html( $days ) . ' days, and if she approves it we’ll email you a link to pay. It goes up once it’s paid.</p><p class="meta">That email comes from tina@livetoeatfoodie.com. Not in your inbox? Check Junk or Spam.</p></div>' );
		}
		return ltef_wrap( '<div class="panel ltef-sent" id="' . esc_attr( $uid ) . '" tabindex="-1"><p class="h-m">Sent. Thank you.</p><p>Tina reads everything, usually within ' . esc_html( $days ) . ' days. Nothing goes up until she approves it.</p><p class="meta">Any reply comes from tina@livetoeatfoodie.com. Not in your inbox? Check Junk or Spam, and mark it “Not spam” so the next one lands.</p></div>' );
	}
	$about = isset( $_GET['about'] ) ? sanitize_key( wp_unslash( $_GET['about'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	// A claim started from a place page arrives with that place filled in.
	$claim_id = 'claim' === $key && isset( $_GET['claim'] ) && function_exists( 'ltef_owner_match_place' ) ? ltef_owner_match_place( '', absint( $_GET['claim'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$has_file = false;
	$fields = '';
	foreach ( $f['fields'] as $fd ) {
		list( $name, $label, $type, $req ) = $fd;
		$hint = $fd[4] ?? '';
		$opts = $fd[5] ?? array();
		$id   = $uid . '-' . $name;
		$desc = $hint ? ' aria-describedby="' . esc_attr( $id ) . '-h"' : '';
		$r    = true === $req ? ' required' : '';
		$opt  = false === $req ? ' <span class="ltef-field__opt">(optional)</span>' : ( 'vip' === $req ? ' <span class="ltef-field__opt">(required for a VIP Woo-pon)</span>' : '' );
		$auto = array( 'email' => 'email', 'phone' => 'tel', 'business' => 'organization', 'name' => 'name' );
		$ac   = isset( $auto[ $name ] ) ? ' autocomplete="' . $auto[ $name ] . '"' : '';
		$h    = $hint ? '<p class="ltef-field__hint" id="' . esc_attr( $id ) . '-h">' . esc_html( $hint ) . '</p>' : '';
		if ( 'section' === $type ) {
			$fields .= '<div class="ltef-field ltef-field--section"><p class="ltef-form__section" id="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</p>' . ( $hint ? '<p class="ltef-field__hint">' . esc_html( $hint ) . '</p>' : '' ) . '</div>';
			continue;
		}
		if ( 'checkbox' === $type ) {
			$fields .= '<div class="ltef-field ltef-field--check"><label for="' . esc_attr( $id ) . '"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1"' . $r . '> ' . esc_html( $label ) . '</label></div>';
			continue;
		}
		if ( 'select' === $type ) {
			$ctl = '<select class="ltef-input" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . $r . $desc . '>';
			foreach ( $opts as $v => $t ) {
				$ctl .= '<option value="' . esc_attr( $v ) . '"' . selected( 'about' === $name && $about === $v, true, false ) . '>' . esc_html( $t ) . '</option>';
			}
			$ctl .= '</select>';
		} elseif ( 'textarea' === $type ) {
			$max = 'dish' === $key && 'about' === $name ? ' maxlength="' . LTEF_DISH_ABOUT_MAX . '"' : ( 'testimonial' === $key && 'quote' === $name ? ' maxlength="' . LTEF_TESTIMONIAL_MAX . '" rows="5"' : '' );
			$ctl = '<textarea class="ltef-input" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="3"' . $r . $desc . $max . '></textarea>';
		} elseif ( 'file' === $type ) {
			$has_file = true;
			$ctl      = '<input class="ltef-input" type="file" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" accept="image/jpeg,image/png' . ( 'flyer' === $name ? ',application/pdf' : '' ) . '"' . $r . $desc . '>';
		} else {
			$pick = ( 'claim' === $key && 'place' === $name ) || ( in_array( $key, array( 'dish', 'special', 'supporter' ), true ) && 'business' === $name );
			$val  = $pick && $claim_id ? ' value="' . esc_attr( ltef_owner_place_label( $claim_id ) ) . '"' : '';
			$ctl  = '<input class="ltef-input" type="' . esc_attr( $type ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . $r . $desc . $ac . $val . ( $pick ? ' list="' . esc_attr( $id ) . '-list" autocomplete="off"' : '' ) . '>' . ( $pick && function_exists( 'ltef_owner_datalist' ) ? ltef_owner_datalist( $id . '-list' ) : '' );
		}
		$vip_only = 'vip' === $req ? ' data-vip-only' : '';
		$fields  .= '<div class="ltef-field"' . $vip_only . '><label class="ltef-field__label" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . $opt . '</label>' . $h . $ctl . '</div>';
	}
	$out  = '<form class="panel ltef-form" id="' . esc_attr( $uid ) . '" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"' . ( $has_file ? ' enctype="multipart/form-data"' : '' ) . ' aria-labelledby="' . esc_attr( $uid ) . '-h">';
	$out .= '<h2 id="' . esc_attr( $uid ) . '-h" class="h-m" style="font-size: 30px;">' . esc_html( $f['title'] ) . '</h2><p style="margin: 0;">' . esc_html( $f['intro'] ) . '</p>';
	if ( $error ) {
		$out .= '<p class="ltef-form__error" role="alert">' . esc_html( $error ) . '</p>';
	}
	$out .= '<div class="form-grid">' . $fields . '</div>';
	$out .= '<input type="hidden" name="action" value="ltef_submit"><input type="hidden" name="ltef_form" value="' . esc_attr( $key ) . '">';
	$out .= $claim_id ? '<input type="hidden" name="ltef_place_id" value="' . (int) $claim_id . '">' : '';
	$out .= '<input type="hidden" name="ltef_back" value="' . esc_attr( remove_query_arg( array( 'ltef_sent', 'ltef_error', 'ltef_form' ) ) ) . '">';
	$out .= '<input type="hidden" name="ltef_t" value="' . esc_attr( time() . '.' . wp_hash( time() . $key ) ) . '">';
	$out .= '<p class="ltef-hp" aria-hidden="true"><label>Leave this empty <input type="text" name="ltef_website" tabindex="-1" autocomplete="off"></label></p>';
	$out .= wp_nonce_field( 'ltef_submit_' . $key, '_ltef_nonce', true, false );
	$out .= function_exists( 'ltef_turnstile_ready' ) && ltef_turnstile_ready() ? ltef_turnstile_widget( 'form-' . $key ) : '';
	$out .= '<button class="ltef-btn" type="submit">' . esc_html( $f['button'] ) . '</button>';
	if ( ! empty( $f['note'] ) ) {
		$out .= '<p class="meta" style="margin: 0; font-size: 13px;">' . esc_html( $f['note'] ) . '</p>';
	}
	$out .= '</form>';
	return ltef_wrap( $out );
}

add_action( 'admin_post_nopriv_ltef_submit', 'ltef_handle_submit' );
add_action( 'admin_post_ltef_submit', 'ltef_handle_submit' );

function ltef_handle_submit() {
	$key   = isset( $_POST['ltef_form'] ) ? sanitize_key( wp_unslash( $_POST['ltef_form'] ) ) : '';
	$forms = ltef_forms();
	$back  = isset( $_POST['ltef_back'] ) ? esc_url_raw( wp_unslash( $_POST['ltef_back'] ) ) : home_url( '/' );
	$back  = wp_validate_redirect( $back, home_url( '/' ) );
	$fail  = function ( $msg ) use ( $back, $key ) {
		wp_safe_redirect( add_query_arg( array( 'ltef_error' => rawurlencode( $msg ), 'ltef_form' => $key ), $back ) . '#ltef-' . $key );
		exit;
	};
	if ( ! isset( $forms[ $key ] ) ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}
	// The nonce guards signed-in people. A visitor's page may come from the cache and outlive its nonce (12–24 hours),
	// so when the spam check is on, Turnstile (checked below) stands in for it instead of turning them away.
	$nonce_ok = isset( $_POST['_ltef_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_ltef_nonce'] ) ), 'ltef_submit_' . $key );
	if ( ! $nonce_ok && ( is_user_logged_in() || ! ( function_exists( 'ltef_turnstile_ready' ) && ltef_turnstile_ready() ) ) ) {
		$fail( 'That form timed out. Please send it again.' );
	}
	// a bot fills the hidden field or sends in under three seconds
	$t = isset( $_POST['ltef_t'] ) ? explode( '.', sanitize_text_field( wp_unslash( $_POST['ltef_t'] ) ) ) : array();
	if ( ! empty( $_POST['ltef_website'] ) || count( $t ) !== 2 || ! hash_equals( wp_hash( $t[0] . $key ), $t[1] ) || time() - (int) $t[0] < 3 ) {
		wp_safe_redirect( add_query_arg( 'ltef_sent', $key, $back ) . '#ltef-' . $key );
		exit;
	}
	if ( function_exists( 'ltef_turnstile_ready' ) && ltef_turnstile_ready() ) {
		$ok = ltef_turnstile_verify();
		if ( is_wp_error( $ok ) ) {
			$fail( $ok->get_error_message() );
		}
	}
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$rkey  = 'ltef_rate_' . md5( $ip );
	$count = (int) get_transient( $rkey );
	if ( $count >= 12 ) {
		$fail( 'Lots of forms from here in the last hour. Please try again a little later.' );
	}
	set_transient( $rkey, $count + 1, HOUR_IN_SECONDS );

	$v = array();
	foreach ( $forms[ $key ]['fields'] as $fd ) {
		list( $name, $label, $type, $req ) = $fd;
		if ( 'file' === $type || 'section' === $type ) {
			continue;
		}
		$raw = isset( $_POST[ $name ] ) ? wp_unslash( $_POST[ $name ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$val = 'textarea' === $type ? sanitize_textarea_field( $raw ) : ( 'email' === $type ? sanitize_email( $raw ) : ( 'url' === $type ? esc_url_raw( $raw ) : sanitize_text_field( $raw ) ) );
		if ( isset( $fd[5] ) && $fd[5] && '' !== $val && ! array_key_exists( $val, $fd[5] ) ) {
			$val = '';
		}
		if ( true === $req && '' === $val ) {
			$fail( $label . ' is missing.' );
		}
		if ( 'email' === $type && '' !== $raw && ! is_email( $val ) ) {
			$fail( 'That email doesn’t look right.' );
		}
		if ( 'date' === $type && '' !== $val && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $val ) ) {
			$fail( $label . ' needs a date.' );
		}
		$v[ $name ] = $val;
	}
	if ( 'testimonial' === $key && mb_strlen( $v['quote'] ) > LTEF_TESTIMONIAL_MAX ) {
		$fail( 'That’s over ' . LTEF_TESTIMONIAL_MAX . ' characters. A little shorter, please.' );
	}
	if ( 'dish' === $key && mb_strlen( $v['about'] ) > LTEF_DISH_ABOUT_MAX ) {
		$fail( 'About it is over ' . LTEF_DISH_ABOUT_MAX . ' characters.' );
	}
	if ( 'woopon' === $key && $v['end'] < $v['start'] ) {
		$fail( 'The end date is before the start date.' );
	}
	if ( 'woopon' === $key && 'vip' === $v['tier'] && function_exists( 'ltef_vip_full_error' ) && ltef_vip_full_error( $v['start'] ) ) {
		$fail( ltef_vip_full_error( $v['start'] ) );
	}
	if ( 'claim' === $key && function_exists( 'ltef_owner_claim_details' ) ) {
		$ok = ltef_owner_claim_details( $v );
		if ( is_wp_error( $ok ) ) {
			$fail( $ok->get_error_message() );
		}
		$v = array_merge( $v, $ok ); // web addresses made whole
	}

	// uploads: the VIP flyer, a photo
	$files = array();
	foreach ( $forms[ $key ]['fields'] as $fd ) {
		if ( 'file' !== $fd[2] ) {
			continue;
		}
		$name   = $fd[0];
		$needed = true === $fd[3] || ( 'vip' === $fd[3] && 'vip' === ( $v['tier'] ?? '' ) );
		$has    = ! empty( $_FILES[ $name ]['name'] ) && UPLOAD_ERR_OK === (int) $_FILES[ $name ]['error'];
		if ( $needed && ! $has ) {
			$fail( 'flyer' === $name ? 'A VIP Woo-pon needs a flyer for Tina’s video.' : $fd[1] . ' is missing.' );
		}
		if ( $has ) {
			if ( (int) $_FILES[ $name ]['size'] > 10 * MB_IN_BYTES ) {
				$fail( $fd[1] . ' is over 10 MB.' );
			}
			$files[ $name ] = true;
		}
	}

	$title = '';
	$status = in_array( $key, array( 'signup', 'suggest' ), true ) ? 'publish' : 'pending'; // suggestions go to Places → Places to try, never on the site
	$meta  = array();
	switch ( $key ) {
		case 'woopon':
			$type  = 'ltef_woopon';
			$title = $v['deal'];
			$meta  = array( 'business' => $v['business'], 'tier' => $v['tier'], 'kind' => $v['kind'], 'start' => $v['start'], 'end' => $v['end'], 'exclusions' => $v['exclusions'], 'fine' => $v['fine'], 'contact_phone' => $v['phone'], 'contact_email' => $v['email'] );
			break;
		case 'event':
			$type  = 'ltef_event';
			$title = $v['name'];
			$meta  = array( 'date' => $v['date'], 'end_date' => ( $v['end_date'] ?? '' ) > $v['date'] ? $v['end_date'] : '', 'time' => $v['time'], 'venue' => $v['venue'], 'address' => $v['address'] ?? '', 'kind' => $v['kind'], 'price_text' => $v['price'], 'link' => $v['link'], 'premium' => 'premium' === $v['tier'], 'submitted_by' => $v['submitter'], 'affiliation' => $v['affiliation'], 'contact_phone' => $v['phone'], 'contact_email' => $v['email'] );
			break;
		case 'supporter':
			$type  = 'ltef_supporter';
			$title = trim( preg_replace( '/\s*\([^)]*\)\s*$/', '', $v['business'] ) );
			$web   = trim( (string) ( $v['website'] ?? '' ) );
			$web   = '' === $web ? '' : esc_url_raw( preg_match( '#^https?://#i', $web ) ? $web : 'https://' . $web );
			$meta  = array( 'website' => $web, 'place' => function_exists( 'ltef_owner_match_place' ) ? ltef_owner_match_place( $v['business'] ) : 0, 'contact_name' => $v['name'], 'contact_email' => $v['email'], 'contact_phone' => $v['phone'] ?? '' );
			break;
		case 'dish':
			$type  = 'ltef_dish';
			$title = $v['dish'];
			$meta  = array( 'business' => $v['business'], 'price_text' => $v['price'], 'about' => $v['about'], 'place' => function_exists( 'ltef_owner_match_place' ) ? ltef_owner_match_place( $v['business'] ) : 0, 'contact_phone' => $v['phone'], 'contact_email' => $v['email'] );
			break;
		case 'special':
			$type                  = 'ltef_special';
			list( $title, $meta ) = ltef_special_from_form( $v );
			break;
		case 'testimonial':
			$type  = 'ltef_testimonial';
			$title = $v['name'] . ', ' . $v['business'];
			$meta  = array( 'name' => $v['name'], 'business' => $v['business'], 'place' => function_exists( 'ltef_owner_match_place' ) ? ltef_owner_match_place( $v['business'] ) : 0, 'role' => $v['role'], 'worked' => $v['worked'], 'quote' => $v['quote'], 'contact_email' => $v['email'] );
			break;
		case 'job':
			$type  = 'ltef_job';
			$title = $v['role'];
			$meta  = array( 'business' => $v['business'], 'job_kind' => $v['job_kind'], 'hours_type' => $v['hours_type'], 'pay' => $v['pay'], 'how_to_apply' => $v['how'], 'until' => wp_date( 'Y-m-d', strtotime( '+' . max( 1, min( 3, (int) ( $v['months'] ?? 1 ) ) ) . ' month' ) ), 'contact_phone' => $v['phone'], 'contact_email' => $v['email'] );
			break;
		default:
			$type   = 'ltef_submission';
			$labels = array( 'signup' => 'Monthly Crumbs signup', 'suggest' => 'Suggested spot', 'listing' => 'Listing fix', 'claim' => 'Listing claim', 'special' => 'Special or new dish', 'photo' => 'Photo', 'contact' => 'Work with Tina' );
			$title  = $labels[ $key ] . ': ' . ( $v['place'] ?? $v['business'] ?? $v['handle'] ?? $v['name'] ?? $v['email'] ?? '' );
	}
	$post_id = wp_insert_post(
		array(
			'post_type'    => $type,
			'post_status'  => $status,
			'post_title'   => wp_strip_all_tags( $title ),
			'post_content' => 'event' === $key && $v['about'] ? $v['about'] : '',
			'post_excerpt' => 'event' === $key && $v['about'] ? $v['about'] : '',
		),
		true
	);
	if ( is_wp_error( $post_id ) ) {
		$fail( 'Something went wrong on our side. Please try again.' );
	}
	foreach ( $meta as $k => $val ) {
		update_post_meta( $post_id, 'ltef_' . $k, $val );
	}
	update_post_meta( $post_id, 'ltef_form', $key );
	update_post_meta( $post_id, 'ltef_fields', $v );
	update_post_meta( $post_id, 'ltef_sent_at', current_time( 'mysql' ) );
	if ( 'claim' === $key && function_exists( 'ltef_owner_match_place' ) ) {
		update_post_meta( $post_id, 'ltef_claim_place', ltef_owner_match_place( $v['place'], isset( $_POST['ltef_place_id'] ) ? absint( $_POST['ltef_place_id'] ) : 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked above
	}
	$who = $v['business'] ?? ( $v['place'] ?? '' );
	if ( ltef_on_blocklist( $who ) ) {
		update_post_meta( $post_id, 'ltef_flag_blocklist', 1 );
	}

	if ( $files ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		foreach ( array_keys( $files ) as $name ) {
			$mimes = array( 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png' );
			if ( 'flyer' === $name ) {
				$mimes['pdf'] = 'application/pdf';
			}
			$att = media_handle_upload( $name, $post_id, array(), array( 'test_form' => false, 'mimes' => $mimes ) );
			if ( is_wp_error( $att ) ) {
				wp_trash_post( $post_id );
				$fail( 'That file didn’t upload: use a JPG, PNG' . ( 'flyer' === $name ? ' or PDF' : '' ) . ' under 10 MB.' );
			}
			update_post_meta( $post_id, 'ltef_' . $name, (int) $att );
		}
	}

	/** Lets other parts of the plugin act on a new submission (Monthly Crumbs signups go to Brevo). */
	do_action( 'ltef_submitted', $key, $post_id, $v );

	$to = ltef_setting( 'notify_email' );
	if ( $to && 'signup' !== $key ) {
		$lines = array();
		foreach ( $v as $k => $val ) {
			$lines[] = ucfirst( str_replace( '_', ' ', $k ) ) . ': ' . ( is_bool( $val ) ? ( $val ? 'yes' : 'no' ) : $val );
		}
		wp_mail( $to, 'New for review: ' . wp_strip_all_tags( $title ), implode( "\n", $lines ) . "\n\nReview it: " . admin_url( 'admin.php?page=ltef-review' ) );
	}
	// Paid forms: on to Stripe for the card hold (nothing is charged until Tina approves).
	$pay_url = function_exists( 'ltef_stripe_hold_url' ) ? ltef_stripe_hold_url( $key, $post_id, $v, $back ) : '';
	if ( $pay_url ) {
		wp_redirect( $pay_url ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Stripe's checkout page
		exit;
	}
	wp_safe_redirect( add_query_arg( 'ltef_sent', $key, $back ) . '#ltef-' . $key );
	exit;
}
