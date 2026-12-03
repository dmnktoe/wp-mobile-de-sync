<?php

define( 'ABSPATH', __DIR__ . '/wp-stubs/' );
define( 'WMDS_CPT', 'fahrzeuge' );
define( 'WMDS_DIR', dirname( __DIR__ ) . '/' );

$GLOBALS['wmds_test_filters'] = array();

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

function get_permalink( $post = 0 ) {
	return 'https://example.com/fahrzeuge/vehicle-' . (int) $post . '/';
}

function wp_strip_all_tags( $text ) {
	return trim( strip_tags( (string) $text ) );
}

function wp_specialchars_decode( $text, $quote_style = ENT_NOQUOTES ) {
	return html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' );
}

require_once __DIR__ . '/bootstrap.php';
foreach ( array( 'str', 'num', 'date', 'client', 'creole', 'refdata', 'json-mapper', 'vehicle', 'energy', 'settings', 'merchant' ) as $wmds_class ) {
	require_once WMDS_DIR . 'includes/class-wmds-' . $wmds_class . '.php';
}
require_once __DIR__ . '/wp-fake.php';

/**
 * @param array $meta
 * @param int[] $images
 * @return WMDS_Vehicle
 */
function wmds_merchant_vehicle( array $meta, array $images = array( 501, 502 ) ) {
	$post_id = wp_insert_post(
		array(
			'post_type'  => WMDS_CPT,
			'post_title' => 'Audi A4 Avant 2.0 TDI &amp; more',
		)
	);

	foreach ( $meta as $key => $value ) {
		update_post_meta( $post_id, $key, $value );
	}

	$GLOBALS['wp_fake']['attachments'][ $post_id ] = $images;

	return new WMDS_Vehicle( $post_id );
}

/** @return array */
function wmds_merchant_used_diesel() {
	return array(
		'vehicleListingID'                 => '412345678',
		'class_key'                        => 'Car',
		'category_key'                     => 'EstateCar',
		'condition_key'                    => 'USED',
		'make'                             => 'Audi',
		'model'                            => 'A4',
		'price_raw'                        => '24990',
		'currency'                         => 'EUR',
		'mileage_raw'                      => '58000',
		'firstRegistration'                => '2021-03',
		'firstRegistration_year'           => '2021',
		'exteriorColor'                    => 'Black',
		'vin'                              => 'WAUZZZ8K0BA000000',
		'fuel_key'                         => 'DIESEL',
		'consumption_unit'                 => 'LITER',
		'emissionFuelConsumption_Combined' => '5.1',
		'emissionFuelConsumption_CO2'      => '134',
		'co2Class'                         => 'D',
		'emissionClass_key'                => 'EURO6D_TEMP',
		'enriched_description'             => "<p>Well kept.</p>\n<p>Two\towners.</p>",
		'feature_keys'                     => 'navigationSystem,parkingSensors',
		'navigationSystem'                 => 'Navigation system',
		'parkingSensors'                   => 'Parking sensors, front and rear',
	);
}

wmds_section( 'A used diesel estate, as Google reads it' );

wmds_fake_reset();
WMDS_Settings::update( array( 'merchant_store_code' => 'Store-01' ) );
$diesel = wmds_merchant_vehicle( wmds_merchant_used_diesel() );
$row    = WMDS_Merchant::row( $diesel );

wmds_assert( 'the ad number is the id', '412345678', $row['id'] );
wmds_assert( 'the title without entities', 'Audi A4 Avant 2.0 TDI & more', $row['title'] );
wmds_assert( 'a plain description on one line', 'Well kept. Two owners.', $row['description'] );
wmds_assert( 'the vehicle page', 'https://example.com/fahrzeuge/vehicle-100/', $row['link'] );
wmds_assert( 'the page with the store placeholder', 'https://example.com/fahrzeuge/vehicle-100/?store={store_code}', $row['link_template'] );
wmds_assert( 'the first picture in full size', 'https://example.invalid/image-501-full.jpg', $row['image_link'] );
wmds_assert( 'the others as additional pictures', 'https://example.invalid/image-502-full.jpg', $row['additional_image_link'] );
wmds_assert( 'price with two decimals and currency', '24990.00 EUR', $row['price'] );
wmds_assert( 'used', 'used', $row['condition'] );
wmds_assert( 'brand and model', array( 'Audi', 'A4' ), array( $row['brand'], $row['model'] ) );
wmds_assert( 'year of first registration', '2021', $row['year'] );
wmds_assert( 'mileage in km', '58000 km', $row['mileage'] );
wmds_assert( 'first registration as a date', '2021-03-01', $row['date_first_registered'] );
wmds_assert( 'estate car is a station wagon', 'station_wagon', $row['body_style'] );
wmds_assert( 'diesel', 'diesel', $row['engine'] );
wmds_assert( 'combined fuel consumption', '5.1 l/100km', $row['fuel_consumption'] );
wmds_assert( 'no electric values', array( '', '', '' ), array( $row['energy_consumption'], $row['electric_range'], $row['fuel_consumption_discharged_battery'] ) );
wmds_assert( 'CO₂ in g/km', '134 g/km', $row['co2_emissions'] );
wmds_assert( 'Euro 6d-TEMP', 'euro6d-TEMP', $row['emissions_standard'] );
wmds_assert( 'the CO₂ class as WLTP certification', array( 'BMWK', 'WLTP', 'D' ), array( $row['certification:certification_authority'], $row['certification:certification_name'], $row['certification:certification_value'] ) );
wmds_assert( 'options without commas of their own', 'Navigation system, Parking sensors  front and rear', $row['vehicle_option'] );
wmds_assert( 'the store code from the settings', 'Store-01', $row['store_code'] );
wmds_assert( 'sold in store', 'in_store', $row['vehicle_fulfillment(option)'] );
wmds_assert( 'meant for vehicle ads', 'vehicle_ads', $row['included_destination'] );
wmds_assert( 'nothing missing', array(), WMDS_Merchant::problems( $diesel, $row ) );

wmds_section( 'Plug-in hybrid and electric car' );

wmds_fake_reset();
$phev = WMDS_Merchant::row(
	wmds_merchant_vehicle(
		array_merge(
			wmds_merchant_used_diesel(),
			array(
				'fuel_key'                         => 'HYBRID',
				'plugInHybrid'                     => 'true',
				'emissionFuelConsumption_Combined' => '6.2',
				'weightedFuelConsumption'          => '1.3',
				'weightedPowerConsumption'         => '18.40',
				'electricRangeEaer'                => '62',
				'electricRange'                    => '58',
				'emissionFuelConsumption_CO2'      => '29',
				'co2Class'                         => 'B',
			)
		)
	)
);

wmds_assert( 'a plug-in hybrid', 'plug-in_hybrid', $phev['engine'] );
wmds_assert( 'weighted fuel consumption', '1.3 l/100km', $phev['fuel_consumption'] );
wmds_assert( 'with the battery discharged', '6.2 l/100km', $phev['fuel_consumption_discharged_battery'] );
wmds_assert( 'weighted power consumption', '18.4 kWh/100km', $phev['energy_consumption'] );
wmds_assert( 'the EAER range', '62 km', $phev['electric_range'] );

$ev = WMDS_Merchant::row(
	wmds_merchant_vehicle(
		array(
			'vehicleListingID'         => '498765432',
			'fuel_key'                 => 'ELECTRICITY',
			'combinedPowerConsumption' => '16.9',
			'electricRange'            => '510',
			'co2Class'                 => 'A',
		)
	)
);

wmds_assert( 'electric', 'electric', $ev['engine'] );
wmds_assert( 'power consumption', '16.9 kWh/100km', $ev['energy_consumption'] );
wmds_assert( 'range', '510 km', $ev['electric_range'] );
wmds_assert( 'no fuel consumption', '', $ev['fuel_consumption'] );
wmds_assert( 'zero CO₂ when the feed is silent', '0 g/km', $ev['co2_emissions'] );

wmds_section( 'What keeps a vehicle out of the feed' );

wmds_fake_reset();
$bare     = wmds_merchant_vehicle(
	array(
		'vehicleListingID' => '400000001',
		'class_key'        => 'Motorbike',
		'condition_key'    => 'NEW',
		'make'             => 'BMW',
	),
	array()
);
$problems = WMDS_Merchant::problems( $bare, WMDS_Merchant::row( $bare ) );

wmds_assert( 'everything missing is named', array( 'class', 'image_link', 'price', 'model', 'year', 'mileage', 'color', 'vin', 'certification' ), array_keys( $problems ) );
wmds_assert( 'a motorbike is left out', true, $problems['class']['blocking'] );
wmds_assert( 'no picture is left out', true, $problems['image_link']['blocking'] );
wmds_assert( 'no VIN is only a hint', false, $problems['vin']['blocking'] );
wmds_assert( 'no CO₂ class on a new car is only a hint', false, $problems['certification']['blocking'] );
wmds_assert( 'a new car has no first registration date', '', WMDS_Merchant::row( $bare )['date_first_registered'] );

$free = wmds_merchant_vehicle( array_merge( wmds_merchant_used_diesel(), array( 'price_raw' => '0' ) ) );
wmds_assert( 'a price of zero is no price', '', WMDS_Merchant::row( $free )['price'] );

wmds_section( 'When the CO₂ class is required' );

wmds_fake_reset();
$recent = gmdate( 'Y-m', strtotime( '-2 months' ) );
$old    = gmdate( 'Y-m', strtotime( '-2 years' ) );

wmds_assert( 'a new car', true, WMDS_Merchant::needs_certification( wmds_merchant_vehicle( array( 'condition_key' => 'NEW' ) ) ) );
wmds_assert(
	'under 1,000 km',
	true,
	WMDS_Merchant::needs_certification(
		wmds_merchant_vehicle(
			array(
				'mileage_raw'       => '450',
				'firstRegistration' => $old,
			)
		)
	)
);
wmds_assert(
	'registered within eight months',
	true,
	WMDS_Merchant::needs_certification(
		wmds_merchant_vehicle(
			array(
				'mileage_raw'       => '9000',
				'firstRegistration' => $recent,
			)
		)
	)
);
wmds_assert(
	'an older used car',
	false,
	WMDS_Merchant::needs_certification(
		wmds_merchant_vehicle(
			array(
				'mileage_raw'       => '9000',
				'firstRegistration' => $old,
			)
		)
	)
);

wmds_section( 'Mappings to Google values' );

wmds_assert( 'off-road is an SUV', 'suv', WMDS_Merchant::body_style( 'OffRoad' ) );
wmds_assert( 'an unknown body is left empty', '', WMDS_Merchant::body_style( 'OtherCar' ) );
wmds_assert( 'a hybrid without a plug', 'hybrid', WMDS_Merchant::engine( 'HYBRID_DIESEL', false ) );
wmds_assert( 'natural gas', 'natural_gas', WMDS_Merchant::engine( 'CNG', false ) );
wmds_assert( 'hydrogen is other', 'other', WMDS_Merchant::engine( 'HYDROGENIUM', false ) );
wmds_assert( 'an unknown fuel is left empty', '', WMDS_Merchant::engine( 'STEAM', false ) );
wmds_assert( 'Euro 6', 'euro6', WMDS_Merchant::emissions_standard( 'EURO6' ) );
wmds_assert( 'Euro 6e', 'euro6e', WMDS_Merchant::emissions_standard( 'EURO6E' ) );
wmds_assert( 'no standard Google knows', '', WMDS_Merchant::emissions_standard( 'EURO7' ) );

wmds_section( 'The tab-separated file' );

$tsv   = WMDS_Merchant::tsv(
	array(
		array(
			'id'    => '1',
			'title' => "Line\tone\nLine two",
			'price' => '100.00 EUR',
		),
	)
);
$lines = explode( "\n", rtrim( $tsv, "\n" ) );

wmds_assert( 'a header and one line', 2, count( $lines ) );
wmds_assert( 'the header names every column', implode( "\t", WMDS_Merchant::columns() ), $lines[0] );
wmds_assert( 'one cell per column', count( WMDS_Merchant::columns() ), count( explode( "\t", $lines[1] ) ) );
wmds_assert_contains( 'tabs and line breaks in a value become spaces', "1\tLine one Line two\t", $lines[1] );

wmds_section( 'A theme can change a row' );

wmds_fake_reset();
add_filter(
	'wmds_merchant_row',
	function ( $row, $post_id ) {
		$row['store_code'] = 'branch-' . $post_id;

		return $row;
	}
);
$filtered = WMDS_Merchant::row( wmds_merchant_vehicle( wmds_merchant_used_diesel() ) );
wmds_assert( 'the filter learns which vehicle', 'branch-100', $filtered['store_code'] );

wmds_result();
