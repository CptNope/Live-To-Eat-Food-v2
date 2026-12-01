<?php
/**
 * Full menus on Enhanced listings: typed in, so people can read them on the page and search and
 * answer engines can read them too (Menu schema), and owners keep them current from their login.
 *
 * The menu is plain text, one thing per line, so it's easy to paste and fix:
 *
 *   # Hot Tapas                         a section
 *   ## Pintxos                          a smaller heading inside it ("##" alone: back to no heading)
 *   > Small bites, sold by the each     a note under the heading above
 *   Torched Oysters | $15 | Manchego…   a dish: name | price | what's in it (price and description optional)
 *
 * It shows only while the listing is Enhanced. Prices are the owner's; the page says to check when ordering.
 *
 * @package LTEF
 */

defined( 'ABSPATH' ) || exit;

const LTEF_MENU_MAX_CHARS = 15000;
const LTEF_MENU_MAX_LINES = 300;

/**
 * The menu as sections: each array( 'title', 'notes' => [], 'items' => [], 'subs' => [ same, without subs ] ).
 * Items: array( 'name', 'price', 'desc' ).
 */
function ltef_menu_parse( $text ) {
	$sections = array();
	$sec      = null;
	$sub      = null;
	$flush_sub = function () use ( &$sec, &$sub ) {
		if ( null !== $sub && null !== $sec && ( $sub['items'] || $sub['notes'] || '' !== $sub['title'] ) ) {
			$sec['subs'][] = $sub;
		}
		$sub = null;
	};
	$new_sec = function ( $title ) {
		return array( 'title' => $title, 'notes' => array(), 'items' => array(), 'subs' => array() );
	};
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		if ( preg_match( '/^##(?!#)\s*(.*)$/u', $line, $m ) ) {
			if ( null === $sec ) {
				$sec = $new_sec( '' );
			}
			$flush_sub();
			// "##" on its own starts an untitled group, so dishes after it stay in order below the last heading.
			$sub = array( 'title' => trim( $m[1] ), 'notes' => array(), 'items' => array() );
			continue;
		}
		if ( preg_match( '/^#\s*(.+)$/u', $line, $m ) ) {
			$flush_sub();
			if ( null !== $sec ) {
				$sections[] = $sec;
			}
			$sec = $new_sec( trim( $m[1] ) );
			continue;
		}
		if ( null === $sec ) {
			$sec = $new_sec( '' );
		}
		if ( preg_match( '/^>\s*(.+)$/u', $line, $m ) ) {
			if ( null !== $sub ) {
				$sub['notes'][] = trim( $m[1] );
			} else {
				$sec['notes'][] = trim( $m[1] );
			}
			continue;
		}
		$p    = array_map( 'trim', explode( '|', $line, 3 ) );
		$item = array( 'name' => $p[0], 'price' => $p[1] ?? '', 'desc' => $p[2] ?? '' );
		if ( '' === $item['name'] ) {
			continue;
		}
		if ( null !== $sub ) {
			$sub['items'][] = $item;
		} else {
			$sec['items'][] = $item;
		}
	}
	$flush_sub();
	if ( null !== $sec ) {
		$sections[] = $sec;
	}
	return array_values(
		array_filter(
			$sections,
			function ( $s ) {
				return $s['items'] || $s['subs'] || $s['notes'];
			}
		)
	);
}

/** A typed menu, tidied for saving, or WP_Error when it's too long. */
function ltef_menu_clean( $raw, $label = 'Your full menu' ) {
	$rows = array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', sanitize_textarea_field( (string) $raw ) ) ), 'strlen' ) );
	$val  = implode( "\n", $rows );
	if ( count( $rows ) > LTEF_MENU_MAX_LINES ) {
		return new WP_Error( 'many', $label . ' is over ' . LTEF_MENU_MAX_LINES . ' lines. Split long sections, or leave out what’s on the full menu file.' );
	}
	if ( mb_strlen( $val ) > LTEF_MENU_MAX_CHARS ) {
		return new WP_Error( 'long', $label . ' is over ' . number_format( LTEF_MENU_MAX_CHARS ) . ' characters.' );
	}
	return $val;
}

/** The menu a page shows: only while Enhanced, only with something in it. */
function ltef_place_menu( $place ) {
	if ( ! $place || ! function_exists( 'ltef_enhanced_on' ) || ! ltef_enhanced_on( $place ) ) {
		return array();
	}
	return ltef_menu_parse( (string) ltef_meta( $place, 'menu_full' ) );
}

/** "$15" → "15"; anything else ("MP", "$10 $30", "1 for $7") → '' (no single price to state). */
function ltef_menu_price_number( $price ) {
	return preg_match( '/^\$?\s*(\d+(?:\.\d{1,2})?)$/', trim( (string) $price ), $m ) ? $m[1] : '';
}

function ltef_menu_items_html( $items ) {
	if ( ! $items ) {
		return '';
	}
	$out = '<ul class="fmenu__items" role="list">';
	foreach ( $items as $it ) {
		$price = trim( $it['price'] );
		if ( '' !== ltef_menu_price_number( $price ) && '$' !== substr( $price, 0, 1 ) ) {
			$price = '$' . $price; // "16" means $16
		}
		$out .= '<li class="fmenu__item"><div class="fmenu__row"><span class="fmenu__name">' . esc_html( $it['name'] ) . '</span>'
			. ( '' !== $price ? '<span class="fmenu__dots" aria-hidden="true"></span><span class="fmenu__price">' . esc_html( $price ) . '</span>' : '' ) . '</div>'
			. ( '' !== $it['desc'] ? '<p class="fmenu__desc">' . esc_html( $it['desc'] ) . '</p>' : '' ) . '</li>';
	}
	return $out . '</ul>';
}

function ltef_menu_notes_html( $notes ) {
	return $notes ? '<p class="fmenu__note">' . implode( '<br>', array_map( 'esc_html', $notes ) ) . '</p>' : '';
}

/** The full menu on the place page, each section folding open. */
function ltef_block_place_menu( $attrs, $content, $block ) {
	$id   = ltef_ctx_post( $block );
	$menu = ltef_place_menu( $id );
	if ( ! $menu ) {
		return '';
	}
	$name = get_the_title( $id );
	$out  = '';
	foreach ( $menu as $i => $s ) {
		$body = ltef_menu_notes_html( $s['notes'] ) . ltef_menu_items_html( $s['items'] );
		foreach ( $s['subs'] as $sub ) {
			$body .= '<div class="fmenu__sub">' . ( '' !== $sub['title'] ? '<h4 class="fmenu__subh">' . esc_html( $sub['title'] ) . '</h4>' : '' ) . ltef_menu_notes_html( $sub['notes'] ) . ltef_menu_items_html( $sub['items'] ) . '</div>';
		}
		$title = '' !== $s['title'] ? $s['title'] : 'Menu';
		$out  .= '<details class="fmenu__sec"' . ( 0 === $i ? ' open' : '' ) . '><summary><h3 class="fmenu__h">' . esc_html( $title ) . '</h3><span class="fmenu__chev" aria-hidden="true"></span></summary><div class="fmenu__body">' . $body . '</div></details>';
	}
	$updated = (string) get_post_meta( $id, 'ltef_menu_full_at', true );
	return ltef_wrap(
		'<section class="panel fmenu" id="menu" aria-labelledby="fmenu-h-' . (int) $id . '"><div class="enh-head"><h2 class="h-m" id="fmenu-h-' . (int) $id . '" style="font-size: 30px;">' . esc_html( $name ) . ' menu</h2>' . ltef_label( 'enhanced', 'From the owner' ) . '</div>'
		. '<p class="meta" style="margin: 0;">Kept up to date by the owner' . ( $updated ? ', last on ' . esc_html( wp_date( 'M j, Y', (int) $updated ) ) : '' ) . '. Menus and prices change, so check when you order. Not Tina’s picks.</p>'
		. $out . '</section>',
		'place-menu'
	);
}

/** When the menu changes, note the day, so the page can say how fresh it is. */
add_action(
	'updated_post_meta',
	function ( $meta_id, $post_id, $key ) {
		if ( 'ltef_menu_full' === $key ) {
			update_post_meta( $post_id, 'ltef_menu_full_at', time() );
		}
	},
	10,
	3
);
add_action(
	'added_post_meta',
	function ( $meta_id, $post_id, $key ) {
		if ( 'ltef_menu_full' === $key ) {
			update_post_meta( $post_id, 'ltef_menu_full_at', time() );
		}
	},
	10,
	3
);

/** Menu schema: sections and dishes, with a price where there's one clear price. */
function ltef_menu_schema( $place ) {
	$menu = ltef_place_menu( $place );
	if ( ! $menu ) {
		return null;
	}
	$item = function ( $it ) {
		$n = array( '@type' => 'MenuItem', 'name' => $it['name'] );
		if ( '' !== $it['desc'] ) {
			$n['description'] = $it['desc'];
		}
		$price = ltef_menu_price_number( $it['price'] );
		if ( '' !== $price ) {
			$n['offers'] = array( '@type' => 'Offer', 'price' => $price, 'priceCurrency' => 'USD' );
		}
		return $n;
	};
	$sections = array();
	foreach ( $menu as $s ) {
		$node = array( '@type' => 'MenuSection', 'name' => '' !== $s['title'] ? $s['title'] : 'Menu' );
		$items = array_map( $item, $s['items'] );
		$subs  = array();
		foreach ( $s['subs'] as $sub ) {
			$sn = array( '@type' => 'MenuSection', 'name' => '' !== $sub['title'] ? $sub['title'] : $node['name'] );
			if ( $sub['notes'] ) {
				$sn['description'] = implode( ' ', $sub['notes'] );
			}
			if ( $sub['items'] ) {
				$sn['hasMenuItem'] = array_map( $item, $sub['items'] );
			}
			$subs[] = $sn;
		}
		if ( $s['notes'] ) {
			$node['description'] = implode( ' ', $s['notes'] );
		}
		if ( $items ) {
			$node['hasMenuItem'] = $items;
		}
		if ( $subs ) {
			$node['hasMenuSection'] = $subs;
		}
		$sections[] = $node;
	}
	return array(
		'@type'          => 'Menu',
		'@id'            => get_permalink( $place ) . '#menu',
		'name'           => html_entity_decode( get_the_title( $place ), ENT_QUOTES, 'UTF-8' ) . ' menu',
		'url'            => get_permalink( $place ) . '#menu',
		'inLanguage'     => 'en-US',
		'hasMenuSection' => $sections,
	);
}

add_filter(
	'jat_search_intel_singular_schema',
	function ( $schema, $post_id ) {
		if ( 'ltef_place' !== get_post_type( $post_id ) || empty( $schema['about'] ) || ! is_array( $schema['about'] ) ) {
			return $schema;
		}
		$menu = ltef_menu_schema( $post_id );
		if ( $menu ) {
			$schema['about']['hasMenu'] = $menu;
		}
		return $schema;
	},
	35,
	2
);

/* ------------------------------------------------------------------ "From local owners" on Explore */

/** Enhanced places, in an order that changes each day, so no owner is always first. */
function ltef_enhanced_places() {
	$ids = get_posts(
		array(
			'post_type'   => 'ltef_place',
			'post_status' => 'publish',
			'numberposts' => -1,
			'fields'      => 'ids',
			'meta_query'  => array( array( 'key' => 'ltef_enhanced', 'value' => '1' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	$ids = array_values( array_filter( $ids, 'ltef_enhanced_on' ) );
	$day = wp_date( 'Y-m-d' );
	usort(
		$ids,
		function ( $a, $b ) use ( $day ) {
			return strcmp( md5( $day . $a ), md5( $day . $b ) );
		}
	);
	return $ids;
}

function ltef_block_enhanced_picks() {
	$ids = ltef_enhanced_places();
	if ( ! $ids ) {
		return '';
	}
	return ltef_wrap(
		'<div class="enh-picks__h"><h2 class="h-l" id="enh-picks-h">From local owners</h2><p class="meta">' . ltef_label( 'enhanced', 'Enhanced listing' ) . ' Owners pay to add their photos, story and menu. It never changes Tina’s take or the order of Explore below. <a href="' . esc_url( home_url( '/editorial-policy/' ) ) . '#enhanced">How that works</a></p></div>'
		. '<div class="cards" aria-labelledby="enh-picks-h">' . implode( '', array_map( 'ltef_place_card', $ids ) ) . '</div>',
		'enh-picks'
	);
}

/**
 * Under the labels at the top of an Enhanced page: jump links to what the owner added, and how any
 * business can get the same. Small, so it never competes with Tina's take.
 */
function ltef_enhanced_links_html( $place ) {
	if ( ! function_exists( 'ltef_enhanced_on' ) || ! ltef_enhanced_on( $place ) ) {
		return '';
	}
	$links = array();
	if ( ltef_place_menu( $place ) ) {
		$links[] = '<a href="#menu">See their menu</a>';
	}
	$owner_bits = ltef_owner_gallery( $place ) || '' !== (string) ltef_meta( $place, 'story' ) || '' !== trim( (string) ltef_meta( $place, 'highlights' ) ) || '' !== trim( (string) ltef_meta( $place, 'links' ) ) || ltef_owner_menu_files( $place );
	if ( $owner_bits ) {
		$links[] = '<a href="#from-owner">From the owner</a>';
	}
	$page    = get_page_by_path( 'work-with-tina' );
	$learn   = ( $page ? get_permalink( $page ) : home_url( '/work-with-tina/' ) ) . '#enhanced';
	$links[] = '<a href="' . esc_url( $learn ) . '">Get an Enhanced listing for your place</a>';
	return '<p class="meta enh-links">' . implode( '<span aria-hidden="true"> · </span>', $links ) . '</p>';
}
