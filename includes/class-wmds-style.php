<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WMDS_Style {
	const DARK_CLASS = 'wmds-dark';

	const LIGHT = '#ffffff';

	const INK = '#14171c';

	const MIN_READABLE = 3;

	const DARK_TEXT = '#f4f5f7';

	const SELECTOR = '.wmds-scope,.wmds-dark .wmds-scope,.wmds-scope.wmds-dark';

	/** @var array<string,int[]> */
	private static $radii = array(
		'square' => array( 0, 0, 0 ),
		'small'  => array( 6, 4, 3 ),
		'large'  => array( 24, 18, 12 ),
	);

	public static function init() {
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
	}

	/** @return string[] */
	public static function keys() {
		return array( 'style_scheme', 'style_accent', 'style_on_accent', 'style_surface', 'style_line', 'style_radius' );
	}

	/** @return array<string,string> */
	public static function current() {
		$values = array();
		foreach ( self::keys() as $key ) {
			$values[ $key ] = (string) WMDS_Settings::get( $key );
		}

		return $values;
	}

	/** @return bool */
	public static function is_dark() {
		return 'dark' === WMDS_Settings::get( 'style_scheme' );
	}

	/**
	 * @param string[] $classes
	 * @return string[]
	 */
	public static function body_class( $classes ) {
		if ( self::is_dark() ) {
			$classes[] = self::DARK_CLASS;
		}

		return $classes;
	}

	/**
	 * @param array $values
	 * @return array<string,string>
	 */
	public static function properties( array $values ) {
		$get = function ( $key ) use ( $values ) {
			return isset( $values[ $key ] ) ? self::hex( $values[ $key ] ) : '';
		};

		$dark       = isset( $values['style_scheme'] ) && 'dark' === $values['style_scheme'];
		$accent     = $get( 'style_accent' );
		$on_accent  = $get( 'style_on_accent' );
		$surface    = $get( 'style_surface' );
		$line       = $get( 'style_line' );
		$properties = array();

		if ( '' !== $accent ) {
			$properties['--wmds-accent'] = $accent;
			$properties['--wmds-ring']   = self::alpha( $accent, $dark ? '.2' : '.14' );
		}

		if ( '' !== $on_accent ) {
			$properties['--wmds-on-accent'] = $on_accent;
		} elseif ( '' !== $accent ) {
			$properties['--wmds-on-accent'] = self::readable_on( $accent );
		}

		if ( '' !== $surface ) {
			$properties['--wmds-surface'] = $surface;
			$properties['--wmds-canvas']  = self::mix( $surface, $dark ? self::LIGHT : self::INK, .05 );
		}

		if ( '' !== $line ) {
			$properties['--wmds-line']        = $line;
			$properties['--wmds-line-strong'] = self::mix( $line, $dark ? self::LIGHT : self::INK, .2 );
		}

		$radius = isset( $values['style_radius'] ) ? (string) $values['style_radius'] : '';
		if ( isset( self::$radii[ $radius ] ) ) {
			list( $card, $control, $small ) = self::$radii[ $radius ];

			$properties['--wmds-radius']    = $card . 'px';
			$properties['--wmds-radius-md'] = $control . 'px';
			$properties['--wmds-radius-sm'] = $small . 'px';
		}

		return $properties;
	}

	/**
	 * @param array $values
	 * @return bool
	 */
	public static function readable( array $values ) {
		$surface = isset( $values['style_surface'] ) ? self::hex( $values['style_surface'] ) : '';
		if ( '' === $surface ) {
			return true;
		}

		$dark = isset( $values['style_scheme'] ) && 'dark' === $values['style_scheme'];

		return self::contrast( $dark ? self::DARK_TEXT : self::INK, $surface ) >= self::MIN_READABLE;
	}

	/**
	 * @param array<string,string> $properties
	 * @return string
	 */
	public static function declarations( array $properties ) {
		$css = '';
		foreach ( $properties as $name => $value ) {
			$css .= $name . ':' . $value . ';';
		}

		return $css;
	}

	/** @return string */
	public static function css() {
		$css = self::declarations( self::properties( self::current() ) );

		return '' === $css ? '' : self::SELECTOR . '{' . $css . '}';
	}

	/**
	 * @param array $request
	 * @return array{properties:array<string,string>,dark:bool,readable:bool}
	 */
	public static function preview( array $request ) {
		$values = WMDS_Settings::from_request( self::keys(), $request );

		return array(
			'properties' => self::properties( $values ),
			'dark'       => isset( $values['style_scheme'] ) && 'dark' === $values['style_scheme'],
			'readable'   => self::readable( $values ),
		);
	}

	/** @return string[] */
	public static function theme_palette() {
		if ( ! function_exists( 'wp_get_global_settings' ) ) {
			return array();
		}

		$palette = wp_get_global_settings( array( 'color', 'palette', 'theme' ) );
		$colours = array();

		foreach ( is_array( $palette ) ? $palette : array() as $entry ) {
			$colour = isset( $entry['color'] ) ? self::hex( $entry['color'] ) : '';

			if ( '' !== $colour && ! in_array( $colour, $colours, true ) ) {
				$colours[] = $colour;
			}
		}

		return array_slice( $colours, 0, 12 );
	}

	/**
	 * @param mixed $value
	 * @return string
	 */
	public static function hex( $value ) {
		$value = strtolower( trim( is_scalar( $value ) ? (string) $value : '' ) );

		if ( preg_match( '/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $value, $m ) ) {
			return '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
		}

		return preg_match( '/^#[0-9a-f]{6}$/', $value ) ? $value : '';
	}

	/**
	 * @param string $one
	 * @param string $other
	 * @return float
	 */
	public static function contrast( $one, $other ) {
		$a = self::luminance( $one );
		$b = self::luminance( $other );

		return ( max( $a, $b ) + 0.05 ) / ( min( $a, $b ) + 0.05 );
	}

	/**
	 * @param string $hex
	 * @return int[]
	 */
	private static function rgb( $hex ) {
		return array(
			(int) hexdec( substr( $hex, 1, 2 ) ),
			(int) hexdec( substr( $hex, 3, 2 ) ),
			(int) hexdec( substr( $hex, 5, 2 ) ),
		);
	}

	/**
	 * @param string $hex
	 * @return float
	 */
	private static function luminance( $hex ) {
		$channels = array();

		foreach ( self::rgb( $hex ) as $channel ) {
			$share      = $channel / 255;
			$channels[] = $share <= 0.03928 ? $share / 12.92 : pow( ( $share + 0.055 ) / 1.055, 2.4 );
		}

		return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
	}

	/**
	 * @param string $accent
	 * @return string
	 */
	private static function readable_on( $accent ) {
		$light = self::contrast( self::LIGHT, $accent );

		return ( $light >= self::MIN_READABLE || $light >= self::contrast( self::INK, $accent ) ) ? self::LIGHT : self::INK;
	}

	/**
	 * @param string $hex
	 * @param string $alpha
	 * @return string
	 */
	private static function alpha( $hex, $alpha ) {
		return 'rgba(' . implode( ', ', self::rgb( $hex ) ) . ', ' . $alpha . ')';
	}

	/**
	 * @param string $base
	 * @param string $other
	 * @param float  $share
	 * @return string
	 */
	private static function mix( $base, $other, $share ) {
		$from = self::rgb( $base );
		$to   = self::rgb( $other );
		$hex  = '#';

		foreach ( array( 0, 1, 2 ) as $i ) {
			$hex .= sprintf( '%02x', (int) round( $from[ $i ] + ( $to[ $i ] - $from[ $i ] ) * $share ) );
		}

		return $hex;
	}
}
