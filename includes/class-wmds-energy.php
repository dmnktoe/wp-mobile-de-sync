<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WMDS_Energy {
	const FUEL     = 'fuel';
	const ELECTRIC = 'electric';
	const PLUG_IN  = 'plug-in';

	/** @var WMDS_Vehicle */
	private $vehicle;

	/** @param WMDS_Vehicle $vehicle */
	public function __construct( WMDS_Vehicle $vehicle ) {
		$this->vehicle = $vehicle;
	}

	/** @return string[] */
	public static function scale() {
		return array( 'A', 'B', 'C', 'D', 'E', 'F', 'G' );
	}

	/** @return string */
	public function kind() {
		$fuel = $this->vehicle->get( 'fuel_key' );

		if ( 'ELECTRICITY' === $fuel ) {
			return self::ELECTRIC;
		}

		$signals = array( 'weightedFuelConsumption', 'weightedPowerConsumption', 'emissionDischarged_CO2', 'co2Class_discharged', 'electricRangeEaer' );
		foreach ( $signals as $key ) {
			if ( $this->vehicle->has( $key ) ) {
				return self::PLUG_IN;
			}
		}

		if ( 'true' === $this->vehicle->get( 'plugInHybrid' ) && in_array( $fuel, array( 'HYBRID', 'HYBRID_DIESEL' ), true ) ) {
			return self::PLUG_IN;
		}

		if ( '' === $fuel && $this->vehicle->has( 'combinedPowerConsumption' ) && ! $this->vehicle->has( 'emissionFuelConsumption_Combined' ) ) {
			return self::ELECTRIC;
		}

		return self::FUEL;
	}

	/** @return bool */
	public function has_values() {
		return (bool) $this->values();
	}

	/** @return string */
	public function fuel_unit() {
		switch ( $this->vehicle->get( 'consumption_unit' ) ) {
			case 'KILOGRAMM':
				return __( 'kg/100 km', 'wp-mobile-de-sync' );
			case 'CUBIC_METER':
				return __( 'm³/100 km', 'wp-mobile-de-sync' );
			case 'KILOWATT_HOUR':
				return __( 'kWh/100 km', 'wp-mobile-de-sync' );
			default:
				return __( 'l/100 km', 'wp-mobile-de-sync' );
		}
	}

	/** @return string */
	public function fuel_price_unit() {
		return 'KILOGRAMM' === $this->vehicle->get( 'consumption_unit' )
			? __( '€/kg', 'wp-mobile-de-sync' )
			: __( '€/l', 'wp-mobile-de-sync' );
	}

	/** @return array<string, array{label:string,value:string}> */
	public function values() {
		switch ( $this->kind() ) {
			case self::ELECTRIC:
				$rows = $this->electric_rows();
				break;
			case self::PLUG_IN:
				$rows = $this->plug_in_rows();
				break;
			default:
				$rows = $this->fuel_rows();
		}

		$out = array();
		foreach ( $rows as $key => $row ) {
			if ( '' !== (string) $row[1] ) {
				$out[ $key ] = array(
					'label' => $row[0],
					'value' => (string) $row[1],
				);
			}
		}

		return $out;
	}

	/** @return array<string, string> */
	public function rows() {
		$out = array();
		foreach ( $this->values() as $row ) {
			$out[ $row['label'] ] = $row['value'];
		}

		return $out;
	}

	/** @return array<string, array{label:string,value:string}> */
	public function summary() {
		$wanted = array( 'consumption', 'weighted', 'power', 'co2', 'class', 'class_discharged' );

		if ( self::PLUG_IN === $this->kind() ) {
			$wanted = array( 'weighted', 'co2', 'class', 'consumption', 'class_discharged' );
		}

		$values = $this->values();
		$out    = array();

		foreach ( $wanted as $key ) {
			if ( isset( $values[ $key ] ) ) {
				$out[ $key ] = $values[ $key ];
			}
		}

		return $out;
	}

	/** @return string */
	public function summary_line() {
		$parts = array();
		foreach ( $this->summary() as $row ) {
			$parts[] = $row['label'] . ': ' . $row['value'];
		}

		return implode( ' · ', $parts );
	}

	/** @return array<int, array{label:string,class:string}> */
	public function classes() {
		$out = array();

		if ( self::PLUG_IN === $this->kind() ) {
			$pairs = array(
				'co2Class'            => __( 'weighted combined', 'wp-mobile-de-sync' ),
				'co2Class_discharged' => __( 'with discharged battery', 'wp-mobile-de-sync' ),
			);
		} else {
			$pairs = array( 'co2Class' => '' );
		}

		foreach ( $pairs as $key => $label ) {
			$class = $this->co2_class( $key );
			if ( '' !== $class ) {
				$out[] = array(
					'label' => $label,
					'class' => $class,
				);
			}
		}

		return $out;
	}

	/** @return array<string, string> */
	public function costs() {
		$rows = array(
			__( 'Energy costs at 15,000 km a year', 'wp-mobile-de-sync' ) => self::money( $this->vehicle->get( 'energyCosts' ) ),
		);

		$levels = array(
			'low'    => array(
				/* translators: %s: assumed CO₂ price, e.g. 100 €/t. */
				__( 'CO₂ costs at a low average CO₂ price of %s', 'wp-mobile-de-sync' ),
				__( 'CO₂ costs at a low CO₂ price', 'wp-mobile-de-sync' ),
			),
			'middle' => array(
				/* translators: %s: assumed CO₂ price, e.g. 100 €/t. */
				__( 'CO₂ costs at a medium average CO₂ price of %s', 'wp-mobile-de-sync' ),
				__( 'CO₂ costs at a medium CO₂ price', 'wp-mobile-de-sync' ),
			),
			'high'   => array(
				/* translators: %s: assumed CO₂ price, e.g. 100 €/t. */
				__( 'CO₂ costs at a high average CO₂ price of %s', 'wp-mobile-de-sync' ),
				__( 'CO₂ costs at a high CO₂ price', 'wp-mobile-de-sync' ),
			),
		);

		foreach ( $levels as $level => $labels ) {
			$price = self::money( $this->vehicle->get( 'co2Price_' . $level ) );
			$label = '' !== $price ? sprintf( $labels[0], $price . '/t' ) : $labels[1];

			$rows[ $label ] = self::money( $this->vehicle->get( 'co2Costs_' . $level ) );
		}

		$rows[ __( 'Vehicle tax a year', 'wp-mobile-de-sync' ) ] = self::money( $this->vehicle->get( 'vehicleTax' ) );

		return array_filter( $rows, 'strlen' );
	}

	/** @return string[] */
	public function cost_notes() {
		$notes = array();
		$from  = $this->vehicle->get( 'co2Costs_from' );
		$till  = $this->vehicle->get( 'co2Costs_till' );

		if ( '' !== $from && '' !== $till ) {
			/* translators: 1: first year, 2: last year. */
			$notes[] = sprintf( __( 'CO₂ costs over the ten years from %1$s to %2$s at 15,000 km a year.', 'wp-mobile-de-sync' ), $from, $till );
		}

		$prices = array();
		$fuel   = self::decimal( $this->vehicle->get( 'fuelPrice' ), 2 );
		$power  = self::decimal( $this->vehicle->get( 'powerPrice' ), 2 );

		if ( '' !== $fuel ) {
			/* translators: 1: fuel price, 2: its unit, e.g. €/l. */
			$prices[] = sprintf( __( 'fuel %1$s %2$s', 'wp-mobile-de-sync' ), $fuel, $this->fuel_price_unit() );
		}
		if ( '' !== $power ) {
			/* translators: %s: electricity price. */
			$prices[] = sprintf( __( 'electricity %s €/kWh', 'wp-mobile-de-sync' ), $power );
		}

		if ( $prices ) {
			$year = $this->vehicle->get( 'energyPriceYear' );

			$notes[] = '' !== $year
				/* translators: 1: the assumed prices, 2: the year they are the average of. */
				? sprintf( __( 'Energy costs assume %1$s, the average prices of %2$s.', 'wp-mobile-de-sync' ), implode( ', ', $prices ), $year )
				/* translators: %s: the assumed prices. */
				: sprintf( __( 'Energy costs assume %s.', 'wp-mobile-de-sync' ), implode( ', ', $prices ) );
		}

		return $notes;
	}

	/**
	 * @param string $key
	 * @return string
	 */
	private function co2_class( $key ) {
		$class = strtoupper( $this->vehicle->get( $key ) );

		return in_array( $class, self::scale(), true ) ? $class : '';
	}

	/** @return array<string, array{0:string,1:string}> */
	private function fuel_rows() {
		$unit = $this->fuel_unit();

		return array(
			'consumption' => array( __( 'Consumption, combined', 'wp-mobile-de-sync' ), $this->measure( 'emissionFuelConsumption_Combined', $unit ) ),
			'city'        => array( __( 'Consumption, city centre', 'wp-mobile-de-sync' ), $this->measure( 'emissionFuelConsumption_Inner', $unit ) ),
			'suburban'    => array( __( 'Consumption, suburban', 'wp-mobile-de-sync' ), $this->measure( 'emissionFuelConsumption_Suburban', $unit ) ),
			'rural'       => array( __( 'Consumption, country road', 'wp-mobile-de-sync' ), $this->measure( 'emissionFuelConsumption_Rural', $unit ) ),
			'motorway'    => array( __( 'Consumption, motorway', 'wp-mobile-de-sync' ), $this->measure( 'emissionFuelConsumption_Outer', $unit ) ),
			'power'       => array( __( 'Power consumption, combined', 'wp-mobile-de-sync' ), $this->measure( 'combinedPowerConsumption', __( 'kWh/100 km', 'wp-mobile-de-sync' ) ) ),
			'co2'         => array( __( 'CO₂ emissions, combined', 'wp-mobile-de-sync' ), $this->measure( 'emissionFuelConsumption_CO2', __( 'g/km', 'wp-mobile-de-sync' ) ) ),
			'class'       => array( __( 'CO₂ class', 'wp-mobile-de-sync' ), $this->co2_class( 'co2Class' ) ),
		);
	}

	/** @return array<string, array{0:string,1:string}> */
	private function electric_rows() {
		$unit = __( 'kWh/100 km', 'wp-mobile-de-sync' );

		return array(
			'power'    => array( __( 'Power consumption, combined', 'wp-mobile-de-sync' ), $this->measure( 'combinedPowerConsumption', $unit ) ),
			'city'     => array( __( 'Power consumption, city centre', 'wp-mobile-de-sync' ), $this->measure( 'powerConsumption_City', $unit ) ),
			'suburban' => array( __( 'Power consumption, suburban', 'wp-mobile-de-sync' ), $this->measure( 'powerConsumption_Suburban', $unit ) ),
			'rural'    => array( __( 'Power consumption, country road', 'wp-mobile-de-sync' ), $this->measure( 'powerConsumption_Rural', $unit ) ),
			'motorway' => array( __( 'Power consumption, motorway', 'wp-mobile-de-sync' ), $this->measure( 'powerConsumption_Highway', $unit ) ),
			'co2'      => array( __( 'CO₂ emissions, combined', 'wp-mobile-de-sync' ), $this->measure( 'emissionFuelConsumption_CO2', __( 'g/km', 'wp-mobile-de-sync' ) ) ),
			'class'    => array( __( 'CO₂ class', 'wp-mobile-de-sync' ), $this->co2_class( 'co2Class' ) ),
			'range'    => array( __( 'Electric range', 'wp-mobile-de-sync' ), $this->measure( 'electricRange', __( 'km', 'wp-mobile-de-sync' ) ) ),
		);
	}

	/** @return array<string, array{0:string,1:string}> */
	private function plug_in_rows() {
		$unit  = $this->fuel_unit();
		$power = __( 'kWh/100 km', 'wp-mobile-de-sync' );
		$parts = array_filter(
			array(
				$this->measure( 'weightedFuelConsumption', $unit ),
				$this->measure( 'weightedPowerConsumption', $power ),
			)
		);
		$range = $this->vehicle->has( 'electricRangeEaer' ) ? 'electricRangeEaer' : 'electricRange';

		return array(
			'weighted'         => array( __( 'Energy consumption, weighted combined', 'wp-mobile-de-sync' ), implode( ' + ', $parts ) ),
			'co2'              => array( __( 'CO₂ emissions, weighted combined', 'wp-mobile-de-sync' ), $this->measure( 'emissionFuelConsumption_CO2', __( 'g/km', 'wp-mobile-de-sync' ) ) ),
			'class'            => array( __( 'CO₂ class, weighted combined', 'wp-mobile-de-sync' ), $this->co2_class( 'co2Class' ) ),
			'consumption'      => array( __( 'Consumption with discharged battery, combined', 'wp-mobile-de-sync' ), $this->measure( 'emissionFuelConsumption_Combined', $unit ) ),
			'city'             => array( __( 'Consumption with discharged battery, city centre', 'wp-mobile-de-sync' ), $this->measure( 'emissionFuelConsumption_Inner', $unit ) ),
			'suburban'         => array( __( 'Consumption with discharged battery, suburban', 'wp-mobile-de-sync' ), $this->measure( 'emissionFuelConsumption_Suburban', $unit ) ),
			'rural'            => array( __( 'Consumption with discharged battery, country road', 'wp-mobile-de-sync' ), $this->measure( 'emissionFuelConsumption_Rural', $unit ) ),
			'motorway'         => array( __( 'Consumption with discharged battery, motorway', 'wp-mobile-de-sync' ), $this->measure( 'emissionFuelConsumption_Outer', $unit ) ),
			'co2_discharged'   => array( __( 'CO₂ emissions with discharged battery', 'wp-mobile-de-sync' ), $this->measure( 'emissionDischarged_CO2', __( 'g/km', 'wp-mobile-de-sync' ) ) ),
			'class_discharged' => array( __( 'CO₂ class with discharged battery', 'wp-mobile-de-sync' ), $this->co2_class( 'co2Class_discharged' ) ),
			'power'            => array( __( 'Power consumption in electric mode, combined', 'wp-mobile-de-sync' ), $this->measure( 'combinedPowerConsumption', $power ) ),
			'range'            => array( __( 'Electric range (EAER)', 'wp-mobile-de-sync' ), $this->measure( $range, __( 'km', 'wp-mobile-de-sync' ) ) ),
		);
	}

	/**
	 * @param string $key
	 * @param string $unit
	 * @return string
	 */
	private function measure( $key, $unit ) {
		$number = self::decimal( $this->vehicle->get( $key ) );

		return '' === $number ? '' : $number . ' ' . $unit;
	}

	/**
	 * @param string   $raw
	 * @param int|null $decimals
	 * @return string
	 */
	public static function decimal( $raw, $decimals = null ) {
		$number = WMDS_Num::from_feed( $raw );
		if ( null === $number ) {
			return '';
		}

		if ( null === $decimals ) {
			$normal   = str_replace( ',', '.', trim( (string) $raw ) );
			$dot      = strpos( $normal, '.' );
			$decimals = ( false === $dot || is_int( $number ) ) ? 0 : min( 2, strlen( rtrim( substr( $normal, $dot + 1 ), '0' ) ) );
		}

		return number_format_i18n( $number, $decimals );
	}

	/**
	 * @param string $raw
	 * @return string
	 */
	public static function money( $raw ) {
		$number = WMDS_Num::from_feed( $raw );

		return null === $number ? '' : number_format_i18n( round( $number ), 0 ) . ' €';
	}
}
