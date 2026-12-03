<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WMDS_Merchant {
	const QUERY = 'wmds_feed';

	const FEED = 'google-vehicle-ads';

	const CACHE = 'wmds_merchant';

	const CATEGORY = 'Vehicles & Parts > Vehicles > Motor Vehicles > Cars, Trucks & Vans';

	const MAX_IMAGES = 11;

	const MAX_DESCRIPTION = 5000;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'serve' ), 99 );
		add_action( 'wmds_vehicle_stored', array( __CLASS__, 'flush' ), 10, 0 );
		add_action( 'wmds_run_finished', array( __CLASS__, 'flush' ), 10, 0 );
		add_action( 'update_option_' . WMDS_Settings::OPTION, array( __CLASS__, 'flush' ), 10, 0 );
	}

	/** @return bool */
	public static function enabled() {
		return WMDS_Settings::flag( 'merchant_enabled' );
	}

	/** @return string */
	public static function store_code() {
		return trim( (string) WMDS_Settings::get( 'merchant_store_code' ) );
	}

	/** @return string */
	private static function stored_key() {
		$key = preg_replace( '/[^A-Za-z0-9]/', '', (string) WMDS_Settings::get( 'merchant_key' ) );

		return strlen( $key ) >= 20 ? $key : '';
	}

	/** @return string */
	public static function key() {
		$key = self::stored_key();

		if ( '' === $key ) {
			$key = wp_generate_password( 32, false, false );
			WMDS_Settings::update( array( 'merchant_key' => $key ) );
		}

		return $key;
	}

	/** @return string */
	public static function url() {
		return add_query_arg(
			array(
				self::QUERY => self::FEED,
				'key'       => self::key(),
			),
			home_url( '/' )
		);
	}

	public static function flush() {
		delete_transient( self::CACHE );
	}

	public static function serve() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- a feed fetched by Google's crawler; the key in the address is its access check.
		if ( ! isset( $_GET[ self::QUERY ] ) || self::FEED !== sanitize_key( wp_unslash( $_GET[ self::QUERY ] ) ) ) {
			return;
		}

		$given = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );

		$key = self::stored_key();

		if ( ! self::enabled() || '' === $key || ! hash_equals( $key, $given ) ) {
			status_header( 404 );
			header( 'Content-Type: text/plain; charset=utf-8' );
			echo 'Not found';
			exit;
		}

		status_header( 200 );
		header( 'Content-Type: text/tab-separated-values; charset=utf-8' );
		header( 'Content-Disposition: inline; filename="vehicle-ads.tsv"' );

		echo self::tsv( self::report()['rows'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tab-separated text for Google, not HTML; every cell is reduced to one line in cell().
		exit;
	}

	/** @return string[] */
	public static function columns() {
		return array(
			'id',
			'title',
			'description',
			'link',
			'link_template',
			'image_link',
			'additional_image_link',
			'price',
			'condition',
			'brand',
			'model',
			'year',
			'mileage',
			'vin',
			'color',
			'body_style',
			'engine',
			'date_first_registered',
			'google_product_category',
			'vehicle_fulfillment(option)',
			'store_code',
			'fuel_consumption',
			'fuel_consumption_discharged_battery',
			'energy_consumption',
			'co2_emissions',
			'electric_range',
			'emissions_standard',
			'certification:certification_authority',
			'certification:certification_name',
			'certification:certification_value',
			'vehicle_option',
			'included_destination',
		);
	}

	/**
	 * @param array[] $rows
	 * @return string
	 */
	public static function tsv( array $rows ) {
		$columns = self::columns();
		$lines   = array( implode( "\t", $columns ) );

		foreach ( $rows as $row ) {
			$cells = array();
			foreach ( $columns as $column ) {
				$cells[] = self::cell( isset( $row[ $column ] ) ? $row[ $column ] : '' );
			}
			$lines[] = implode( "\t", $cells );
		}

		return implode( "\n", $lines ) . "\n";
	}

	/** @return array{rows:array[],vehicles:array[],listed:int,left_out:int} */
	public static function report() {
		$cached = get_transient( self::CACHE );
		if ( is_array( $cached ) && isset( $cached['rows'], $cached['vehicles'] ) ) {
			return $cached;
		}

		$ids = get_posts(
			array(
				'post_type'      => WMDS_CPT,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'ID',
				'order'          => 'ASC',
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);

		$report = array(
			'rows'     => array(),
			'vehicles' => array(),
			'listed'   => 0,
			'left_out' => 0,
		);

		foreach ( $ids as $post_id ) {
			$vehicle  = new WMDS_Vehicle( (int) $post_id );
			$row      = self::row( $vehicle );
			$problems = self::problems( $vehicle, $row );
			$blocked  = in_array( true, wp_list_pluck( $problems, 'blocking' ), true );

			if ( $blocked ) {
				++$report['left_out'];
			} else {
				$report['rows'][] = $row;
				++$report['listed'];
			}

			if ( $problems ) {
				$report['vehicles'][] = array(
					'post_id'  => (int) $post_id,
					'title'    => (string) get_the_title( $post_id ),
					'listed'   => ! $blocked,
					'problems' => $problems,
				);
			}
		}

		set_transient( self::CACHE, $report, DAY_IN_SECONDS );

		return $report;
	}

	/**
	 * @param WMDS_Vehicle $vehicle
	 * @return array<string, string>
	 */
	public static function row( WMDS_Vehicle $vehicle ) {
		$post_id = $vehicle->id();
		$link    = (string) get_permalink( $post_id );
		$images  = array();

		foreach ( array_slice( $vehicle->images( 'full' ), 0, self::MAX_IMAGES ) as $image ) {
			$images[] = $image['url'];
		}

		$energy = $vehicle->energy();
		$kind   = $energy->kind();
		$class  = $vehicle->get( 'co2Class' );
		$store  = self::store_code();
		$used   = 'new' !== self::condition( $vehicle );

		$row = array(
			'id'                                    => $vehicle->get( 'vehicleListingID' ),
			'title'                                 => wp_specialchars_decode( (string) get_the_title( $post_id ), ENT_QUOTES ),
			'description'                           => WMDS_Str::cut( WMDS_Str::collapse( wp_strip_all_tags( $vehicle->get( 'enriched_description' ) ) ), self::MAX_DESCRIPTION ),
			'link'                                  => $link,
			'link_template'                         => '' !== $link ? $link . ( false === strpos( $link, '?' ) ? '?' : '&' ) . 'store={store_code}' : '',
			'image_link'                            => $images ? array_shift( $images ) : '',
			'additional_image_link'                 => implode( ',', $images ),
			'price'                                 => self::price( $vehicle ),
			'condition'                             => self::condition( $vehicle ),
			'brand'                                 => $vehicle->get( 'make' ),
			'model'                                 => $vehicle->get( 'model' ),
			'year'                                  => self::year( $vehicle ),
			'mileage'                               => $vehicle->has( 'mileage_raw' ) ? (int) $vehicle->get( 'mileage_raw' ) . ' km' : '',
			'vin'                                   => $vehicle->get( 'vin' ),
			'color'                                 => $vehicle->get( 'exteriorColor', $vehicle->get( 'manufacturer_color_name' ) ),
			'body_style'                            => self::body_style( $vehicle->get( 'category_key' ) ),
			'engine'                                => self::engine( $vehicle->get( 'fuel_key' ), WMDS_Energy::PLUG_IN === $kind ),
			'date_first_registered'                 => $used ? WMDS_Date::iso_month( $vehicle->get( 'firstRegistration' ) ) : '',
			'google_product_category'               => self::CATEGORY,
			'vehicle_fulfillment(option)'           => 'in_store',
			'store_code'                            => $store,
			'fuel_consumption'                      => '',
			'fuel_consumption_discharged_battery'   => '',
			'energy_consumption'                    => '',
			'co2_emissions'                         => self::measure( $vehicle->get( 'emissionFuelConsumption_CO2' ), 'g/km' ),
			'electric_range'                        => '',
			'emissions_standard'                    => self::emissions_standard( $vehicle->get( 'emissionClass_key' ) ),
			'certification:certification_authority' => '' !== $class ? 'BMWK' : '',
			'certification:certification_name'      => '' !== $class ? 'WLTP' : '',
			'certification:certification_value'     => $class,
			'vehicle_option'                        => implode( ', ', array_map( array( __CLASS__, 'option' ), $vehicle->features() ) ),
			'included_destination'                  => 'vehicle_ads',
		);

		$fuel_unit = 'KILOGRAMM' === $vehicle->get( 'consumption_unit' ) ? 'kg/100km' : 'l/100km';

		if ( WMDS_Energy::PLUG_IN === $kind ) {
			$row['fuel_consumption']                    = self::measure( $vehicle->get( 'weightedFuelConsumption' ), $fuel_unit );
			$row['fuel_consumption_discharged_battery'] = self::measure( $vehicle->get( 'emissionFuelConsumption_Combined' ), $fuel_unit );
			$row['energy_consumption']                  = self::measure( $vehicle->get( 'weightedPowerConsumption' ), 'kWh/100km' );
			$row['electric_range']                      = self::measure( $vehicle->get( 'electricRangeEaer', $vehicle->get( 'electricRange' ) ), 'km' );
		} elseif ( WMDS_Energy::ELECTRIC === $kind ) {
			$row['energy_consumption'] = self::measure( $vehicle->get( 'combinedPowerConsumption' ), 'kWh/100km' );
			$row['electric_range']     = self::measure( $vehicle->get( 'electricRange' ), 'km' );
			$row['co2_emissions']      = '' !== $row['co2_emissions'] ? $row['co2_emissions'] : '0 g/km';
		} else {
			$row['fuel_consumption'] = self::measure( $vehicle->get( 'emissionFuelConsumption_Combined' ), $fuel_unit );
		}

		return apply_filters( 'wmds_merchant_row', $row, $post_id );
	}

	/**
	 * @param WMDS_Vehicle $vehicle
	 * @param array        $row
	 * @return array<string, array{label:string,blocking:bool}>
	 */
	public static function problems( WMDS_Vehicle $vehicle, array $row ) {
		$problems = array();
		$class    = $vehicle->get( 'class_key' );

		if ( '' !== $class && 'Car' !== $class ) {
			$problems['class'] = array(
				'label'    => __( 'Not a passenger car: Google only takes cars in vehicle ads.', 'wp-mobile-de-sync' ),
				'blocking' => true,
			);
		}

		$required = array(
			'id'         => __( 'No mobile.de ad number', 'wp-mobile-de-sync' ),
			'link'       => __( 'No address on the site', 'wp-mobile-de-sync' ),
			'image_link' => __( 'No picture', 'wp-mobile-de-sync' ),
			'price'      => __( 'No price', 'wp-mobile-de-sync' ),
			'brand'      => __( 'No make', 'wp-mobile-de-sync' ),
			'model'      => __( 'No model', 'wp-mobile-de-sync' ),
			'year'       => __( 'No year: neither first registration nor year of manufacture', 'wp-mobile-de-sync' ),
			'mileage'    => __( 'No mileage', 'wp-mobile-de-sync' ),
			'color'      => __( 'No colour', 'wp-mobile-de-sync' ),
		);

		foreach ( $required as $column => $label ) {
			if ( empty( $row[ $column ] ) ) {
				$problems[ $column ] = array(
					'label'    => $label,
					'blocking' => true,
				);
			}
		}

		if ( empty( $row['vin'] ) ) {
			$problems['vin'] = array(
				'label'    => __( 'No VIN: Google asks for it in most countries.', 'wp-mobile-de-sync' ),
				'blocking' => false,
			);
		}

		if ( self::needs_certification( $vehicle ) && empty( $row['certification:certification_value'] ) ) {
			$problems['certification'] = array(
				'label'    => __( 'No CO₂ class: required in Germany for new and nearly new cars.', 'wp-mobile-de-sync' ),
				'blocking' => false,
			);
		}

		return $problems;
	}

	/**
	 * @param WMDS_Vehicle $vehicle
	 * @return bool
	 */
	public static function needs_certification( WMDS_Vehicle $vehicle ) {
		if ( 'new' === self::condition( $vehicle ) ) {
			return true;
		}

		if ( $vehicle->has( 'mileage_raw' ) && (int) $vehicle->get( 'mileage_raw' ) < 1000 ) {
			return true;
		}

		$registered = WMDS_Date::iso_month( $vehicle->get( 'firstRegistration' ) );
		if ( '' === $registered ) {
			return false;
		}

		$limit = gmdate( 'Y-m-01', strtotime( '-8 months', time() ) );

		return strcmp( $registered, $limit ) >= 0;
	}

	/**
	 * @param WMDS_Vehicle $vehicle
	 * @return string
	 */
	private static function price( WMDS_Vehicle $vehicle ) {
		$price = WMDS_Num::from_feed( $vehicle->get( 'price_raw' ) );
		if ( null === $price || $price <= 0 ) {
			return '';
		}

		return number_format( $price, 2, '.', '' ) . ' ' . $vehicle->get( 'currency', 'EUR' );
	}

	/**
	 * @param WMDS_Vehicle $vehicle
	 * @return string
	 */
	private static function condition( WMDS_Vehicle $vehicle ) {
		return 'NEW' === strtoupper( $vehicle->get( 'condition_key' ) ) ? 'new' : 'used';
	}

	/**
	 * @param WMDS_Vehicle $vehicle
	 * @return string
	 */
	private static function year( WMDS_Vehicle $vehicle ) {
		foreach ( array( 'firstRegistration_year', 'construction-year' ) as $key ) {
			$year = (int) $vehicle->get( $key );
			if ( $year > 1900 ) {
				return (string) $year;
			}
		}

		return '';
	}

	/**
	 * @param string $raw
	 * @param string $unit
	 * @return string
	 */
	private static function measure( $raw, $unit ) {
		$number = WMDS_Num::from_feed( $raw );
		if ( null === $number ) {
			return '';
		}

		$text = is_int( $number ) ? (string) $number : rtrim( rtrim( number_format( $number, 2, '.', '' ), '0' ), '.' );

		return $text . ' ' . $unit;
	}

	/**
	 * @param string $key
	 * @return string
	 */
	public static function body_style( $key ) {
		$styles = array(
			'Cabrio'    => 'convertible',
			'EstateCar' => 'station_wagon',
			'Limousine' => 'sedan',
			'OffRoad'   => 'suv',
			'SmallCar'  => 'city_car',
			'SportsCar' => 'coupe',
			'Van'       => 'minivan',
		);

		return isset( $styles[ $key ] ) ? $styles[ $key ] : '';
	}

	/**
	 * @param string $fuel
	 * @param bool   $plug_in
	 * @return string
	 */
	public static function engine( $fuel, $plug_in ) {
		$engines = array(
			'PETROL'        => 'petrol',
			'DIESEL'        => 'diesel',
			'ELECTRICITY'   => 'electric',
			'HYBRID'        => 'hybrid',
			'HYBRID_DIESEL' => 'hybrid',
			'LPG'           => 'lpg',
			'CNG'           => 'natural_gas',
			'HYDROGENIUM'   => 'other',
			'ETHANOL'       => 'other',
			'OTHER'         => 'other',
		);

		if ( ! isset( $engines[ $fuel ] ) ) {
			return '';
		}

		return ( 'hybrid' === $engines[ $fuel ] && $plug_in ) ? 'plug-in_hybrid' : $engines[ $fuel ];
	}

	/**
	 * @param string $key
	 * @return string
	 */
	public static function emissions_standard( $key ) {
		$key = strtoupper( (string) $key );

		if ( 'EURO6D_TEMP' === $key ) {
			return 'euro6d-TEMP';
		}

		return preg_match( '/^EURO([1-5]|5B|6|6C|6D|6E)$/', $key ) ? strtolower( $key ) : '';
	}

	/**
	 * @param string $label
	 * @return string
	 */
	private static function option( $label ) {
		return trim( str_replace( ',', ' ', (string) $label ) );
	}

	/**
	 * @param mixed $value
	 * @return string
	 */
	private static function cell( $value ) {
		return trim( (string) preg_replace( '/[\t\r\n]+/', ' ', is_scalar( $value ) ? (string) $value : '' ) );
	}
}
