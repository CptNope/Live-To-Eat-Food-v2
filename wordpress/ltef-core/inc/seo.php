<?php
/**
 * Search, answer and AI engines.
 *
 *  - Tina's videos as VideoObjects on their place pages, with the date each went up (read from the
 *    video's own TikTok or Instagram ID), her caption as written, and the thumbnail we keep. Plus a
 *    video sitemap at /video-sitemap.xml, listed in robots.txt.
 *  - Titles that say what and where a place is: "Nuovo – Mediterranean in Worcester, MA".
 *  - Neighborhood and craving pages as guides: the places Tina ate at as cards, newest first, then
 *    the ones she hasn't tried, with a line of plain counts at the top and an ItemList in the schema.
 *
 * Nothing here writes words for Tina: captions are hers, everything else is facts from the listings.
 */

defined( 'ABSPATH' ) || exit;

/* ------------------------------------------------------------------ Videos */

/**
 * When a video went up, from its own ID, as an ISO 8601 time; '' when no link says.
 * TikTok IDs start with the Unix time they were made; Instagram IDs with milliseconds since 2011-08-24.
 */
function ltef_video_posted( $urls ) {
	foreach ( (array) $urls as $u ) {
		$u  = (string) $u;
		$id = ltef_tiktok_id( $u );
		if ( $id && strlen( $id ) >= 15 && PHP_INT_SIZE >= 8 ) {
			$t = ( (int) $id ) >> 32;
			if ( $t > 1388534400 && $t < time() + DAY_IN_SECONDS ) {
				return gmdate( 'c', $t );
			}
		}
		if ( preg_match( '~instagram\.com/(?:p|reels?|tv)/([A-Za-z0-9_-]{10,})~', $u, $m ) ) {
			$abc = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_';
			$n   = 0.0;
			foreach ( str_split( substr( $m[1], 0, 11 ) ) as $c ) {
				$n = $n * 64 + strpos( $abc, $c );
			}
			$t = (int) ( ( $n / 8388608 + 1314220021721 ) / 1000 );
			if ( $t > 1388534400 && $t < time() + DAY_IN_SECONDS ) {
				return gmdate( 'c', $t );
			}
		}
	}
	return '';
}

/** The town line for a place: "Worcester, MA". */
function ltef_place_town( $post_id ) {
	return ltef_town_state( trim( (string) ltef_meta( $post_id, 'town' ) ) );
}

/**
 * One video as a VideoObject, or null when there's nothing to show for it (no thumbnail, or a photo post).
 * $o: id, name, description, month (YYYY-MM).
 */
function ltef_video_ld( $urls, $o ) {
	$sources = ltef_sources_from_urls( $urls );
	if ( ! $sources ) {
		return null;
	}
	$main = $sources[0];
	if ( 'instagram' === $main['platform'] && false !== strpos( $main['url'], '/p/' ) ) {
		return null; // a photo post, not a video
	}
	$thumb = function_exists( 'ltef_video_thumb_url' ) ? ltef_video_thumb_url( $sources ) : '';
	if ( ! $thumb ) {
		foreach ( $sources as $s ) {
			if ( 'youtube' === $s['platform'] && ltef_youtube_id( $s['url'] ) ) {
				$thumb = 'https://i.ytimg.com/vi/' . ltef_youtube_id( $s['url'] ) . '/hqdefault.jpg';
				break;
			}
		}
	}
	if ( ! $thumb ) {
		return null;
	}
	$embed = '';
	foreach ( $sources as $s ) {
		if ( 'youtube' === $s['platform'] && ltef_youtube_id( $s['url'] ) ) {
			$embed = 'https://www.youtube.com/embed/' . ltef_youtube_id( $s['url'] );
		} elseif ( 'tiktok' === $s['platform'] && ltef_tiktok_id( $s['url'] ) ) {
			$embed = 'https://www.tiktok.com/player/v1/' . ltef_tiktok_id( $s['url'] );
		} elseif ( $s['embed'] ) {
			$embed = $s['embed'];
		}
		if ( $embed ) {
			break;
		}
	}
	$date = ltef_video_posted( $urls );
	if ( '' === $date && preg_match( '/^\d{4}-\d{2}$/', (string) $o['month'] ) ) {
		$date = $o['month']; // only the month is known
	}
	$node = array(
		'@type'        => 'VideoObject',
		'@id'          => $o['id'],
		'name'         => $o['name'],
		'description'  => $o['description'],
		'thumbnailUrl' => $thumb,
		'url'          => $main['url'],
		'inLanguage'   => 'en-US',
		'creator'      => array( '@id' => ltef_si_tina_id() ),
		'author'       => array( '@id' => ltef_si_tina_id() ),
	);
	if ( $date ) {
		$node['uploadDate'] = $date;
	}
	if ( $embed ) {
		$node['embedUrl'] = $embed;
	}
	$others = array_values( array_diff( wp_list_pluck( $sources, 'url' ), array( $main['url'] ) ) );
	if ( $others ) {
		$node['sameAs'] = $others;
	}
	return $node;
}

/** All of Tina's videos from a place as VideoObjects, her main one first. */
function ltef_place_videos_ld( $post_id ) {
	$post_id = (int) $post_id;
	$name    = html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' );
	$town    = ltef_place_town( $post_id );
	$base    = get_permalink( $post_id );
	$place   = array( '@id' => $base . '#place' );
	$out     = array();
	if ( ltef_meta( $post_id, 'tina_video' ) ) {
		$dish  = trim( (string) ltef_meta( $post_id, 'dish' ) );
		$quote = trim( (string) ltef_meta( $post_id, 'tina_quote' ) );
		$desc  = ( $dish ? 'What Tina ordered: ' . $dish . '. ' : '' ) . ( $quote ? '“' . $quote . '”' : '' );
		$v     = ltef_video_ld(
			array( ltef_meta( $post_id, 'youtube' ), ltef_meta( $post_id, 'instagram' ), ltef_meta( $post_id, 'facebook' ), ltef_meta( $post_id, 'tina_video' ) ),
			array(
				'id'          => $base . '#video',
				'name'        => 'Tina’s video at ' . $name . ', ' . $town,
				'description' => '' !== trim( $desc ) ? trim( $desc ) : 'Tina Vo’s video at ' . $name . ' in ' . $town . '.',
				'month'       => (string) ltef_meta( $post_id, 'tina_date' ),
			)
		);
		if ( $v ) {
			$out[] = $v + array( 'about' => $place );
		}
	}
	foreach ( ltef_more_videos( $post_id ) as $i => $m ) {
		$month = ltef_month_label( $m['month'] );
		$v     = ltef_video_ld(
			$m['urls'],
			array(
				'id'          => $base . '#video-' . ( $i + 2 ),
				'name'        => 'Tina’s video at ' . $name . ', ' . $town . ( $month ? ' (' . $month . ')' : '' ),
				'description' => '' !== trim( $m['caption'] ) ? '“' . trim( $m['caption'] ) . '”' : 'Tina Vo’s video at ' . $name . ' in ' . $town . '.',
				'month'       => $m['month'],
			)
		);
		if ( $v ) {
			$out[] = $v + array( 'about' => $place );
		}
	}
	return $out;
}

/** The place page's schema carries its videos, and the business points at them. */
add_filter(
	'jat_search_intel_singular_schema',
	function ( $schema, $post_id ) {
		if ( 'ltef_place' !== get_post_type( $post_id ) ) {
			return $schema;
		}
		$videos = ltef_place_videos_ld( $post_id );
		if ( ! $videos ) {
			return $schema;
		}
		$schema['video'] = $videos;
		if ( isset( $schema['about'] ) && is_array( $schema['about'] ) ) {
			$schema['about']['subjectOf'] = array_map( function ( $v ) { return array( '@id' => $v['@id'] ); }, $videos );
		}
		return $schema;
	},
	30,
	2
);

/* ------------------------------------------------------------------ Video sitemap */

function ltef_video_sitemap_url() {
	return home_url( '/video-sitemap.xml' );
}

function ltef_video_sitemap_xml() {
	$cached = get_transient( 'ltef_video_sitemap' );
	if ( is_string( $cached ) && '' !== $cached ) {
		return $cached;
	}
	$ids = get_posts(
		array(
			'post_type'           => array( 'ltef_place', 'post' ),
			'post_status'         => 'publish',
			'numberposts'         => -1,
			'fields'              => 'ids',
			'ltef_include_closed' => true, // a closed place's page still opens, with her videos
			'orderby'             => 'modified',
			'order'               => 'DESC',
		)
	);
	$tina = esc_url( home_url( '/tina/' ) );
	$xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1">' . "\n";
	foreach ( $ids as $id ) {
		if ( get_post_meta( $id, '_jat_search_intel_noindex', true ) ) {
			continue;
		}
		$entries = '';
		$videos = 'ltef_place' === get_post_type( $id ) ? ltef_place_videos_ld( $id ) : ( function_exists( 'ltef_guide_videos_ld' ) ? ltef_guide_videos_ld( $id ) : array() );
		foreach ( $videos as $v ) {
			if ( empty( $v['embedUrl'] ) ) {
				continue;
			}
			$entries .= "  <video:video>\n"
				. '    <video:thumbnail_loc>' . esc_url( $v['thumbnailUrl'] ) . "</video:thumbnail_loc>\n"
				. '    <video:title>' . esc_xml( $v['name'] ) . "</video:title>\n"
				. '    <video:description>' . esc_xml( mb_substr( $v['description'], 0, 2048 ) ) . "</video:description>\n"
				. '    <video:player_loc>' . esc_url( $v['embedUrl'] ) . "</video:player_loc>\n"
				. ( ! empty( $v['uploadDate'] ) ? '    <video:publication_date>' . esc_xml( $v['uploadDate'] ) . "</video:publication_date>\n" : '' )
				. '    <video:family_friendly>yes</video:family_friendly>' . "\n"
				. '    <video:uploader info="' . $tina . '">Tina Vo</video:uploader>' . "\n"
				. "  </video:video>\n";
		}
		if ( $entries ) {
			$xml .= "<url>\n  <loc>" . esc_url( get_permalink( $id ) ) . "</loc>\n" . $entries . "</url>\n";
		}
	}
	$xml .= '</urlset>';
	set_transient( 'ltef_video_sitemap', $xml, 6 * HOUR_IN_SECONDS );
	return $xml;
}

add_action(
	'parse_request',
	function ( $wp ) {
		if ( 'video-sitemap.xml' !== trim( (string) $wp->request, '/' ) ) {
			return;
		}
		header( 'Content-Type: application/xml; charset=utf-8' );
		header( 'X-Robots-Tag: noindex, follow' );
		header( 'Cache-Control: public, max-age=3600' );
		echo ltef_video_sitemap_xml(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- XML, every value escaped as it is built.
		exit;
	},
	1
);

foreach ( array( 'save_post_ltef_place', 'save_post_post' ) as $ltef_hook ) {
	add_action(
		$ltef_hook,
		function () {
			delete_transient( 'ltef_video_sitemap' );
		}
	);
}

/** robots.txt lists the video sitemap beside the others. */
add_filter(
	'robots_txt',
	function ( $out, $public ) {
		if ( $public && false === strpos( $out, 'video-sitemap.xml' ) ) {
			$line = 'Sitemap: ' . ltef_video_sitemap_url();
			$out  = preg_match( '/^Sitemap:.*$/mi', $out ) ? preg_replace( '/((?:^Sitemap:.*\R?)+)/mi', '$1' . $line . "\n", $out, 1 ) : rtrim( $out ) . "\n" . $line . "\n";
		}
		return $out;
	},
	1001, // after Search Intel's robots.txt editor (999), which replaces the whole file, and its AI line (1000)
	2
);

/* ------------------------------------------------------------------ Titles */

/** What a place is, short: its cuisine, or the kind of place when it has none. */
function ltef_place_what( $post_id ) {
	$c = trim( html_entity_decode( (string) ltef_meta( $post_id, 'cuisine' ), ENT_QUOTES, 'UTF-8' ) );
	if ( mb_strlen( $c ) > 30 ) {
		$c = trim( preg_split( '/\s*[,·\/;]\s*/u', $c )[0] );
	}
	if ( '' !== $c && mb_strlen( $c ) <= 30 ) {
		return $c;
	}
	$kinds = array( 'shop' => 'Shop', 'beauty' => 'Beauty', 'wellness' => 'Health and wellness', 'services' => 'Local business', 'fun' => 'Things to do', 'community' => 'Community group' );
	return $kinds[ ltef_place_kind( $post_id ) ] ?? '';
}

/**
 * A place page's title, led by the phrase people search for it by (its focus keyword, "Nuovo Worcester"):
 * "Nuovo Worcester, MA – Mediterranean". Without a keyword, or when the old form already holds it:
 * "Nuovo – Mediterranean in Worcester, MA".
 */
function ltef_place_seo_title( $post_id ) {
	$name = html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' );
	$what = ltef_place_what( $post_id );
	$town = ltef_place_town( $post_id );
	$old  = $what ? $name . ' – ' . $what . ' in ' . $town : $name . ', ' . $town;
	$kw   = trim( (string) get_post_meta( $post_id, '_jat_search_intel_focus_keyword', true ) );
	if ( '' === $kw || false !== mb_stripos( $old, $kw ) ) {
		return $old;
	}
	$lead = $kw . ( false === strpos( $kw, ',' ) && ', MA' === substr( $town, -4 ) ? ', MA' : '' );
	// "El Basha (Park Ave)": keep which one it is, unless the brackets only name the town.
	$which = preg_match( '/\(([^)]+)\)\s*$/', $name, $m ) && false === mb_stripos( $kw, trim( $m[1] ) ) ? trim( $m[1] ) : '';
	$tail  = trim( $what . ( $which ? ( $what ? ', ' : '' ) . $which : '' ) );
	return $lead . ( '' !== $tail ? ' – ' . $tail : '' );
}

/** The search phrase a neighborhood, craving or "with" page answers. */
function ltef_term_phrase( $term ) {
	$name = html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' );
	if ( 'ltef_craving' === $term->taxonomy ) {
		$map = array(
			'drinks'   => 'Dinner and drinks around Worcester, MA',
			'classic'  => 'Worcester classics: where Tina ate',
			'anything' => 'Places to eat around Worcester, MA',
			'italian'  => 'Italian restaurants around Worcester, MA',
			'bowls'    => 'Noodles and bowls around Worcester, MA',
			'pizza'    => 'Pizza around Worcester, MA',
			'quick'    => 'Quick bites around Worcester, MA',
			'spicy'    => 'Spicy food around Worcester, MA',
			'sweet'    => 'Desserts and sweets around Worcester, MA',
			'new'      => 'Somewhere new to eat around Worcester, MA',
			'sushi'    => 'Sushi around Worcester, MA',
		);
		return $map[ $term->slug ] ?? $name . ' around Worcester, MA';
	}
	if ( 'ltef_area' === $term->taxonomy ) {
		$map = array(
			'shrewsbury-st'    => 'on Shrewsbury Street, Worcester',
			'park-ave'         => 'on Park Ave, Worcester',
			'canal'            => 'in the Canal District, Worcester',
			'downtown'         => 'in downtown Worcester',
			'east-side'        => 'on Worcester’s East Side',
			'west-side'        => 'on Worcester’s West Side',
			'main-south'       => 'in Main South, Worcester',
			'south'            => 'in South Worcester',
			'north-worcester'  => 'in North Worcester',
			'around-worcester' => 'around Worcester',
			'greater-boston'   => 'in the Boston area',
			'lowell-area'      => 'in the Lowell area',
			'metrowest'        => 'in MetroWest',
			'north-county'     => 'north of Worcester',
			'south-county'     => 'south of Worcester',
			'west-county'      => 'west of Worcester',
			'leominster'       => 'in Leominster, MA',
			'shrewsbury'       => 'in Shrewsbury, MA',
			'western-mass'     => 'in Western Mass',
			'maine'            => 'in Maine',
			'rhode-island'     => 'in Rhode Island',
		);
		return 'Where to eat ' . ( $map[ $term->slug ] ?? 'in ' . $name );
	}
	if ( 'ltef_with' === $term->taxonomy ) {
		return 'Where to eat around Worcester with ' . lcfirst( $name );
	}
	return $name;
}

function ltef_is_hub() {
	return is_tax( array( 'ltef_area', 'ltef_craving', 'ltef_with' ) );
}

/**
 * Runs after JAT Search Intel's title templates. A title someone set by hand on the place or the term
 * (Search Intel's own field) still wins.
 */
add_filter(
	'pre_get_document_title',
	function ( $title ) {
		$site = 'Live to Eat Food';
		if ( is_singular( 'ltef_place' ) ) {
			$id = get_queried_object_id();
			if ( '' === (string) get_post_meta( $id, '_jat_search_intel_title', true ) ) {
				return ltef_title_with_site( ltef_place_seo_title( $id ) );
			}
		} elseif ( is_singular( 'ltef_woopon' ) ) {
			$id = get_queried_object_id();
			if ( '' === (string) get_post_meta( $id, '_jat_search_intel_title', true ) ) {
				$biz = ltef_woopon_business( $id );
				$off = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
				return ltef_title_with_site( $off . ( $biz ? ' at ' . $biz : '' ) . ' – Woo-pon' );
			}
		} elseif ( ltef_is_hub() ) {
			$term = get_queried_object();
			if ( $term && '' === (string) get_term_meta( $term->term_id, '_jat_search_intel_title', true ) ) {
				return ltef_term_phrase( $term ) . ' | ' . $site;
			}
		}
		return $title;
	},
	30
);

/** A page title with the site's name after it, unless that would push it past what Google shows (about 60 characters). */
function ltef_title_with_site( $title ) {
	$full = $title . ' | Live to Eat Food';
	return mb_strlen( $full ) <= 60 ? $full : $title;
}

/** /category/guides/ lists the same guides as the Guides page, so it sends people (and search engines) there. */
add_action(
	'template_redirect',
	function () {
		if ( is_category( 'guides' ) && ! is_paged() ) {
			$page = get_page_by_path( 'guides' );
			if ( $page && 'publish' === $page->post_status ) {
				wp_safe_redirect( get_permalink( $page ), 301 );
				exit;
			}
		}
	}
);

/* ------------------------------------------------------------------ Neighborhood and craving pages */

/**
 * The open places on a hub page, split up: Tina ate here (food, newest visit first), Tina visited
 * (not food), and not tried yet (alphabetical). Craving pages are food only.
 */
function ltef_hub_places( $term ) {
	static $cache = array();
	if ( isset( $cache[ $term->term_id ] ) ) {
		return $cache[ $term->term_id ];
	}
	$posts = get_posts(
		array(
			'post_type'   => 'ltef_place',
			'post_status' => 'publish',
			'numberposts' => -1,
			'orderby'     => 'title',
			'order'       => 'ASC',
			'tax_query'   => array( array( 'taxonomy' => $term->taxonomy, 'field' => 'term_id', 'terms' => $term->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	$out = array( 'ate' => array(), 'visited' => array(), 'not_yet' => array() );
	foreach ( $posts as $p ) {
		$eat = 'eat' === ltef_place_kind( $p->ID );
		if ( 'ltef_craving' === $term->taxonomy && ! $eat ) {
			continue;
		}
		$tina = ltef_tina_ate( $p->ID ) || ltef_tina_owns( $p->ID );
		$out[ $tina ? ( $eat ? 'ate' : 'visited' ) : 'not_yet' ][] = $p;
	}
	foreach ( array( 'ate', 'visited' ) as $k ) {
		usort(
			$out[ $k ],
			function ( $a, $b ) {
				return strcmp( (string) ltef_meta( $b->ID, 'tina_date' ), (string) ltef_meta( $a->ID, 'tina_date' ) );
			}
		);
	}
	$cache[ $term->term_id ] = $out;
	return $out;
}

/** "Tina has eaten at 9 of the 22 places here." Plain counts, nothing else. */
function ltef_hub_summary( $term ) {
	$g     = ltef_hub_places( $term );
	$ate   = count( $g['ate'] );
	$food  = $ate + count( array_filter( $g['not_yet'], function ( $p ) { return 'eat' === ltef_place_kind( $p->ID ); } ) );
	$where = 'ltef_area' === $term->taxonomy ? ' here' : '';
	if ( ! $food ) {
		return '';
	}
	if ( ! $ate ) {
		return sprintf( 'Tina hasn’t eaten at any of the %d places%s yet.', $food, $where );
	}
	return 1 === $food
		? 'Tina has eaten at the one place to eat' . $where . '.'
		: sprintf( 'Tina has eaten at %1$d of the %2$d places to eat%3$s. Her videos and what she ordered are below, newest first.', $ate, $food, $where );
}

/** The other neighborhoods or cravings, as chips, so every hub links to its neighbors. */
function ltef_hub_siblings( $term ) {
	$terms = get_terms( array( 'taxonomy' => $term->taxonomy, 'hide_empty' => true, 'exclude' => array( $term->term_id ) ) );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return '';
	}
	$label = array( 'ltef_area' => 'Other neighborhoods', 'ltef_craving' => 'Other cravings', 'ltef_with' => 'Other company' )[ $term->taxonomy ] ?? 'More';
	$chips = '';
	foreach ( $terms as $t ) {
		if ( 'anything' === $t->slug ) {
			continue;
		}
		$chips .= '<a class="ltef-chip" href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a>';
	}
	return '<nav class="hub-more" aria-labelledby="hub-more-h"><h2 class="h-s" id="hub-more-h">' . esc_html( $label ) . '</h2><div class="ltef-chips">' . $chips . '<a class="ltef-chip" href="' . esc_url( get_post_type_archive_link( 'ltef_place' ) ) . '">Every place</a></div></nav>';
}

function ltef_block_term_places() {
	$term = get_queried_object();
	if ( ! $term instanceof WP_Term ) {
		return '';
	}
	$g     = ltef_hub_places( $term );
	$kind  = array( 'ltef_area' => 'Neighborhood', 'ltef_craving' => 'Craving', 'ltef_with' => 'Good with' )[ $term->taxonomy ] ?? '';
	$intro = $term->description ? wpautop( wp_kses_post( $term->description ) ) : '';
	$sum   = ltef_hub_summary( $term );
	$out   = '<header class="hub-head"><p class="meta hub-kind">' . esc_html( $kind . ': ' . html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ) ) . '</p>'
		. '<h1 class="h-l">' . esc_html( ltef_term_phrase( $term ) ) . '</h1>'
		. ( $sum ? '<p class="lede">' . esc_html( $sum ) . '</p>' : '' ) . $intro . '</header>';
	if ( $g['ate'] ) {
		$out .= '<section class="hub-sec" aria-labelledby="hub-ate"><h2 class="h-m" id="hub-ate">Where Tina ate</h2><div class="cards cards--hub">'
			. implode( '', array_map( function ( $p ) { return ltef_place_card( $p->ID ); }, $g['ate'] ) ) . '</div></section>';
	}
	if ( $g['visited'] ) {
		$out .= '<section class="hub-sec" aria-labelledby="hub-visited"><h2 class="h-m" id="hub-visited">Beyond food here</h2><p class="meta">Shops, classes and other places Tina visited.</p><div class="explore-list">'
			. implode( '', array_map( function ( $p ) { return ltef_place_row( $p->ID ); }, $g['visited'] ) ) . '</div></section>';
	}
	if ( $g['not_yet'] ) {
		$out .= '<section class="hub-sec" aria-labelledby="hub-notyet"><h2 class="h-m" id="hub-notyet">Not tried yet</h2><p class="meta">On the list, but Tina hasn’t been yet.</p><div class="explore-list">'
			. implode( '', array_map( function ( $p ) { return ltef_place_row( $p->ID ); }, $g['not_yet'] ) ) . '</div></section>';
	}
	if ( ! $g['ate'] && ! $g['visited'] && ! $g['not_yet'] ) {
		$out .= '<p class="meta">Nothing here yet.</p>';
	}
	return ltef_wrap( $out . ltef_hub_siblings( $term ), 'ltef-hub' );
}

/** The hub templates draw every place themselves, so later pages of the old list go back to the first. */
add_action(
	'template_redirect',
	function () {
		if ( ltef_is_hub() && is_paged() ) {
			$link = get_term_link( get_queried_object() );
			if ( ! is_wp_error( $link ) ) {
				wp_safe_redirect( $link, 301 );
				exit;
			}
		}
	},
	5
);

/** The hub's description says what's on it, in counts. */
function ltef_hub_description( $term ) {
	if ( $term->description ) {
		return '';
	}
	$sum = ltef_hub_summary( $term );
	return ltef_term_phrase( $term ) . '.' . ( $sum ? ' ' . $sum : '' );
}

/** The hub's list of places Tina ate at, as an ItemList the page is about. */
add_filter(
	'jat_search_intel_schema_graph',
	function ( $nodes ) {
		if ( ! ltef_is_hub() ) {
			return $nodes;
		}
		$term = get_queried_object();
		$g    = ltef_hub_places( $term );
		$list = array_merge( $g['ate'], $g['visited'] );
		if ( ! $list ) {
			return $nodes;
		}
		$url   = get_term_link( $term );
		$items = array();
		foreach ( $list as $i => $p ) {
			$items[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'url' => get_permalink( $p->ID ), 'name' => html_entity_decode( get_the_title( $p->ID ), ENT_QUOTES, 'UTF-8' ) );
		}
		$list_id = $url . '#places';
		foreach ( $nodes as $k => $n ) {
			$t = (array) ( $n['@type'] ?? array() );
			if ( in_array( 'CollectionPage', $t, true ) ) {
				$nodes[ $k ]['name']       = ltef_term_phrase( $term );
				$nodes[ $k ]['mainEntity'] = array( '@id' => $list_id );
			}
		}
		$nodes[] = array(
			'@type'           => 'ItemList',
			'@id'             => $list_id,
			'name'            => 'Places Tina has been: ' . html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ),
			'numberOfItems'   => count( $items ),
			'itemListOrder'   => 'https://schema.org/ItemListOrderDescending',
			'itemListElement' => $items,
		);
		return $nodes;
	},
	25
);
