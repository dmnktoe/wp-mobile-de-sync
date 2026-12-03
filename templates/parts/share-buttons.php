<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wmds_args = isset( $args ) && is_array( $args ) ? $args : array();

$wmds_post_id = isset( $wmds_args['vehicle_id'] ) ? (int) $wmds_args['vehicle_id'] : (int) get_the_ID();
$wmds_url     = (string) get_permalink( $wmds_post_id );
$wmds_title   = (string) get_the_title( $wmds_post_id );

if ( '' === $wmds_url ) {
	return;
}

$wmds_links = WMDS_Share::links( $wmds_url, $wmds_title, $wmds_post_id );
?>
<div class="wmds-share" data-wmds-share
	data-url="<?php echo esc_url( $wmds_url ); ?>"
	data-title="<?php echo esc_attr( wp_specialchars_decode( $wmds_title, ENT_QUOTES ) ); ?>">
	<p class="wmds-share__title"><?php esc_html_e( 'Share this vehicle', 'wp-mobile-de-sync' ); ?></p>
	<ul class="wmds-share__list">
		<?php foreach ( $wmds_links as $wmds_key => $wmds_link ) : ?>
			<li>
				<a class="wmds-share__link wmds-share__link--<?php echo esc_attr( $wmds_key ); ?>"
					href="<?php echo esc_url( $wmds_link['url'], array( 'http', 'https', 'mailto' ) ); ?>"
					<?php if ( WMDS_Share::opens_window( $wmds_link['url'] ) ) : ?>
						target="_blank" rel="noopener noreferrer nofollow"
					<?php endif; ?>>
					<?php WMDS_Templates::the_icon( $wmds_link['icon'] ); ?>
					<span><?php echo esc_html( $wmds_link['label'] ); ?></span>
				</a>
			</li>
		<?php endforeach; ?>
		<li hidden>
			<button type="button" class="wmds-share__link wmds-share__link--copy" data-wmds-share-copy
				data-copied="<?php esc_attr_e( 'Link copied.', 'wp-mobile-de-sync' ); ?>"
				data-failed="<?php esc_attr_e( 'The link could not be copied.', 'wp-mobile-de-sync' ); ?>">
				<?php WMDS_Templates::the_icon( 'link' ); ?>
				<span><?php esc_html_e( 'Copy link', 'wp-mobile-de-sync' ); ?></span>
			</button>
		</li>
		<li hidden>
			<button type="button" class="wmds-share__link wmds-share__link--more" data-wmds-share-native>
				<?php WMDS_Templates::the_icon( 'share' ); ?>
				<span><?php esc_html_e( 'More', 'wp-mobile-de-sync' ); ?></span>
			</button>
		</li>
	</ul>
	<p class="wmds-share__status" data-wmds-share-status role="status" aria-live="polite"></p>
</div>
