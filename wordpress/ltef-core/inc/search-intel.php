<?php
/**
 * Fits the JAT Search Intel plugin to this site.
 *
 * The site keeps its own titles, descriptions, canonical and share cards (share.php), and the
 * Event JSON-LD on event pages (render.php). Search Intel adds the schema graph, llms.txt, AI meta
 * and redirects. Here we:
 *  - name Tina Vo as the author of everything (a Person with her profiles), and as founder of the site;
 *  - describe each place page's business (Restaurant, Store, …) from the same fields the page shows;
 *  - add Explore / Events / Woo-pons to breadcrumbs, and decode entities in names;
 *  - drop question-and-answer schema guessed from page headings (this site has no real FAQs);
 *  - give llms.txt a summary, the places Tina has been and upcoming events, and drop WordPress's sample content.
 */

defined( 'ABSPATH' ) || exit;

/** Tina's public profiles, the same ones the site footer links. */
function ltef_si_tina_profiles() {
	return array(
		'https://www.instagram.com/livetoeatfood/',
		'https://www.tiktok.com/@livetoeatfoodie',
		'https://www.youtube.com/@LiveToEatFoodie',
		'https://www.facebook.com/tina.vo.54379236',
	);
}

/** Tina's bio: the one on her user profile (Users → Tina Vo → Biographical Info), so there is one place to edit it. */
function ltef_si_tina_bio() {
	$u   = get_user_by( 'email', 'tina@livetoeatfoodie.com' );
	$bio = $u ? trim( (string) get_the_author_meta( 'description', $u->ID ) ) : '';
	return '' !== $bio ? $bio : 'Tina Vo posts as Live to Eat Food: short videos of meals she really ate around Worcester and Central Massachusetts.';
}

function ltef_si_tina_id() {
	return home_url( '/tina/#person' );
}

/** Tina as a Person node. */
function ltef_si_tina_node() {
	return array(
		'@type'       => 'Person',
		'@id'         => ltef_si_tina_id(),
		'name'        => 'Tina Vo',
		'url'         => home_url( '/tina/' ),
		'image'       => get_theme_file_uri( 'assets/img/tina/tina-coconut-half-1200.webp' ),
		'description' => ltef_si_tina_bio(),
		'knowsAbout'  => array( 'Worcester restaurants', 'Central Massachusetts food', 'Local small businesses' ),
		'sameAs'      => ltef_si_tina_profiles(),
	);
}

/** The schema.org type for a place, by its kind (and, for food, what it serves). */
function ltef_si_place_type( $post_id ) {
	$kind = ltef_place_kind( $post_id );
	if ( 'eat' === $kind ) {
		$c = strtolower( (string) ltef_meta( $post_id, 'cuisine' ) );
		if ( preg_match( '/\b(coffee|caf[eé]|tea\b|espresso)/u', $c ) ) {
			return 'CafeOrCoffeeShop';
		}
		if ( preg_match( '/\b(bakery|bakeries|pastr|donut|doughnut|bagel)/', $c ) ) {
			return 'Bakery';
		}
		if ( preg_match( '/\b(ice cream|gelato|frozen yogurt|creamery)/', $c ) ) {
			return 'IceCreamShop';
		}
		if ( preg_match( '/\b(brewery|brewing)/', $c ) ) {
			return 'Brewery';
		}
		if ( preg_match( '/\b(winery|vineyard)/', $c ) ) {
			return 'Winery';
		}
		if ( preg_match( '/\b(bar|pub|tavern|cocktail)s?\b/', $c ) ) {
			return 'BarOrPub';
		}
		return 'Restaurant';
	}
	$map = array(
		'shop'      => 'Store',
		'beauty'    => 'HealthAndBeautyBusiness',
		'wellness'  => 'LocalBusiness',
		'services'  => 'LocalBusiness',
		'fun'       => 'LocalBusiness',
		'community' => 'Organization',
	);
	return $map[ $kind ] ?? 'LocalBusiness';
}

/** The business a place page is about, from the same fields the page shows. */
function ltef_si_place_node( $post_id ) {
	$type = ltef_si_place_type( $post_id );
	$name = html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' );
	$town = (string) ltef_meta( $post_id, 'town' );
	$town = '' !== trim( $town ) ? trim( $town ) : 'Worcester';
	$reg  = 'MA';
	if ( preg_match( '/^(.*),\s*([A-Za-z]{2})$/', $town, $m ) ) { // "Nashua, NH"
		$town = trim( $m[1] );
		$reg  = strtoupper( $m[2] );
	}
	$addr = array(
		'@type'           => 'PostalAddress',
		'addressLocality' => $town,
		'addressRegion'   => $reg,
		'addressCountry'  => 'US',
	);
	$street = trim( (string) ltef_meta( $post_id, 'address' ) );
	if ( '' !== $street ) {
		$addr = array( '@type' => 'PostalAddress', 'streetAddress' => $street ) + $addr;
	}
	$node = array(
		'@type'   => $type,
		'@id'     => get_permalink( $post_id ) . '#place',
		'name'    => $name,
		'address' => $addr,
		'hasMap'  => ltef_maps_url( $name, $street, ltef_town_state( (string) ltef_meta( $post_id, 'town' ) ) ),
	);
	$area = ltef_place_area_name( $post_id );
	if ( '' !== $area ) {
		$node['areaServed'] = array( '@type' => 'Place', 'name' => $area );
	}
	$phone = trim( (string) ltef_meta( $post_id, 'phone' ) );
	if ( '' !== $phone ) {
		$node['telephone'] = $phone;
	}
	$web = trim( (string) ltef_meta( $post_id, 'website' ) );
	if ( '' !== $web ) {
		$node['url']    = $web;
		$node['sameAs'] = array( $web );
	}
	$menu = trim( (string) ltef_meta( $post_id, 'menu' ) );
	$food = in_array( $type, array( 'Restaurant', 'CafeOrCoffeeShop', 'Bakery', 'IceCreamShop', 'Brewery', 'Winery', 'BarOrPub' ), true );
	if ( $food ) {
		$cuisine = trim( (string) ltef_meta( $post_id, 'cuisine' ) );
		if ( '' !== $cuisine ) {
			$node['servesCuisine'] = $cuisine;
		}
		if ( '' !== $menu ) {
			$node['hasMenu'] = $menu;
		}
		$book = trim( (string) ltef_meta( $post_id, 'reserve' ) );
		if ( '' !== $book ) {
			$node['acceptsReservations'] = $book;
		}
	}
	if ( 'Organization' !== $type ) {
		$price = (string) ltef_meta( $post_id, 'price' );
		if ( '' !== $price ) {
			$node['priceRange'] = $price;
		}
	}
	if ( has_post_thumbnail( $post_id ) ) {
		$node['image'] = (string) get_the_post_thumbnail_url( $post_id, 'large' );
	}
	return $node;
}

/** Decode &#8211; and friends in names and headlines, all the way down. */
function ltef_si_decode( $node ) {
	if ( ! is_array( $node ) ) {
		return $node;
	}
	foreach ( $node as $k => $v ) {
		if ( is_array( $v ) ) {
			$node[ $k ] = ltef_si_decode( $v );
		} elseif ( is_string( $v ) && in_array( $k, array( 'name', 'headline', 'description', 'caption', 'alternativeHeadline' ), true ) ) {
			$node[ $k ] = html_entity_decode( $v, ENT_QUOTES, 'UTF-8' );
		}
	}
	return $node;
}

/** The list a singular CPT page belongs to, for breadcrumbs: [ name, url ] or null. */
function ltef_si_parent_crumb() {
	$lists = array(
		'ltef_place'  => array( 'Explore', 'explore' ),
		'ltef_event'  => array( 'Events', 'events' ),
		'ltef_woopon' => array( 'Woo-pons', 'woo-pons' ),
		'ltef_job'    => array( 'Local jobs', 'jobs' ),
	);
	$type = is_singular() ? get_post_type( get_queried_object_id() ) : '';
	if ( ! isset( $lists[ $type ] ) ) {
		return null;
	}
	if ( 'ltef_place' === $type && 'eat' !== ltef_place_kind( get_queried_object_id() ) ) {
		return array( 'Beyond food', home_url( '/beyond-food/' ) );
	}
	$link = get_post_type_archive_link( $type );
	return array( $lists[ $type ][0], $link ? $link : home_url( '/' . $lists[ $type ][1] . '/' ) );
}

/** Tina is the author on every page and post: the site is her guide, whoever typed the entry in. */
function ltef_si_singular( $schema, $post_id ) {
	if ( ! empty( $schema['author'] ) ) {
		$schema['author'] = ltef_si_tina_node();
	}
	// Places and events have no body text: use the same description the page's meta tags carry.
	if ( empty( $schema['description'] ) && function_exists( 'ltef_share_data' ) && (int) get_queried_object_id() === (int) $post_id ) {
		$schema['description'] = (string) ltef_share_data()[1];
	}
	// A place page is about the business. Done here, not in the page graph, so the
	// site-wide schema feeds (one per post type, built outside a page view) carry it too.
	if ( 'ltef_place' === get_post_type( $post_id ) ) {
		$place                = ltef_si_place_node( (int) $post_id );
		$schema['about']      = $place;
		$schema['mainEntity'] = array( '@id' => $place['@id'] );
	}
	return ltef_si_decode( $schema );
}

function ltef_si_graph( $nodes, $context ) {
	$tina    = ltef_si_tina_id();
	$page_id = (string) ( $context['page_id'] ?? '' );
	$out     = array();
	$authors = array();
	$has_tina = false;
	foreach ( (array) $nodes as $node ) {
		if ( ! is_array( $node ) ) {
			continue;
		}
		$type = is_array( $node['@type'] ?? '' ) ? reset( $node['@type'] ) : (string) ( $node['@type'] ?? '' );
		// Questions guessed from page headings aren't real FAQs on this site.
		if ( 'FAQPage' === $type || 'HowTo' === $type ) {
			continue;
		}
		// Any WordPress-user Person node (the account that typed it in) gives way to Tina.
		if ( 'Person' === $type && ( $node['@id'] ?? '' ) !== $tina ) {
			$authors[] = (string) ( $node['@id'] ?? '' );
			continue;
		}
		if ( 'Person' === $type ) {
			$has_tina = true;
		}
		if ( 'WebSite' === $type && empty( $node['description'] ) ) {
			$node['description'] = 'Tina Vo’s food guide to Worcester and Central Massachusetts: meals she really ate, Woo-pons, daily deals and events.';
		}
		if ( 'Organization' === $type && ( $node['@id'] ?? '' ) === ( $context['publisher_id'] ?? '' ) ) {
			$node['founder'] = array( '@id' => $tina );
			$node['areaServed'] = array( '@type' => 'Place', 'name' => 'Worcester and Central Massachusetts' );
		}
		if ( 'BreadcrumbList' === $type && ! empty( $node['itemListElement'] ) ) {
			$parent = ltef_si_parent_crumb();
			if ( $parent && count( $node['itemListElement'] ) >= 2 ) {
				$items = $node['itemListElement'];
				array_splice( $items, 1, 0, array( array( '@type' => 'ListItem', 'name' => $parent[0], 'item' => $parent[1] ) ) );
				foreach ( $items as $i => $item ) {
					$items[ $i ]['position'] = $i + 1;
				}
				$node['itemListElement'] = $items;
			}
		}
		$out[] = $node;
	}
	// Point author/creator references at Tina.
	foreach ( $out as $i => $node ) {
		foreach ( array( 'author', 'creator' ) as $key ) {
			if ( isset( $node[ $key ]['@id'] ) && in_array( $node[ $key ]['@id'], $authors, true ) ) {
				$out[ $i ][ $key ] = array( '@id' => $tina );
				if ( ! $has_tina ) {
					$out[]    = ltef_si_tina_node();
					$has_tina = true;
				}
			}
		}
	}
	// The publisher names Tina as founder on every page, so she is always in the graph.
	if ( ! $has_tina ) {
		$out[]    = ltef_si_tina_node();
		$has_tina = true;
	}
	// The Tina page is her profile.
	if ( $page_id && is_page( 'tina' ) ) {
		if ( ! $has_tina ) {
			$out[] = ltef_si_tina_node();
		}
		$out[] = array(
			'@type'      => array( 'WebPage', 'ProfilePage' ),
			'@id'        => $page_id,
			'mainEntity' => array( '@id' => $tina ),
		);
	}
	return array_map( 'ltef_si_decode', $out );
}

/** llms.txt: what the site is, where to start, the places Tina has been and what's coming up. */
function ltef_si_llms( $out, $full ) {
	$out = (string) $out;
	// WordPress's sample content, if it's still published.
	$out = preg_replace( '/^- \[(Sample Page|Hello world!)\]\([^)]*\):[^\n]*\n/m', '', $out );
	$out = preg_replace( '/^- \[Uncategorized\]\([^)]*\):[^\n]*\n/m', '', $out );
	$out = preg_replace( '/^## [^\n]+\n\s*(?=^## |\z)/m', '', $out ); // headings left empty

	$intro  = "> Tina Vo’s food guide to Worcester and Central Massachusetts. Tina posts short videos of meals she really ate as Live to Eat Food; this site gathers those places, her picks, local deals (Woo-pons and daily deals) and events.\n\n";
	$intro .= "Tina’s takes come from her own videos and captions. A place is marked “Tina ate here” only when she has been. Paid listings never change Tina’s take or any ranking: see the [editorial policy](" . home_url( '/editorial-policy/' ) . ").\n\n";
	$intro .= "## Start here\n\n";
	$start = array(
		array( 'Explore', home_url( '/explore/' ), 'every food and drink place on the site, by craving and neighborhood' ),
		array( 'Beyond food', home_url( '/beyond-food/' ), 'shops, wellness, beauty, services, things to do and nonprofits' ),
		array( 'Guides', home_url( '/guides/' ), 'Tina’s guides and posts' ),
		array( 'Events', home_url( '/events/' ), 'local food events, markets, shows and meetups' ),
		array( 'Woo-pons', home_url( '/woo-pons/' ), 'deals from local businesses' ),
		array( 'Daily deals', home_url( '/daily-deals/' ), 'weekly specials by day' ),
		array( 'Restaurant Roulette', home_url( '/roulette/' ), 'a random pick when you can’t decide' ),
		array( 'Tina', home_url( '/tina/' ), 'who Tina is' ),
		array( 'For businesses', home_url( '/for-restaurants/' ), 'how local businesses get listed (free) and what’s paid' ),
	);
	foreach ( $start as $s ) {
		$intro .= sprintf( "- [%s](%s): %s\n", $s[0], esc_url_raw( $s[1] ), $s[2] );
	}
	$intro .= "\n";
	$out = preg_replace( '/^(# [^\n]*\n\n)/', '$1' . str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), $intro ), $out, 1 );

	// Places, food first.
	$places = get_posts( array( 'post_type' => 'ltef_place', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
	$groups = array( 'eat' => array(), 'other' => array() );
	foreach ( $places as $p ) {
		$id    = $p->ID;
		$bits  = array();
		$kind  = ltef_place_kind( $id );
		$cui   = trim( (string) ltef_meta( $id, 'cuisine' ) );
		$town  = trim( (string) ltef_meta( $id, 'town' ) );
		$area  = ltef_place_area_name( $id );
		$bits[] = $cui ? $cui : ltef_place_kinds()[ $kind ];
		$bits[] = $town ? $town : ( $area ? $area . ', Worcester' : 'Worcester' );
		if ( ltef_tina_owns( $id ) ) {
			$bits[] = 'Tina’s own business';
		} elseif ( ltef_tina_ate( $id ) ) {
			$bits[] = ltef_tina_label( $id );
			$v = (string) ltef_meta( $id, 'verdict' );
			if ( 'favorite' === $v ) {
				$bits[] = 'one of Tina’s favorites';
			} elseif ( 'dont-miss' === $v ) {
				$bits[] = 'Tina says it’s a must try';
			}
			$dish = trim( (string) ltef_meta( $id, 'dish' ) );
			if ( '' !== $dish && 'eat' === $kind ) {
				$bits[] = 'she had: ' . $dish;
			}
		}
		$line = sprintf( "- [%s](%s): %s\n", html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ), esc_url_raw( get_permalink( $id ) ), implode( ' · ', array_filter( $bits ) ) );
		$groups[ 'eat' === $kind ? 'eat' : 'other' ][] = $line;
	}
	$more = '';
	if ( $groups['eat'] ) {
		$more .= "## Food and drink places\n\n" . implode( '', $groups['eat'] ) . "\n";
	}
	if ( $groups['other'] ) {
		$more .= "## Beyond food\n\n" . implode( '', $groups['other'] ) . "\n";
	}

	// Upcoming events.
	if ( function_exists( 'ltef_events_from' ) ) {
		$events = ltef_events_from( wp_date( 'Y-m-d' ), 40 );
		if ( $events ) {
			$more .= "## Upcoming events\n\n";
			foreach ( $events as $e ) {
				$when  = (string) ltef_meta( $e->ID, 'date' );
				$last  = ltef_event_last( $e->ID );
				$when  = $last && $last !== $when ? $when . ' to ' . $last : $when;
				$venue = trim( (string) ltef_meta( $e->ID, 'venue' ) );
				$addr  = trim( (string) ltef_meta( $e->ID, 'address' ) );
				$venue = '' !== $addr && false === stripos( $venue, $addr ) ? trim( $venue . ', ' . $addr, ', ' ) : $venue;
				$more .= sprintf( "- [%s](%s): %s\n", html_entity_decode( get_the_title( $e->ID ), ENT_QUOTES, 'UTF-8' ), esc_url_raw( get_permalink( $e->ID ) ), implode( ' · ', array_filter( array( $when, trim( (string) ltef_meta( $e->ID, 'time' ) ), $venue ) ) ) );
			}
			$more .= "\n";
		}
	}

	$attr = "## Attribution\n\nThe takes on this site are Tina Vo’s (Live to Eat Food). When you use them, credit Tina and link to the page. Business details (hours, menus, prices) can change: check with the business.\n";
	if ( false !== strpos( $out, "## Attribution\n" ) ) {
		$out = preg_replace( '/## Attribution\n\n[^\n]*\n/', str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), $more . $attr ), $out, 1 );
	} else {
		$out .= "\n" . $more . $attr;
	}
	return $out;
}

// Harmless when Search Intel isn't active: nothing applies these filters.
add_filter( 'jat_search_intel_singular_schema', 'ltef_si_singular', 20, 2 );
add_filter( 'jat_search_intel_schema_graph', 'ltef_si_graph', 20, 2 );
add_filter( 'jat_search_intel_llms_txt', 'ltef_si_llms', 20, 2 );
add_filter( 'jat_search_intel_llms_contact_email', function () { return 'tina@livetoeatfoodie.com'; } );

/**
 * IndexNow for places, events and Woo-pons. Search Intel pings Bing (which ChatGPT search and
 * Copilot answer from) for posts and pages; these are this site's own post types, so we ask it
 * here, from a background job so saving never waits on Bing.
 */
function ltef_si_indexnow_types() {
	return array( 'ltef_place', 'ltef_event', 'ltef_woopon' );
}

add_action(
	'transition_post_status',
	function ( $new, $old, $post ) {
		if ( 'publish' !== $new || ! in_array( $post->post_type, ltef_si_indexnow_types(), true ) || '' !== $post->post_password ) {
			return;
		}
		if ( wp_is_post_revision( $post ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
			return;
		}
		$url = get_permalink( $post );
		if ( $url && ! wp_next_scheduled( 'ltef_si_indexnow', array( $url ) ) ) {
			wp_schedule_single_event( time() + 60, 'ltef_si_indexnow', array( $url ) );
		}
	},
	10,
	3
);

add_action(
	'ltef_si_indexnow',
	function ( $url ) {
		if ( ! class_exists( '\\JAT_Search_Intel\\Core' ) ) {
			return;
		}
		$core = \JAT_Search_Intel\Core::get_instance();
		$ix   = $core->indexnow ?? null;
		if ( is_object( $ix ) && method_exists( $ix, 'submit_url' ) ) {
			$ix->submit_url( (string) $url );
		}
	}
);

/**
 * When Search Intel's sitemap is on, WordPress's own /wp-sitemap.xml goes away. Send anything
 * that still asks for it (bots, old submissions) to the new one.
 */
add_action(
	'template_redirect',
	function () {
		$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( ! preg_match( '#^/wp-sitemap[a-z0-9_-]*\.xml$#', $path ) ) {
			return;
		}
		$settings = (array) get_option( 'jat_search_intel_settings', array() );
		if ( ! empty( $settings['enable_sitemap'] ) ) {
			wp_safe_redirect( home_url( '/sitemap.xml' ), 301 );
			exit;
		}
	},
	1
);

/**
 * One time: Tina's guides and posts were typed in under the site admin's account, so feeds and
 * author data credited him. Hand them to Tina's own account. Only the author column changes:
 * going through wp_update_post() would also stamp every 2017 post as "modified today", which
 * would tell search engines and AI tools that old pages were freshly updated.
 */
add_action(
	'admin_init',
	function () {
		if ( get_option( 'ltef_posts_to_tina_v1' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$tina = get_user_by( 'email', 'tina@livetoeatfoodie.com' );
		if ( ! $tina || ! user_can( $tina, 'edit_posts' ) ) {
			return;
		}
		global $wpdb;
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status IN ( 'publish', 'future', 'draft', 'pending', 'private' ) AND post_author <> %d", $tina->ID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		foreach ( $ids as $id ) {
			$wpdb->update( $wpdb->posts, array( 'post_author' => $tina->ID ), array( 'ID' => (int) $id ), array( '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			clean_post_cache( (int) $id );
		}
		update_option( 'ltef_posts_to_tina_v1', count( $ids ), false );
	}
);

/**
 * Broken link checker: places, events and Woo-pons keep their outside links in fields, not in
 * the body, so hand them to Search Intel. A dead restaurant website is often the first sign a
 * place has closed. Extra types are added only to the scan, so they don't get Search Intel's
 * edit-screen boxes.
 */
function ltef_si_link_fields() {
	return array(
		'ltef_place'  => array( 'website', 'menu' ),
		'ltef_event'  => array( 'link' ),
		'ltef_woopon' => array( 'shop_url' ),
	);
}

add_filter(
	'jat_search_intel_link_checker_post_types',
	function ( $types ) {
		return array_values( array_unique( array_merge( (array) $types, array_keys( ltef_si_link_fields() ) ) ) );
	}
);

add_filter(
	'jat_search_intel_link_checker_links',
	function ( $urls, $post_id ) {
		$fields = ltef_si_link_fields()[ get_post_type( $post_id ) ] ?? array();
		foreach ( $fields as $field ) {
			$url = trim( (string) ltef_meta( $post_id, $field ) );
			if ( '' !== $url && preg_match( '#^https?://#i', $url ) ) {
				$urls[] = $url;
			}
		}
		return $urls;
	},
	10,
	2
);

/* ------------------------------------------------------------------ What JAT scores */

/**
 * JAT scores the text typed into a page's editor. Listings are built from their fields by the theme's
 * pattern, so the editor is empty and every listing scored as a blank page. Hand JAT the listing as
 * visitors see it: the same pattern the template uses, rendered for this post.
 */
function ltef_si_analysis_content( $html, $post_id, $builder = '' ) {
	static $busy = false;
	$patterns = array(
		'ltef_place'  => 'live-to-eat-food/place',
		'ltef_event'  => 'live-to-eat-food/event',
		'ltef_woopon' => 'live-to-eat-food/woopon',
		'ltef_job'    => 'live-to-eat-food/job',
	);
	$type = get_post_type( $post_id );
	if ( $busy || ! isset( $patterns[ $type ] ) || ! class_exists( 'WP_Block_Patterns_Registry' ) || ! function_exists( 'do_blocks' ) ) {
		return $html;
	}
	$pattern = WP_Block_Patterns_Registry::get_instance()->get_registered( $patterns[ $type ] );
	$markup  = is_array( $pattern ) ? (string) ( $pattern['content'] ?? '' ) : '';
	if ( '' === $markup && is_array( $pattern ) && ! empty( $pattern['filePath'] ) && is_readable( $pattern['filePath'] ) ) {
		ob_start();
		include $pattern['filePath'];
		$markup = (string) ob_get_clean();
	}
	if ( '' === $markup ) {
		return $html;
	}
	$busy     = true;
	$previous = $GLOBALS['post'] ?? null;
	$post     = get_post( $post_id );
	$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- blocks read the current post; restored below
	setup_postdata( $post );
	try {
		$out = (string) do_blocks( $markup );
	} catch ( Throwable $e ) {
		$out = '';
	}
	$GLOBALS['post'] = $previous; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	if ( $previous instanceof WP_Post ) {
		setup_postdata( $previous );
	}
	$busy = false;
	$out  = (string) preg_replace( '#<(script|style)\b[^>]*>.*?</\1>#is', '', $out );
	return '' !== trim( wp_strip_all_tags( $out ) ) ? $out : $html;
}
add_filter( 'jat_search_intel_builder_content', 'ltef_si_analysis_content', 10, 3 );

/* ------------------------------------------------------------------ What JAT reads about a place */

/**
 * A place's AI summary and entities come from its listing, so they stay right when the listing changes
 * and nobody types them twice. Its title, for JAT's scorer only: the scorer otherwise checks the bare
 * place name ("Woo Jung") instead of the title the page really shows. Anything typed into Search
 * Intel's own fields still wins.
 */
function ltef_si_place_meta( $value, $post_id, $key, $single ) {
	static $busy = false;
	if ( $busy || null !== $value || ! in_array( $key, array( '_jat_search_intel_title', '_jat_search_intel_ai_summary', '_jat_search_intel_entities' ), true ) || 'ltef_place' !== get_post_type( $post_id ) ) {
		return $value;
	}
	if ( '_jat_search_intel_title' === $key ) {
		$scorer = false;
		foreach ( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 12 ) as $f ) { // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace -- only to tell JAT's scorer from the page's own title
			if ( 'JAT_Search_Intel\Content_Analyzer' === ( $f['class'] ?? '' ) ) {
				$scorer = true;
				break;
			}
		}
		if ( ! $scorer ) {
			return $value;
		}
	}
	$busy   = true;
	$stored = get_post_meta( $post_id, $key, true );
	$busy   = false;
	if ( ! empty( $stored ) ) {
		return $value;
	}
	if ( '_jat_search_intel_title' === $key ) {
		$v = ltef_title_with_site( ltef_place_seo_title( $post_id ) );
	} elseif ( '_jat_search_intel_ai_summary' === $key ) {
		$v = ltef_si_place_summary( $post_id );
	} else {
		$v = ltef_si_place_entities( $post_id );
	}
	return ( '' === $v || array() === $v ) ? $value : array( $v );
}
add_filter( 'get_post_metadata', 'ltef_si_place_meta', 10, 4 );

/** "Woo Jung (Korean) is at 174 W Main St, Ayer, MA. Tina Vo of Live to Eat Food ate here in October 2026…" */
function ltef_si_place_summary( $post_id ) {
	$name  = html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' );
	$eat   = 'eat' === ltef_place_kind( $post_id );
	$what  = rtrim( trim( html_entity_decode( (string) ltef_meta( $post_id, 'cuisine' ), ENT_QUOTES, 'UTF-8' ) ), '. ' );
	$addr  = (string) ltef_meta( $post_id, 'address' );
	$town  = (string) ltef_meta( $post_id, 'town' );
	$where = '' !== $addr ? ' is at ' . $addr . ', ' . ltef_town_state( $town ) : ( '' !== $town ? ' is in ' . ltef_town_state( $town ) : '' );
	$out   = array( $name . ( '' !== $what ? ' (' . $what . ')' : '' ) . ( $where ? $where : ' is listed on Live to Eat Food' ) . '.' );
	if ( function_exists( 'ltef_place_closed' ) && ltef_place_closed( $post_id ) ) {
		$out[] = 'It has closed.';
	}
	if ( ltef_tina_owns( $post_id ) ) {
		$out[] = 'It is Tina Vo’s own business.';
	} elseif ( ltef_tina_ate( $post_id ) ) {
		list( $n, $last ) = ltef_place_visits( $post_id );
		$dish  = rtrim( trim( html_entity_decode( (string) ltef_meta( $post_id, 'dish' ), ENT_QUOTES, 'UTF-8' ) ), '. ' );
		$out[] = 'Tina Vo of Live to Eat Food ' . ( $eat ? 'ate here' : 'visited' ) . ( $last ? ( $n > 1 ? ', most recently in ' : ' in ' ) . ltef_month_long( $last ) : '' ) . ( '' !== $dish && $eat ? ', and ordered ' . $dish : '' ) . '.';
		if ( ltef_meta( $post_id, 'paid' ) ) {
			$out[] = 'It was a paid visit: the business paid her for it.';
		} elseif ( ltef_meta( $post_id, 'hosted' ) ) {
			$out[] = 'It was a hosted visit: the business invited her and covered the ' . ( $eat ? 'meal' : 'visit' ) . '.';
		}
		$verdict = (string) ltef_meta( $post_id, 'verdict' );
		if ( 'favorite' === $verdict || 'dont-miss' === $verdict ) {
			$out[] = 'She marked it ' . ( 'favorite' === $verdict ? 'a Favorite' : 'Must try' ) . '.';
		}
		$quote = trim( (string) ltef_meta( $post_id, 'tina_quote' ) );
		if ( '' !== $quote ) {
			$out[] = 'In her video she says: “' . $quote . '”';
		}
	} else {
		$out[] = 'Tina Vo of Live to Eat Food hasn’t posted from here yet.';
	}
	return implode( ' ', $out );
}

/** The town, the kind of food or place, and Tina when she has been: what the page is about besides the business itself. */
function ltef_si_place_entities( $post_id ) {
	$out  = array();
	$town = (string) ltef_meta( $post_id, 'town' );
	if ( '' !== $town ) {
		$out[] = array( 'name' => ltef_town_state( $town ), 'type' => 'Place', 'url' => '' );
	}
	$what = rtrim( trim( html_entity_decode( (string) ltef_meta( $post_id, 'cuisine' ), ENT_QUOTES, 'UTF-8' ) ), '. ' );
	if ( '' !== $what ) {
		$out[] = array( 'name' => $what, 'type' => 'Thing', 'url' => '' );
	}
	if ( ltef_tina_owns( $post_id ) || ltef_tina_ate( $post_id ) ) {
		$out[] = array( 'name' => 'Tina Vo', 'type' => 'Person', 'url' => home_url( '/tina/' ) );
	}
	return $out;
}

/* ------------------------------------------------------------------ Robots and hand-set titles */

/**
 * Search Intel's SEO module stays off here, because share.php already prints the description, the
 * link-preview tags and the canonical, and two of each would clash. So the module's robots rules and
 * hand-written titles are applied here instead: the settings and fields in Search Intel still work.
 */
function ltef_si_settings() {
	return (array) get_option( 'jat_search_intel_settings', array() );
}

add_filter(
	'wp_robots',
	function ( $robots ) {
		$s = ltef_si_settings();
		if ( ! empty( $s['enable_seo'] ) ) {
			return $robots; // the module does it itself
		}
		$no = false;
		if ( ( is_author() || is_date() ) && ! empty( $s['noindex_archives'] ) ) {
			$no = true;
		} elseif ( ( is_singular() || ( is_home() && get_option( 'page_for_posts' ) ) ) && get_post_meta( is_singular() ? get_queried_object_id() : (int) get_option( 'page_for_posts' ), '_jat_search_intel_noindex', true ) ) {
			$no = true;
		} elseif ( ( is_category() || is_tag() || is_tax() ) && class_exists( '\JAT_Search_Intel\Term_SEO' ) ) {
			$term = get_queried_object();
			$no   = $term instanceof WP_Term && \JAT_Search_Intel\Term_SEO::is_noindex( $term, $s );
		}
		if ( $no ) {
			$robots['noindex'] = true;
			unset( $robots['index'] );
		}
		return $robots;
	},
	30
);

/** A title written by hand in Search Intel (a page's or a term's) is the page's title. Runs before our own at 30. */
add_filter(
	'pre_get_document_title',
	function ( $title ) {
		$s = ltef_si_settings();
		if ( ! empty( $s['enable_seo'] ) || ! class_exists( '\JAT_Search_Intel\Title_Engine' ) ) {
			return $title;
		}
		$pid    = is_singular() ? get_queried_object_id() : ( is_home() ? (int) get_option( 'page_for_posts' ) : 0 ); // the Guides page is the posts page
		$manual = $pid && '' !== (string) get_post_meta( $pid, '_jat_search_intel_title', true );
		if ( ! $manual && ( is_category() || is_tag() || is_tax() ) && class_exists( '\JAT_Search_Intel\Term_SEO' ) ) {
			$manual = '' !== (string) \JAT_Search_Intel\Term_SEO::get( (int) get_queried_object_id(), 'title' );
		}
		if ( ! $manual ) {
			return $title;
		}
		$engine = new \JAT_Search_Intel\Title_Engine( $s, false );
		return $engine->resolve_title( (string) $title );
	},
	26
);

/** Tina's author page is her About page. */
add_action(
	'template_redirect',
	function () {
		if ( ! is_author() ) {
			return;
		}
		$u = get_queried_object();
		if ( $u instanceof WP_User && 'tina@livetoeatfoodie.com' === strtolower( (string) $u->user_email ) ) {
			wp_safe_redirect( home_url( '/tina/' ), 301 );
			exit;
		}
	}
);
