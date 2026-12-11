<?php

require_once __DIR__ . '/bootstrap.php';

define( 'WMDS_CPT', 'fahrzeuge' );

function is_singular( $post_types = '' ) {
	return false;
}

function get_permalink( $post = 0 ) {
	return 'https://example.invalid/vehicles/one/';
}

function get_post_type_archive_link( $post_type ) {
	return 'https://example.invalid/vehicles/';
}

function home_url( $path = '/' ) {
	return 'https://example.invalid' . $path;
}

function get_option( $key, $default = false ) {
	return isset( $GLOBALS['wmds_test_options'][ $key ] ) ? $GLOBALS['wmds_test_options'][ $key ] : $default;
}

require_once __DIR__ . '/../includes/class-wmds-str.php';
require_once __DIR__ . '/../includes/class-wmds-num.php';
require_once __DIR__ . '/../includes/class-wmds-date.php';
require_once __DIR__ . '/../includes/class-wmds-str.php';
require_once __DIR__ . '/../includes/class-wmds-num.php';
require_once __DIR__ . '/../includes/class-wmds-facet-request.php';
require_once __DIR__ . '/../includes/class-wmds-facet-query.php';
require_once __DIR__ . '/../includes/class-wmds-facet-store.php';
require_once __DIR__ . '/../includes/class-wmds-settings.php';
require_once __DIR__ . '/../includes/class-wmds-facets.php';
require_once __DIR__ . '/../includes/class-wmds-templates.php';

wmds_section( 'Reading a request' );

$selection = WMDS_Facets::parse(
	array(
		'wmds_make'      => 'Audi',
		'wmds_fuel'      => array( 'Diesel', 'Petrol', 'Diesel' ),
		'wmds_price_min' => '5000',
		'wmds_price_max' => '20000',
		'wmds_sort'      => 'price-asc',
		'unrelated'      => 'ignored',
	)
);

wmds_assert( 'a single-choice facet keeps one value', array( 'Audi' ), $selection['make'] );
wmds_assert( 'a multi-choice facet keeps them all, once each', array( 'Diesel', 'Petrol' ), $selection['fuel'] );
wmds_assert(
	'a range keeps both bounds',
	array(
		'min' => 5000.0,
		'max' => 20000.0,
	),
	$selection['price']
);
wmds_assert( 'a known sort survives', 'price-asc', $selection['sort'] );

$decimal = WMDS_Facets::parse( array( 'wmds_price_min' => '12500.5' ) );
wmds_assert( 'a decimal bound from the number field is read as typed', 12500.5, $decimal['price']['min'] );
wmds_assert(
	'and comes back the same from its own link',
	$decimal,
	WMDS_Facets::parse( WMDS_Facets::to_query( $decimal ) )
);
wmds_assert(
	'a bound is written with two decimals at most',
	array( 'wmds_price_min' => 0.13 ),
	WMDS_Facets::to_query( array( 'price' => array( 'min' => 0.1251 ) ) )
);
wmds_assert( 'anything else is dropped', false, isset( $selection['unrelated'] ) );

wmds_assert(
	'a select given several values takes the first',
	array( 'BMW' ),
	WMDS_Facets::parse( array( 'wmds_make' => array( 'BMW', 'Audi' ) ) )['make']
);

wmds_assert(
	'an unknown sort is refused',
	array(),
	WMDS_Facets::parse( array( 'wmds_sort' => 'by-colour' ) )
);

wmds_assert(
	'bounds handed over the wrong way round are swapped',
	array(
		'min' => 1000.0,
		'max' => 9000.0,
	),
	WMDS_Facets::parse(
		array(
			'wmds_price_min' => '9000',
			'wmds_price_max' => '1000',
		)
	)['price']
);

wmds_assert(
	'a bound that is not a number is ignored',
	array( 'max' => 9000.0 ),
	WMDS_Facets::parse(
		array(
			'wmds_price_min' => 'cheap',
			'wmds_price_max' => '9000',
		)
	)['price']
);

wmds_assert(
	'a thousands separator is read, not truncated',
	array( 'min' => 12500.0 ),
	WMDS_Facets::parse( array( 'wmds_price_min' => '12.500' ) )['price']
);

wmds_assert(
	'an empty facet does not enter the selection',
	array(),
	WMDS_Facets::parse(
		array(
			'wmds_make' => '',
			'wmds_fuel' => array( '', '  ' ),
		)
	)
);

wmds_section( 'What a request may not smuggle in' );

wmds_assert(
	'markup is stripped',
	array( 'scriptalert(1)/script' ),
	WMDS_Facets::parse( array( 'wmds_make' => '<script>alert(1)</script>' ) )['make']
);

wmds_assert(
	'a long value is cut to a sane length',
	100,
	strlen( WMDS_Facets::parse( array( 'wmds_make' => str_repeat( 'a', 500 ) ) )['make'][0] )
);

wmds_assert(
	'an array where a scalar belongs is not passed through',
	array(),
	WMDS_Facets::parse( array( 'wmds_price_min' => array( '1' ) ) )
);

wmds_section( 'From a selection to a query' );

$meta = WMDS_Facets::meta_query(
	array(
		'make'  => array( 'Audi' ),
		'fuel'  => array( 'Diesel', 'Petrol' ),
		'price' => array(
			'min' => 5000.0,
			'max' => 20000.0,
		),
		'q'     => 'estate',
		'sort'  => 'price-asc',
	)
);

wmds_assert( 'one clause per facet, two for a range', 4, count( $meta ) - 1 );
wmds_assert( 'the clauses are combined with AND', 'AND', $meta['relation'] );
wmds_assert( 'a single value compares with =', '=', $meta[0]['compare'] );
wmds_assert( 'the facet points at its meta key', 'make', $meta[0]['key'] );
wmds_assert( 'several values compare with IN', 'IN', $meta[1]['compare'] );
wmds_assert( 'a lower bound compares with >=', '>=', $meta[2]['compare'] );
wmds_assert( 'an upper bound compares with <=', '<=', $meta[3]['compare'] );
wmds_assert( 'a range compares numerically', 'DECIMAL(20,4)', $meta[2]['type'] );

wmds_assert(
	'the search term is no meta clause',
	array(),
	WMDS_Facets::meta_query( array( 'q' => 'estate' ) )
);

wmds_assert(
	'a facet can be left out, which is how the counts stay honest',
	1,
	count(
		WMDS_Facets::meta_query(
			array(
				'make' => array( 'Audi' ),
				'fuel' => array( 'Diesel' ),
			),
			array( 'make' )
		)
	) - 1
);

wmds_section( 'Sorting' );

$default = WMDS_Facets::order_args( '' );
wmds_assert( 'without a choice the newest come first', 'date', $default['orderby'] );
wmds_assert( 'and that means descending', 'DESC', $default['order'] );

$by_price = WMDS_Facets::order_args( 'price-asc' );
wmds_assert( 'a sort orders by its named clause', array( 'wmds_sorted' => 'ASC' ), $by_price['orderby'] );
wmds_assert( 'and reads the right meta key', 'price_raw', $by_price['meta_query'][0]['wmds_sorted']['key'] );
wmds_assert(
	'a vehicle without that value stays in the list',
	'NOT EXISTS',
	$by_price['meta_query'][0]['wmds_absent']['compare']
);

wmds_assert( 'an unknown sort falls back to the default', 'date', WMDS_Facets::order_args( 'nonsense' )['orderby'] );

wmds_section( 'The finished query arguments' );

$args = WMDS_Facets::query_args(
	array(
		'make' => array( 'Audi' ),
		'q'    => 'estate',
		'sort' => 'price-asc',
	),
	array( 'posts_per_page' => 12 )
);

wmds_assert( 'the post type is ours', 'fahrzeuge', $args['post_type'] );
wmds_assert( 'only published vehicles', 'publish', $args['post_status'] );
wmds_assert( 'the caller keeps their own arguments', 12, $args['posts_per_page'] );
wmds_assert( 'the search term becomes s', 'estate', $args['s'] );
wmds_assert( 'the sort survives', array( 'wmds_sorted' => 'ASC' ), $args['orderby'] );
wmds_assert( 'filter and sort clauses are joined, not overwritten', 'AND', $args['meta_query']['relation'] );

wmds_assert(
	'an empty selection asks for nothing in particular',
	false,
	isset( WMDS_Facets::query_args( array() )['meta_query'] )
);

wmds_section( 'Is anything filtered' );

wmds_assert( 'an empty selection is not', false, WMDS_Facets::is_filtered( array() ) );
wmds_assert( 'a sort on its own is not', false, WMDS_Facets::is_filtered( array( 'sort' => 'price-asc' ) ) );
wmds_assert( 'a facet is', true, WMDS_Facets::is_filtered( array( 'make' => array( 'Audi' ) ) ) );

wmds_section( 'Active filters, and the way back out' );

$selection = array(
	'make'  => array( 'Audi' ),
	'fuel'  => array( 'Diesel', 'Petrol' ),
	'price' => array( 'max' => 20000.0 ),
	'sort'  => 'price-asc',
);

$chips = WMDS_Facets::chips( $selection );

wmds_assert( 'one chip per value, none for the sort', 4, count( $chips ) );
wmds_assert( 'a chip names its value', 'Audi', $chips[0]['value'] );
wmds_assert( 'a range chip reads as a range', 'up to 20,000 €', $chips[3]['value'] );

wmds_assert_contains( 'removing a facet drops it from the URL', 'wmds_fuel', $chips[0]['url'] );
wmds_assert( 'and the facet itself is gone', false, strpos( $chips[0]['url'], 'wmds_make' ) );

$one_left = WMDS_Facets::url_without( $selection, 'fuel', 'Diesel' );
wmds_assert_contains( 'removing one value of several keeps the others', 'Petrol', rawurldecode( $one_left ) );
wmds_assert( 'and drops only the one', false, strpos( rawurldecode( $one_left ), 'Diesel' ) );

wmds_assert(
	'a selection turns back into query arguments',
	array(
		'wmds_make'      => array( 'Audi' ),
		'wmds_fuel'      => array( 'Diesel', 'Petrol' ),
		'wmds_price_max' => 20000.0,
		'wmds_sort'      => 'price-asc',
	),
	WMDS_Facets::to_query( $selection )
);

wmds_assert(
	'a request survives the round trip',
	$selection,
	WMDS_Facets::parse( WMDS_Facets::to_query( $selection ) )
);

wmds_section( 'How a range reads' );

wmds_assert(
	'both bounds',
	'1,000 to 2,000 €',
	WMDS_Facets::range_label(
		array(
			'min' => 1000,
			'max' => 2000,
		),
		'€'
	)
);
wmds_assert( 'only a lower one', 'from 1,000 €', WMDS_Facets::range_label( array( 'min' => 1000 ), '€' ) );
wmds_assert( 'only an upper one', 'up to 2,000 €', WMDS_Facets::range_label( array( 'max' => 2000 ), '€' ) );
wmds_assert( 'neither', '', WMDS_Facets::range_label( array() ) );

wmds_assert(
	'a year has no thousands separator',
	'2015 to 2025',
	WMDS_Facets::range_label(
		array(
			'min' => 2015,
			'max' => 2025,
		),
		'',
		false
	)
);
$wmds_definitions = WMDS_Facets::definitions();
wmds_assert( 'and the registration year is marked as one', false, $wmds_definitions['year']['grouping'] );
$wmds_year_chips = WMDS_Facets::chips(
	array(
		'year' => array(
			'min' => 2015,
			'max' => 2025,
		),
	)
);
wmds_assert( 'and its chip reads that way too', '2015 to 2025', $wmds_year_chips[0]['value'] );

wmds_section( 'Make' );

wmds_assert( 'the make shows the logo of the chosen make', true, $wmds_definitions['make']['logos'] );
wmds_assert( 'the model shows none', false, isset( $wmds_definitions['model']['logos'] ) );

wmds_section( 'Vehicle category' );

wmds_assert( 'the vehicle category comes first after the search', array( 'q', 'class' ), array_slice( array_keys( $wmds_definitions ), 0, 2 ) );
wmds_assert( 'it filters on the class label', 'class', $wmds_definitions['class']['meta'] );
wmds_assert( 'and draws its icons from the class key', 'class_key', $wmds_definitions['class']['icons'] );
wmds_assert(
	'several categories can be chosen at once',
	array( 'Car', 'Construction machine' ),
	WMDS_Facets::parse( array( 'wmds_class' => array( 'Car', 'Construction machine' ) ) )['class']
);
wmds_assert(
	'a single value in the URL works too',
	array( 'Car' ),
	WMDS_Facets::parse( array( 'wmds_class' => 'Car' ) )['class']
);
$wmds_class_chips = WMDS_Facets::chips( array( 'class' => array( 'Car' ) ) );
wmds_assert( 'its chip names the facet', 'Vehicle category', $wmds_class_chips[0]['label'] );
wmds_assert( 'the body type draws its icons from the category key', 'category_key', $wmds_definitions['category']['icons'] );
wmds_assert(
	'several body types can be chosen at once',
	array( 'Estate car', 'Saloon' ),
	WMDS_Facets::parse( array( 'wmds_category' => array( 'Estate car', 'Saloon' ) ) )['category']
);
wmds_assert(
	'and an old link with one body type still works',
	array( 'Saloon' ),
	WMDS_Facets::parse( array( 'wmds_category' => 'Saloon' ) )['category']
);

$wmds_seed = static function ( $meta, $choices, $icon_meta, $icons ) {
	$version = (string) get_option( WMDS_Facet_Store::OPT_VERSION, '0' );

	$GLOBALS['wmds_test_transients'][ WMDS_Facets::CACHE . 'choices_' . md5( $version . '|' . $meta . '|' . wp_json_encode( null ) ) ] = $choices;
	$GLOBALS['wmds_test_transients'][ WMDS_Facets::CACHE . 'icons_' . md5( $version . '|' . $meta . '|' . $icon_meta ) ]               = $icons;
};

$wmds_seed( 'class', array( 'Car' => 12 ), 'class_key', array( 'Car' => 'Car' ) );
wmds_assert( 'a dealer with only cars gets no vehicle category tiles', false, WMDS_Facets::tiles( 'class' ) );
wmds_assert( 'there is only the one choice, which the bar leaves out', array( 'Car' => 12 ), WMDS_Facets::choices( 'class' ) );
wmds_assert( 'unless the category is already chosen, so it can be taken back', true, WMDS_Facets::tiles( 'class', array( 'class' => array( 'Car' ) ) ) );

$wmds_seed(
	'class',
	array(
		'Car'                  => 4,
		'Construction machine' => 6,
	),
	'class_key',
	array(
		'Car'                  => 'Car',
		'Construction machine' => 'ConstructionMachine',
	)
);
wmds_assert( 'two categories are tiles', true, WMDS_Facets::tiles( 'class' ) );

$wmds_seed(
	'category',
	array(
		'Estate car' => 3,
		'Saloon'     => 2,
	),
	'category_key',
	array(
		'Estate car' => 'EstateCar',
		'Saloon'     => 'Limousine',
	)
);
wmds_assert( 'the body types of cars are tiles, also when only cars are in stock', true, WMDS_Facets::tiles( 'category' ) );

$wmds_seed(
	'category',
	array(
		'Caterpillar digger' => 4,
		'Wheel loader'       => 2,
	),
	'category_key',
	array(
		'Caterpillar digger' => 'CaterpillarDigger',
		'Wheel loader'       => 'WheelLoader',
	)
);
wmds_assert( 'body types without icons are a dropdown', false, WMDS_Facets::tiles( 'category' ) );

wmds_section( 'Choices stay in place while the selection narrows' );

class WP_Query {
	/** @var int[] */
	public $posts = array();

	/** @var int */
	public $found_posts = 0;

	/** @param array $args */
	public function __construct( $args = array() ) {
		$this->posts       = isset( $GLOBALS['wmds_test_query_ids'] ) ? $GLOBALS['wmds_test_query_ids'] : array();
		$this->found_posts = count( $this->posts );
	}
}

$wmds_seed_for = static function ( $meta, $ids, $choices ) {
	$version = (string) get_option( WMDS_Facet_Store::OPT_VERSION, '0' );

	$GLOBALS['wmds_test_transients'][ WMDS_Facets::CACHE . 'choices_' . md5( $version . '|' . $meta . '|' . wp_json_encode( $ids ) ) ] = $choices;
};

$GLOBALS['wmds_test_query_ids'] = array( 10, 11, 12 );
$wmds_seed(
	'make',
	array(
		'ALPINA' => 1,
		'Audi'   => 3,
		'BMW'    => 5,
	),
	'',
	array()
);
$wmds_seed_for( 'make', array( 10, 11, 12 ), array( 'BMW' => 3 ) );
$wmds_cabrio = array( 'category' => array( 'Cabrio' ) );

wmds_assert( 'a dropdown lists the makes the rest of the selection has', array( 'BMW' => 3 ), WMDS_Facets::options( 'make', $wmds_cabrio ) );
wmds_assert(
	'a chosen make stays in it with nothing found, so the dropdown never claims "Any"',
	array(
		'ALPINA' => 0,
		'BMW'    => 3,
	),
	WMDS_Facets::options( 'make', $wmds_cabrio + array( 'make' => array( 'ALPINA' ) ) )
);
wmds_assert(
	'pills get every make of the stock, the empty ones at nought',
	array(
		'ALPINA' => 0,
		'Audi'   => 0,
		'BMW'    => 3,
	),
	WMDS_Facets::options( 'make', $wmds_cabrio, true )
);
wmds_assert( 'a facet with two values in stock is offered, whatever is chosen', true, WMDS_Facets::offered( 'make', $wmds_cabrio ) );

$wmds_seed(
	'category',
	array(
		'Cabrio' => 3,
		'SUV'    => 86,
	),
	'category_key',
	array(
		'Cabrio' => 'Cabrio',
		'SUV'    => 'OffRoad',
	)
);
$wmds_seed_for( 'category', array( 10, 11, 12 ), array( 'SUV' => 1 ) );
wmds_assert( 'the body type tiles stay when one make leaves one body type', true, WMDS_Facets::tiles( 'category', array( 'make' => array( 'ALPINA' ) ) ) );

$wmds_seed( 'class', array( 'Car' => 12 ), 'class_key', array( 'Car' => 'Car' ) );
wmds_assert( 'a facet with one value in stock is left out', false, WMDS_Facets::offered( 'class' ) );
wmds_assert( 'unless it is chosen', true, WMDS_Facets::offered( 'class', array( 'class' => array( 'Car' ) ) ) );

foreach ( array( 'model', 'condition', 'fuel', 'gearbox', 'exteriorColor', 'priceRating_badge' ) as $wmds_meta ) {
	$wmds_seed( $wmds_meta, array(), '', array() );
	$wmds_seed_for( $wmds_meta, array( 10, 11, 12 ), array() );
}
$wmds_seed_for( 'class', array( 10, 11, 12 ), array( 'Car' => 3 ) );

$wmds_counts = WMDS_Facets::counts( $wmds_cabrio + array( 'make' => array( 'ALPINA' ) ) );
wmds_assert( 'the live counts carry the number of vehicles', 3, $wmds_counts['total'] );
wmds_assert( 'and the label of the button', 'Show 3 vehicles', $wmds_counts['button'] );
wmds_assert(
	'a make with nothing found is sent as nought',
	array(
		'value' => 'ALPINA',
		'count' => 0,
		'text'  => '0',
	),
	$wmds_counts['facets']['make'][0]
);
wmds_assert( 'search and ranges have no counts', false, isset( $wmds_counts['facets']['q'] ) || isset( $wmds_counts['facets']['price'] ) );
wmds_assert( 'no vehicle found says so on the button', 'No matching vehicles', WMDS_Facets::button_label( 0 ) );
wmds_assert( 'one vehicle in the singular', 'Show 1 vehicle', WMDS_Facets::button_label( 1 ) );

unset( $GLOBALS['wmds_test_query_ids'] );

wmds_assert( 'a facet without icons asks for none', array(), WMDS_Facets::icon_keys( 'make' ) );
wmds_assert( 'nor does an unknown one', array(), WMDS_Facets::icon_keys( 'nope' ) );

wmds_section( 'Price rating' );

$wmds_definitions = WMDS_Facets::definitions();
wmds_assert( 'offered as a filter', 'checkbox', $wmds_definitions['rating']['type'] );
wmds_assert( 'on the ratings worth showing only', 'priceRating_badge', $wmds_definitions['rating']['meta'] );
wmds_assert( 'right after the price', 'rating', array_keys( $wmds_definitions )[ array_search( 'price', array_keys( $wmds_definitions ), true ) + 1 ] );

$GLOBALS['wmds_test_options'][ WMDS_Settings::OPTION ] = array( 'price_rating' => 'no' );
wmds_assert( 'gone when the rating is switched off', false, isset( WMDS_Facets::definitions()['rating'] ) );
unset( $GLOBALS['wmds_test_options'][ WMDS_Settings::OPTION ] );

wmds_result();
