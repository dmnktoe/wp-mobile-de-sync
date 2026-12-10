<?php

$GLOBALS['wmds_test_filters']     = array();
$GLOBALS['wmds_test_styles']      = array();
$GLOBALS['wmds_test_scripts']     = array();
$GLOBALS['wmds_test_theme_files'] = array();
$GLOBALS['wmds_test_query']       = array();

function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['wmds_test_filters'][ $hook ][] = $callback;

	return true;
}

function apply_filters( $hook, $value ) {
	$args = array_slice( func_get_args(), 1 );

	if ( empty( $GLOBALS['wmds_test_filters'][ $hook ] ) ) {
		return $value;
	}

	foreach ( $GLOBALS['wmds_test_filters'][ $hook ] as $callback ) {
		$value   = call_user_func_array( $callback, $args );
		$args[0] = $value;
	}

	return $value;
}

function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	return true;
}

function locate_template( $templates ) {
	foreach ( (array) $templates as $template ) {
		if ( isset( $GLOBALS['wmds_test_theme_files'][ $template ] ) ) {
			return $GLOBALS['wmds_test_theme_files'][ $template ];
		}
	}

	return '';
}

function is_singular( $post_types = '' ) {
	$current = isset( $GLOBALS['wmds_test_query']['singular'] ) ? $GLOBALS['wmds_test_query']['singular'] : '';

	if ( '' === $current ) {
		return false;
	}

	return '' === $post_types ? true : $current === $post_types;
}

function is_post_type_archive( $post_types = '' ) {
	$current = isset( $GLOBALS['wmds_test_query']['archive'] ) ? $GLOBALS['wmds_test_query']['archive'] : '';

	return '' !== $current && $current === $post_types;
}

function get_post( $post = null ) {
	return isset( $GLOBALS['wmds_test_query']['post'] ) ? $GLOBALS['wmds_test_query']['post'] : null;
}

function has_shortcode( $content, $tag ) {
	return false !== strpos( (string) $content, '[' . $tag );
}

function has_block( $block_name, $post = null ) {
	$content = '';
	if ( $post instanceof WP_Post ) {
		$content = $post->post_content;
	} elseif ( is_string( $post ) ) {
		$content = $post;
	} elseif ( isset( $GLOBALS['wmds_test_query']['post'] ) && $GLOBALS['wmds_test_query']['post'] instanceof WP_Post ) {
		$content = $GLOBALS['wmds_test_query']['post']->post_content;
	}

	return false !== strpos( (string) $content, '<!-- wp:' . $block_name );
}

function wp_style_is( $handle, $state = 'enqueued' ) {
	if ( 'registered' === $state ) {
		return isset( $GLOBALS['wmds_test_styles'][ $handle ] );
	}

	return ! empty( $GLOBALS['wmds_test_styles'][ $handle ]['enqueued'] );
}

function wp_register_style( $handle, $src, $deps = array(), $version = false ) {
	$GLOBALS['wmds_test_styles'][ $handle ] = array(
		'src'      => $src,
		'version'  => $version,
		'enqueued' => false,
	);

	return true;
}

function wp_enqueue_style( $handle ) {
	if ( ! isset( $GLOBALS['wmds_test_styles'][ $handle ] ) ) {
		return;
	}

	$GLOBALS['wmds_test_styles'][ $handle ]['enqueued'] = true;
}

function wp_script_is( $handle, $state = 'enqueued' ) {
	if ( 'registered' === $state ) {
		return isset( $GLOBALS['wmds_test_scripts'][ $handle ] );
	}

	return ! empty( $GLOBALS['wmds_test_scripts'][ $handle ]['enqueued'] );
}

function wp_register_script( $handle, $src, $deps = array(), $version = false, $in_footer = false ) {
	$GLOBALS['wmds_test_scripts'][ $handle ] = array(
		'src'      => $src,
		'version'  => $version,
		'footer'   => $in_footer,
		'enqueued' => false,
	);

	return true;
}

function wp_enqueue_script( $handle ) {
	if ( ! isset( $GLOBALS['wmds_test_scripts'][ $handle ] ) ) {
		return;
	}

	$GLOBALS['wmds_test_scripts'][ $handle ]['enqueued'] = true;
}

class WP_Post {
	public $post_content = '';

	public function __construct( $content = '' ) {
		$this->post_content = $content;
	}
}

require_once __DIR__ . '/bootstrap.php';

define( 'WMDS_DIR', dirname( __DIR__ ) . '/' );
define( 'WMDS_URL', 'https://example.invalid/wp-content/plugins/wp-mobile-de-sync/' );
define( 'WMDS_VERSION', '0.0.0-test' );
define( 'WMDS_CPT', 'fahrzeuge' );

require_once __DIR__ . '/../includes/class-wmds-templates.php';
require_once __DIR__ . '/../includes/class-wmds-blocks.php';

function wmds_test_reset() {
	$GLOBALS['wmds_test_styles']      = array();
	$GLOBALS['wmds_test_scripts']     = array();
	$GLOBALS['wmds_test_theme_files'] = array();
	$GLOBALS['wmds_test_query']       = array();
	$GLOBALS['wmds_test_filters']     = array();
}

wmds_section( 'Template resolution: the theme wins, the plugin fills in' );

wmds_test_reset();
wmds_assert(
	'no override: the bundled template',
	WMDS_DIR . 'templates/vehicle-list.php',
	WMDS_Templates::locate( 'vehicle-list.php' )
);

$GLOBALS['wmds_test_theme_files']['vehicle-list.php'] = '/theme/vehicle-list.php';
wmds_assert(
	'theme root beats the plugin',
	'/theme/vehicle-list.php',
	WMDS_Templates::locate( 'vehicle-list.php' )
);

$GLOBALS['wmds_test_theme_files']['wp-mobile-de-sync/vehicle-list.php'] = '/theme/wp-mobile-de-sync/vehicle-list.php';
wmds_assert(
	'the subdirectory beats the theme root',
	'/theme/wp-mobile-de-sync/vehicle-list.php',
	WMDS_Templates::locate( 'vehicle-list.php' )
);

wmds_test_reset();
wmds_assert(
	'the card is a template of its own',
	WMDS_DIR . 'templates/parts/vehicle-card.php',
	WMDS_Templates::locate( 'parts/vehicle-card.php' )
);

wmds_assert( 'nothing anywhere stays empty', '', WMDS_Templates::locate( 'does-not-exist.php' ) );

wmds_section( 'Icons' );

wmds_assert_contains( 'a known icon is an svg', '<svg class="wmds-icon wmds-icon--mileage"', WMDS_Templates::icon( 'mileage' ) );
wmds_assert_contains( 'hidden from screen readers', 'aria-hidden="true"', WMDS_Templates::icon( 'fuel' ) );
wmds_assert( 'an unknown one is nothing', '', WMDS_Templates::icon( 'does-not-exist' ) );

foreach ( array( 'Car', 'Motorbike', 'Motorhome', 'VanUpTo7500', 'TruckOver7500', 'Trailer', 'SemiTrailer', 'SemiTrailerTruck', 'Bus', 'AgriculturalVehicle', 'ConstructionMachine', 'ForkLiftTruck' ) as $wmds_class ) {
	wmds_assert_contains( 'vehicle class ' . $wmds_class . ' has an icon', '<svg class="wmds-icon wmds-icon--vehicle"', WMDS_Templates::vehicle_icon( $wmds_class ) );
}
wmds_assert_contains( 'a vehicle icon is hidden from screen readers', 'aria-hidden="true"', WMDS_Templates::vehicle_icon( 'Car' ) );
wmds_assert( 'an unknown vehicle class has none', '', WMDS_Templates::vehicle_icon( 'Spaceship' ) );
foreach ( array( 'Limousine', 'EstateCar', 'Cabrio', 'OffRoad', 'SmallCar', 'SportsCar', 'Van', 'OtherCar' ) as $wmds_body ) {
	wmds_assert_contains( 'car body type ' . $wmds_body . ' has an icon', '<svg class="wmds-icon wmds-icon--vehicle"', WMDS_Templates::vehicle_icon( $wmds_body ) );
}
wmds_assert( 'a saloon looks like a car', WMDS_Templates::vehicle_icon( 'Car' ), WMDS_Templates::vehicle_icon( 'Limousine' ) );
wmds_assert( 'a body type mobile.de lists by the dozen has none', '', WMDS_Templates::vehicle_icon( 'CaterpillarDigger' ) );
wmds_assert( 'and neither has an empty one', '', WMDS_Templates::vehicle_icon( '' ) );
wmds_assert_contains( 'the filter sheet closes with an icon', '<svg class="wmds-icon wmds-icon--close"', WMDS_Templates::icon( 'close' ) );

add_filter(
	'wmds_template',
	function ( $found, $file ) {
		return 'parts/vehicle-card.php' === $file ? '/elsewhere/card.php' : $found;
	}
);
wmds_assert( 'the filter has the last word', '/elsewhere/card.php', WMDS_Templates::locate( 'parts/vehicle-card.php' ) );

wmds_section( 'The stylesheet follows the templates, not the post type' );

wmds_test_reset();
$GLOBALS['wmds_test_query']['singular'] = WMDS_CPT;
wmds_assert( 'a vehicle page needs it', true, WMDS_Templates::styles_needed() );

wmds_test_reset();
$GLOBALS['wmds_test_query']['archive'] = WMDS_CPT;
wmds_assert( 'the vehicle archive needs it', true, WMDS_Templates::styles_needed() );

wmds_test_reset();
$GLOBALS['wmds_test_query']['singular'] = 'page';
$GLOBALS['wmds_test_query']['post']     = new WP_Post( 'Our offers: [vehicles posts_per_page="6"]' );
wmds_assert( 'a page with the shortcode needs it', true, WMDS_Templates::styles_needed() );

$GLOBALS['wmds_test_query']['post'] = new WP_Post( 'A page about opening hours.' );
wmds_assert( 'a page without it does not', false, WMDS_Templates::styles_needed() );

$GLOBALS['wmds_test_query']['post'] = new WP_Post( '<!-- wp:wmds/vehicles {"postsPerPage":6} /-->' );
wmds_assert( 'a page with the vehicles block needs it', true, WMDS_Templates::styles_needed() );

wmds_test_reset();
wmds_assert( 'the front page does not', false, WMDS_Templates::styles_needed() );

wmds_section( 'Enqueueing' );

wmds_test_reset();
WMDS_Templates::maybe_enqueue( true );
wmds_assert( 'registers on demand', true, wp_style_is( 'wmds', 'registered' ) );
wmds_assert( 'and enqueues', true, wp_style_is( 'wmds', 'enqueued' ) );
wmds_assert_contains( 'points at the bundled file', 'assets/wmds.css', $GLOBALS['wmds_test_styles']['wmds']['src'] );
wmds_assert( 'carries the plugin version', WMDS_VERSION, $GLOBALS['wmds_test_styles']['wmds']['version'] );

$wmds_filter_bar = file_get_contents( dirname( __DIR__ ) . '/templates/parts/filter-bar.php' );
wmds_assert(
	'no select sits inside a label, or a theme\'s select2 opens twice',
	0,
	preg_match( '/<label\b(?:(?!<\/label>).)*<select/s', $wmds_filter_bar )
);

wmds_test_reset();
WMDS_Templates::maybe_enqueue( false );
wmds_assert( 'not wanted, not enqueued', false, wp_style_is( 'wmds', 'enqueued' ) );

wmds_test_reset();
add_filter( 'wmds_enqueue_styles', 'wmds_test_return_false' );
WMDS_Templates::maybe_enqueue( true );
wmds_assert( 'the filter switches it off', false, wp_style_is( 'wmds', 'enqueued' ) );

function wmds_test_return_false( $value ) {
	return false;
}

wmds_result();
