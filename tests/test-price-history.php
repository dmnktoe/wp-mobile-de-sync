<?php

define( 'ABSPATH', __DIR__ . '/wp-stubs/' );

require_once __DIR__ . '/bootstrap.php';
require_once dirname( __DIR__ ) . '/includes/class-wmds-price-history.php';

$GLOBALS['wmds_test_meta'] = array();

function get_post_meta( $post_id, $key, $single = false ) {
	return isset( $GLOBALS['wmds_test_meta'][ $post_id ][ $key ] ) ? $GLOBALS['wmds_test_meta'][ $post_id ][ $key ] : '';
}

function update_post_meta( $post_id, $key, $value ) {
	$GLOBALS['wmds_test_meta'][ $post_id ][ $key ] = $value;

	return true;
}

function delete_post_meta( $post_id, $key ) {
	unset( $GLOBALS['wmds_test_meta'][ $post_id ][ $key ] );

	return true;
}

function wmds_fake_reset() {
	$GLOBALS['wmds_test_meta'] = array();
}

$day   = 86400;
$start = 1780000000;

wmds_section( 'Recording what the site sees' );

wmds_fake_reset();
$post = 7;

$derived = WMDS_Price_History::record( $post, 50000, $start );
wmds_assert( 'the first price is a point of its own', array( array( $start, 50000 ) ), WMDS_Price_History::load( $post ) );
wmds_assert( 'and nothing is derived from it', '', $derived['price_reference'] );

WMDS_Price_History::record( $post, 50000, $start + $day );
wmds_assert( 'an unchanged price adds nothing', 1, count( WMDS_Price_History::load( $post ) ) );

wmds_section( 'A reduction after 30 days of watching' );

$derived = WMDS_Price_History::record( $post, 46000, $start + 40 * $day );
wmds_assert( 'the previous price is the reference', 50000, $derived['price_reference_raw'] );
wmds_assert( 'formatted like the price', '50,000', $derived['price_reference'] );
wmds_assert( 'the day of the reduction is kept', gmdate( 'Y-m-d', $start + 40 * $day ), $derived['price_reduced'] );

wmds_section( 'A reduction the site has not watched long enough' );

wmds_fake_reset();
WMDS_Price_History::record( $post, 50000, $start );
$derived = WMDS_Price_History::record( $post, 46000, $start + 10 * $day );
wmds_assert( 'no reference without the full 30 days before it', '', $derived['price_reference'] );

wmds_section( 'The reference is the lowest of the 30 days, not the last price' );

$history = array(
	array( $start, 52000 ),
	array( $start + 35 * $day, 47000 ),
	array( $start + 45 * $day, 49000 ),
	array( $start + 60 * $day, 45000 ),
);
$derived = WMDS_Price_History::derive( $history );
wmds_assert( 'a lower price inside the window wins', 47000, $derived['price_reference_raw'] );

$history = array(
	array( $start, 44000 ),
	array( $start + 10 * $day, 52000 ),
	array( $start + 50 * $day, 48000 ),
);
$derived = WMDS_Price_History::derive( $history );
wmds_assert( 'a price that ended before the window does not count', 52000, $derived['price_reference_raw'] );

$history = array(
	array( $start, 44000 ),
	array( $start + 25 * $day, 52000 ),
	array( $start + 40 * $day, 48000 ),
);
$derived = WMDS_Price_History::derive( $history );
wmds_assert( 'a lower one still in force when the window opened does, so 48,000 is no reduction', '', $derived['price_reference'] );

wmds_section( 'Only a reduction counts' );

$derived = WMDS_Price_History::derive(
	array(
		array( $start, 45000 ),
		array( $start + 40 * $day, 47000 ),
	)
);
wmds_assert( 'a rise derives nothing', '', $derived['price_reduced'] );

wmds_section( 'A gap is not a price' );

wmds_fake_reset();
WMDS_Price_History::record( $post, 50000, $start );
$derived = WMDS_Price_History::record( $post, '', $start + 35 * $day );
wmds_assert( 'a vehicle without a price forgets what it cost', array(), WMDS_Price_History::load( $post ) );
wmds_assert( 'and shows no reduction', '', $derived['price_reference'] );
$derived = WMDS_Price_History::record( $post, 46000, $start + 40 * $day );
wmds_assert( 'a lower price after the gap is a first price, not a reduction', '', $derived['price_reference'] );

WMDS_Price_History::forget( $post );
wmds_assert( 'a removed vehicle forgets it too', array(), WMDS_Price_History::load( $post ) );

wmds_section( 'A change is dated to when mobile.de saw it' );

wmds_fake_reset();
WMDS_Price_History::record( $post, 50000, $start, $start - 90 * $day );
wmds_assert( 'the first price is dated to when the site saw it', $start, WMDS_Price_History::load( $post )[0][0] );
WMDS_Price_History::record( $post, 46000, $start + 41 * $day, $start + 40 * $day );
wmds_assert( 'a change to the moment the ad changed', $start + 40 * $day, WMDS_Price_History::load( $post )[1][0] );
WMDS_Price_History::record( $post, 45000, $start + 50 * $day, $start + 60 * $day );
wmds_assert( 'a date in the future is not believed', $start + 50 * $day, WMDS_Price_History::load( $post )[2][0] );
WMDS_Price_History::record( $post, 44000, $start + 55 * $day, $start + 45 * $day );
wmds_assert( 'nor one before the last change', $start + 55 * $day, WMDS_Price_History::load( $post )[3][0] );

wmds_section( 'The history stays short' );

$pruned = WMDS_Price_History::prune(
	array(
		array( $start, 60000 ),
		array( $start + 10 * $day, 58000 ),
		array( $start + 20 * $day, 55000 ),
		array( $start + 80 * $day, 50000 ),
	)
);
wmds_assert( 'what lies before the last 30 days goes, but the price then in force stays', array( $start + 20 * $day, $start + 80 * $day ), array( $pruned[0][0], $pruned[1][0] ) );
wmds_assert( 'so a reduction after it is still covered', 55000, WMDS_Price_History::derive( $pruned )['price_reference_raw'] );

wmds_result();
