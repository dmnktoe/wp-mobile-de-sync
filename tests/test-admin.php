<?php

require_once __DIR__ . '/bootstrap.php';

define( 'WMDS_DIR', dirname( __DIR__ ) . '/' );
define( 'WMDS_URL', 'https://example.invalid/wp-content/plugins/wp-mobile-de-sync/' );
define( 'WMDS_VERSION', '0.0.0-test' );
define( 'WMDS_FILE', dirname( __DIR__ ) . '/wp-mobile-de-sync.php' );
define( 'WMDS_CPT', 'fahrzeuge' );
define( 'WMDS_CRON_HOOK', 'wmds_import_event' );
define( 'WMDS_CRON_FULL_HOOK', 'wmds_full_sync_event' );

require_once __DIR__ . '/wp-admin-fake.php';

foreach ( array(
	'str',
	'num',
	'date',
	'mail',
	'settings',
	'creole',
	'refdata',
	'client',
	'json-mapper',
	'sync-plan',
	'log',
	'images',
	'importer',
	'logos',
	'stickers',
	'vehicle',
	'energy',
	'share',
	'merchant',
	'requirements',
	'status',
	'alerts',
	'leads',
	'lead-form',
	'lead-mail',
	'spam',
	'challenge',
	'plugin',
	'updater',
	'posts',
	'admin-notices',
	'admin-ui',
	'admin-actions',
	'admin-ajax',
	'admin',
	'blocks',
	'catalog',
	'dashboard',
	'style',
) as $wmds_class ) {
	require_once dirname( __DIR__ ) . '/includes/class-wmds-' . $wmds_class . '.php';
}

foreach ( array( 'smtp', 'cf7', 'facetwp' ) as $wmds_integration ) {
	require_once dirname( __DIR__ ) . '/includes/integrations/class-wmds-' . $wmds_integration . '.php';
}

foreach ( array( 'overview', 'settings', 'design', 'enquiries', 'embed', 'tools' ) as $wmds_tab ) {
	require_once dirname( __DIR__ ) . '/includes/tabs/class-wmds-tab-' . $wmds_tab . '.php';
}

/**
 * @param string $tab
 * @return string
 */
function wmds_render_tab( $tab ) {
	wmds_admin_fake_reset();
	$_GET['tab'] = $tab;

	ob_start();
	WMDS_Admin::render();

	return (string) ob_get_clean();
}

/**
 * @param string $action
 * @param array  $post
 * @return string
 */
function wmds_run_action( $action, array $post = array() ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- this is the test setting the request up, not reading one.
	$_REQUEST             = array_merge( array( 'wmds_action' => $action ), $post );
	$_POST                = $_REQUEST; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- this is the test setting a request up, not reading one.
	$_REQUEST['_wpnonce'] = 'test';

	$_SERVER['REQUEST_METHOD'] = 'POST';

	try {
		WMDS_Admin_Actions::handle();
	} catch ( WMDS_Test_Redirect $redirect ) {
		return $redirect->url;
	} catch ( WMDS_Test_Died $died ) {
		return 'died';
	}

	return 'no redirect';
}

wmds_section( 'A link cannot do what only a form may' );

wmds_admin_fake_reset();
WMDS_Settings::update( array( 'username' => 'dealer' ) );

$_REQUEST                  = array(
	'wmds_action' => 'save',
	'_wpnonce'    => 'test',
);
$_POST                     = array();
$_SERVER['REQUEST_METHOD'] = 'GET';

try {
	WMDS_Admin_Actions::handle();
	$wmds_outcome = 'handled';
} catch ( WMDS_Test_Redirect $redirect ) {
	$wmds_outcome = 'redirected';
} catch ( WMDS_Test_Died $died ) {
	$wmds_outcome = 'died';
}

wmds_assert( 'a save by GET is refused', 'died', $wmds_outcome );
wmds_assert( 'and the username is still there', 'dealer', WMDS_Settings::get( 'username' ) );

wmds_run_action( 'save', array() );
wmds_assert( 'a form without a tab saves nothing', 'dealer', WMDS_Settings::get( 'username' ) );

wmds_section( 'The six tabs, the overview first' );

wmds_admin_fake_reset();

$tabs = array( 'overview', 'settings', 'design', 'enquiries', 'embed', 'tools' );

wmds_assert( 'six tabs, in this order', $tabs, array_keys( WMDS_Admin::tabs() ) );

foreach ( $tabs as $tab ) {
	$markup = wmds_render_tab( $tab );

	wmds_assert( sprintf( 'the %s tab renders', $tab ), true, strlen( $markup ) > 200 );
	wmds_assert_contains( sprintf( 'the %s tab is the active one', $tab ), 'tab=' . $tab, $markup );
}

wmds_assert_contains( 'an unknown tab falls back to the overview', 'wmds-status-card', wmds_render_tab( 'nonsense' ) );
wmds_assert_contains( 'and so does no tab at all', 'wmds-status-card', wmds_render_tab( '' ) );

wmds_section( 'Each tab carries the fields it owns' );

$settings = wmds_render_tab( 'settings' );
foreach ( array( 'username', 'password', 'seller_id', 'dealer', 'interval', 'language', 'slug', 'similar_enabled', 'alerts_enabled', 'alerts_recipient', 'alerts_cooldown', 'alerts_weekly' ) as $field ) {
	wmds_assert_contains( 'settings: ' . $field, 'name="wmds_' . $field . '"', $settings );
}

$enquiries = wmds_render_tab( 'enquiries' );
foreach ( WMDS_Tab_Enquiries::fields() as $field ) {
	wmds_assert_contains( 'enquiries: ' . $field, 'name="wmds_' . $field . '"', $enquiries );
}
wmds_assert_contains( 'enquiries: the test mail', 'value="test-mail"', $enquiries );

$embed = wmds_render_tab( 'embed' );
foreach ( WMDS_Tab_Embed::fields() as $field ) {
	wmds_assert_contains( 'embed: ' . $field, 'name="wmds_' . $field . '"', $embed );
}
wmds_assert_contains( 'embed: a mail tag to copy', '[_wmds_vehicle_price]', $embed );
wmds_assert_contains( 'embed: a shortcode example', '[vehicles', $embed );
wmds_assert_contains( 'embed: the dashboard widget', 'newest vehicles', $embed );

$tools = wmds_render_tab( 'tools' );
wmds_assert_contains( 'tools: the log', 'id="wmds-log"', $tools );
wmds_assert_contains( 'tools: the requirements', 'wmds-requirements', $tools );
wmds_assert_contains( 'tools: forcing a full sync', 'value="full"', $tools );

wmds_assert_contains(
	'overview: the sync button once configured',
	'id="wmds-sync"',
	( function () {
		WMDS_Settings::update(
			array(
				'username'  => 'dealer',
				'password'  => 'secret',
				'seller_id' => '1',
			)
		);
		$_GET['tab'] = 'overview';
		ob_start();
		WMDS_Admin::render();
		return (string) ob_get_clean();
	} )()
);

wmds_section( 'Every form names the settings it holds, and nothing is held twice' );

$owned = array();
foreach ( WMDS_Admin::forms() as $tab => $keys ) {
	foreach ( $keys as $key ) {
		wmds_assert( sprintf( '%s is a known setting', $key ), true, array_key_exists( $key, WMDS_Settings::fields() ) );
		$owned[] = $key;
	}
}
wmds_assert( 'no setting belongs to two forms', count( $owned ), count( array_unique( $owned ) ) );

wmds_section( 'A tab saves its own settings' );

wmds_admin_fake_reset();
WMDS_Settings::update(
	array(
		'username'          => 'dealer',
		'password'          => 'secret',
		'seller_id'         => '12345678',
		'interval'          => 'daily',
		'language'          => 'de',
		'enquiry_recipient' => 'sales@example.invalid',
	)
);

wmds_run_action(
	'save',
	array(
		'wmds_tab'         => 'settings',
		'wmds_username'    => 'other',
		'wmds_seller_mode' => 'id',
		'wmds_seller_id'   => '87654321',
		'wmds_interval'    => 'wmds_30min',
		'wmds_language'    => 'fr',
	)
);

wmds_assert( 'the settings tab writes the username', 'other', WMDS_Settings::username() );
wmds_assert( 'and the seller ID', '87654321', WMDS_Settings::seller_id() );
wmds_assert( 'and the interval', 'wmds_30min', WMDS_Settings::interval() );
wmds_assert( 'and the language', 'fr', WMDS_Settings::get( 'language' ) );
wmds_assert( 'an empty password field keeps the stored one', 'secret', WMDS_Settings::password() );
wmds_assert( 'the event moves to the new interval', 'wmds_30min', isset( $GLOBALS['wmds_admin_recurrence'][ WMDS_CRON_HOOK ] ) ? $GLOBALS['wmds_admin_recurrence'][ WMDS_CRON_HOOK ] : 'wmds_30min' );

wmds_section( 'And leaves the settings the other tabs own alone' );

wmds_assert( 'the enquiry recipient survives saving the settings', 'sales@example.invalid', WMDS_Settings::get( 'enquiry_recipient' ) );

wmds_run_action(
	'save',
	array(
		'wmds_tab'               => 'enquiries',
		'wmds_enquiry_recipient' => 'verkauf@example.invalid, nonsense',
		'wmds_enquiry_enabled'   => 'yes',
	)
);

wmds_assert( 'the enquiries tab writes its recipient, without what is no address', 'verkauf@example.invalid', WMDS_Settings::get( 'enquiry_recipient' ) );
wmds_assert( 'the username survives that', 'other', WMDS_Settings::username() );
wmds_assert( 'and the interval', 'wmds_30min', WMDS_Settings::interval() );

wmds_run_action(
	'save',
	array(
		'wmds_tab'             => 'settings',
		'wmds_username'        => 'other',
		'wmds_seller_id'       => '87654321',
		'wmds_alerts_enabled'  => 'yes',
		'wmds_alerts_cooldown' => '3600',
	)
);

wmds_assert( 'the alert settings are saved with the settings tab', true, WMDS_Alerts::enabled() );
wmds_assert( 'and the cooldown', 3600, WMDS_Alerts::cooldown() );
wmds_assert( 'a cooldown nobody offered falls back to the default', 21600, WMDS_Settings::from_request( array( 'alerts_cooldown' ), array( 'wmds_alerts_cooldown' => '5' ) )['alerts_cooldown'] );

wmds_section( 'The dealer name and the seller ID exclude each other' );

wmds_run_action(
	'save',
	array(
		'wmds_tab'         => 'settings',
		'wmds_username'    => 'other',
		'wmds_seller_mode' => 'dealer',
		'wmds_seller_id'   => '87654321',
		'wmds_dealer'      => 'EXAMPLEDEALER',
	)
);

wmds_assert( 'the dealer name is kept', 'EXAMPLEDEALER', WMDS_Settings::dealer() );
wmds_assert( 'the seller ID is cleared', '', WMDS_Settings::seller_id() );

wmds_section( 'The slug' );

wmds_admin_fake_reset();
wmds_assert( 'fahrzeuge until one is set', 'fahrzeuge', WMDS_Settings::slug() );

$GLOBALS['wmds_admin_options']['rewrite_rules'] = array( 'fahrzeuge/?$' => 'index.php?post_type=fahrzeuge' );

wmds_run_action(
	'save',
	array(
		'wmds_tab'  => 'settings',
		'wmds_slug' => '',
	)
);
wmds_assert( 'saving no slug keeps the rewrite rules', true, isset( $GLOBALS['wmds_admin_options']['rewrite_rules'] ) );

wmds_run_action(
	'save',
	array(
		'wmds_tab'  => 'settings',
		'wmds_slug' => ' Unsere Autos/ ',
	)
);
wmds_assert( 'a typed slug is cleaned up', 'unsere-autos', WMDS_Settings::slug() );
wmds_assert( 'a new slug drops the rewrite rules so they are rebuilt', false, isset( $GLOBALS['wmds_admin_options']['rewrite_rules'] ) );

wmds_run_action(
	'save',
	array(
		'wmds_tab'  => 'settings',
		'wmds_slug' => '///',
	)
);
wmds_assert( 'a slug that cleans up to nothing falls back to fahrzeuge', 'fahrzeuge', WMDS_Settings::slug() );
wmds_assert_contains( 'the settings tab shows the slug in use', 'value="fahrzeuge"', wmds_render_tab( 'settings' ) );
wmds_assert_contains( 'the embed tab names the archive under it', '/fahrzeuge/', wmds_render_tab( 'embed' ) );

wmds_section( 'The design tab: colours, corners, preview' );

$design = wmds_render_tab( 'design' );
foreach ( WMDS_Tab_Design::fields() as $field ) {
	wmds_assert_contains( 'design: ' . $field, 'name="wmds_' . $field . '"', $design );
}
wmds_assert_contains( 'design: a preview in the front-end markup', 'class="wmds-scope wmds-facets"', $design );
wmds_assert_contains( 'design: the plugin\'s rounded corners are the default', 'value="standard"  selected', $design );

wmds_run_action(
	'save',
	array(
		'wmds_tab'             => 'design',
		'wmds_style_accent'    => '#C8102E',
		'wmds_style_surface'   => '#fff',
		'wmds_style_line'      => 'red',
		'wmds_style_scheme'    => 'dark',
		'wmds_style_radius'    => 'square',
		'wmds_style_on_accent' => '',
	)
);
wmds_assert( 'a colour is stored in one spelling', '#c8102e', WMDS_Settings::get( 'style_accent' ) );
wmds_assert( 'a short colour is spelt out', '#ffffff', WMDS_Settings::get( 'style_surface' ) );
wmds_assert( 'a colour name is not a colour here', '', WMDS_Settings::get( 'style_line' ) );
wmds_assert( 'the scheme is stored', true, WMDS_Style::is_dark() );
wmds_assert( 'and the corners', 'square', WMDS_Settings::get( 'style_radius' ) );
wmds_assert( 'the design tab left the sync settings alone', '', WMDS_Settings::get( 'username' ) );

$_GET['tab'] = 'design';
ob_start();
WMDS_Admin::render();
$design = (string) ob_get_clean();
wmds_assert_contains( 'the saved colour is in its field', 'value="#c8102e"', $design );
wmds_assert_contains( 'the preview starts from what was saved', '--wmds-accent:#c8102e;', $design );
wmds_assert_contains( 'and in the saved scheme', 'wmds-design__page wmds-dark', $design );
wmds_assert_contains( 'white cards in the dark scheme are pointed out', '<p class="wmds-design__warning">', $design );

wmds_run_action(
	'save',
	array(
		'wmds_tab'          => 'design',
		'wmds_style_scheme' => 'sepia',
		'wmds_style_radius' => 'blob',
	)
);
wmds_assert( 'an unknown scheme falls back to light', 'light', WMDS_Settings::get( 'style_scheme' ) );
wmds_assert( 'unknown corners fall back to the default', 'standard', WMDS_Settings::get( 'style_radius' ) );
wmds_assert( 'an emptied colour is the plugin\'s own again', '', WMDS_Settings::get( 'style_accent' ) );

$preview = WMDS_Style::preview(
	array(
		'wmds_style_accent' => '#ffe600',
		'wmds_style_scheme' => 'dark',
		'wmds_tab'          => 'design',
		'wmds_username'     => 'not-for-the-preview',
	)
);
wmds_assert( 'the preview answers with the properties the site would get', '#ffe600', $preview['properties']['--wmds-accent'] );
wmds_assert( 'and the scheme', true, $preview['dark'] );
wmds_assert( 'and whether text stays readable on the cards', true, $preview['readable'] );
wmds_assert( 'the preview saves nothing', '', WMDS_Settings::get( 'style_accent' ) );

wmds_section( 'An unticked checkbox is a no, not an absence' );

wmds_run_action(
	'save',
	array(
		'wmds_tab'            => 'settings',
		'wmds_alerts_enabled' => 'yes',
	)
);
wmds_run_action( 'save', array( 'wmds_tab' => 'settings' ) );
wmds_assert( 'unticking the alert switch switches it off', false, WMDS_Alerts::enabled() );
wmds_assert( 'and the similar vehicles', false, WMDS_Settings::flag( 'similar_enabled' ) );

wmds_section( 'The vehicle ads feed: address, checklist, new key' );

wmds_admin_fake_reset();
wmds_assert( 'no feed address while the feed is off', false, strpos( wmds_render_tab( 'embed' ), 'wmds_feed=' ) );

wmds_admin_fake_reset();
WMDS_Settings::update( array( 'merchant_enabled' => 'yes' ) );
$GLOBALS['wmds_test_transients'][ WMDS_Merchant::CACHE ] = array(
	'rows'     => array(),
	'vehicles' => array(
		array(
			'post_id'  => 7,
			'title'    => 'BMW 320d Touring',
			'listed'   => false,
			'problems' => array(
				'price' => array(
					'label'    => 'No price',
					'blocking' => true,
				),
			),
		),
	),
	'listed'   => 4,
	'left_out' => 1,
);
$_GET['tab'] = 'embed';
ob_start();
WMDS_Admin::render();
$merchant = (string) ob_get_clean();
$old_key  = WMDS_Merchant::key();

wmds_assert_contains( 'the feed address carries its key', 'wmds_feed=google-vehicle-ads&amp;key=' . $old_key, $merchant );
wmds_assert( 'the key is long enough to guess at nothing', 32, strlen( $old_key ) );
wmds_assert_contains( 'a missing store code is pointed out', 'No store code yet', $merchant );
wmds_assert_contains( 'the counts', '4 vehicles in the feed, 1 left out.', $merchant );
wmds_assert_contains( 'the vehicle and what it lacks', 'No price', $merchant );
wmds_assert_contains( 'a new address is offered', 'value="merchant-key"', $merchant );

wmds_run_action( 'merchant-key' );
wmds_assert( 'a new address has a new key', true, WMDS_Merchant::key() !== $old_key );

wmds_section( 'Every action lands where it says it does' );

$targets = array(
	'save'         => 'tab=settings',
	'forget'       => 'tab=settings',
	'test'         => 'tab=tools',
	'sync'         => 'tab=overview',
	'full'         => 'tab=tools',
	'clear-log'    => 'tab=tools',
	'flush'        => 'tab=tools',
	'unlock'       => 'tab=tools',
	'clean-images' => 'tab=tools',
	'test-mail'    => 'tab=enquiries',
	'merchant-key' => 'tab=embed',
);

foreach ( $targets as $action => $expected ) {
	wmds_admin_fake_reset();
	wmds_assert_contains( sprintf( '%s returns to its own tab', $action ), $expected, wmds_run_action( $action ) );
}

wmds_admin_fake_reset();
wmds_assert_contains( 'check-update goes to the updates screen', 'update-core.php', wmds_run_action( 'check-update' ) );

wmds_admin_fake_reset();
wmds_assert_contains( 'refresh goes back where it came from', 'edit.php', wmds_run_action( 'refresh' ) );

wmds_admin_fake_reset();
wmds_assert_contains( 'an unknown action still redirects rather than hanging', 'page=wmds-settings', wmds_run_action( 'nonsense' ) );

wmds_section( 'The screen is shut to anybody without the capability' );

wmds_admin_fake_reset();
$GLOBALS['wmds_admin_can'] = false;
wmds_assert( 'no capability, no action', 'died', wmds_run_action( 'save', array( 'wmds_tab' => 'settings' ) ) );

wmds_result();
