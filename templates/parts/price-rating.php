<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wmds_args    = isset( $args ) && is_array( $args ) ? $args : array();
$wmds_vehicle = ( isset( $wmds_args['vehicle'] ) && $wmds_args['vehicle'] instanceof WMDS_Vehicle ) ? $wmds_args['vehicle'] : new WMDS_Vehicle();

if ( '' === $wmds_vehicle->price_rating() ) {
	return;
}
?>
<span class="wmds-rating wmds-rating--<?php echo esc_attr( $wmds_vehicle->price_rating_key() ); ?>">
	<span class="wmds-rating__meter" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
	<span class="wmds-rating__label"><?php echo esc_html( $wmds_vehicle->price_rating() ); ?></span>
</span>
