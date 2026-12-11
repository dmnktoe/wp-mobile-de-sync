<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WMDS_Price_History {
	const META = '_wmds_price_history';

	const WINDOW = 2592000;

	const MAX_POINTS = 60;

	/**
	 * @param int        $post_id
	 * @param int|string $price
	 * @param int|null   $now
	 * @param int        $changed
	 * @return array{price_reference:string,price_reference_raw:int|string,price_reduced:string}
	 */
	public static function record( $post_id, $price, $now = null, $changed = 0 ) {
		$now     = null === $now ? time() : (int) $now;
		$changed = (int) $changed;
		$history = self::load( $post_id );

		if ( '' === $price || null === $price || ! is_numeric( $price ) ) {
			self::forget( $post_id );

			return self::derive( array() );
		}

		$price = (int) $price;
		$last  = end( $history );

		if ( ! $last || (int) $last[1] !== $price ) {
			$at        = ( $last && $changed > $last[0] && $changed <= $now ) ? $changed : $now;
			$history[] = array( $at, $price );
			$history   = self::prune( $history );
			update_post_meta( $post_id, self::META, $history );
		}

		return self::derive( $history );
	}

	/** @param int $post_id */
	public static function forget( $post_id ) {
		delete_post_meta( $post_id, self::META );
	}

	/**
	 * @param int $post_id
	 * @return array<int, array{0:int,1:int}>
	 */
	public static function load( $post_id ) {
		$stored = get_post_meta( $post_id, self::META, true );
		$out    = array();

		foreach ( is_array( $stored ) ? $stored : array() as $point ) {
			if ( is_array( $point ) && isset( $point[0], $point[1] ) && is_numeric( $point[0] ) && is_numeric( $point[1] ) ) {
				$out[] = array( (int) $point[0], (int) $point[1] );
			}
		}

		return $out;
	}

	/**
	 * @param array<int, array{0:int,1:int}> $history
	 * @return array<int, array{0:int,1:int}>
	 */
	public static function prune( array $history ) {
		$history = array_values( $history );
		$count   = count( $history );

		if ( $count < 2 ) {
			return $history;
		}

		$cutoff = $history[ $count - 1 ][0] - self::WINDOW;
		$keep   = 0;

		foreach ( $history as $index => $point ) {
			if ( $point[0] <= $cutoff ) {
				$keep = $index;
			}
		}

		$history = array_slice( $history, $keep );

		return array_slice( $history, -self::MAX_POINTS );
	}

	/**
	 * @param array<int, array{0:int,1:int}> $history
	 * @return array{price_reference:string,price_reference_raw:int|string,price_reduced:string}
	 */
	public static function derive( array $history ) {
		$none = array(
			'price_reference'     => '',
			'price_reference_raw' => '',
			'price_reduced'       => '',
		);

		$history = array_values( $history );
		$count   = count( $history );

		if ( $count < 2 ) {
			return $none;
		}

		list( $reduced_at, $current ) = $history[ $count - 1 ];

		if ( $current >= $history[ $count - 2 ][1] ) {
			return $none;
		}

		$start = $reduced_at - self::WINDOW;

		if ( $history[0][0] > $start ) {
			return $none;
		}

		$lowest = null;

		foreach ( array_slice( $history, 0, $count - 1 ) as $index => $point ) {
			$until = $history[ $index + 1 ][0];

			if ( $until <= $start ) {
				continue;
			}

			$lowest = ( null === $lowest ) ? $point[1] : min( $lowest, $point[1] );
		}

		if ( null === $lowest || $lowest <= $current ) {
			return $none;
		}

		return array(
			'price_reference'     => self::number( $lowest ),
			'price_reference_raw' => $lowest,
			'price_reduced'       => self::day( $reduced_at ),
		);
	}

	/**
	 * @param int $value
	 * @return string
	 */
	private static function number( $value ) {
		return function_exists( 'number_format_i18n' )
			? number_format_i18n( $value, 0 )
			: number_format( $value, 0, '.', ',' );
	}

	/**
	 * @param int $timestamp
	 * @return string
	 */
	private static function day( $timestamp ) {
		return function_exists( 'wp_date' ) ? (string) wp_date( 'Y-m-d', $timestamp ) : gmdate( 'Y-m-d', $timestamp );
	}
}
