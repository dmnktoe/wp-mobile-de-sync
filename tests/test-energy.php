<?php

define( 'ABSPATH', __DIR__ . '/wp-stubs/' );
define( 'WMDS_CPT', 'fahrzeuge' );
define( 'WMDS_DIR', dirname( __DIR__ ) . '/' );

require_once __DIR__ . '/bootstrap.php';
foreach ( array( 'str', 'num', 'date', 'client', 'creole', 'refdata', 'json-mapper', 'vehicle', 'energy' ) as $wmds_class ) {
	require_once WMDS_DIR . 'includes/class-wmds-' . $wmds_class . '.php';
}
require_once __DIR__ . '/wp-fake.php';

/**
 * @param array $meta
 * @return WMDS_Energy
 */
function wmds_energy_with( array $meta ) {
	$post_id = wp_insert_post(
		array(
			'post_type'  => WMDS_CPT,
			'post_title' => 'Test vehicle',
		)
	);

	foreach ( $meta as $key => $value ) {
		update_post_meta( $post_id, $key, $value );
	}

	return new WMDS_Energy( new WMDS_Vehicle( $post_id ) );
}

/**
 * @param array $values
 * @return array<string, string>
 */
function wmds_energy_plain( array $values ) {
	$out = array();
	foreach ( $values as $key => $row ) {
		$out[ $key ] = $row['value'];
	}

	return $out;
}

wmds_section( 'A petrol car: the four WLTP phases, CO₂ and its class' );

wmds_fake_reset();
$petrol = wmds_energy_with(
	array(
		'fuel_key'                         => 'PETROL',
		'consumption_unit'                 => 'LITER',
		'emissionFuelConsumption_Combined' => '6.40',
		'emissionFuelConsumption_Inner'    => '8.1',
		'emissionFuelConsumption_Suburban' => '6.5',
		'emissionFuelConsumption_Rural'    => '5.6',
		'emissionFuelConsumption_Outer'    => '6.9',
		'emissionFuelConsumption_CO2'      => '145',
		'co2Class'                         => 'e',
	)
);

wmds_assert( 'a fuel car', WMDS_Energy::FUEL, $petrol->kind() );
wmds_assert(
	'every value with its unit, in the statutory order',
	array(
		'consumption' => '6.4 l/100 km',
		'city'        => '8.1 l/100 km',
		'suburban'    => '6.5 l/100 km',
		'rural'       => '5.6 l/100 km',
		'motorway'    => '6.9 l/100 km',
		'co2'         => '145 g/km',
		'class'       => 'E',
	),
	wmds_energy_plain( $petrol->values() )
);
wmds_assert(
	'one CO₂ class',
	array(
		array(
			'label' => '',
			'class' => 'E',
		),
	),
	$petrol->classes()
);
wmds_assert(
	'the short form names consumption, CO₂ and class',
	'Consumption, combined: 6.4 l/100 km · CO₂ emissions, combined: 145 g/km · CO₂ class: E',
	$petrol->summary_line()
);

wmds_section( 'Hydrogen and natural gas are counted in kilograms' );

$hydrogen = wmds_energy_with(
	array(
		'fuel_key'                         => 'HYDROGENIUM',
		'consumption_unit'                 => 'KILOGRAMM',
		'emissionFuelConsumption_Combined' => '0.84',
		'emissionFuelConsumption_CO2'      => '0',
		'co2Class'                         => 'A',
		'fuelPrice'                        => '13.85',
		'energyCosts'                      => '1745',
		'energyPriceYear'                  => '2024',
	)
);

wmds_assert( 'kg per 100 km', '0.84 kg/100 km', $hydrogen->values()['consumption']['value'] );
wmds_assert( 'zero CO₂ is a value, not a gap', '0 g/km', $hydrogen->values()['co2']['value'] );
wmds_assert( 'the fuel price per kilogram', array( 'Energy costs assume fuel 13.85 €/kg, the average prices of 2024.' ), $hydrogen->cost_notes() );

wmds_section( 'An electric car: power consumption and range' );

$electric = wmds_energy_with(
	array(
		'fuel_key'                    => 'ELECTRICITY',
		'combinedPowerConsumption'    => '16.9',
		'powerConsumption_City'       => '13.2',
		'powerConsumption_Highway'    => '22.4',
		'emissionFuelConsumption_CO2' => '0',
		'co2Class'                    => 'A',
		'electricRange'               => '512',
	)
);

wmds_assert( 'an electric car', WMDS_Energy::ELECTRIC, $electric->kind() );
wmds_assert(
	'the values an electric car states',
	array(
		'power'    => '16.9 kWh/100 km',
		'city'     => '13.2 kWh/100 km',
		'motorway' => '22.4 kWh/100 km',
		'co2'      => '0 g/km',
		'class'    => 'A',
		'range'    => '512 km',
	),
	wmds_energy_plain( $electric->values() )
);
wmds_assert( 'no fuel consumption is invented', false, isset( $electric->values()['consumption'] ) );

$legacy = wmds_energy_with( array( 'combinedPowerConsumption' => '15' ) );
wmds_assert( 'a vehicle stored before the fuel key was kept is still recognised', WMDS_Energy::ELECTRIC, $legacy->kind() );

wmds_section( 'A plug-in hybrid: weighted values and the discharged battery' );

$hybrid = wmds_energy_with(
	array(
		'fuel_key'                         => 'HYBRID',
		'plugInHybrid'                     => 'true',
		'weightedFuelConsumption'          => '1.1',
		'weightedPowerConsumption'         => '17.8',
		'emissionFuelConsumption_CO2'      => '25',
		'co2Class'                         => 'B',
		'emissionFuelConsumption_Combined' => '6.2',
		'emissionDischarged_CO2'           => '141',
		'co2Class_discharged'              => 'E',
		'combinedPowerConsumption'         => '19.5',
		'electricRangeEaer'                => '84',
		'electricRange'                    => '80',
	)
);

$values = wmds_energy_plain( $hybrid->values() );

wmds_assert( 'a plug-in hybrid', WMDS_Energy::PLUG_IN, $hybrid->kind() );
wmds_assert( 'fuel and power on one line', '1.1 l/100 km + 17.8 kWh/100 km', $values['weighted'] );
wmds_assert( 'the discharged battery has its own consumption', '6.2 l/100 km', $values['consumption'] );
wmds_assert( 'and its own CO₂', '141 g/km', $values['co2_discharged'] );
wmds_assert( 'the range is the EAER', '84 km', $values['range'] );
wmds_assert(
	'two CO₂ classes',
	array(
		array(
			'label' => 'weighted combined',
			'class' => 'B',
		),
		array(
			'label' => 'with discharged battery',
			'class' => 'E',
		),
	),
	$hybrid->classes()
);
wmds_assert( 'the label of the weighted class says so', 'CO₂ class, weighted combined', $hybrid->values()['class']['label'] );

$only_flag = wmds_energy_with(
	array(
		'fuel_key'                         => 'HYBRID',
		'plugInHybrid'                     => 'true',
		'emissionFuelConsumption_Combined' => '1.4',
	)
);
wmds_assert( 'the plug-in flag alone is enough', WMDS_Energy::PLUG_IN, $only_flag->kind() );

$mild = wmds_energy_with(
	array(
		'fuel_key'                         => 'HYBRID',
		'emissionFuelConsumption_Combined' => '4.8',
	)
);
wmds_assert( 'a hybrid without a plug is a fuel car', WMDS_Energy::FUEL, $mild->kind() );

wmds_section( 'Costs' );

$costs = wmds_energy_with(
	array(
		'energyCosts'     => '1843.5',
		'fuelPrice'       => '1.78',
		'powerPrice'      => '0.38',
		'energyPriceYear' => '2024',
		'co2Price_low'    => '100',
		'co2Costs_low'    => '1012',
		'co2Costs_middle' => '1771',
		'co2Costs_high'   => '2530',
		'vehicleTax'      => '128',
		'co2Costs_from'   => '2027',
		'co2Costs_till'   => '2036',
	)
);

wmds_assert(
	'energy, CO₂ and tax in whole euros',
	array(
		'Energy costs at 15,000 km a year'                => '1,844 €',
		'CO₂ costs at a low average CO₂ price of 100 €/t' => '1,012 €',
		'CO₂ costs at a medium CO₂ price'                 => '1,771 €',
		'CO₂ costs at a high CO₂ price'                   => '2,530 €',
		'Vehicle tax a year'                              => '128 €',
	),
	$costs->costs()
);
wmds_assert(
	'what the costs assume',
	array(
		'CO₂ costs over the ten years from 2027 to 2036 at 15,000 km a year.',
		'Energy costs assume fuel 1.78 €/l, electricity 0.38 €/kWh, the average prices of 2024.',
	),
	$costs->cost_notes()
);

wmds_section( 'Nothing stated, nothing shown' );

$none = wmds_energy_with( array( 'fuel_key' => 'DIESEL' ) );
wmds_assert( 'no values', false, $none->has_values() );
wmds_assert( 'no class', array(), $none->classes() );
wmds_assert( 'no costs', array(), $none->costs() );
wmds_assert( 'an empty short form', '', $none->summary_line() );

$odd = wmds_energy_with( array( 'co2Class' => 'X' ) );
wmds_assert( 'a class outside A to G is ignored', array(), $odd->classes() );

wmds_section( 'Numbers keep the decimals the feed states, no more' );

wmds_assert( 'a trailing zero goes', '6.4', WMDS_Energy::decimal( '6.40' ) );
wmds_assert( 'a whole number stays whole', '145', WMDS_Energy::decimal( '145' ) );
wmds_assert( 'at most two decimals', '0.84', WMDS_Energy::decimal( '0.8412' ) );
wmds_assert( 'a decimal comma is read', '5.2', WMDS_Energy::decimal( '5,2' ) );
wmds_assert( 'not a number', '', WMDS_Energy::decimal( 'n/a' ) );

wmds_result();
