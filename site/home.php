<?php

$wmds_latest = $releases ? $releases[0] : null;
$wmds_arrow  = '<svg class="arrow" viewBox="0 0 16 16" width="16" height="16" aria-hidden="true"><path d="M3 8h9M8.5 4.5 12 8l-3.5 3.5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/></svg>';
?>
<div class="wrap wrap--wide">

<header class="hero">
	<?php if ( $wmds_latest ) : ?>
		<a class="hero__badge" href="changelog.html#v<?php echo $site->e( $wmds_latest['version'] ); ?>">
			<span class="hero__badge-tag">New</span>
			Version <?php echo $site->e( $wmds_latest['version'] ); ?><?php echo '' !== $wmds_latest['date'] ? ' · ' . $site->e( $site->date( $wmds_latest['date'] ) ) : ''; ?>
			<?php echo $wmds_arrow; ?>
		</a>
	<?php endif; ?>

	<h1><?php echo $site->e( $meta['name'] ); ?></h1>
	<p class="hero__tagline"><?php echo $site->md( $tagline ); ?></p>

	<div class="hero__lead">
		<?php echo $lead; ?>
	</div>

	<p class="hero__actions">
		<a class="button" href="<?php echo $site->e( $site->download_url() ); ?>">Download <?php echo $site->e( $meta['version'] ); ?></a>
		<?php if ( $docs ) : ?>
			<a class="button button--ghost" href="<?php echo $site->e( $docs[0]['slug'] ); ?>.html">Read the docs <?php echo $wmds_arrow; ?></a>
		<?php endif; ?>
	</p>

	<ul class="hero__facts">
		<li>WordPress <?php echo $site->e( $meta['requires_wp'] ); ?>+</li>
		<li>PHP <?php echo $site->e( $meta['requires_php'] ); ?>+</li>
		<li>Classic &amp; block themes</li>
		<li><?php echo $site->e( $meta['license'] ); ?></li>
	</ul>
</header>

<?php if ( $hero_image ) : ?>
	<figure class="hero__shot">
		<img src="<?php echo $site->e( $hero_image['src'] ); ?>" alt="<?php echo $site->e( $hero_image['alt'] ); ?>" width="<?php echo (int) $hero_image['width']; ?>" height="<?php echo (int) $hero_image['height']; ?>">
	</figure>
<?php endif; ?>

<?php if ( $highlights ) : ?>
	<section class="features" id="highlights" aria-labelledby="highlights-title">
		<header class="block-head">
			<p class="eyebrow" id="highlights-title">Highlights</p>
			<h2>Everything a dealer's site needs, kept in step with mobile.de</h2>
		</header>

		<?php if ( $bento ) : ?>
			<div class="bento-grid">
				<?php foreach ( $bento as $wmds_tile ) : ?>
					<?php
					$wmds_class = 'bt bt--' . $wmds_tile['tone'] . ( ! empty( $wmds_tile['wide'] ) ? ' bt--wide' : '' ) . ( ! empty( $wmds_tile['image'] ) ? ' bt--image' : '' );
					$wmds_rows  = explode( '/', $wmds_tile['area'] );
					?>
					<div class="<?php echo $site->e( $wmds_class ); ?> reveal" style="--area: <?php echo $site->e( $wmds_tile['area'] ); ?>; --rows: <?php echo (int) $wmds_rows[2] - (int) $wmds_rows[0]; ?>">
						<?php if ( 'hero' === $wmds_tile['tone'] ) : ?>
							<div class="bt__brand">
								<img src="icon.svg" alt="" width="72" height="72">
								<p><?php echo $site->e( $meta['name'] ); ?></p>
								<span>WordPress plugin · mobile.de Search API</span>
							</div>
						<?php else : ?>
							<?php if ( ! empty( $wmds_tile['image'] ) ) : ?>
								<p class="bt__label"><?php echo $site->e( $wmds_tile['label'] ); ?></p>
								<img class="bt__img" src="<?php echo $site->e( $wmds_tile['image'][0] ); ?>" alt="" style="object-position: <?php echo $site->e( $wmds_tile['image'][1] ); ?>" loading="lazy" decoding="async">
							<?php else : ?>
								<div class="bt__visual" aria-hidden="true"><?php echo $wmds_tile['visual']; ?></div>
								<p class="bt__label"><?php echo $site->e( $wmds_tile['label'] ); ?></p>
							<?php endif; ?>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php foreach ( $highlights as $wmds_index => $wmds_group ) : ?>
			<div class="chapter<?php echo count( $wmds_group['items'] ) >= 6 ? ' chapter--grid' : ( 1 === $wmds_index % 2 ? ' chapter--flip' : '' ); ?>" id="<?php echo $site->e( 'highlight-' . ( $wmds_index + 1 ) ); ?>">
				<div class="chapter__text">
					<span class="chapter__num" aria-hidden="true"><?php echo $site->e( sprintf( '%02d', $wmds_index + 1 ) ); ?></span>
					<h3><?php echo $site->md( $wmds_group['title'] ); ?></h3>

					<ul class="feature-list">
						<?php foreach ( $wmds_group['items'] as $wmds_item ) : ?>
							<li class="feature reveal">
								<?php if ( '' !== $wmds_item['icon'] ) : ?>
									<span class="feature__icon"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?php echo $wmds_item['icon']; ?></svg></span>
								<?php endif; ?>
								<div>
									<?php if ( '' !== $wmds_item['title'] ) : ?>
										<h4><?php echo $wmds_item['title']; ?></h4>
									<?php endif; ?>
									<p><?php echo $wmds_item['html']; ?></p>
								</div>
							</li>
						<?php endforeach; ?>
					</ul>

					<?php if ( '' !== $wmds_group['href'] ) : ?>
						<a class="more" href="<?php echo $site->e( $wmds_group['href'] ); ?>">Learn more <?php echo $wmds_arrow; ?></a>
					<?php endif; ?>
				</div>

				<?php if ( $wmds_group['images'] ) : ?>
					<div class="chapter__media">
						<?php foreach ( $wmds_group['images'] as $wmds_image ) : ?>
							<a class="shot reveal" href="<?php echo $site->e( $wmds_image['src'] ); ?>">
								<img src="<?php echo $site->e( $wmds_image['src'] ); ?>" alt="<?php echo $site->e( $wmds_image['alt'] ); ?>" width="<?php echo (int) $wmds_image['width']; ?>" height="<?php echo (int) $wmds_image['height']; ?>" loading="lazy" decoding="async">
							</a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</section>
<?php endif; ?>

<?php if ( $releases ) : ?>
	<section class="block" id="releases">
		<header class="block-head">
			<p class="eyebrow">Changelog</p>
			<h2>Recent releases</h2>
		</header>
		<div class="releases">
			<?php foreach ( $releases as $wmds_release ) : ?>
				<article class="release reveal">
					<h3>
						<a href="changelog.html#v<?php echo $site->e( $wmds_release['version'] ); ?>"><?php echo $site->e( $wmds_release['version'] ); ?></a>
						<time datetime="<?php echo $site->e( $wmds_release['date'] ); ?>"><?php echo $site->e( $site->date( $wmds_release['date'] ) ); ?></time>
					</h3>
					<ul>
						<?php foreach ( $wmds_release['items'] as $wmds_item ) : ?>
							<li><?php echo $wmds_item; ?></li>
						<?php endforeach; ?>
					</ul>
					<?php if ( $wmds_release['more'] ) : ?>
						<a class="more" href="changelog.html#v<?php echo $site->e( $wmds_release['version'] ); ?>"><?php echo (int) $wmds_release['more']; ?> more <?php echo $wmds_arrow; ?></a>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>
		<p class="block-foot"><a class="more" href="changelog.html">Full changelog <?php echo $wmds_arrow; ?></a></p>
	</section>
<?php endif; ?>

<?php foreach ( $sections as $wmds_section ) : ?>
	<section class="block block--<?php echo $site->e( $wmds_section['kind'] ); ?>" id="<?php echo $site->e( $wmds_section['id'] ); ?>">
		<header class="block-head">
			<h2><?php echo $site->e( $wmds_section['title'] ); ?></h2>
		</header>
		<?php if ( 'docs' === $wmds_section['kind'] ) : ?>
			<div class="doc-cards">
				<?php foreach ( $docs as $wmds_doc ) : ?>
					<a class="doc-card reveal" href="<?php echo $site->e( $wmds_doc['slug'] ); ?>.html">
						<strong><?php echo $site->e( $wmds_doc['title'] ); ?> <?php echo $wmds_arrow; ?></strong>
						<span><?php echo $site->e( ucfirst( $wmds_doc['summary'] ) ); ?></span>
					</a>
				<?php endforeach; ?>
				<a class="doc-card reveal" href="changelog.html">
					<strong>Changelog <?php echo $wmds_arrow; ?></strong>
					<span>Every release, newest first</span>
				</a>
			</div>
		<?php else : ?>
			<div class="block__body prose">
				<?php echo $wmds_section['html']; ?>
			</div>
		<?php endif; ?>
	</section>
<?php endforeach; ?>

</div>
