<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WMDS_Signals {
	const META = '_wmds_signals';

	/**
	 * @param int $post_id
	 * @return bool
	 */
	public static function remember( $post_id ) {
		$vehicle = new WMDS_Vehicle( $post_id );
		$shown   = implode( ',', array_column( $vehicle->signals(), 'type' ) );

		if ( (string) get_post_meta( $post_id, self::META, true ) === $shown ) {
			return false;
		}

		if ( '' === $shown ) {
			delete_post_meta( $post_id, self::META );
		} else {
			update_post_meta( $post_id, self::META, $shown );
		}

		return true;
	}

	/** @return int */
	public static function refresh() {
		$ids = get_posts(
			array(
				'post_type'      => WMDS_CPT,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_key'       => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- once per full sync, over the few vehicles that carry a badge.
			)
		);

		$changed = 0;

		foreach ( $ids as $post_id ) {
			if ( self::remember( (int) $post_id ) ) {
				wp_update_post( array( 'ID' => (int) $post_id ) );
				++$changed;
			}
		}

		return $changed;
	}
}
