<?php

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../includes/class-wmds-str.php';
require_once __DIR__ . '/../includes/class-wmds-num.php';
require_once __DIR__ . '/../includes/class-wmds-date.php';
require_once __DIR__ . '/../includes/class-wmds-creole.php';
require_once __DIR__ . '/../includes/class-wmds-refdata.php';
require_once __DIR__ . '/../includes/class-wmds-json-mapper.php';

class WMDS_Refdata_Fake extends WMDS_Refdata {
	protected function fetch( $path ) {
		$tables = array(
			'gearboxes'              => array(
				'MANUAL_GEAR'    => 'Schaltgetriebe',
				'AUTOMATIC_GEAR' => 'Automatik',
			),
			'fuels'                  => array( 'DIESEL' => 'Diesel' ),
			'colors'                 => array( 'BLACK' => 'Schwarz' ),
			'interiorcolors'         => array( 'BLACK' => 'Schwarz' ),
			'interiortypes'          => array(
				'PARTIAL_LEATHER' => 'Teilleder',
				'LEATHER'         => 'Leder',
			),
			'conditions'             => array( 'USED' => 'Gebraucht' ),
			'doorcounts'             => array(
				'TWO_OR_THREE' => '2/3',
				'FOUR_OR_FIVE' => '4/5',
			),
			'emissionclasses'        => array(
				'EURO5'  => 'Euro5',
				'EURO6D' => 'Euro6d',
			),
			'emissionstickers'       => array( 'EMISSIONSSTICKER_GREEN' => '4 (Gruen)' ),
			'pricerating'            => array(
				'GOOD_PRICE'       => 'Guter Preis',
				'REASONABLE_PRICE' => 'Fairer Preis',
				'HIGH_PRICE'       => 'Hoher Preis',
			),
			'classes/Car/categories' => array(
				'OffRoad'   => 'SUV/Gelaendewagen',
				'EstateCar' => 'Kombi',
			),
			'classes/Car/makes'      => array(
				'LAND ROVER' => 'Land Rover',
				'VOLVO'      => 'Volvo',
			),
		);
		return isset( $tables[ $path ] ) ? $tables[ $path ] : array();
	}
}

$mapper = new WMDS_Json_Mapper( new WMDS_Refdata_Fake( 'de' ) );

$search = json_decode( file_get_contents( __DIR__ . '/fixtures/search-2-ads.json' ), true );
$detail = json_decode( file_get_contents( __DIR__ . '/fixtures/ad-detail.json' ), true );

if ( ! $search || ! $detail ) {
	fwrite( STDERR, "Fixtures could not be parsed.\n" );
	exit( 1 );
}

$defender = $mapper->map( $search['ads'][0] );
$volvo    = $mapper->map( $search['ads'][1] );

wmds_section( 'Vehicle 1: basics and refdata resolution' );

wmds_assert( 'ad_id', '424776053', $defender['ad_id'] );
wmds_assert( 'title without a duplicated model', 'Land Rover Defender 90 Standheizung Kamera LED Recaro', $defender['title'] );
wmds_assert( 'make translated', 'Land Rover', $defender['meta']['make'] );
wmds_assert( 'make_key independent of the language', 'LAND ROVER', $defender['meta']['make_key'] );
wmds_assert( 'category translated', 'SUV/Gelaendewagen', $defender['meta']['category'] );
wmds_assert( 'condition translated', 'Gebraucht', $defender['meta']['condition'] );
wmds_assert( 'gearbox translated', 'Schaltgetriebe', $defender['meta']['gearbox'] );
wmds_assert( 'fuel translated', 'Diesel', $defender['meta']['fuel'] );
wmds_assert( 'exterior colour translated', 'Schwarz', $defender['meta']['exteriorColor'] );
wmds_assert( 'modificationDate passed through', '2026-07-28T18:29:13+02:00', $defender['modified'] );

wmds_section( 'Vehicle 2: separate data, no bleed-through' );

wmds_assert( 'ad_id', '427312402', $volvo['ad_id'] );
wmds_assert( 'make', 'Volvo', $volvo['meta']['make'] );
wmds_assert( 'category', 'Kombi', $volvo['meta']['category'] );
wmds_assert( 'gearbox', 'Automatik', $volvo['meta']['gearbox'] );

wmds_section( 'Numbers and formatting' );

wmds_assert( 'mileage formatted', '129,000', $defender['meta']['mileage'] );
wmds_assert( 'mileage raw (FacetWP)', 129000, $defender['meta']['mileage_raw'] );
wmds_assert( 'power', 108, $defender['meta']['power'] );
wmds_assert( 'price formatted', '42,999', $defender['meta']['price'] );
wmds_assert( 'price raw (FacetWP)', 42999, $defender['meta']['price_raw'] );
wmds_assert( 'price bucket', '30.000 – 50.000 €', $defender['meta']['price_raw_short'] );
wmds_assert( 'first registration readable by strtotime', '2014-09-01', $defender['meta']['firstRegistration'] );
wmds_assert( 'first registration year (FacetWP)', 2014, $defender['meta']['firstRegistration_year'] );
wmds_assert( 'combined consumption', '10', $defender['meta']['emissionFuelConsumption_Combined'] );
wmds_assert( 'CO2', '265', $defender['meta']['emissionFuelConsumption_CO2'] );
wmds_assert( 'urban consumption missing -> empty', '', $defender['meta']['emissionFuelConsumption_Inner'] );

wmds_section( 'VAT: derived from vatRate, not from a dedicated field' );

wmds_assert( 'without vatRate -> false', 'false', $defender['meta']['vatable'] );
wmds_assert( 'with vatRate -> true', 'true', $volvo['meta']['vatable'] );
wmds_assert( 'the rate is carried along', '19.00', $volvo['meta']['vat_rate'] );

wmds_section( 'Inspection: generalInspection absent, newHuAu carries the statement' );

wmds_assert( 'no inspection date', '', $defender['meta']['nextInspection'] );
wmds_assert( 'newHuAu as text', 'New inspection on purchase', $defender['meta']['newHuAu'] );
wmds_assert( 'inspection date is mapped when present', '2027-05-01', WMDS_Json_Mapper::format_month( '202705' ) );

wmds_section( 'Previous owners' );

wmds_assert( 'not stated -> empty', '', $defender['meta']['owners'] );
wmds_assert( 'stated', '1', $volvo['meta']['owners'] );

wmds_section( 'Features: all 28 template keys are covered' );

wmds_assert( 'number of rules', 28, count( WMDS_Json_Mapper::feature_keys() ) );

wmds_section( 'Equipment: booleans' );

wmds_assert( 'Auxiliary heating', 'Auxiliary heating', $defender['meta']['AUXILIARY_HEATING'] );
wmds_assert( 'satnav', 'Navigation system', $defender['meta']['NAVIGATION_SYSTEM'] );
wmds_assert( 'metallic paint', 'Metallic paint', $defender['meta']['METALLIC'] );
wmds_assert( 'Defender has no ABS in the feed', false, isset( $defender['meta']['ABS'] ) );
wmds_assert( 'the Volvo has ABS', 'ABS', $volvo['meta']['ABS'] );
wmds_assert( 'the Volvo has ESP', 'ESP', $volvo['meta']['ESP'] );
wmds_assert( 'Defender has no ESP', false, isset( $defender['meta']['ESP'] ) );

wmds_section( 'Equipment: enums' );

wmds_assert( 'no xenon when LED', false, isset( $defender['meta']['XENON_HEADLIGHTS'] ) );
wmds_assert( 'daytime running lights detected', 'Daytime running lights', $defender['meta']['DAYTIME_RUNNING_LIGHTS'] );
wmds_assert( 'cruise control only on the Volvo', 'Cruise control', $volvo['meta']['CRUISE_CONTROL'] );
wmds_assert( 'Defender without cruise control', false, isset( $defender['meta']['CRUISE_CONTROL'] ) );

wmds_section( 'Features: lists - a reversing camera is not parking sensors' );

wmds_assert( 'camera only -> no parking sensors', false, isset( $defender['meta']['PARKING_SENSORS'] ) );
wmds_assert( 'with sensors -> parking sensors', 'Parking sensors', $volvo['meta']['PARKING_SENSORS'] );

wmds_section( 'HTML entities in a field value are decoded' );

wmds_assert(
	'colour name',
	'BLACK SOLID "STONE" / Solid',
	$volvo['meta']['manufacturer_color_name']
);

wmds_section( 'Images: largest representation plus hash' );

wmds_assert( 'one image', 1, count( $defender['images'] ) );
wmds_assert( 'the largest is chosen', 'https://img.example.invalid/a-xxxl.jpg', $defender['images'][0]['url'] );
wmds_assert( 'hash taken over', '99c3997d960b89eae1b66fb104c8d8a2', $defender['images'][0]['hash'] );
wmds_assert( 'falls back to a size that exists', 'https://img.example.invalid/b-xxxl.jpg', $volvo['images'][0]['url'] );

wmds_section( 'A search result has neither description nor seller name' );

wmds_assert( 'no description', '', $defender['meta']['enriched_description'] );
wmds_assert( 'no seller name', '', $defender['meta']['seller'] );
wmds_assert( 'no phone', false, isset( $defender['meta']['seller_phone_number'] ) );
wmds_assert( 'e-mail is present', 'kontakt@example.invalid', $defender['meta']['seller_email'] );

wmds_section( 'Detail call layered over the search result' );

$merged = $mapper->map( array_merge( $search['ads'][0], $detail ) );

wmds_assert( 'seller name present', 'Musterhaendler GmbH', $merged['meta']['seller'] );
wmds_assert( 'phone country code', '49', $merged['meta']['seller_phone_country_calling_code'] );
wmds_assert( 'phone area code', '000', $merged['meta']['seller_phone_area_code'] );
wmds_assert( 'phone number', '0000000', $merged['meta']['seller_phone_number'] );
wmds_assert( 'two images from the detail call', 2, count( $merged['images'] ) );
wmds_assert( 'ad ID unchanged', '424776053', $merged['ad_id'] );

wmds_section( 'The description is rendered as HTML' );

$desc = $merged['meta']['enriched_description'];
wmds_assert_contains( 'bold', '<strong>', $desc );
wmds_assert( 'no backslash', false, strpos( $desc, '\\' ) );
wmds_assert( 'two paragraphs', 2, substr_count( $desc, '<p>' ) );
wmds_assert_contains( 'special characters preserved', 'intercooler', $desc );
wmds_assert_contains( 'post_content is the plain text', 'The following modifications', $merged['description'] );

wmds_section( 'Incomplete ads do not blow up' );

$empty = $mapper->map( array() );
wmds_assert( 'no ad_id', '', $empty['ad_id'] );
wmds_assert( 'fallback title', 'Vehicle ', $empty['title'] );
wmds_assert( 'no images', 0, count( $empty['images'] ) );
wmds_assert( 'price empty', '', $empty['meta']['price'] );
wmds_assert( 'no features', false, isset( $empty['meta']['ABS'] ) );

$without_refdata = new WMDS_Json_Mapper();
$raw             = $without_refdata->map( $search['ads'][0] );
wmds_assert( 'without refdata the key survives', 'MANUAL_GEAR', $raw['meta']['gearbox'] );

wmds_section( 'Whatever the feed sets counts as a feature, rule or no rule' );

wmds_assert( 'alloyWheels has no rule and arrives anyway', 'Alloy wheels', $merged['meta']['ALLOY_WHEELS'] );
wmds_assert( 'the index lists what was found', true, false !== strpos( $merged['meta']['feature_keys'], 'ALLOY_WHEELS' ) );
wmds_assert( 'newHuAu keeps the key the templates read', 'New inspection on purchase', $merged['meta']['HU_AU_NEU'] );

$unknown = $mapper->map( array( 'heatedWindscreen' => true ) );
wmds_assert( 'an unknown boolean gets a readable label', 'Heated windscreen', $unknown['meta']['HEATED_WINDSCREEN'] );

$legacy = $mapper->map( array( 'nonSmokerVehicle' => true ) );
wmds_assert( 'an alias resolves to the key the templates read', 'Non-smoker vehicle', $legacy['meta']['NONSMOKER_VEHICLE'] );
wmds_assert( 'and only to that one', false, isset( $legacy['meta']['NON_SMOKER_VEHICLE'] ) );
wmds_assert( 'the index carries it once', 'NONSMOKER_VEHICLE', $legacy['meta']['feature_keys'] );

$off = $mapper->map( array( 'sunroof' => false ) );
wmds_assert( 'a false boolean is no feature', false, isset( $off['meta']['SUNROOF'] ) );

$damaged = $mapper->map( array( 'damageUnrepaired' => true ) );
wmds_assert( 'damage is not equipment', false, isset( $damaged['meta']['DAMAGE_UNREPAIRED'] ) );

wmds_section( 'The fields the earlier templates read' );

wmds_assert( 'cubicCapacity beside cubic_capacity', $merged['meta']['cubic_capacity'], $merged['meta']['cubicCapacity'] );
wmds_assert( 'an ad that does not mention roadworthiness is not marked unfit', '', ( new WMDS_Json_Mapper() )->map( array( 'mobileAdId' => '1' ) )['meta']['roadWorthy'] );
wmds_assert( 'seller_company_name beside seller', $merged['meta']['seller'], $merged['meta']['seller_company_name'] );
wmds_assert( 'the vehicle class is readable', 'Car', $merged['meta']['class'] );
wmds_assert( 'the class key survives too', 'Car', $merged['meta']['class_key'] );
wmds_assert( 'the street', 'Musterstrasse 1', $merged['meta']['seller_street'] );
wmds_assert( 'postcode', '12345', $merged['meta']['seller_zipcode'] );
wmds_assert( 'city', 'Musterstadt', $merged['meta']['seller_city'] );
wmds_assert( 'the seller ID', '99999999', $merged['meta']['seller_id'] );
wmds_assert( 'selling since', '06.04.2016', $merged['meta']['seller_since'] );
wmds_assert( 'climatisation', 'Manual Climatisation', $merged['meta']['climatisation'] );
wmds_assert( 'parking assistants read as prose', 'Rear view cam', $merged['meta']['parking-assistants'] );
wmds_assert( 'a field the feed omits stays empty', '', $merged['meta']['axles'] );


wmds_section( 'WLTP values, as the Search API states them' );

$plain = new WMDS_Json_Mapper();

$hybrid = $plain->map(
	array(
		'mobileAdId'                 => '7',
		'fuel'                       => 'HYBRID',
		'hybridPlugin'               => true,
		'envkvCompliant'             => true,
		'emissionClass'              => 'EURO6E',
		'category'                   => 'EstateCar',
		'vin'                        => 'wba31ay06nfp54321',
		'equivalentAllElectricRange' => 84,
		'batteryCapacity'            => 25,
		'consumptions'               => array(
			'weightedCombinedFuel'  => '1.1',
			'weightedCombinedPower' => '17.8',
			'fuel'                  => array(
				'combined' => '6.2',
				'city'     => '7.0',
				'suburban' => '6.1',
				'rural'    => '5.5',
				'highway'  => '6.6',
			),
			'power'                 => array(
				'combined' => '19.5',
				'city'     => '15.0',
			),
		),
		'emissions'                  => array(
			'combined'   => array(
				'co2'      => '25',
				'co2Class' => 'b',
			),
			'discharged' => array(
				'co2'      => '141',
				'co2Class' => 'E',
			),
		),
		'costModel'                  => array(
			'fuelPrice'            => '1.78',
			'powerPrice'           => '0.38',
			'consumptionCosts'     => '1843',
			'consumptionPriceYear' => 2024,
			'tax'                  => '28',
			'timeFrame'            => array(
				'from' => 2027,
				'till' => 2036,
			),
			'co2Costs'             => array(
				'low'  => array(
					'basePrice'   => '100',
					'accumulated' => '312',
				),
				'high' => array(
					'basePrice'   => '275',
					'accumulated' => '858',
				),
			),
		),
	)
);
$meta   = $hybrid['meta'];

wmds_assert( 'the fuel key is kept beside its label', 'HYBRID', $meta['fuel_key'] );
wmds_assert( 'and so are body type and emission class', array( 'EstateCar', 'EURO6E' ), array( $meta['category_key'], $meta['emissionClass_key'] ) );
wmds_assert( 'the VIN in capitals', 'WBA31AY06NFP54321', $meta['vin'] );
wmds_assert( 'the plug-in flag', 'true', $meta['plugInHybrid'] );
wmds_assert( 'litres for a hybrid', 'LITER', $meta['consumption_unit'] );
wmds_assert(
	'the four phases with a discharged battery',
	array( '7.0', '6.1', '5.5', '6.6' ),
	array( $meta['emissionFuelConsumption_Inner'], $meta['emissionFuelConsumption_Suburban'], $meta['emissionFuelConsumption_Rural'], $meta['emissionFuelConsumption_Outer'] )
);
wmds_assert( 'weighted fuel and power', array( '1.1', '17.8' ), array( $meta['weightedFuelConsumption'], $meta['weightedPowerConsumption'] ) );
wmds_assert( 'power in electric mode, by phase', array( '19.5', '15.0' ), array( $meta['combinedPowerConsumption'], $meta['powerConsumption_City'] ) );
wmds_assert( 'both CO₂ figures and classes', array( '25', 'B', '141', 'E' ), array( $meta['emissionFuelConsumption_CO2'], $meta['co2Class'], $meta['emissionDischarged_CO2'], $meta['co2Class_discharged'] ) );
wmds_assert( 'the EAER and the battery', array( '84', '25' ), array( $meta['electricRangeEaer'], $meta['batteryCapacity'] ) );
wmds_assert( 'energy costs and their basis', array( '1843', '1.78', '0.38', '2024', '28' ), array( $meta['energyCosts'], $meta['fuelPrice'], $meta['powerPrice'], $meta['energyPriceYear'], $meta['vehicleTax'] ) );
wmds_assert( 'CO₂ costs per price level', array( '312', '100', '', '858' ), array( $meta['co2Costs_low'], $meta['co2Price_low'], $meta['co2Costs_middle'], $meta['co2Costs_high'] ) );
wmds_assert( 'over which years', array( '2027', '2036' ), array( $meta['co2Costs_from'], $meta['co2Costs_till'] ) );
wmds_assert( 'a legal flag is no equipment', false, isset( $meta['ENVKV_COMPLIANT'] ) );

$wltp_only = $plain->map(
	array(
		'fuel'       => 'PETROL',
		'wltpValues' => array(
			'consumptionFuelCombined' => 5.9,
			'co2EmissionCombined'     => 134,
		),
	)
);
wmds_assert( 'the wltpValues block fills combined consumption', '5.9', $wltp_only['meta']['emissionFuelConsumption_Combined'] );
wmds_assert( 'and CO₂', '134', $wltp_only['meta']['emissionFuelConsumption_CO2'] );

$electric = $plain->map(
	array(
		'fuel'                => 'ELECTRICITY',
		'consumptionCombined' => 16.9,
		'range'               => 512,
	)
);
wmds_assert( 'an electric car counts in kWh', 'KILOWATT_HOUR', $electric['meta']['consumption_unit'] );
wmds_assert( 'its combined figure is power, not fuel', array( '16.9', '' ), array( $electric['meta']['combinedPowerConsumption'], $electric['meta']['emissionFuelConsumption_Combined'] ) );
wmds_assert( 'the range', '512', $electric['meta']['electricRange'] );

$gas = $plain->map( array( 'fuel' => 'HYDROGENIUM' ) );
wmds_assert( 'hydrogen counts in kilograms', 'KILOGRAMM', $gas['meta']['consumption_unit'] );

$stated = $plain->map(
	array(
		'fuel'            => 'CNG',
		'consumptionUnit' => 'CUBIC_METER',
	)
);
wmds_assert( 'a unit the feed states wins', 'CUBIC_METER', $stated['meta']['consumption_unit'] );

wmds_section( 'Price rating: from the detail call, in the site language' );

wmds_assert( 'the label is resolved', 'Fairer Preis', $merged['meta']['priceRating'] );
wmds_assert( 'the key stays as mobile.de sends it', 'REASONABLE_PRICE', $merged['meta']['priceRating_key'] );
wmds_assert( 'a fair price is one worth showing', 'Fairer Preis', $merged['meta']['priceRating_badge'] );
wmds_assert( 'the search result alone carries none', '', $defender['meta']['priceRating'] );

$high = $mapper->map( array( 'priceRating' => array( 'label' => 'HIGH_PRICE' ) ) );
wmds_assert( 'a high price is stored', 'Hoher Preis', $high['meta']['priceRating'] );
wmds_assert( 'but not offered as a badge', '', $high['meta']['priceRating_badge'] );

$garbled = $mapper->map( array( 'priceRating' => 'GOOD_PRICE' ) );
wmds_assert( 'a rating that is not an object is ignored', '', $garbled['meta']['priceRating_key'] );

wmds_section( 'Listing date' );

wmds_assert( 'the day the ad went online', '2026-07-23', $defender['meta']['creationDate'] );
wmds_assert( 'missing -> empty', '', $high['meta']['creationDate'] );

wmds_result();
