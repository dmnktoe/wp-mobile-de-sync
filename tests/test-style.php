<?php

define( 'ABSPATH', __DIR__ . '/wp-stubs/' );

$GLOBALS['wmds_test_filters'] = array();
$GLOBALS['wmds_test_options'] = array();
$GLOBALS['wmds_test_palette'] = null;

function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['wmds_test_filters'][ $hook ][] = $callback;

	return true;
}

function get_option( $key, $default = false ) {
	return array_key_exists( $key, $GLOBALS['wmds_test_options'] ) ? $GLOBALS['wmds_test_options'][ $key ] : $default;
}

function wp_get_global_settings( $path = array() ) {
	return $GLOBALS['wmds_test_palette'];
}

function sanitize_text_field( $text ) {
	return trim( (string) $text );
}

require_once __DIR__ . '/bootstrap.php';
require_once dirname( __DIR__ ) . '/includes/class-wmds-settings.php';
require_once dirname( __DIR__ ) . '/includes/class-wmds-style.php';

/** @param array $values */
function wmds_test_settings( array $values ) {
	$GLOBALS['wmds_test_options']['wmds_settings'] = $values;
}

wmds_section( 'Nothing chosen, nothing printed' );

wmds_test_settings( array() );
wmds_assert( 'no properties', array(), WMDS_Style::properties( WMDS_Style::current() ) );
wmds_assert( 'no CSS, so the stylesheet goes out as it is', '', WMDS_Style::css() );
wmds_assert( 'light by default', false, WMDS_Style::is_dark() );
wmds_assert( 'and no class on the body', array( 'home' ), WMDS_Style::body_class( array( 'home' ) ) );

wmds_section( 'The primary colour' );

$properties = WMDS_Style::properties( array( 'style_accent' => '#c8102e' ) );
wmds_assert( 'is the accent', '#c8102e', $properties['--wmds-accent'] );
wmds_assert( 'with a thinned focus ring', 'rgba(200, 16, 46, .14)', $properties['--wmds-ring'] );
wmds_assert( 'and white text on a dark red', '#ffffff', $properties['--wmds-on-accent'] );

$properties = WMDS_Style::properties( array( 'style_accent' => '#ffe600' ) );
wmds_assert( 'a bright yellow gets dark text', '#14171c', $properties['--wmds-on-accent'] );

$properties = WMDS_Style::properties(
	array(
		'style_accent'    => '#ffe600',
		'style_on_accent' => '#003399',
	)
);
wmds_assert( 'a text colour of the owner\'s own is kept', '#003399', $properties['--wmds-on-accent'] );

$properties = WMDS_Style::properties( array( 'style_on_accent' => '#003399' ) );
wmds_assert( 'and works on the plugin\'s own accent too', array( '--wmds-on-accent' => '#003399' ), $properties );

wmds_section( 'Cards, borders, corners' );

$properties = WMDS_Style::properties( array( 'style_surface' => '#fafafa' ) );
wmds_assert( 'cards and fields take the surface', '#fafafa', $properties['--wmds-surface'] );
wmds_assert( 'chips sit a shade darker', '#efefef', $properties['--wmds-canvas'] );

$properties = WMDS_Style::properties( array( 'style_line' => '#d8d8d8' ) );
wmds_assert( 'borders take the colour', '#d8d8d8', $properties['--wmds-line'] );
wmds_assert( 'field borders a little stronger', '#b1b1b2', $properties['--wmds-line-strong'] );

$properties = WMDS_Style::properties(
	array(
		'style_scheme'  => 'dark',
		'style_surface' => '#1b1e24',
		'style_line'    => '#333840',
	)
);
wmds_assert( 'in the dark scheme chips sit a shade lighter', '#26292f', $properties['--wmds-canvas'] );
wmds_assert( 'and field borders are lighter, not darker', '#5c6066', $properties['--wmds-line-strong'] );

$properties = WMDS_Style::properties( array( 'style_radius' => 'square' ) );
wmds_assert(
	'square is square everywhere',
	array(
		'--wmds-radius'    => '0px',
		'--wmds-radius-md' => '0px',
		'--wmds-radius-sm' => '0px',
	),
	$properties
);
wmds_assert( 'strongly rounded cards', '24px', WMDS_Style::properties( array( 'style_radius' => 'large' ) )['--wmds-radius'] );
wmds_assert( 'the default corners print nothing', array(), WMDS_Style::properties( array( 'style_radius' => 'standard' ) ) );

wmds_section( 'A card colour that the scheme\'s text cannot be read on is pointed out' );

wmds_assert( 'no card colour, nothing to point out', true, WMDS_Style::readable( array( 'style_scheme' => 'dark' ) ) );
wmds_assert( 'light cards in the light scheme are fine', true, WMDS_Style::readable( array( 'style_surface' => '#fafaf7' ) ) );
wmds_assert(
	'light cards in the dark scheme are not',
	false,
	WMDS_Style::readable(
		array(
			'style_scheme'  => 'dark',
			'style_surface' => '#fafaf7',
		)
	)
);
wmds_assert( 'dark cards in the light scheme are not either', false, WMDS_Style::readable( array( 'style_surface' => '#1b1e24' ) ) );

wmds_section( 'Only colours reach the CSS' );

wmds_assert( 'a short colour is spelt out', '#aabbcc', WMDS_Style::hex( '#ABC' ) );
wmds_assert( 'a colour with alpha is not taken', '', WMDS_Style::hex( '#c8102e80' ) );
wmds_assert( 'neither is anything that could end a rule', '', WMDS_Style::hex( '#fff;}body{display:none' ) );
wmds_assert( 'a broken stored value prints nothing', array(), WMDS_Style::properties( array( 'style_accent' => 'red;}' ) ) );

wmds_section( 'What the site gets' );

wmds_test_settings(
	array(
		'style_scheme' => 'dark',
		'style_accent' => '#ffcc00',
		'style_radius' => 'small',
	)
);
$css = WMDS_Style::css();
wmds_assert_contains( 'one rule on the scope', '.wmds-scope,', $css );
wmds_assert_contains( 'that also beats the dark set', '.wmds-dark .wmds-scope,.wmds-scope.wmds-dark{', $css );
wmds_assert_contains( 'with the chosen accent', '--wmds-accent:#ffcc00;', $css );
wmds_assert_contains( 'and the corners', '--wmds-radius-md:4px;', $css );
wmds_assert( 'the dark scheme is a class on the body', array( 'home', 'wmds-dark' ), WMDS_Style::body_class( array( 'home' ) ) );

wmds_section( 'The theme\'s colours are offered in the picker' );

wmds_assert( 'a theme without a palette offers none', array(), WMDS_Style::theme_palette() );

$GLOBALS['wmds_test_palette'] = array(
	array(
		'slug'  => 'base',
		'color' => '#FFFFFF',
	),
	array(
		'slug'  => 'contrast',
		'color' => '#111',
	),
	array(
		'slug'  => 'accent',
		'color' => 'var(--wp--preset--color--accent)',
	),
	array(
		'slug'  => 'again',
		'color' => '#ffffff',
	),
);
wmds_assert( 'plain colours, each once', array( '#ffffff', '#111111' ), WMDS_Style::theme_palette() );

wmds_result();
