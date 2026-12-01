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

	$hero = array(
		'src'      => $u . 'hero-1280.webp',
		'srcset'   => "{$u}hero-640.webp 640w, {$u}hero-1280.webp 1280w, {$u}hero-2000.webp 2000w",
		'position' => '65% 55%',
		'alt'      => array(
			'sv' => 'Svetsare i skyddshjälm svetsar, gnistor yr i verkstaden',
			'fi' => 'Hitsaaja suojakypärässä hitsaa, kipinät lentävät pajalla',
		),
	);

	$about = array(
		'src'    => $u . 'about-1200.webp',
		'srcset' => "{$u}about-600.webp 600w, {$u}about-1200.webp 1200w",
		'alt'    => array(
			'sv' => 'Svetsare arbetar på en stålkonstruktion i verkstaden',
			'fi' => 'Hitsaaja työstää teräsrakennetta pajalla',
		),
	);

	// [ width of the large file, sv, fi ] – in display order (photo 1 first)
	$g = array(
		array( 933, 'Svetsning av en stålprofil', 'Teräsprofiilin hitsausta' ),
		array( 1400, 'Specialtillverkade metalldelar på en ritning', 'Mittatilauksena valmistettuja metalliosia piirustuksen päällä' ),
		array( 933, 'Laserskärning av stålplåt', 'Teräslevyn laserleikkausta' ),
		array( 1400, 'Närbild på svetsning med gnistor', 'Lähikuva hitsauksesta ja kipinöistä' ),
		array( 1050, 'Trappa med räcken i rostfritt stål', 'Portaikko ruostumattomin teräskaitein' ),
		array( 1400, 'Plåt bockas i en kantpress', 'Ohutlevyä särmätään särmäyspuristimella' ),
		array( 1400, 'Borrning i en metallstång', 'Metallitangon poraus' ),
		array( 933, 'Ståltrappa med räcken', 'Teräsportaat kaiteineen' ),
		array( 1120, 'TIG-svetsning på nära håll', 'TIG-hitsausta lähikuvassa' ),
		array( 1120, 'Vinkelslip bearbetar en stålbalk', 'Kulmahiomakone työstää teräspalkkia' ),
		array( 1098, 'Färdiga metallflänsar i rad', 'Valmiita metallilaippoja riveissä' ),
		array( 1400, 'Serie av perforerade metallvinklar', "Sarja rei'itettyjä metallikulmia" ),
		array( 1400, 'Slipning av metall med gnistor', 'Metallin hiontaa, kipinöitä' ),
		array( 1400, 'Stålrullar i ett lager', 'Teräskeloja varastossa' ),
	);
	$gallery = array();
	foreach ( $g as $i => $row ) {
		$n         = sprintf( '%02d', $i + 1 );
		$small     = "{$u}gallery-{$n}-450.webp";
		$large     = "{$u}gallery-{$n}-full.webp";
		$gallery[] = array(
			'src'    => $small,
			'srcset' => "{$small} 450w, {$large} {$row[0]}w",
			'full'   => $large,
			'alt'    => array( 'sv' => $row[1], 'fi' => $row[2] ),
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
