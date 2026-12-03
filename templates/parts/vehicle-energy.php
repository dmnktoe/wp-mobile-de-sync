<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wmds_args = isset( $args ) && is_array( $args ) ? $args : array();

$wmds_vehicle = new WMDS_Vehicle( isset( $wmds_args['vehicle_id'] ) ? (int) $wmds_args['vehicle_id'] : 0 );
$wmds_energy  = $wmds_vehicle->energy();

if ( ! $wmds_energy->has_values() ) {
	return;
}

$wmds_classes = $wmds_energy->classes();
$wmds_costs   = $wmds_energy->costs();
$wmds_notes   = $wmds_energy->cost_notes();
?>
<section class="wmds-section wmds-energy" id="wmds-energy">
	<h2 class="wmds-section__title"><?php esc_html_e( 'Consumption and emissions', 'wp-mobile-de-sync' ); ?></h2>

	<div class="wmds-energy__body">
		<?php if ( $wmds_classes ) : ?>
			<div class="wmds-energy__labels">
				<?php foreach ( $wmds_classes as $wmds_class ) : ?>
					<figure class="wmds-co2">
						<figcaption class="wmds-co2__caption">
							<?php esc_html_e( 'CO₂ class', 'wp-mobile-de-sync' ); ?>
							<?php if ( '' !== $wmds_class['label'] ) : ?>
								<span><?php echo esc_html( $wmds_class['label'] ); ?></span>
							<?php endif; ?>
						</figcaption>
						<ol class="wmds-co2__scale">
							<?php foreach ( WMDS_Energy::scale() as $wmds_step ) : ?>
								<?php $wmds_current = $wmds_step === $wmds_class['class']; ?>
								<li class="wmds-co2__step wmds-co2__step--<?php echo esc_attr( strtolower( $wmds_step ) ); ?><?php echo $wmds_current ? ' is-current' : ''; ?>"
									<?php echo $wmds_current ? 'aria-current="true"' : ''; ?>>
									<span class="wmds-co2__bar"><?php echo esc_html( $wmds_step ); ?></span>
									<?php if ( $wmds_current ) : ?>
										<span class="wmds-co2__marker"><?php echo esc_html( $wmds_step ); ?></span>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ol>
					</figure>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<dl class="wmds-energy__values">
			<?php foreach ( $wmds_energy->values() as $wmds_row ) : ?>
				<div class="wmds-specs__row">
					<dt><?php echo esc_html( $wmds_row['label'] ); ?></dt>
					<dd><?php echo esc_html( $wmds_row['value'] ); ?></dd>
				</div>
			<?php endforeach; ?>
		</dl>
	</div>

	<?php if ( $wmds_costs ) : ?>
		<h3 class="wmds-energy__subtitle"><?php esc_html_e( 'Costs', 'wp-mobile-de-sync' ); ?></h3>
		<dl class="wmds-energy__costs">
			<?php foreach ( $wmds_costs as $wmds_label => $wmds_value ) : ?>
				<div class="wmds-specs__row">
					<dt><?php echo esc_html( $wmds_label ); ?></dt>
					<dd><?php echo esc_html( $wmds_value ); ?></dd>
				</div>
			<?php endforeach; ?>
		</dl>
		<?php foreach ( $wmds_notes as $wmds_note ) : ?>
			<p class="wmds-energy__note"><?php echo esc_html( $wmds_note ); ?></p>
		<?php endforeach; ?>
	<?php endif; ?>
</section>
