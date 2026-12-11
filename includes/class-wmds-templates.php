<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WMDS_Templates {
	const HANDLE = 'wmds';

	const SUBDIR = 'wp-mobile-de-sync';

	/** @var string[] */
	private static $tags = array( 'vehicles' );

	/** @var string[] */
	private static $styled_tags = array( 'vehicle-filter', 'vehicle-count', 'vehicle-enquiry' );

	public static function init() {
		add_filter( 'template_include', array( __CLASS__, 'template_include' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );

		foreach ( self::$tags as $tag ) {
			add_shortcode( $tag, array( __CLASS__, 'shortcode' ) );
		}
	}

	/**
	 * @param string $file
	 * @return string
	 */
	public static function locate( $file ) {
		$file = ltrim( (string) $file, '/' );

		$found = '';
		if ( function_exists( 'locate_template' ) ) {
			$found = locate_template(
				array(
					self::SUBDIR . '/' . $file,
					$file,
				)
			);
		}

		if ( '' === $found ) {
			$candidate = WMDS_DIR . 'templates/' . $file;
			$found     = file_exists( $candidate ) ? $candidate : '';
		}

		return apply_filters( 'wmds_template', $found, $file );
	}

	/**
	 * @param string $file
	 * @param array  $args
	 */
	public static function render( $file, $args = array() ) {
		$path = self::locate( $file );
		if ( '' === $path || ! file_exists( $path ) ) {
			return;
		}

		self::include_template( $path, $args );
	}

	/**
	 * @param string $path
	 * @param array  $args
	 */
	private static function include_template( $path, $args ) {
		if ( isset( $args['atts'] ) ) {
			$atts = $args['atts']; // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable -- read by the included template.
		}

		include $path;
	}

	/**
	 * @param string $template
	 * @return string
	 */
	public static function template_include( $template ) {
		if ( is_singular( WMDS_CPT ) ) {
			$file = 'single-' . WMDS_CPT . '.php';
		} elseif ( is_post_type_archive( WMDS_CPT ) ) {
			$file = 'archive-' . WMDS_CPT . '.php';
		} else {
			return $template;
		}

		$found = self::locate( $file );

		return '' !== $found ? $found : $template;
	}

	/** @return array{0:string,1:string} */
	public static function wrapper() {
		$wrapper = array( '', '' );

		if ( function_exists( 'get_template' ) && 'salient' === get_template() ) {
			$wrapper = array(
				'<div class="container-wrap"><div class="container main-content wmds-theme-frame"><div class="row">',
				'</div></div></div>',
			);
		}

		$wrapper = apply_filters( 'wmds_theme_wrapper', $wrapper );

		return ( is_array( $wrapper ) && isset( $wrapper[0], $wrapper[1] ) ) ? array( (string) $wrapper[0], (string) $wrapper[1] ) : array( '', '' );
	}

	/** @return bool */
	public static function is_block_theme() {
		return function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();
	}

	public static function header() {
		if ( self::is_block_theme() ) {
			ob_start();

			return;
		}

		get_header();

		echo self::wrapper()[0]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup, or what a theme passes through the filter.
	}

	public static function footer() {
		if ( ! self::is_block_theme() ) {
			echo self::wrapper()[1]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- see header().

			get_footer();

			return;
		}

		$content = (string) ob_get_clean();

		$header = self::template_part( 'header' );
		$footer = self::template_part( 'footer' );
		$main   = do_blocks( '<!-- wp:group {"tagName":"main","layout":{"type":"constrained"}} --><main class="wp-block-group">wmds-content-goes-here</main><!-- /wp:group -->' );
		$main   = str_replace( 'wmds-content-goes-here', $content, $main );
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
		<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
		<?php wp_body_open(); ?>
<div class="wp-site-blocks">
		<?php
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered blocks and the template's own, already escaped output.
		echo $header;
		echo $main;
		echo $footer;
		// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
		?>
</div>
		<?php wp_footer(); ?>
</body>
</html>
		<?php
	}

	/**
	 * @param string $slug
	 * @return string
	 */
	private static function template_part( $slug ) {
		$part = get_block_template( get_stylesheet() . '//' . $slug, 'wp_template_part' );
		if ( ! $part || empty( $part->content ) ) {
			return '';
		}

		return do_blocks(
			sprintf(
				'<!-- wp:template-part {"slug":"%1$s","theme":"%2$s","area":"%1$s","tagName":"%1$s"} /-->',
				$slug,
				esc_attr( get_stylesheet() )
			)
		);
	}

	/**
	 * @param string $name
	 * @return string
	 */
	public static function icon( $name ) {
		$paths = array(
			'mileage'       => '<path d="M4 16a8 8 0 1 1 16 0"/><path d="M12 16l4.5-5"/><circle cx="12" cy="16" r="1.25"/>',
			'registration'  => '<rect x="3.5" y="5" width="17" height="15" rx="2.5"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
			'power'         => '<path d="M13.5 3L5 13.5h6.5L10.5 21 19 10.5h-6.5z"/>',
			'gearbox'       => '<circle cx="6" cy="5.5" r="1.75"/><circle cx="12" cy="5.5" r="1.75"/><circle cx="18" cy="5.5" r="1.75"/><circle cx="6" cy="18.5" r="1.75"/><circle cx="12" cy="18.5" r="1.75"/><path d="M6 7.25v9.5M12 7.25v9.5M18 7.25V12H6"/>',
			'fuel'          => '<path d="M5 21V5.5A2.5 2.5 0 0 1 7.5 3h5A2.5 2.5 0 0 1 15 5.5V21M3.5 21h13M5 10h10"/><path d="M15 8.5l3 3V17a1.5 1.5 0 0 0 3 0V9.5L18.5 7"/>',
			'arrow-right'   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
			'arrow-left'    => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
			'chevron-left'  => '<path d="M15 5l-7 7 7 7"/>',
			'chevron-right' => '<path d="M9 5l7 7-7 7"/>',
			'chevron-down'  => '<path d="M6 9l6 6 6-6"/>',
			'close'         => '<path d="M6 6l12 12M18 6L6 18"/>',
			'phone'         => '<path d="M5.5 3.5h3.5l2 5-2.5 1.75a11.5 11.5 0 0 0 5.25 5.25L15.5 13l5 2v3.5a2 2 0 0 1-2 2A16.5 16.5 0 0 1 3.5 5.5a2 2 0 0 1 2-2z"/>',
			'mail'          => '<rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M3.5 7l8.5 6 8.5-6"/>',
			'message'       => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3h11A2.5 2.5 0 0 1 20 5.5v9a2.5 2.5 0 0 1-2.5 2.5H10l-4.5 4v-4h-1A.5.5 0 0 1 4 16.5z"/>',
			'check'         => '<path d="M5 12.5l4.5 4.5L19 7"/>',
			'sliders'       => '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
			'search'        => '<circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4.25-4.25"/>',
			'images'        => '<rect x="3" y="5" width="18" height="14" rx="2.5"/><circle cx="9" cy="10" r="1.75"/><path d="M21 16l-5-5-9 8"/>',
			'share'         => '<circle cx="17.5" cy="5.5" r="2.5"/><circle cx="6.5" cy="12" r="2.5"/><circle cx="17.5" cy="18.5" r="2.5"/><path d="M8.7 10.8l6.6-4M8.7 13.2l6.6 4"/>',
			'link'          => '<path d="M10 14a4.5 4.5 0 0 0 6.4 0l3-3a4.5 4.5 0 0 0-6.4-6.4l-1 1"/><path d="M14 10a4.5 4.5 0 0 0-6.4 0l-3 3a4.5 4.5 0 0 0 6.4 6.4l1-1"/>',
			'whatsapp'      => '<path d="M4 20l1.2-3.6A8.3 8.3 0 1 1 8.1 19z"/><path d="M9.2 8.6c-.3 2.9 3.3 6.5 6.2 6.2l.8-1.6-1.9-.9-.9.8a4 4 0 0 1-2-2l.8-.9-.9-1.9z"/>',
			'facebook'      => '<rect x="3.5" y="3.5" width="17" height="17" rx="4"/><path d="M15.5 7.5h-1.6a2.4 2.4 0 0 0-2.4 2.4v10.6M9.5 12.5h5.5"/>',
		);

		if ( ! isset( $paths[ $name ] ) ) {
			return '';
		}

		return '<svg class="wmds-icon wmds-icon--' . $name . '" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
	}

	/** @param string $name */
	public static function the_icon( $name ) {
		echo self::icon( $name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from a fixed table above, nothing in it comes from outside.
	}

	/**
	 * @param string $class
	 * @return string
	 */
	public static function vehicle_icon( $class ) {
		$paths = array(
			'Car'                 => '<path d="M6 17.5h-1a2 2 0 0 1-2-2v-2.3a2 2 0 0 1 1.6-1.96L9 10.5l3.6-3.3a2.5 2.5 0 0 1 1.7-.7h7.2a2.5 2.5 0 0 1 1.9.87l3.1 3.63 3.9.62a2 2 0 0 1 1.7 1.98v1.9a2 2 0 0 1-2 2H30"/><path d="M13 17.5h10M9 10.5h17.5M18.5 6.5v4"/><circle cx="9.5" cy="17.5" r="2.5"/><circle cx="26.5" cy="17.5" r="2.5"/>',
			'Motorbike'           => '<circle cx="7.5" cy="15.5" r="4"/><circle cx="28.5" cy="15.5" r="4"/><path d="M28.5 15.5L24.5 6H22M7.5 15.5l5-5.5h9l3 3.5M12.5 10l-3-2.5H6.5M15 15.5h5.5l3-3.5"/>',
			'Motorhome'           => '<path d="M6 17.5h-1a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h19a2 2 0 0 1 2 2v3.5l4.4 1.1a2 2 0 0 1 1.6 1.95v2.95a2 2 0 0 1-2 2H30"/><path d="M13 17.5h10M26 9.5v2h5.5"/><rect x="7" y="7.5" width="6" height="4" rx="1"/><path d="M17 7.5h5"/><circle cx="9.5" cy="17.5" r="2.5"/><circle cx="26.5" cy="17.5" r="2.5"/>',
			'VanUpTo7500'         => '<path d="M6 17.5h-1a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h17.6a2 2 0 0 1 1.5.68l4.6 5.32 2.06.52a2 2 0 0 1 1.54 1.94v2.04a2 2 0 0 1-2 2H30"/><path d="M13 17.5h10M23 5.5V11h5.5"/><circle cx="9.5" cy="17.5" r="2.5"/><circle cx="26.5" cy="17.5" r="2.5"/>',
			'TruckOver7500'       => '<rect x="3" y="4" width="18" height="10.5" rx="1.5"/><path d="M21 8h4.8a1.5 1.5 0 0 1 1.2.6l3.2 4.25a1.5 1.5 0 0 1 .3.9v3.75M21 14.5v3h3M10.5 17.5H14"/><path d="M23.5 10.5h2.25l1.5 2H23.5z"/><circle cx="7.5" cy="17.5" r="2.5"/><circle cx="17" cy="17.5" r="2.5"/><circle cx="27" cy="17.5" r="2.5"/>',
			'SemiTrailerTruck'    => '<path d="M19.5 14.5v-8A1.5 1.5 0 0 1 21 5h4.25a1.5 1.5 0 0 1 1.2.6l3.75 5a1.5 1.5 0 0 1 .3.9v6M3.5 14.5h16v3h4.5M5 12h9"/><path d="M22 7.5h3l2 3h-5z"/><circle cx="7.5" cy="17.5" r="2.5"/><circle cx="13.5" cy="17.5" r="2.5"/><circle cx="27" cy="17.5" r="2.5"/>',
			'SemiTrailer'         => '<rect x="2.5" y="4" width="31" height="10.5" rx="1.5"/><path d="M8 14.5v4M6.5 18.5h3"/><circle cx="22" cy="17.5" r="2.5"/><circle cx="28" cy="17.5" r="2.5"/>',
			'Trailer'             => '<rect x="11" y="5" width="21.5" height="9.5" rx="1.5"/><path d="M11 12.5l-7.5 3M6.5 14.5v3.5"/><circle cx="22" cy="17" r="2.5"/>',
			'Bus'                 => '<path d="M6 17.5h-1a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h24.3a2 2 0 0 1 1.95 1.56L33 13.4v2.1a2 2 0 0 1-2 2H30"/><path d="M13 17.5h10M3 11h29.4M10 4v7M17 4v7M24 4v7"/><circle cx="9.5" cy="17.5" r="2.5"/><circle cx="26.5" cy="17.5" r="2.5"/>',
			'AgriculturalVehicle' => '<circle cx="10" cy="14.5" r="5.5"/><circle cx="10" cy="14.5" r="1.5"/><circle cx="27.5" cy="17" r="3"/><path d="M5.5 10V4.5a1 1 0 0 1 1-1h7.2a1 1 0 0 1 1 .8l1.05 5.2H27a1 1 0 0 1 .9.55L30 14.3M15.5 17h9M23 9.5V6"/>',
			'ConstructionMachine' => '<rect x="3" y="16" width="17" height="4.5" rx="2.25"/><path d="M4.5 16v-4.5a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1V16M7 10.5v-4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1v4M16.5 12.5L23 5l7 4.5 1.5 6"/><path d="M29 15.5h4.5l-1 3h-2z"/>',
			'ForkLiftTruck'       => '<path d="M3.5 16.5V12a1.5 1.5 0 0 1 1.5-1.5h3.5L11 5h6.5v11.5M11 5v5.5H8.5M17.5 10.5H21"/><path d="M22.5 3v15.5h10M22.5 12h3"/><circle cx="7.5" cy="17.5" r="2.5"/><circle cx="17" cy="17.5" r="2.5"/>',
			'EstateCar'           => '<path d="M6 17.5h-1a2 2 0 0 1-2-2v-2.3a2 2 0 0 1 1.6-1.96L9 10.5l3.6-3.3a2.5 2.5 0 0 1 1.7-.7H29.4a1.5 1.5 0 0 1 1.44 1.08l2.08 7.17a2 2 0 0 1 .08.56v.69a2 2 0 0 1-2 2H30"/><path d="M13 17.5h10M9 10.5h22.7M18.5 6.5v4M25.5 6.5v4"/><circle cx="9.5" cy="17.5" r="2.5"/><circle cx="26.5" cy="17.5" r="2.5"/>',
			'Cabrio'              => '<path d="M6 17.5h-1a2 2 0 0 1-2-2v-2.3a2 2 0 0 1 1.6-1.96L9.5 10.5H31a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2h-1"/><path d="M13 17.5h10M12.5 10.5l2.5-3.5M20.5 10.5V8"/><circle cx="9.5" cy="17.5" r="2.5"/><circle cx="26.5" cy="17.5" r="2.5"/>',
			'OffRoad'             => '<path d="M6 17.5h-1a2 2 0 0 1-2-2v-3.1a2 2 0 0 1 1.6-1.96l3.4-.69 3.4-4.03A2 2 0 0 1 12.93 5H29a2 2 0 0 1 1.94 1.5l1.94 7.6a2 2 0 0 1 .12.7v.7a2 2 0 0 1-2 2H30"/><path d="M13 17.5h10M8 10h23.8M19.5 5v5"/><circle cx="9.5" cy="17.5" r="2.5"/><circle cx="26.5" cy="17.5" r="2.5"/>',
			'SmallCar'            => '<path d="M8.5 17.5H8a2 2 0 0 1-2-2v-2.4a2 2 0 0 1 1.5-1.94l3.2-.8 3.1-3.5A2.5 2.5 0 0 1 15.67 6h7.08a2 2 0 0 1 1.84 1.21l2.6 6.09a2 2 0 0 1 .16.79V17.5"/><path d="M16 17.5h4.5M10.7 10.4h16M19.5 6v4.4"/><circle cx="12" cy="17.5" r="2.5"/><circle cx="23.5" cy="17.5" r="2.5"/>',
			'SportsCar'           => '<path d="M6 17.5h-1a2 2 0 0 1-2-2v-1.6a2 2 0 0 1 1.5-1.94L10 10.5l4.4-2.7a3 3 0 0 1 1.57-.45h4.3a3 3 0 0 1 1.93.7L26.5 11l4.85.7a2 2 0 0 1 1.65 1.98v1.82a2 2 0 0 1-2 2H30"/><path d="M13 17.5h10M10 10.5h16.5"/><circle cx="9.5" cy="17.5" r="2.5"/><circle cx="26.5" cy="17.5" r="2.5"/>',
			'Van'                 => '<path d="M6 17.5h-1a2 2 0 0 1-2-2v-2.7a2 2 0 0 1 1.3-1.87L7.5 9.7l3.7-4.04A2 2 0 0 1 12.68 5H30a2 2 0 0 1 2 1.86l.6 8.5a2 2 0 0 1-2 2.14H30"/><path d="M13 17.5h10M7.5 9.7h24.3M17 5v4.7M24.5 5v4.7"/><circle cx="9.5" cy="17.5" r="2.5"/><circle cx="26.5" cy="17.5" r="2.5"/>',
		);

		$aliases = array(
			'Limousine' => 'Car',
			'OtherCar'  => 'Car',
		);

		$class = (string) $class;
		$class = isset( $aliases[ $class ] ) ? $aliases[ $class ] : $class;

		if ( ! isset( $paths[ $class ] ) ) {
			return '';
		}

		return '<svg class="wmds-icon wmds-icon--vehicle" viewBox="0 0 36 24" width="36" height="24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $class ] . '</svg>';
	}

	/** @param string $class */
	public static function the_vehicle_icon( $class ) {
		echo self::vehicle_icon( $class ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from a fixed table above, nothing in it comes from outside.
	}

	/** @return string */
	public static function wrapper_class() {
		return self::is_block_theme() ? ' alignwide' : ' wmds-page';
	}

	/**
	 * @param array  $atts
	 * @param string $content
	 * @return string
	 */
	public static function shortcode( $atts, $content = null ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- see above.
		self::maybe_enqueue( true );

		ob_start();
		self::render( 'vehicle-list.php', array( 'atts' => $atts ) );
		$output = ob_get_clean();

		wp_reset_postdata();

		return $output;
	}

	public static function enqueue() {
		self::register();
		self::maybe_enqueue( self::styles_needed() );
	}

	/** @return bool */
	public static function styles_needed() {
		if ( is_singular( WMDS_CPT ) || is_post_type_archive( WMDS_CPT ) ) {
			return true;
		}

		if ( ! is_singular() ) {
			return false;
		}

		$post = get_post();
		if ( ! $post instanceof WP_Post ) {
			return false;
		}

		foreach ( array_merge( self::$tags, self::$styled_tags ) as $tag ) {
			if ( has_shortcode( $post->post_content, $tag ) ) {
				return true;
			}
		}

		if ( function_exists( 'has_block' ) ) {
			foreach ( WMDS_Blocks::styled_names() as $block ) {
				if ( has_block( $block, $post ) ) {
					return true;
				}
			}
		}

		return false;
	}

	/** @param bool $needed */
	public static function maybe_enqueue( $needed ) {
		if ( ! apply_filters( 'wmds_enqueue_styles', (bool) $needed ) ) {
			return;
		}

		self::register();
		wp_enqueue_style( self::HANDLE );
		wp_enqueue_script( self::HANDLE );
	}

	public static function register() {
		if ( ! wp_script_is( self::HANDLE, 'registered' ) ) {
			wp_register_script( self::HANDLE, WMDS_URL . 'assets/wmds.js', array(), WMDS_VERSION, true );
		}

		if ( wp_style_is( self::HANDLE, 'registered' ) ) {
			return;
		}

		wp_register_style( self::HANDLE, WMDS_URL . 'assets/wmds.css', array(), WMDS_VERSION );

		$style = WMDS_Style::css();
		if ( '' !== $style ) {
			wp_add_inline_style( self::HANDLE, $style );
		}
	}
}
