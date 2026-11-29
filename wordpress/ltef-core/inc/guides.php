<?php
/**
 * Guides (posts): Tina's walks and drives, and her trips, events and Instagram years.
 *
 *  - Every video or photo in a guide shows the thumbnail we keep (thumbs.php fetches them as it does a place's).
 *  - A stop in a walk that links a place gets that listing's facts under its heading: Tina's label,
 *    what she ordered, where it is, and her video, playable in place.
 *  - A byline with the dates; the Guides page as covers in two groups; "More guides" at the end.
 *  - Article schema with an image, the videos, and the places a walk visits; guide videos join the video sitemap.
 *
 * As everywhere: captions and paragraphs are Tina's, everything added is facts from the listings.
 */

defined( 'ABSPATH' ) || exit;

/** The Tina's-video blocks in a guide, in order: urls, month, caption (plain text). */
function ltef_guide_videos( $post_id ) {
	static $cache = array();
	$post_id = (int) $post_id;
	if ( isset( $cache[ $post_id ] ) ) {
		return $cache[ $post_id ];
	}
	$out  = array();
	$walk = function ( $blocks ) use ( &$walk, &$out ) {
		foreach ( $blocks as $b ) {
			if ( 'ltef/video' === $b['blockName'] ) {
				$urls = array_values( array_filter( preg_split( '/\s+/', trim( (string) ( $b['attrs']['url'] ?? '' ) ) ) ) );
				if ( $urls ) {
					$out[] = array(
						'urls'    => $urls,
						'month'   => (string) ( $b['attrs']['month'] ?? '' ),
						'caption' => trim( html_entity_decode( (string) ( $b['attrs']['caption'] ?? '' ), ENT_QUOTES, 'UTF-8' ) ),
					);
				}
			}
			if ( ! empty( $b['innerBlocks'] ) ) {
				$walk( $b['innerBlocks'] );
			}
		}
	};
	$walk( parse_blocks( (string) get_post_field( 'post_content', $post_id ) ) );
	$cache[ $post_id ] = $out;
	return $out;
}

/** The place a link points at (/place/slug/ or ?ltef_place=slug), or 0. */
function ltef_place_from_url( $url ) {
	$url = html_entity_decode( (string) $url, ENT_QUOTES, 'UTF-8' );
	$slug = '';
	if ( preg_match( '~[?&]ltef_place=([^&#]+)~', $url, $m ) ) {
		$slug = $m[1];
	} elseif ( preg_match( '~/place/([^/?#]+)/?~', $url, $m ) ) {
		$slug = $m[1];
	}
	if ( '' === $slug ) {
		return 0;
	}
	$host = wp_parse_url( $url, PHP_URL_HOST );
	if ( $host && wp_parse_url( home_url(), PHP_URL_HOST ) !== $host ) {
		return 0;
	}
	$p = get_page_by_path( sanitize_title( rawurldecode( $slug ) ), OBJECT, 'ltef_place' );
	return $p && 'publish' === $p->post_status ? (int) $p->ID : 0;
}

/** The places a guide links to, in the order it visits them. */
function ltef_guide_place_ids( $post_id ) {
	static $cache = array();
	$post_id = (int) $post_id;
	if ( ! isset( $cache[ $post_id ] ) ) {
		$ids = array();
		if ( preg_match_all( '~<a\s[^>]*href="([^"]+)"~i', (string) get_post_field( 'post_content', $post_id ), $m ) ) {
			foreach ( $m[1] as $href ) {
				$id = ltef_place_from_url( $href );
				if ( $id && ! in_array( $id, $ids, true ) ) {
					$ids[] = $id;
				}
			}
		}
		$cache[ $post_id ] = $ids;
	}
	return $cache[ $post_id ];
}

/** A walk visits places in order; the rest are round-ups of Tina's posts from a trip, event or year. */
function ltef_guide_is_walk( $post_id ) {
	return count( ltef_guide_place_ids( $post_id ) ) >= 2;
}

/** The first and last month a guide's posts are from: array( 'YYYY-MM', 'YYYY-MM' ), or empty. */
function ltef_guide_months( $post_id ) {
	$m = array_filter(
		wp_list_pluck( ltef_guide_videos( $post_id ), 'month' ),
		function ( $x ) {
			return (bool) preg_match( '/^\d{4}-\d{2}$/', $x );
		}
	);
	if ( ! $m ) {
		return array();
	}
	sort( $m );
	return array( reset( $m ), end( $m ) );
}

function ltef_guide_month_range( $post_id ) {
	$r = ltef_guide_months( $post_id );
	if ( ! $r ) {
		return '';
	}
	return $r[0] === $r[1] ? ltef_month_label( $r[0] ) : ltef_month_label( $r[0] ) . ' to ' . ltef_month_label( $r[1] );
}

/** The guide's first paragraph as plain text. */
function ltef_guide_lede( $post_id ) {
	foreach ( parse_blocks( (string) get_post_field( 'post_content', $post_id ) ) as $b ) {
		if ( 'core/paragraph' === $b['blockName'] ) {
			$t = trim( html_entity_decode( wp_strip_all_tags( $b['innerHTML'] ), ENT_QUOTES, 'UTF-8' ) );
			if ( '' !== $t ) {
				return $t;
			}
		}
	}
	return '';
}

/**
 * What a guide is, in a sentence or two: its excerpt when that says something, else its first paragraph,
 * else what's in it ("12 of Tina's posts from Aruba, Mar 2024 to Apr 2024.").
 */
function ltef_guide_description( $post_id, $short = false ) {
	$post = get_post( $post_id );
	$ex   = trim( html_entity_decode( wp_strip_all_tags( (string) $post->post_excerpt ), ENT_QUOTES, 'UTF-8' ) );
	if ( mb_strlen( $ex ) >= 60 ) {
		return $ex;
	}
	$lede = ltef_guide_lede( $post_id );
	if ( mb_strlen( $lede ) >= 60 ) {
		return $lede;
	}
	$n     = count( ltef_guide_videos( $post_id ) );
	$title = html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' );
	$range = ltef_guide_month_range( $post_id );
	if ( $n ) {
		$first = ltef_guide_videos( $post_id )[0]['caption'];
		$more  = $lede ? $lede : ( '' !== $first ? '“' . wp_trim_words( $first, 30, '…' ) . '”' : '' );
		if ( $short && $more ) {
			return $more; // a card already shows the title, count and months
		}
		return sprintf( _n( '%2$s: Tina’s post%3$s.', '%2$s: %1$d of Tina’s posts%3$s.', $n ), $n, $title, $range ? ', ' . $range : '' ) . ( $more ? ' ' . $more : '' );
	}
	return '' !== $lede ? $lede : $ex;
}

/** A guide's thumbnails: the covers of its first few videos (a walk: of its places' videos). */
function ltef_guide_thumbs( $post_id, $max = 3 ) {
	if ( ! function_exists( 'ltef_video_thumb_url' ) ) {
		return array();
	}
	$out    = array();
	$groups = ltef_guide_is_walk( $post_id )
		? array_map(
			function ( $id ) {
				return ltef_meta( $id, 'tina_video' ) ? wp_list_pluck( ltef_video_sources( $id ), 'url' ) : array();
			},
			ltef_guide_place_ids( $post_id )
		)
		: wp_list_pluck( ltef_guide_videos( $post_id ), 'urls' );
	foreach ( $groups as $urls ) {
		$u = $urls ? ltef_video_thumb_url( ltef_sources_from_urls( $urls ) ) : '';
		if ( $u ) {
			$out[] = $u;
			if ( count( $out ) >= $max ) {
				break;
			}
		}
	}
	return $out;
}

/** "By Tina Vo · Updated Nov 29, 2026", or for a round-up "By Tina Vo · 12 posts, Mar 2024 to Apr 2024". */
function ltef_guide_byline_html( $post_id ) {
	$by  = '<a href="' . esc_url( home_url( '/tina/' ) ) . '">Tina Vo</a>';
	$n   = count( ltef_guide_videos( $post_id ) );
	$bit = '';
	if ( ltef_guide_is_walk( $post_id ) ) {
		$mod = get_post_modified_time( 'U', true, $post_id );
		$bit = 'Updated <time datetime="' . esc_attr( get_post_modified_time( 'c', true, $post_id ) ) . '">' . esc_html( date_i18n( 'M j, Y', $mod ) ) . '</time>';
		$bit .= ' · ' . sprintf( esc_html( _n( '%d stop', '%d stops', count( ltef_guide_place_ids( $post_id ) ) ) ), count( ltef_guide_place_ids( $post_id ) ) );
	} elseif ( $n ) {
		$range = ltef_guide_month_range( $post_id );
		$bit   = sprintf( esc_html( _n( '%d post', '%d posts', $n ) ), $n ) . ( $range ? ', ' . esc_html( $range ) : '' );
	} else {
		$bit = '<time datetime="' . esc_attr( get_the_date( 'c', $post_id ) ) . '">' . esc_html( get_the_date( 'M j, Y', $post_id ) ) . '</time>';
	}
	return '<p class="meta guide-byline">By ' . $by . ' · ' . $bit . '</p>';
}

/** A guide as a card: a strip of its thumbnails, the title, what it is. */
function ltef_guide_card( $post_id ) {
	$thumbs = ltef_guide_thumbs( $post_id, 3 );
	$strip  = '';
	foreach ( $thumbs as $src ) {
		$strip .= '<img src="' . esc_url( $src ) . '" alt="" width="540" height="960" loading="lazy" decoding="async">';
	}
	if ( ! $strip ) {
		$strip = '<img class="guide-card__sticker" src="' . esc_url( ltef_sticker_url( 'lemon' ) ) . '" alt="" width="148" height="148" loading="lazy">';
	}
	$n    = count( ltef_guide_videos( $post_id ) );
	$walk = ltef_guide_is_walk( $post_id );
	$meta = $walk
		? sprintf( _n( '%d stop', '%d stops', count( ltef_guide_place_ids( $post_id ) ) ), count( ltef_guide_place_ids( $post_id ) ) )
		: trim( ( $n ? sprintf( _n( '%d post', '%d posts', $n ), $n ) : '' ) . ( ltef_guide_month_range( $post_id ) ? ' · ' . ltef_guide_month_range( $post_id ) : '' ), ' ·' );
	return sprintf(
		'<article class="guide-card"><a class="guide-card__link" href="%1$s"><div class="guide-card__covers guide-card__covers--%2$d" aria-hidden="true">%3$s</div><div class="guide-card__txt"><h3 class="guide-card__title">%4$s</h3>%5$s<p class="guide-card__desc">%6$s</p></div></a></article>',
		esc_url( get_permalink( $post_id ) ),
		max( 1, count( $thumbs ) ),
		$strip,
		esc_html( html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' ) ),
		$meta ? '<p class="meta guide-card__meta">' . esc_html( $meta ) . '</p>' : '',
		esc_html( wp_trim_words( ltef_guide_description( $post_id, true ), 22 ) )
	);
}

/** Published guides, newest first, split into walks and round-ups. */
function ltef_guides_grouped() {
	$posts = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'date', 'order' => 'DESC', 'fields' => 'ids' ) );
	$out   = array( 'walks' => array(), 'roundups' => array() );
	foreach ( $posts as $id ) {
		if ( 'hello-world' === get_post_field( 'post_name', $id ) ) {
			continue;
		}
		$is_walk = ltef_guide_is_walk( $id ) || ( ! ltef_guide_videos( $id ) && has_category( 'guides', $id ) );
		$out[ $is_walk ? 'walks' : 'roundups' ][] = $id;
	}
	return $out;
}

function ltef_block_guides() {
	$g   = ltef_guides_grouped();
	$sec = function ( $id, $h, $lede, $ids ) {
		if ( ! $ids ) {
			return '';
		}
		return '<section class="guides-sec" aria-labelledby="' . esc_attr( $id ) . '"><h2 class="h-m" id="' . esc_attr( $id ) . '">' . esc_html( $h ) . '</h2><p class="meta">' . esc_html( $lede ) . '</p><div class="guide-cards">' . implode( '', array_map( 'ltef_guide_card', $ids ) ) . '</div></section>';
	};
	$html = $sec( 'g-walks', 'Walks and drives', 'Streets and towns stop by stop, with what Tina ordered at each.', $g['walks'] )
		. $sec( 'g-roundups', 'Trips, events and Tina’s Instagram years', 'Her posts from one trip, one event or one year, in order.', $g['roundups'] );
	return ltef_wrap( $html ? $html : '<p class="meta">Guides show up here once they’re published.</p>', 'ltef-guides' );
}

function ltef_block_guide_byline() {
	return is_singular( 'post' ) ? ltef_wrap( ltef_guide_byline_html( get_queried_object_id() ), 'ltef-guide-byline' ) : '';
}

/** Three more guides: the same kind first, nearest in date. */
function ltef_block_guide_more() {
	if ( ! is_singular( 'post' ) ) {
		return '';
	}
	$id   = get_queried_object_id();
	$g    = ltef_guides_grouped();
	$mine = in_array( $id, $g['walks'], true ) ? $g['walks'] : $g['roundups'];
	$pos  = array_search( $id, $mine, true );
	$near = array();
	if ( false !== $pos ) {
		for ( $d = 1; count( $near ) < 3 && $d < count( $mine ); $d++ ) {
			foreach ( array( $pos - $d, $pos + $d ) as $i ) {
				if ( isset( $mine[ $i ] ) && count( $near ) < 3 ) {
					$near[] = $mine[ $i ];
				}
			}
		}
	}
	foreach ( array_merge( $g['walks'], $g['roundups'] ) as $other ) {
		if ( count( $near ) >= 3 ) {
			break;
		}
		if ( $other !== $id && ! in_array( $other, $near, true ) ) {
			$near[] = $other;
		}
	}
	if ( ! $near ) {
		return '';
	}
	return ltef_wrap( '<section class="guides-sec" aria-labelledby="g-more"><h2 class="h-m" id="g-more">More guides</h2><div class="guide-cards">' . implode( '', array_map( 'ltef_guide_card', $near ) ) . '</div><p><a class="tap" href="' . esc_url( get_permalink( (int) get_option( 'page_for_posts' ) ) ?: home_url( '/guides/' ) ) . '">Every guide</a></p></section>', 'ltef-guide-more' );
}

/** The listing's facts for a stop, under a heading that links the place. */
function ltef_guide_stop_html( $place_id ) {
	$dish  = trim( (string) ltef_meta( $place_id, 'dish' ) );
	$video = '';
	if ( ltef_meta( $place_id, 'tina_video' ) ) {
		$sources = ltef_video_sources( $place_id );
		$video   = ltef_video_box(
			$sources,
			array(
				'title'   => 'Tina’s video at ' . get_the_title( $place_id ),
				'month'   => ltef_meta( $place_id, 'tina_date' ),
				'field'   => ltef_place_field( $place_id ),
				'cover'   => ltef_place_cover( $place_id, $sources ),
				'sticker' => ltef_sticker_url( ltef_place_sticker( $place_id ) ),
				'small'   => true,
			)
		);
	}
	$facts = '<div class="guide-stop__labels">' . ltef_place_labels( $place_id, true ) . ltef_verdict_html( ltef_meta( $place_id, 'verdict' ) ) . '</div>'
		. ( $dish ? '<p class="guide-stop__dish"><span class="row-order__k">Tina ordered</span> ' . esc_html( ltef_in_sentence( $dish ) ) . '</p>' : '' )
		. '<p class="meta">' . esc_html( ltef_place_meta_line( $place_id ) ) . '</p>'
		. '<p><a class="tap" href="' . esc_url( get_permalink( $place_id ) ) . '">Hours, directions and her take</a></p>';
	return '<div class="guide-stop' . ( $video ? ' has-vid' : '' ) . '">' . ( $video ? '<div class="guide-stop__vid">' . $video . '</div>' : '' ) . '<div class="guide-stop__facts">' . $facts . '</div></div>';
}

add_filter(
	'render_block_core/heading',
	function ( $html ) {
		static $seen = array();
		if ( ! is_singular( 'post' ) ) {
			return $html;
		}
		if ( ! preg_match( '~<a\s[^>]*href="([^"]+)"~i', $html, $m ) ) {
			return $html;
		}
		$id = ltef_place_from_url( $m[1] );
		if ( ! $id || isset( $seen[ $id ] ) ) {
			return $html;
		}
		$seen[ $id ] = true;
		return $html . ltef_guide_stop_html( $id );
	}
);

/* ------------------------------------------------------------------ Schema and sitemap */

/** A guide's videos as VideoObjects (photo posts left out). */
function ltef_guide_videos_ld( $post_id ) {
	$out   = array();
	$base  = get_permalink( $post_id );
	$title = html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' );
	foreach ( ltef_guide_videos( $post_id ) as $i => $v ) {
		$month = ltef_month_label( $v['month'] );
		$node  = ltef_video_ld(
			$v['urls'],
			array(
				'id'          => $base . '#video-' . ( $i + 1 ),
				'name'        => $title . ': Tina’s video' . ( $month ? ', ' . $month : '' ),
				'description' => '' !== $v['caption'] ? '“' . $v['caption'] . '”' : $title . ': Tina Vo’s video.',
				'month'       => $v['month'],
			)
		);
		if ( $node ) {
			$out[] = $node;
		}
	}
	return $out;
}

add_filter(
	'jat_search_intel_singular_schema',
	function ( $schema, $post_id ) {
		if ( 'post' !== get_post_type( $post_id ) ) {
			return $schema;
		}
		$schema['description'] = ltef_guide_description( $post_id );
		$thumbs                = ltef_guide_thumbs( $post_id, 3 );
		if ( $thumbs && empty( $schema['image'] ) ) {
			$schema['image'] = $thumbs;
		}
		$videos = ltef_guide_videos_ld( $post_id );
		if ( $videos ) {
			$schema['video'] = $videos;
		}
		$places = ltef_guide_place_ids( $post_id );
		if ( $places ) {
			$schema['mentions'] = array_map(
				function ( $id ) {
					return array( '@type' => ltef_si_place_type( $id ), '@id' => get_permalink( $id ) . '#place', 'name' => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ), 'url' => get_permalink( $id ) );
				},
				$places
			);
		}
		return $schema;
	},
	30,
	2
);

/** Later pages of the old Guides list go back to the first: the page shows every guide now. */
add_action(
	'template_redirect',
	function () {
		if ( is_home() && is_paged() ) {
			wp_safe_redirect( get_permalink( (int) get_option( 'page_for_posts' ) ) ?: home_url( '/' ), 301 );
			exit;
		}
	},
	5
);
