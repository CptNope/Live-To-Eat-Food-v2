<?php
/**
 * Fields for each content type, the edit-screen box that holds them, and saving.
 *
 * @package LTEF
 */

defined( 'ABSPATH' ) || exit;

/**
 * Field definitions: key => array( label, type, help, options, private ).
 * Private fields (contact details) never reach the REST API or the front end.
 */
function ltef_fields( $type ) {
	$f = array(
		'ltef_place'   => array(
			'address'     => array( 'Street address', 'text', 'Number and street, like 93 Shrewsbury St. The neighborhood is set under Neighborhoods.' ),
			'town'        => array( 'Town', 'text', 'Leave blank for Worcester.' ),
			'kind'        => array( 'What kind of place', 'select', 'Food & drink places go on Explore, Restaurant Roulette and Tina’s latest visits. Everything else goes on Beyond food.', array( 'eat' => 'Food & drink', 'shop' => 'Shop', 'wellness' => 'Health & wellness', 'beauty' => 'Beauty & aesthetics', 'services' => 'Services', 'fun' => 'Things to do', 'community' => 'Community & nonprofits' ) ),
			'cuisine'     => array( 'Cuisine (or what it is)', 'text', 'Short: Vietnamese, Neapolitan pizza, Coffee and pastries. For other places: Thrift shop, Hot yoga, Theater.' ),
			'price'       => array( 'Price', 'select', '', array( '' => '—', '$' => '$ (under $15)', '$$' => '$$ (under $30)', '$$$' => '$$$' ) ),
			'dish'        => array( 'What Tina ordered', 'text', 'From her post. Leave blank if she hasn’t been.' ),
			'tina_quote'  => array( 'Tina’s line', 'textarea', 'Her words from the post, exactly. Never written for her.' ),
			'tina_video'  => array( 'Tina’s video link', 'url', 'Where she first posted it: TikTok, Instagram, Facebook or YouTube. Filled in means Tina has been: “Tina ate here” for food and drink, “Tina visited here” for any other kind of place.' ),
			'youtube'     => array( 'YouTube copy', 'url', 'Optional. A Shorts, youtu.be or watch link.' ),
			'instagram'   => array( 'Instagram copy', 'url', 'Optional. The reel or post link (instagram.com/reel/…).' ),
			'facebook'    => array( 'Facebook copy', 'url', 'Optional. Open the video on Facebook and copy the link from the address bar (facebook.com/reel/… or …/videos/…). The video must be Public. The site plays the first copy it has, in this order: YouTube, Instagram, Facebook, TikTok, and links to the others under the video.' ),
			'tina_date'   => array( 'Month she posted', 'month', 'Shown as “Tina ate here · Aug 2026” (or “Tina visited here · Aug 2026”).' ),
			'closed'      => array( 'Closed for good', 'checkbox', 'It leaves Explore, Roulette and every list and moves to “In loving memory” at the bottom of Explore. Its page stays up with Tina’s videos and says it has closed, with no directions or hours.' ),
			'closed_on'   => array( 'Month it closed', 'month', 'Optional. Shown as “Closed Nov 2026”.' ),
			'more_videos' => array( 'More videos from here', 'textarea', 'Her other videos from this place, one per line: month | link | her caption. Example: 2026-08 | https://www.tiktok.com/@livetoeatfoodie/video/… | Another bread-cellent meal. Put a YouTube or Instagram copy in the same line after the first link, with a space between. When that visit was hosted or paid, say so after the month: 2026-12 paid | link | caption.' ),
			'verdict'     => array( 'Tina’s verdict', 'select', 'Only Tina picks this. Most places get neither.', array( '' => 'No verdict', 'favorite' => 'Favorite (star)', 'dont-miss' => 'Must try (target)' ) ),
			'hosted'      => array( 'Hosted visit', 'checkbox', 'For her main video: the place invited Tina and covered the meal. The page says so above her take. For her other videos, write hosted after the month in More videos.' ),
			'paid'        => array( 'Paid visit', 'checkbox', 'For her main video: the business paid Tina for it ("Paid collab" in her caption). The page says Paid visit above her take, and it gets no verdict. For her other videos, write paid after the month in More videos.' ),
			'own'         => array( 'Tina’s own business', 'checkbox', 'Tina owns it. The page and every list say so, and it never gets a verdict (federal advertising rules ask creators to disclose this).' ),
			'enhanced'    => array( 'Enhanced listing', 'checkbox', 'The owner pays for extra modules: their own section (linked from the top of the page), a full menu, and a spot in “From local owners” on Explore. Never changes Tina’s take or where they fall in her lists.' ),
			'enhanced_until' => array( 'Free Enhanced until', 'date', 'For Enhanced given free (no Stripe plan): it switches off after this day, and the owner gets a reminder a week before. Leave blank for no end.' ),
			'phone'       => array( 'Phone', 'tel', '' ),
			'website'     => array( 'Website', 'url', '' ),
			'menu'        => array( 'Menu link', 'url', 'Optional. Owners can set this themselves once their claim is approved.' ),
			'menu_full'   => array( 'Full menu (Enhanced)', 'textarea', 'Shown only while Enhanced. One thing per line: # Section, ## smaller heading, > note, then each dish as name | price | description. Owners edit this from their login.' ),
			'reserve'     => array( 'Reservations link', 'url', 'Optional. Where to book a table: OpenTable, Resy, Tock or their own page. Shown as a Reserve button.' ),
			'hours'       => array( 'Hours', 'text', 'Leave blank until someone checks them.' ),
			'hours_checked' => array( 'Hours checked on', 'date', '' ),
			'facts'       => array( 'Worth knowing', 'textarea', 'One fact per line.' ),
			'owner_note'  => array( 'From the owner', 'textarea', 'The owner’s own short note, shown labeled as theirs. Owners edit it themselves; clear it if it isn’t accurate.' ),
			'announce'    => array( 'Owner announcement', 'textarea', 'The owner’s dated news, shown near the top of the page until the end date. Owners post it themselves; clear it to take it down.' ),
			'announce_link' => array( 'Announcement link', 'url', '' ),
			'announce_until' => array( 'Announcement ends', 'date', 'It comes down by itself after this day.' ),
		),
		'ltef_woopon'  => array(
			'business'    => array( 'Business name', 'text', '' ),
			'place'       => array( 'Place on the site', 'place', 'Optional. Links the ticket to the place page and says whether Tina has eaten there.' ),
			'kind'        => array( 'Kind', 'select', 'Sets the ticket colour.', array( 'food' => 'Food & drink', 'service' => 'Service', 'online' => 'Online code' ) ),
			'tier'        => array( 'How it runs', 'select', '', array( 'free' => 'Try it free (2 weeks, once)', 'weekly' => 'Weekly', 'vip' => 'VIP Woo-pon (in Tina’s monthly video)', 'partner' => 'Partner code (Tina earns a commission)' ) ),
			'area_text'   => array( 'Neighborhood (shown on the ticket)', 'text', '' ),
			'code'        => array( 'Code', 'text', '' ),
			'start'       => array( 'Start date', 'date', '' ),
			'end'         => array( 'End date', 'date', 'The ticket comes down after this day.' ),
			'exclusions'  => array( 'Exclusions', 'textarea', '' ),
			'fine'        => array( 'Fine print', 'textarea', '' ),
			'shop_url'    => array( 'Shop link (online codes)', 'url', 'Tina’s partner or referral link, with her tag in it.' ),
			'shop_label'  => array( 'Shop button text', 'text', 'Optional. Like “See website packages”. Blank shows “Shop” and the business name.' ),
			'where'       => array( 'Where to use it', 'text', 'Optional. Like “At checkout on lensmartonline.com”.' ),
			'earns'       => array( 'How Tina earns (partner codes)', 'select', 'Shown on the ticket so readers know.', array( 'commission' => 'A commission', 'referral' => 'A referral fee' ) ),
			'connection'  => array( 'Connection to Live to Eat Food', 'text', 'Optional. One line on the ticket when the business has a tie to the site beyond the code, like “Jeremy Anderson Tech built and runs this site for Live to Eat Food.” Advertising rules ask for ties like this to be shown.' ),
			'flyer'       => array( 'Flyer for the video', 'attachment', 'Required for VIP Woo-pons.' ),
			'contact_phone' => array( 'Contact phone', 'tel', 'Private.', null, true ),
			'contact_email' => array( 'Contact email', 'email', 'Private.', null, true ),
		),
		'ltef_event'   => array(
			'date'        => array( 'Date', 'date', 'The first day, for an event over several days.' ),
			'end_date'    => array( 'Last day', 'date', 'Only for an event over several days: it shows on the calendar every day from Date to here. Leave blank for one day.' ),
			'time'        => array( 'Time', 'text', 'Like 6–10pm. Hours that change by day: “Thu 4–8pm, Fri 12–6pm, Sat–Sun 10am–5pm”.' ),
			'venue'       => array( 'Where', 'text', 'The place and the neighborhood.' ),
			'address'     => array( 'Street address', 'text', 'Number, street and town, like 93 Shrewsbury St, Worcester. Shown on the event page and used for directions.' ),
			'price_text'  => array( 'Price', 'text', 'Free, $35, Pay your own way…' ),
			'link'        => array( 'Details or tickets link', 'url', '' ),
			'flyer'       => array( 'Flyer', 'attachment', 'Optional. A JPG, PNG or PDF; shown on the event page when there is one.' ),
			'kind'        => array( 'Kind', 'select', '', array( 'food' => 'Food or drink', 'market' => 'Market or fair', 'music' => 'Music or a show', 'art' => 'Art or a class', 'crafts' => 'Arts and crafts', 'fitness' => 'Fitness or wellness', 'retail' => 'Retail or shopping', 'family' => 'Family', 'social' => 'Social or meetup', 'nonprofit' => 'Nonprofit or fundraiser', 'other' => 'Something else' ) ),
			'premium'     => array( 'Premium listing (' . ltef_money( ltef_setting( 'event_premium' ) ) . ' a month)', 'checkbox', 'Pinned at the top of its week, labeled.' ),
			'tina'        => array( 'Tina’s own event', 'checkbox', 'Shows her avatar.' ),
			'submitted_by' => array( 'Listed by', 'text', 'The name of whoever sent it in. Shown on the event page.' ),
			'affiliation' => array( 'Their connection to it', 'select', 'Shown with their name.', array( '' => '—', 'organizer' => 'Organizer', 'venue' => 'The venue', 'vendor' => 'Vendor or performer', 'sharing' => 'Not involved, sharing it', 'other' => 'Other' ) ),
			'contact_phone' => array( 'Contact phone', 'tel', 'Private.', null, true ),
			'contact_email' => array( 'Contact email', 'email', 'Private.', null, true ),
		),
		'ltef_job'     => array(
			'business'    => array( 'Business', 'text', '' ),
			'area_text'   => array( 'Neighborhood', 'text', '' ),
			'job_kind'    => array( 'Kind of job', 'select', '', ltef_job_kinds() ),
			'job_kind2'   => array( 'Also hiring for', 'select', 'Optional. A second kind, like front and back of house.', array( '' => 'Nothing else' ) + ltef_job_kinds() ),
			'hours_type'  => array( 'Hours', 'select', 'Leave on “Not given” unless the business said.', array( '' => 'Not given', 'ft' => 'Full-time', 'pt' => 'Part-time', 'seasonal' => 'Seasonal' ) ),
			'pay'         => array( 'Pay', 'text', '' ),
			'how_to_apply' => array( 'How to apply', 'text', 'An email, a link, or “walk in Tuesday 2–4pm”.' ),
			'until'       => array( 'Listed until', 'date', 'Job posts are ' . ltef_money( ltef_setting( 'job_post' ) ) . ' a month.' ),
			'contact_phone' => array( 'Contact phone', 'tel', 'Private.', null, true ),
			'contact_email' => array( 'Contact email', 'email', 'Private.', null, true ),
		),
		'ltef_dish'    => array(
			'place'       => array( 'Place on the site', 'place', 'The card links to this page. Matched from the form when the name fits.' ),
			'business'    => array( 'Business, as sent', 'text', 'Shown when no place is picked.' ),
			'price_text'  => array( 'Price', 'text', 'Like $14. Optional.' ),
			'about'       => array( 'About it', 'textarea', 'One or two lines, in the business’s words. Up to 200 characters.' ),
			'photo'       => array( 'Photo', 'attachment', 'Their photo of the dish.' ),
			'until'       => array( 'Shown until', 'date', 'Set to 4 weeks from the day it goes up. Change it to end it early or give it longer.' ),
			'contact_phone' => array( 'Contact phone', 'tel', 'Private.', null, true ),
			'contact_email' => array( 'Contact email', 'email', 'Private.', null, true ),
		),
		'ltef_testimonial' => array(
			'quote'       => array( 'Their words', 'textarea', 'Shown as written. Shorten it if it’s long, but don’t change what they said.' ),
			'name'        => array( 'Name', 'text', '' ),
			'business'    => array( 'Business', 'text', '' ),
			'place'       => array( 'Their place on the site', 'place', 'Links the business name to its page. Left empty, it’s matched by the business name when it can be.' ),
			'role'        => array( 'Role', 'text', 'Optional. Owner, chef, organizer…' ),
			'worked'      => array( 'What they did with Tina', 'select', '', array( '' => '—' ) + ltef_testimonial_kinds() ),
			'contact_email' => array( 'Contact email', 'email', 'Private.', null, true ),
		),
		'ltef_special' => array(
			'place'       => array( 'Place on the site', 'place', 'The place running the special.' ),
			'deal'        => array( 'The deal, in a few words', 'text', 'Like: Buy one, get one pizza. Shown big on the card.' ),
			'details'     => array( 'Details', 'text', 'Optional. Price, hours, what’s included. Like: $17.95: unlimited salad, pasta, roasted chicken and fries.' ),
			'day_mon'     => array( 'Mondays', 'checkbox', '' ),
			'day_tue'     => array( 'Tuesdays', 'checkbox', '' ),
			'day_wed'     => array( 'Wednesdays', 'checkbox', '' ),
			'day_thu'     => array( 'Thursdays', 'checkbox', '' ),
			'day_fri'     => array( 'Fridays', 'checkbox', '' ),
			'day_sat'     => array( 'Saturdays', 'checkbox', '' ),
			'day_sun'     => array( 'Sundays', 'checkbox', '' ),
			'source'      => array( 'Where it comes from', 'select', 'Shown under the deal.', array( 'tina' => 'Tina’s post', 'owner' => 'The place told us', 'reader' => 'A reader, checked with the place' ) ),
			'source_url'  => array( 'Link to the post', 'url', 'Tina’s video that mentions the deal, or the place’s own post or menu.' ),
			'checked'     => array( 'Last confirmed', 'month', 'The month Tina posted it or the place confirmed it. Shown as “per Tina, Aug 2026”.' ),
		),
		'ltef_ad'      => array(
			'spot'        => array( 'Spot', 'select', '', array( 'home' => 'Home page, above Tina’s latest visits', 'home2' => 'Home page, under Tina’s latest visits', 'rail' => 'Place pages, beside the facts', 'feed' => 'Top of Explore, under the heading', 'guide' => 'Between stops on a guide', 'roulette' => 'Restaurant Roulette, under the wheel' ) ),
			'line'        => array( 'Their line, in the advertiser’s words', 'textarea', 'One per line, as they approved it. With more than one, each visit shows one at random.' ),
			'url'         => array( 'Link', 'url', 'The button: where they most want people to go.' ),
			'cta'         => array( 'Button text', 'text', 'Visit [business], See the offer…' ),
			'url2'        => array( 'Second link', 'url', 'Optional, like their website. A smaller link under the button.' ),
			'cta2'        => array( 'Second link text', 'text', 'Visit [their website]' ),
			'place'       => array( 'Their place on the site', 'place', 'Optional. The ad links to their page here and, if Tina has eaten there, says so and links her video.' ),
			'video'       => array( 'Tina’s video', 'url', 'Optional. Leave empty to use the video on their place page. Shown only when Tina has eaten there.' ),
			'start'       => array( 'Runs from', 'date', '' ),
			'end'         => array( 'Runs until', 'date', 'After this day the spot shows “Ad space open” again.' ),
		),
	);
	return apply_filters( 'ltef_fields', isset( $f[ $type ] ) ? $f[ $type ] : array(), $type );
}

add_action( 'init', 'ltef_register_meta', 20 );
function ltef_register_meta() {
	foreach ( array( 'ltef_place', 'ltef_woopon', 'ltef_event', 'ltef_job', 'ltef_ad', 'ltef_special', 'ltef_dish', 'ltef_testimonial' ) as $type ) {
		foreach ( ltef_fields( $type ) as $key => $def ) {
			$private = ! empty( $def[4] );
			$kind    = $def[1];
			register_post_meta(
				$type,
				'ltef_' . $key,
				array(
					'type'              => in_array( $kind, array( 'checkbox' ), true ) ? 'boolean' : ( in_array( $kind, array( 'place', 'attachment' ), true ) ? 'integer' : 'string' ),
					'single'            => true,
					'show_in_rest'      => ! $private,
					'sanitize_callback' => 'ltef_sanitize_' . ( in_array( $kind, array( 'checkbox', 'place', 'attachment', 'url', 'email', 'textarea' ), true ) ? $kind : 'text' ),
					'auth_callback'     => function () {
						return current_user_can( 'edit_posts' );
					},
				)
			);
		}
	}
}

function ltef_sanitize_text( $v ) { return sanitize_text_field( (string) $v ); }
function ltef_sanitize_textarea( $v ) { return sanitize_textarea_field( (string) $v ); }
function ltef_sanitize_url( $v ) { return esc_url_raw( (string) $v ); }
function ltef_sanitize_email( $v ) { return sanitize_email( (string) $v ); }
function ltef_sanitize_checkbox( $v ) { return (bool) $v; }
function ltef_sanitize_place( $v ) { return absint( $v ); }
function ltef_sanitize_attachment( $v ) { return absint( $v ); }

add_action( 'add_meta_boxes', 'ltef_meta_boxes' );
function ltef_meta_boxes() {
	$titles = array( 'ltef_place' => 'Place details', 'ltef_woopon' => 'The deal', 'ltef_event' => 'Event details', 'ltef_job' => 'Job details', 'ltef_ad' => 'The ad', 'ltef_special' => 'The weekly deal', 'ltef_dish' => 'The new dish', 'ltef_testimonial' => 'The testimonial' );
	foreach ( $titles as $type => $title ) {
		add_meta_box( 'ltef-fields', $title, 'ltef_render_meta_box', $type, 'normal', 'high' );
	}
}

function ltef_render_meta_box( $post ) {
	wp_nonce_field( 'ltef_save_fields', 'ltef_fields_nonce' );
	echo '<style>.ltef-fields .regular-text,.ltef-fields select,.ltef-fields textarea{max-width:100%;box-sizing:border-box}</style><div class="ltef-fields" style="display:grid;grid-template-columns:minmax(0,1fr);gap:14px;max-width:760px">';
	foreach ( ltef_fields( $post->post_type ) as $key => $def ) {
		list( $label, $kind ) = $def;
		$help  = isset( $def[2] ) ? $def[2] : '';
		$opts  = isset( $def[3] ) ? $def[3] : null;
		$id    = 'ltef_' . $key;
		$value = get_post_meta( $post->ID, $id, true );
		echo '<p style="margin:0">';
		if ( 'checkbox' === $kind ) {
			printf( '<label><input type="checkbox" name="%1$s" value="1" %2$s> <strong>%3$s</strong></label>', esc_attr( $id ), checked( (bool) $value, true, false ), esc_html( $label ) );
		} else {
			printf( '<label for="%1$s"><strong>%2$s</strong></label><br>', esc_attr( $id ), esc_html( $label ) );
			if ( 'select' === $kind ) {
				printf( '<select id="%1$s" name="%1$s">', esc_attr( $id ) );
				foreach ( $opts as $v => $t ) {
					printf( '<option value="%s" %s>%s</option>', esc_attr( $v ), selected( (string) $value, (string) $v, false ), esc_html( $t ) );
				}
				echo '</select>';
			} elseif ( 'textarea' === $kind ) {
				printf( '<textarea id="%1$s" name="%1$s" rows="%3$d" class="large-text">%2$s</textarea>', esc_attr( $id ), esc_textarea( $value ), 'menu_full' === $key ? 16 : 3 );
			} elseif ( 'place' === $kind ) {
				$places = get_posts( array( 'post_type' => 'ltef_place', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'post_status' => 'publish' ) );
				printf( '<select id="%1$s" name="%1$s"><option value="0">—</option>', esc_attr( $id ) );
				foreach ( $places as $p ) {
					printf( '<option value="%d" %s>%s</option>', $p->ID, selected( (int) $value, $p->ID, false ), esc_html( $p->post_title ) );
				}
				echo '</select>';
			} elseif ( 'attachment' === $kind ) {
				$url   = $value ? wp_get_attachment_url( (int) $value ) : '';
				$thumb = $value && wp_attachment_is_image( (int) $value ) ? wp_get_attachment_image_url( (int) $value, 'medium' ) : '';
				printf(
					'<span class="ltef-media" data-ltef-media>'
					. '<span class="ltef-media__show">%3$s</span>'
					. '<input type="hidden" id="%1$s" name="%1$s" value="%2$s">'
					. '<button type="button" class="button" data-ltef-media-pick>%4$s</button> '
					. '<button type="button" class="button-link" data-ltef-media-clear%5$s>Remove</button>'
					. '</span>',
					esc_attr( $id ),
					esc_attr( $value ),
					$url ? ( $thumb ? '<img src="' . esc_url( $thumb ) . '" alt="" style="display:block;max-width:220px;height:auto;margin:6px 0;border-radius:6px">' : '' ) . '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( basename( (string) $url ) ) . '</a><br>' : '',
					$value ? 'Change' : 'Choose or upload',
					$value ? '' : ' hidden'
				);
			} else {
				$type = 'month' === $kind ? 'month' : ( in_array( $kind, array( 'date', 'url', 'email', 'tel' ), true ) ? $kind : 'text' );
				printf( '<input type="%3$s" id="%1$s" name="%1$s" value="%2$s" class="regular-text">', esc_attr( $id ), esc_attr( $value ), esc_attr( $type ) );
			}
		}
		if ( $help ) {
			printf( '<br><span class="description">%s</span>', esc_html( $help ) );
		}
		echo '</p>';
	}
	echo '</div>';
}

add_action( 'save_post', 'ltef_save_meta', 10, 2 );
function ltef_save_meta( $post_id, $post ) {
	if ( ! isset( $_POST['ltef_fields_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ltef_fields_nonce'] ) ), 'ltef_save_fields' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	foreach ( ltef_fields( $post->post_type ) as $key => $def ) {
		$id = 'ltef_' . $key;
		if ( 'enhanced' === $key && function_exists( 'ltef_enhanced_sub_live' ) && ltef_enhanced_sub_live( $post_id ) ) {
			continue; // a paid subscription decides this; the Owners box shows it
		}
		if ( 'checkbox' === $def[1] ) {
			update_post_meta( $post_id, $id, ! empty( $_POST[ $id ] ) );
			continue;
		}
		if ( isset( $_POST[ $id ] ) ) {
			$raw = wp_unslash( $_POST[ $id ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by the registered callback.
			update_post_meta( $post_id, $id, $raw );
		}
	}
}

/** Attachment fields (event flyer, Woo-pon flyer, dish photo) pick from the media library instead of taking an ID. */
add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		$screen = get_current_screen();
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! $screen || ! in_array( 'attachment', wp_list_pluck( ltef_fields( $screen->post_type ), 1 ), true ) ) {
			return;
		}
		wp_enqueue_media();
		wp_add_inline_script(
			'media-editor',
			'document.addEventListener("click",function(e){var pick=e.target.closest("[data-ltef-media-pick]"),clear=e.target.closest("[data-ltef-media-clear]");if(!pick&&!clear){return;}var box=e.target.closest("[data-ltef-media]"),input=box.querySelector("input[type=hidden]"),show=box.querySelector(".ltef-media__show"),rm=box.querySelector("[data-ltef-media-clear]"),btn=box.querySelector("[data-ltef-media-pick]");e.preventDefault();'
			. 'if(clear){input.value="";show.innerHTML="";rm.hidden=true;btn.textContent="Choose or upload";btn.focus();return;}'
			. 'var f=wp.media({title:"Choose a file",button:{text:"Use this file"},library:{type:["image","application/pdf"]},multiple:false});'
			. 'f.on("select",function(){var a=f.state().get("selection").first().toJSON(),t=a.sizes&&(a.sizes.medium||a.sizes.full);input.value=a.id;show.innerHTML="";if(t){var i=document.createElement("img");i.src=t.url;i.alt="";i.style.cssText="display:block;max-width:220px;height:auto;margin:6px 0;border-radius:6px";show.appendChild(i);}var l=document.createElement("a");l.href=a.url;l.target="_blank";l.rel="noopener";l.textContent=a.filename;show.appendChild(l);show.appendChild(document.createElement("br"));rm.hidden=false;btn.textContent="Change";btn.focus();});f.open();});'
		);
	}
);
