<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WMDS_Facets {
	const PREFIX = 'wmds_';

	const HANDLE = 'wmds-facets';

	const COUNTS_ACTION = 'wmds_facet_counts';

	const CACHE     = 'wmds_facet_';
	const CACHE_TTL = 600;

	const MAX_CONSTRAINT = 5000;

	const MAX_LENGTH = 100;

	public static function init() {
		add_shortcode( 'vehicle-filter', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'vehicle-count', array( __CLASS__, 'shortcode_count' ) );

		add_action( 'pre_get_posts', array( __CLASS__, 'apply_to_archive' ) );

		add_action( 'wp_ajax_' . self::COUNTS_ACTION, array( __CLASS__, 'ajax_counts' ) );
		add_action( 'wp_ajax_nopriv_' . self::COUNTS_ACTION, array( __CLASS__, 'ajax_counts' ) );

		add_action( 'save_post_' . WMDS_CPT, array( __CLASS__, 'flush' ) );
		add_action( 'before_delete_post', array( __CLASS__, 'flush' ) );
		add_action( 'trashed_post', array( __CLASS__, 'flush' ) );
		add_action( 'untrashed_post', array( __CLASS__, 'flush' ) );
		add_action( 'wmds_run_finished', array( 'WMDS_Facet_Store', 'flush_after_run' ), 10, 0 );
	}

	/** @return array<string, array> */
	public static function definitions() {
		$facets = array(
			'q'         => array(
				'type'  => 'search',
				'label' => __( 'Search', 'wp-mobile-de-sync' ),
			),
			'class'     => array(
				'type'  => 'checkbox',
				'label' => __( 'Vehicle category', 'wp-mobile-de-sync' ),
				'meta'  => 'class',
				'icons' => 'class_key',
			),
			'make'      => array(
				'type'  => 'select',
				'label' => __( 'Make', 'wp-mobile-de-sync' ),
				'meta'  => 'make',
				'logos' => true,
			),
			'model'     => array(
				'type'  => 'select',
				'label' => __( 'Model', 'wp-mobile-de-sync' ),
				'meta'  => 'model',
			),
			'category'  => array(
				'type'  => 'checkbox',
				'label' => __( 'Body type', 'wp-mobile-de-sync' ),
				'meta'  => 'category',
				'icons' => 'category_key',
			),
			'condition' => array(
				'type'  => 'radio',
				'label' => __( 'Condition', 'wp-mobile-de-sync' ),
				'meta'  => 'condition',
			),
			'fuel'      => array(
				'type'  => 'checkbox',
				'label' => __( 'Fuel', 'wp-mobile-de-sync' ),
				'meta'  => 'fuel',
			),
			'gearbox'   => array(
				'type'  => 'checkbox',
				'label' => __( 'Transmission', 'wp-mobile-de-sync' ),
				'meta'  => 'gearbox',
			),
			'colour'    => array(
				'type'  => 'checkbox',
				'label' => __( 'Exterior colour', 'wp-mobile-de-sync' ),
				'meta'  => 'exteriorColor',
			),
			'price'     => array(
				'type'  => 'range',
				'label' => __( 'Price', 'wp-mobile-de-sync' ),
				'meta'  => 'price_raw',
				'unit'  => '€',
				'step'  => 500,
			),
			'rating'    => array(
				'type'  => 'checkbox',
				'label' => __( 'Price rating', 'wp-mobile-de-sync' ),
				'meta'  => 'priceRating_badge',
			),
			'mileage'   => array(
				'type'  => 'range',
				'label' => __( 'Mileage', 'wp-mobile-de-sync' ),
				'meta'  => 'mileage_raw',
				'unit'  => __( 'km', 'wp-mobile-de-sync' ),
				'step'  => 5000,
			),
			'power'     => array(
				'type'  => 'range',
				'label' => __( 'Power', 'wp-mobile-de-sync' ),
				'meta'  => 'power',
				'unit'  => __( 'kW', 'wp-mobile-de-sync' ),
				'step'  => 5,
			),
			'year'      => array(
				'type'     => 'range',
				'label'    => __( 'First registration', 'wp-mobile-de-sync' ),
				'meta'     => 'firstRegistration_year',
				'unit'     => '',
				'step'     => 1,
				'grouping' => false,
			),
		);

		if ( ! WMDS_Settings::flag( 'price_rating' ) ) {
			unset( $facets['rating'] );
		}

		$facets = apply_filters( 'wmds_facets', $facets );

		return is_array( $facets ) ? $facets : array();
	}

	/** @return array<string, array{label:string,meta:string,order:string,type:string}> */
	public static function sorts() {
		$sorts = array(
			'newest'       => array(
				'label' => __( 'Newest first', 'wp-mobile-de-sync' ),
				'meta'  => '',
				'order' => 'DESC',
				'type'  => '',
			),
			'price-asc'    => array(
				'label' => __( 'Price, lowest first', 'wp-mobile-de-sync' ),
				'meta'  => 'price_raw',
				'order' => 'ASC',
				'type'  => 'NUMERIC',
			),
			'price-desc'   => array(
				'label' => __( 'Price, highest first', 'wp-mobile-de-sync' ),
				'meta'  => 'price_raw',
				'order' => 'DESC',
				'type'  => 'NUMERIC',
			),
			'mileage-asc'  => array(
				'label' => __( 'Mileage, lowest first', 'wp-mobile-de-sync' ),
				'meta'  => 'mileage_raw',
				'order' => 'ASC',
				'type'  => 'NUMERIC',
			),
			'mileage-desc' => array(
				'label' => __( 'Mileage, highest first', 'wp-mobile-de-sync' ),
				'meta'  => 'mileage_raw',
				'order' => 'DESC',
				'type'  => 'NUMERIC',
			),
			'year-desc'    => array(
				'label' => __( 'First registration, newest first', 'wp-mobile-de-sync' ),
				'meta'  => 'firstRegistration_year',
				'order' => 'DESC',
				'type'  => 'NUMERIC',
			),
			'year-asc'     => array(
				'label' => __( 'First registration, oldest first', 'wp-mobile-de-sync' ),
				'meta'  => 'firstRegistration_year',
				'order' => 'ASC',
				'type'  => 'NUMERIC',
			),
			'power-desc'   => array(
				'label' => __( 'Power, highest first', 'wp-mobile-de-sync' ),
				'meta'  => 'power',
				'order' => 'DESC',
				'type'  => 'NUMERIC',
			),
		);

		$sorts = apply_filters( 'wmds_facet_sorts', $sorts );

		return is_array( $sorts ) ? $sorts : array();
	}

	/**
	 * @param array $atts
	 * @return string
	 */
	public static function shortcode( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'facets'  => '',
				'layout'  => 'bar',
				'counts'  => 'yes',
				'heading' => '',
			),
			is_array( $atts ) ? $atts : array(),
			'vehicle-filter'
		);

		WMDS_Templates::maybe_enqueue( true );
		self::enqueue();

		ob_start();
		WMDS_Templates::render(
			'parts/filter-bar.php',
			array(
				'selection' => self::selection(),
				'only'      => array_filter( array_map( 'trim', explode( ',', (string) $atts['facets'] ) ) ),
				'layout'    => ( 'sidebar' === $atts['layout'] ) ? 'sidebar' : 'bar',
				'counts'    => ( 'no' !== $atts['counts'] ),
				'heading'   => (string) $atts['heading'],
			)
		);

		return ob_get_clean();
	}

	/**
	 * @param array $atts
	 * @return string
	 */
	public static function shortcode_count( $atts = array() ) {
		$atts = shortcode_atts(
			array( 'filtered' => 'yes' ),
			is_array( $atts ) ? $atts : array(),
			'vehicle-count'
		);

		if ( 'no' === $atts['filtered'] ) {
			return (string) WMDS_Status::count();
		}

		return (string) self::total( self::selection() );
	}

	/**
	 * @param array $selection
	 * @return int
	 */
	public static function total( array $selection ) {
		$query = new WP_Query(
			WMDS_Facet_Query::query_args(
				$selection,
				array(
					'posts_per_page'         => 1,
					'fields'                 => 'ids',
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				)
			)
		);

		return (int) $query->found_posts;
	}

	/** @return string */
	public static function counts_url() {
		return add_query_arg( 'action', self::COUNTS_ACTION, admin_url( 'admin-ajax.php' ) );
	}

	/**
	 * @param int $total
	 * @return string
	 */
	public static function button_label( $total ) {
		if ( $total < 1 ) {
			return __( 'No matching vehicles', 'wp-mobile-de-sync' );
		}

		/* translators: %s: number of vehicles */
		return sprintf( _n( 'Show %s vehicle', 'Show %s vehicles', $total, 'wp-mobile-de-sync' ), number_format_i18n( $total ) );
	}

	/**
	 * @param array $selection
	 * @return array{total:int,button:string,facets:array<string, array<int, array<string, mixed>>>}
	 */
	public static function counts( array $selection ) {
		$total = self::total( $selection );
		$out   = array(
			'total'  => $total,
			'button' => self::button_label( $total ),
			'facets' => array(),
		);

		foreach ( self::definitions() as $key => $facet ) {
			$type = isset( $facet['type'] ) ? $facet['type'] : 'select';
			if ( in_array( $type, array( 'search', 'range' ), true ) || empty( $facet['meta'] ) ) {
				continue;
			}

			$logos = ! empty( $facet['logos'] ) && class_exists( 'WMDS_Logos' );
			$list  = array();

			foreach ( self::options( $key, $selection, true ) as $value => $count ) {
				$entry = array(
					'value' => (string) $value,
					'count' => $count,
					'text'  => number_format_i18n( $count ),
				);
				if ( $logos ) {
					$logo = WMDS_Logos::url( (string) $value );
					if ( '' !== $logo ) {
						$entry['logo'] = $logo;
					}
				}
				$list[] = $entry;
			}

			$out['facets'][ $key ] = $list;
		}

		return $out;
	}

	public static function ajax_counts() {
		wp_send_json_success( self::counts( self::selection() ) );
	}

	public static function enqueue() {
		if ( ! wp_script_is( self::HANDLE, 'registered' ) ) {
			wp_register_script( self::HANDLE, WMDS_URL . 'assets/facets.js', array(), WMDS_VERSION, true );
		}

		wp_enqueue_script( self::HANDLE );
	}

	/**
	 * @param array $request
	 * @return array<string, mixed>
	 */
	public static function parse( array $request ) {
		return WMDS_Facet_Request::parse( $request );
	}

	/** @return array<string, mixed> */
	public static function selection() {
		return WMDS_Facet_Request::selection();
	}

	/**
	 * @param array $selection
	 * @return bool
	 */
	public static function is_filtered( array $selection ) {
		return WMDS_Facet_Request::is_filtered( $selection );
	}

	/**
	 * @param array $selection
	 * @return array<int, array{key:string,label:string,value:string,url:string}>
	 */
	public static function chips( array $selection ) {
		return WMDS_Facet_Request::chips( $selection );
	}

	/**
	 * @param array  $range
	 * @param string $unit
	 * @param bool   $grouping
	 * @return string
	 */
	public static function range_label( array $range, $unit = '', $grouping = true ) {
		return WMDS_Facet_Request::range_label( $range, $unit, $grouping );
	}

	/**
	 * @param float $value
	 * @param bool  $grouping
	 * @return string
	 */
	public static function number( $value, $grouping = true ) {
		return WMDS_Facet_Request::number( $value, $grouping );
	}

	/**
	 * @param array $selection
	 * @return array<string, mixed>
	 */
	public static function to_query( array $selection ) {
		return WMDS_Facet_Request::to_query( $selection );
	}

	/**
	 * @param array $selection
	 * @return string
	 */
	public static function url( array $selection ) {
		return WMDS_Facet_Request::url( $selection );
	}

	/**
	 * @param array  $selection
	 * @param string $key
	 * @param string $value
	 * @return string
	 */
	public static function url_without( array $selection, $key, $value = '' ) {
		return WMDS_Facet_Request::url_without( $selection, $key, $value );
	}

	/** @return string */
	public static function base_url() {
		return WMDS_Facet_Request::base_url();
	}

	/**
	 * @param array $selection
	 * @param array $exclude
	 * @return array
	 */
	public static function meta_query( array $selection, array $exclude = array() ) {
		return WMDS_Facet_Query::meta_query( $selection, $exclude );
	}

	/**
	 * @param string $sort
	 * @return array
	 */
	public static function order_args( $sort ) {
		return WMDS_Facet_Query::order_args( $sort );
	}

	/**
	 * @param array $selection
	 * @param array $base
	 * @return array
	 */
	public static function query_args( array $selection, array $base = array() ) {
		return WMDS_Facet_Query::query_args( $selection, $base );
	}

	/** @param WP_Query $query */
	public static function apply_to_archive( $query ) {
		WMDS_Facet_Query::apply_to_archive( $query );
	}

	/**
	 * @param string $key
	 * @param array  $selection
	 * @return array<string, int>
	 */
	public static function choices( $key, array $selection = array() ) {
		return WMDS_Facet_Store::choices( $key, $selection );
	}

	/**
	 * @param string $key
	 * @param array  $selection
	 * @return bool
	 */
	public static function offered( $key, array $selection = array() ) {
		return count( self::choices( $key ) ) > 1 || ! empty( $selection[ $key ] );
	}

	/**
	 * @param string $key
	 * @param array  $selection
	 * @param bool   $every
	 * @return array<string, int>
	 */
	public static function options( $key, array $selection = array(), $every = false ) {
		$current = self::choices( $key, $selection );
		$chosen  = isset( $selection[ $key ] ) ? array_map( 'strval', (array) $selection[ $key ] ) : array();
		$values  = array_merge( array_map( 'strval', array_keys( self::choices( $key ) ) ), $chosen );

		$out = array();
		foreach ( array_unique( $values ) as $value ) {
			$count = isset( $current[ $value ] ) ? (int) $current[ $value ] : 0;
			if ( $every || $count > 0 || in_array( $value, $chosen, true ) ) {
				$out[ $value ] = $count;
			}
		}

		return $out;
	}

	/**
	 * @param string $key
	 * @return array<string, string>
	 */
	public static function icon_keys( $key ) {
		return WMDS_Facet_Store::icon_keys( $key );
	}

	/**
	 * @param string $key
	 * @param array  $selection
	 * @return bool
	 */
	public static function tiles( $key, array $selection = array() ) {
		$choices = self::choices( $key );
		$icons   = self::icon_keys( $key );

		if ( count( $choices ) < 2 && empty( $selection[ $key ] ) ) {
			return false;
		}

		foreach ( array_keys( $choices ) as $choice ) {
			if ( ! isset( $icons[ (string) $choice ] ) || '' === WMDS_Templates::vehicle_icon( $icons[ (string) $choice ] ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * @param string $key
	 * @param array  $selection
	 * @return array
	 */
	public static function bounds( $key, array $selection = array() ) {
		return WMDS_Facet_Store::bounds( $key, $selection );
	}

	/** @param int $post_id */
	public static function flush( $post_id = 0 ) {
		WMDS_Facet_Store::flush( $post_id );
	}
}
