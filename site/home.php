<?php

$wmds_latest = $releases ? $releases[0] : null;
$wmds_arrow  = '<svg class="arrow" viewBox="0 0 16 16" width="16" height="16" aria-hidden="true"><path d="M3 8h9M8.5 4.5 12 8l-3.5 3.5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/></svg>';

$wmds_tile = function ( $item, $variant ) use ( $site ) {
	$class = 'tile tile--text reveal' . ( '' !== $variant ? ' tile--' . $variant : '' );
	$html  = '<div class="' . $class . '">';

	if ( '' !== $item['visual'] ) {
		$html .= '<div class="tile__visual" aria-hidden="true">' . $item['visual'] . '</div>';
	}

	if ( '' !== $item['title'] ) {
		$html .= '<h4 class="tile__title">' . $item['title'] . '</h4>';
	}

	return $html . '<p class="tile__text">' . $item['html'] . '</p></div>';
};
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

		<?php foreach ( $highlights as $wmds_index => $wmds_group ) : ?>
			<?php
			$wmds_rest = $wmds_group['items'];
			$wmds_rows = array();

			foreach ( $wmds_group['images'] as $wmds_n => $wmds_image ) {
				$wmds_rows[] = array(
					'image' => $wmds_image,
					'items' => array_splice( $wmds_rest, 0, 2 ),
					'flip'  => 1 === $wmds_n % 2,
				);
			}

			$wmds_count = 0;
			?>
			<div class="chapter" id="<?php echo $site->e( 'highlight-' . ( $wmds_index + 1 ) ); ?>">
				<div class="chapter__head">
					<span class="chapter__num" aria-hidden="true"><?php echo $site->e( sprintf( '%02d', $wmds_index + 1 ) ); ?></span>
					<h3><?php echo $site->md( $wmds_group['title'] ); ?></h3>
					<?php if ( '' !== $wmds_group['href'] ) : ?>
						<a class="more" href="<?php echo $site->e( $wmds_group['href'] ); ?>">Learn more <?php echo $wmds_arrow; ?></a>
					<?php endif; ?>
				</div>

				<?php foreach ( $wmds_rows as $wmds_row ) : ?>
					<div class="bento<?php echo $wmds_row['flip'] ? ' bento--flip' : ''; ?>">
						<figure class="tile tile--media reveal">
							<a href="<?php echo $site->e( $wmds_row['image']['src'] ); ?>">
								<img src="<?php echo $site->e( $wmds_row['image']['src'] ); ?>" alt="<?php echo $site->e( $wmds_row['image']['alt'] ); ?>" width="<?php echo (int) $wmds_row['image']['width']; ?>" height="<?php echo (int) $wmds_row['image']['height']; ?>" loading="lazy" decoding="async">
							</a>
						</figure>
						<?php foreach ( $wmds_row['items'] as $wmds_item ) : ?>
							<?php echo $wmds_tile( $wmds_item, 0 === $wmds_count++ ? 'dark' : '' ); ?>
						<?php endforeach; ?>
					</div>
				<?php endforeach; ?>

				<?php if ( $wmds_rest ) : ?>
					<div class="bento-rest">
						<?php foreach ( $wmds_rest as $wmds_item ) : ?>
							<?php echo $wmds_tile( $wmds_item, 0 === $wmds_count++ ? 'dark' : '' ); ?>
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
