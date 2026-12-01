<?php
/**
 * Photos.
 *
 * The built-in photos live in assets/img/photos/. In Appearance → Customize → Maxmet: Photos
 * any of them (hero, about, gallery) can be replaced with photos from the Media Library.
 * Media Library photos use their "Alt text" for Swedish and their "Caption" for Finnish
 * (if one of them is empty, the other is used for both languages).
 *
 * The result is printed as window.MAXMET_IMAGES (same format as js/images.js on the static
 * site), so js/main.js works unchanged: { src, srcset, full, position, alt: { sv, fi } }.
 */

defined( 'ABSPATH' ) || exit;

/** The theme's own photos (the ones the site was built with). */
function maxmet_default_images() {
	$u = maxmet_asset( 'img/photos/' );
	$w = require __DIR__ . '/photo-sizes.php'; // pixel widths, written by build-photos.py

	// "hero-640.webp 640w, hero-1920.webp 1920w"
	$srcset = function ( $prefix, $widths ) use ( $u ) {
		$parts = array();
		foreach ( $widths as $name => $px ) {
			$parts[] = "{$u}{$prefix}-{$name}.webp {$px}w";
		}
		return implode( ', ', $parts );
	};

	$hero = array(
		'src'      => $u . 'hero-1920.webp',
		'srcset'   => $srcset( 'hero', $w['hero'] ),
		'position' => '65% 55%',
		'alt'      => array(
			'sv' => 'Svetsare i skyddshjälm svetsar, gnistor yr i verkstaden',
			'fi' => 'Hitsaaja suojakypärässä hitsaa, kipinät lentävät pajalla',
		),
	);

	$about = array(
		'src'    => $u . 'about-1280.webp',
		'srcset' => $srcset( 'about', $w['about'] ),
		'alt'    => array(
			'sv' => 'Svetsare arbetar på en stålkonstruktion i verkstaden',
			'fi' => 'Hitsaaja työstää teräsrakennetta pajalla',
		),
	);

	// [ sv, fi ] – in display order (photo 1 first)
	$g = array(
		array( 'Svetsning av en stålprofil', 'Teräsprofiilin hitsausta' ),
		array( 'Specialtillverkade metalldelar på en ritning', 'Mittatilauksena valmistettuja metalliosia piirustuksen päällä' ),
		array( 'Laserskärning av stålplåt', 'Teräslevyn laserleikkausta' ),
		array( 'Närbild på svetsning med gnistor', 'Lähikuva hitsauksesta ja kipinöistä' ),
		array( 'Trappa med räcken i rostfritt stål', 'Portaikko ruostumattomin teräskaitein' ),
		array( 'Plåt bockas i en kantpress', 'Ohutlevyä särmätään särmäyspuristimella' ),
		array( 'Borrning i en metallstång', 'Metallitangon poraus' ),
		array( 'Ståltrappa med räcken', 'Teräsportaat kaiteineen' ),
		array( 'TIG-svetsning på nära håll', 'TIG-hitsausta lähikuvassa' ),
		array( 'Vinkelslip bearbetar en stålbalk', 'Kulmahiomakone työstää teräspalkkia' ),
		array( 'Färdiga metallflänsar i rad', 'Valmiita metallilaippoja riveissä' ),
		array( 'Serie av perforerade metallvinklar', "Sarja rei'itettyjä metallikulmia" ),
		array( 'Slipning av metall med gnistor', 'Metallin hiontaa, kipinöitä' ),
		array( 'Stålrullar i ett lager', 'Teräskeloja varastossa' ),
	);
	$gallery = array();
	foreach ( $g as $i => $alt ) {
		$prefix    = sprintf( 'gallery-%02d', $i + 1 );
		$gallery[] = array(
			'src'    => "{$u}{$prefix}-600.webp",
			'srcset' => $srcset( $prefix, $w['gallery'][ $i ] ),
			'full'   => "{$u}{$prefix}-1200.webp",
			'alt'    => array( 'sv' => $alt[0], 'fi' => $alt[1] ),
		);
	}

	return array(
		'hero'    => $hero,
		'about'   => $about,
		'gallery' => $gallery,
	);
}

/** A Media Library photo in the same format, or null if it no longer exists. */
function maxmet_attachment_image( $id, $src_size = 'large' ) {
	$id = absint( $id );
	if ( ! $id || ! wp_attachment_is_image( $id ) ) {
		return null;
	}
	$src = wp_get_attachment_image_url( $id, $src_size );
	if ( ! $src ) {
		return null;
	}
	$alt     = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
	$caption = trim( wp_strip_all_tags( (string) wp_get_attachment_caption( $id ) ) );
	$img     = array(
		'src' => $src,
		'alt' => array(
			'sv' => '' !== $alt ? $alt : $caption,
			'fi' => '' !== $caption ? $caption : $alt,
		),
	);
	$srcset = wp_get_attachment_image_srcset( $id, 'full' );
	if ( $srcset ) {
		$img['srcset'] = $srcset;
	}
	$full = wp_get_attachment_image_url( $id, '2048x2048' );
	if ( $full ) {
		$img['full'] = $full;
	}
	return $img;
}

/** "12,5,9" → [12, 5, 9] (only existing images). */
function maxmet_parse_ids( $value ) {
	$ids = array_filter( array_map( 'absint', explode( ',', (string) $value ) ) );
	return array_values( array_unique( $ids ) );
}

/** Allowed focal point: "50% 30%". */
function maxmet_sanitize_position( $value ) {
	$value = trim( preg_replace( '/\s+/', ' ', (string) $value ) );
	return preg_match( '/^(100|[1-9]?\d)% (100|[1-9]?\d)%$/', $value ) ? $value : '';
}

/** All photos for the page: Customize choices, falling back to the built-in photos. */
function maxmet_images() {
	$images = maxmet_default_images();

	foreach ( array( 'hero', 'about' ) as $slot ) {
		$img = maxmet_attachment_image( get_theme_mod( "maxmet_{$slot}_image" ) );
		if ( $img ) {
			$images[ $slot ] = $img;
		}
		$pos = maxmet_sanitize_position( get_theme_mod( "maxmet_{$slot}_position" ) );
		if ( $pos ) {
			$images[ $slot ]['position'] = $pos;
		} elseif ( $img ) {
			unset( $images[ $slot ]['position'] );
		}
	}

	$gallery = array();
	foreach ( maxmet_parse_ids( get_theme_mod( 'maxmet_gallery' ) ) as $id ) {
		$img = maxmet_attachment_image( $id, 'medium_large' );
		if ( $img ) {
			$gallery[] = $img;
		}
	}
	if ( $gallery ) {
		$images['gallery'] = $gallery;
	}

	return $images;
}

/** Share image (og:image): the hero photo. Returns [ url, width, height ]. */
function maxmet_share_image() {
	$id = absint( get_theme_mod( 'maxmet_hero_image' ) );
	if ( $id && wp_attachment_is_image( $id ) ) {
		$src = wp_get_attachment_image_src( $id, 'large' );
		if ( $src ) {
			return array( $src[0], $src[1], $src[2] );
		}
	}
	return array( maxmet_asset( 'img/og-image.jpg' ), 1200, 630 );
}
