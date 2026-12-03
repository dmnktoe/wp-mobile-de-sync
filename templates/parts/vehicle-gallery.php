<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wmds_args = isset( $args ) && is_array( $args ) ? $args : array();

$wmds_images = isset( $wmds_args['images'] ) && is_array( $wmds_args['images'] ) ? array_values( $wmds_args['images'] ) : array();

foreach ( $wmds_images as $wmds_index => $wmds_image ) {
	$wmds_image = array_merge(
		array(
			'url'   => '',
			'thumb' => '',
			'full'  => '',
			'alt'   => '',
		),
		(array) $wmds_image
	);

	$wmds_image['thumb'] = '' !== $wmds_image['thumb'] ? $wmds_image['thumb'] : $wmds_image['url'];
	$wmds_image['full']  = '' !== $wmds_image['full'] ? $wmds_image['full'] : $wmds_image['url'];

	$wmds_images[ $wmds_index ] = $wmds_image;
}

if ( ! $wmds_images ) :
	if ( has_post_thumbnail() ) :
		?>
		<div class="wmds-gallery">
			<div class="wmds-gallery__main">
				<?php the_post_thumbnail( 'large' ); ?>
			</div>
		</div>
	<?php else : ?>
		<div class="wmds-gallery">
			<div class="wmds-gallery__main wmds-gallery__main--empty">
				<span class="wmds-card__placeholder" aria-hidden="true"><?php WMDS_Templates::the_icon( 'images' ); ?></span>
			</div>
		</div>
		<?php
	endif;

	return;
endif;
?>
<div class="wmds-gallery" data-wmds-gallery
	data-label-prev="<?php esc_attr_e( 'Previous image', 'wp-mobile-de-sync' ); ?>"
	data-label-next="<?php esc_attr_e( 'Next image', 'wp-mobile-de-sync' ); ?>"
	data-label-close="<?php esc_attr_e( 'Close', 'wp-mobile-de-sync' ); ?>"
	data-label-dialog="<?php esc_attr_e( 'Pictures of the vehicle', 'wp-mobile-de-sync' ); ?>"
	data-label-zoom="<?php esc_attr_e( 'Show the picture in full size', 'wp-mobile-de-sync' ); ?>">
	<a class="wmds-gallery__main" href="<?php echo esc_url( $wmds_images[0]['full'] ); ?>" data-wmds-gallery-link
		data-zoom="<?php echo esc_url( $wmds_images[0]['full'] ); ?>">
		<img src="<?php echo esc_url( $wmds_images[0]['url'] ); ?>"
			alt="<?php echo esc_attr( $wmds_images[0]['alt'] ); ?>" data-wmds-gallery-main>
	</a>

	<?php if ( count( $wmds_images ) > 1 ) : ?>
		<ul class="wmds-gallery__thumbs">
			<?php foreach ( $wmds_images as $wmds_index => $wmds_image ) : ?>
				<li>
					<a href="<?php echo esc_url( $wmds_image['full'] ); ?>"
						class="<?php echo ( 0 === $wmds_index ) ? 'is-current' : ''; ?>"
						data-wmds-gallery-thumb data-full="<?php echo esc_url( $wmds_image['url'] ); ?>"
						data-zoom="<?php echo esc_url( $wmds_image['full'] ); ?>"
						aria-current="<?php echo ( 0 === $wmds_index ) ? 'true' : 'false'; ?>">
						<img src="<?php echo esc_url( $wmds_image['thumb'] ); ?>"
							alt="<?php echo esc_attr( $wmds_image['alt'] ); ?>" loading="lazy">
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</div>
