<?php
/**
 * Appearance → Customize:
 *   Maxmet: Photos       hero, about and gallery photos from the Media Library (+ focal points)
 *   Maxmet: Quote form   who receives the quote requests
 */

defined( 'ABSPATH' ) || exit;

add_action( 'customize_register', 'maxmet_customize_register' );

function maxmet_customize_register( WP_Customize_Manager $wp_customize ) {

	/** Gallery picker: opens the Media Library's gallery editor (choose, drag to reorder). */
	class Maxmet_Gallery_Control extends WP_Customize_Control {
		public $type = 'maxmet_gallery';

		public function enqueue() {
			wp_enqueue_media();
			wp_enqueue_script( 'maxmet-customizer-gallery', maxmet_asset( 'js/customizer-gallery.js' ), array( 'jquery', 'customize-controls', 'media-editor' ), MAXMET_VERSION, true );
		}

		public function render_content() {
			$ids      = maxmet_parse_ids( $this->value() );
			$defaults = wp_list_pluck( maxmet_default_images()['gallery'], 'src' );
			?>
			<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
			<span class="description customize-control-description"><?php echo wp_kses_post( $this->description ); ?></span>
			<p class="maxmet-gallery-status"></p>
			<ul class="maxmet-gallery-thumbs" data-defaults="<?php echo esc_attr( wp_json_encode( $defaults ) ); ?>">
				<?php
				foreach ( $ids as $id ) {
					$thumb = wp_get_attachment_image_url( $id, 'thumbnail' );
					if ( $thumb ) {
						printf( '<li><img src="%s" alt=""></li>', esc_url( $thumb ) );
					}
				}
				?>
			</ul>
			<p>
				<button type="button" class="button maxmet-gallery-edit"><?php esc_html_e( 'Choose gallery photos', 'maxmet-site' ); ?></button>
				<button type="button" class="button-link maxmet-gallery-reset"><?php esc_html_e( 'Use the built-in photos', 'maxmet-site' ); ?></button>
			</p>
			<input type="hidden" class="maxmet-gallery-value" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>" <?php $this->link(); ?>>
			<?php
		}
	}

	$wp_customize->add_section(
		'maxmet_photos',
		array(
			'title'       => __( 'Maxmet: Photos', 'maxmet-site' ),
			'priority'    => 30,
			'description' => __( 'Choose photos from the Media Library. Leave a photo empty to use the built-in one. On the site, a photo\'s "Alt text" is used in Swedish and its "Caption" in Finnish (fill them in under Media → Library).', 'maxmet-site' ),
		)
	);

	$thumb = function ( $file ) {
		return '<img src="' . esc_url( maxmet_asset( 'img/photos/' . $file ) ) . '" alt="" style="display:block;width:100%;max-width:160px;height:auto;margin-top:6px;border-radius:2px">';
	};

	$slots = array(
		'hero'  => array(
			'label'   => __( 'Hero photo (top of the page)', 'maxmet-site' ),
			'default' => 'hero-640.webp',
			'tip'     => __( 'Wide (landscape) photo, at least 2000 px wide.', 'maxmet-site' ),
		),
		'about' => array(
			'label'   => __( 'About photo ("Om oss")', 'maxmet-site' ),
			'default' => 'about-640.webp',
			'tip'     => __( 'Shown in a 4:5 frame; about 1200–1600 px wide.', 'maxmet-site' ),
		),
	);

	foreach ( $slots as $slot => $s ) {
		$wp_customize->add_setting(
			"maxmet_{$slot}_image",
			array(
				'default'           => 0,
				'sanitize_callback' => 'absint',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Media_Control(
				$wp_customize,
				"maxmet_{$slot}_image",
				array(
					'label'       => $s['label'],
					'section'     => 'maxmet_photos',
					'mime_type'   => 'image',
					'description' => $s['tip'] . ' ' . __( 'Built-in photo (used when empty):', 'maxmet-site' ) . $thumb( $s['default'] ),
				)
			)
		);

		$wp_customize->add_setting(
			"maxmet_{$slot}_position",
			array(
				'default'           => '',
				'sanitize_callback' => 'maxmet_sanitize_position',
			)
		);
		$wp_customize->add_control(
			"maxmet_{$slot}_position",
			array(
				'label'       => __( 'Focal point (optional)', 'maxmet-site' ),
				'description' => __( 'If an important part of the photo is cropped away, enter which part to keep visible: horizontal % then vertical %, e.g. 50% 30% keeps the upper middle. Leave empty for the default.', 'maxmet-site' ),
				'section'     => 'maxmet_photos',
				'type'        => 'text',
				'input_attrs' => array( 'placeholder' => 'hero' === $slot ? '65% 55%' : '50% 50%' ),
			)
		);
	}

	$wp_customize->add_setting(
		'maxmet_gallery',
		array(
			'default'           => '',
			'sanitize_callback' => function ( $value ) {
				return implode( ',', maxmet_parse_ids( $value ) );
			},
		)
	);
	$wp_customize->add_control(
		new Maxmet_Gallery_Control(
			$wp_customize,
			'maxmet_gallery',
			array(
				'label'       => __( 'Gallery photos ("Galleri")', 'maxmet-site' ),
				'section'     => 'maxmet_photos',
				'description' => __( 'Any number of photos. Drag to change the order – put the best first: desktop shows the first 6 and the rest behind "Visa fler bilder". In the Media Library window, select the photos, then click "Create a new gallery" and "Insert gallery" (or "Update gallery").', 'maxmet-site' ),
			)
		)
	);

	/* ---------- Quote form ---------- */
	$wp_customize->add_section(
		'maxmet_quote',
		array(
			'title'    => __( 'Maxmet: Quote form', 'maxmet-site' ),
			'priority' => 31,
		)
	);
	$wp_customize->add_setting(
		'maxmet_quote_to',
		array(
			'default'           => MAXMET_DEFAULT_QUOTE_TO,
			'sanitize_callback' => 'sanitize_email',
		)
	);
	$wp_customize->add_control(
		'maxmet_quote_to',
		array(
			'label'       => __( 'Send quote requests to', 'maxmet-site' ),
			'description' => __( 'Email address that receives the "Begär offert" form. The visitor\'s email is set as reply-to, so you can answer with Reply.', 'maxmet-site' ),
			'section'     => 'maxmet_quote',
			'type'        => 'email',
		)
	);
}

/** Customize only: hide the WordPress gallery settings (columns etc.) that the site doesn't use. */
add_action(
	'customize_controls_print_styles',
	function () {
		echo '<style>.media-modal .gallery-settings{display:none}.maxmet-gallery-thumbs{display:grid;grid-template-columns:repeat(4,1fr);gap:4px;margin:8px 0}.maxmet-gallery-thumbs img{display:block;width:100%;aspect-ratio:1;object-fit:cover;border-radius:2px}.maxmet-gallery-status{margin:6px 0 0;font-style:italic}</style>';
	}
);
