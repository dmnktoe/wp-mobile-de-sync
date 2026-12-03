<?php

define( 'ABSPATH', __DIR__ . '/wp-stubs/' );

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

require_once __DIR__ . '/bootstrap.php';
require_once dirname( __DIR__ ) . '/includes/class-wmds-share.php';

function wp_specialchars_decode( $text, $quote_style = ENT_NOQUOTES ) {
	return html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' );
}

$url   = 'https://example.com/fahrzeuge/audi-a4-avant/';
$title = 'Audi A4 Avant &amp; more';
$links = WMDS_Share::links( $url, $title, 7 );

wmds_section( 'Three plain links, in a fixed order' );

wmds_assert( 'WhatsApp, Facebook, e-mail', array( 'whatsapp', 'facebook', 'email' ), array_keys( $links ) );
wmds_assert( 'WhatsApp carries title and address', 'https://wa.me/?text=Audi%20A4%20Avant%20%26%20more%20https%3A%2F%2Fexample.com%2Ffahrzeuge%2Faudi-a4-avant%2F', $links['whatsapp']['url'] );
wmds_assert( 'Facebook only the address', 'https://www.facebook.com/sharer/sharer.php?u=https%3A%2F%2Fexample.com%2Ffahrzeuge%2Faudi-a4-avant%2F', $links['facebook']['url'] );
wmds_assert_contains( 'the e-mail has the title as its subject', 'mailto:?subject=Audi%20A4%20Avant%20%26%20more&body=', $links['email']['url'] );
wmds_assert_contains( 'and the address in its body', rawurlencode( $url ), $links['email']['url'] );
wmds_assert( 'a link to another site opens a window', true, WMDS_Share::opens_window( $links['facebook']['url'] ) );
wmds_assert( 'a mail link does not', false, WMDS_Share::opens_window( $links['email']['url'] ) );

wmds_section( 'A theme decides what is offered' );

add_filter(
	'wmds_share_links',
	function ( $links, $post_id ) {
		unset( $links['facebook'] );
		$links['linkedin'] = array(
			'label' => 'LinkedIn',
			'url'   => 'https://www.linkedin.com/sharing/share-offsite/?url=x&post=' . $post_id,
		);
		$links['broken']   = array( 'label' => 'No address' );

		return $links;
	}
);

$filtered = WMDS_Share::links( $url, $title, 7 );

wmds_assert( 'removed, added, the incomplete one dropped', array( 'whatsapp', 'email', 'linkedin' ), array_keys( $filtered ) );
wmds_assert( 'the filter learns which vehicle', 'https://www.linkedin.com/sharing/share-offsite/?url=x&post=7', $filtered['linkedin']['url'] );
wmds_assert( 'a link without an icon gets the generic one', 'share', $filtered['linkedin']['icon'] );

wmds_result();
