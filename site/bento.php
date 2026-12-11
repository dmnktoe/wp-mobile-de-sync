<?php

$wmds_check = '<svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true"><path d="M4 8.5 6.8 11 12 5.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';

$wmds_logos = '';
foreach ( array( 'Volkswagen', 'BMW', 'Audi', 'Mercedes-Benz', 'Porsche', 'Volvo' ) as $wmds_make ) {
	$wmds_logos .= '<img src="media/' . strtolower( $wmds_make ) . '.png" alt="" width="40" height="40" loading="lazy">';
}

return array(
	'assets' => array(
		'assets/logos/Volkswagen.png'          => 'media/volkswagen.png',
		'assets/logos/BMW.png'                 => 'media/bmw.png',
		'assets/logos/Audi.png'                => 'media/audi.png',
		'assets/logos/Mercedes-Benz.png'       => 'media/mercedes-benz.png',
		'assets/logos/Porsche.png'             => 'media/porsche.png',
		'assets/logos/Volvo.png'               => 'media/volvo.png',
		'assets/emission-stickers/green.svg'   => 'media/sticker-green.svg',
	),

	'tiles'  => array(
		array(
			'label' => 'Vehicle overview',
			'tone'  => 'light',
			'area'  => '1 / 1 / 3 / 6',
			'wide'  => true,
			'image' => array( 'screenshots/overview.jpg', 'left top' ),
		),
		array(
			'label' => 'Filters on phones',
			'tone'  => 'light',
			'area'  => '1 / 6 / 3 / 8',
			'image' => array( 'screenshots/filters-phone.jpg', '87% 30%' ),
		),
		array(
			'label'  => 'Every 5 minutes',
			'tone'   => 'dark',
			'area'   => '1 / 8 / 3 / 10',
			'visual' => '<div class="bm-select"><span class="is-on">' . $wmds_check . 'Every 5 min</span><span>Hourly</span><span>Daily</span></div>'
				. '<div class="bm-note"><i class="bm-dot"></i>Next run in 4 min</div>',
		),
		array(
			'label'  => 'No captcha',
			'tone'   => 'light',
			'area'   => '1 / 10 / 2 / 13',
			'visual' => '<div class="bm-pill bm-pill--ok">' . $wmds_check . 'Checked while you typed</div>',
		),
		array(
			'label'  => 'Share buttons',
			'tone'   => 'accent',
			'area'   => '2 / 10 / 3 / 13',
			'visual' => '<div class="bm-row">'
				. '<span class="bm-round"><svg viewBox="0 0 24 24" width="18" height="18"><path d="M12 3.5a8.5 8.5 0 0 0-7.3 12.8L3.5 20.5l4.3-1.1A8.5 8.5 0 1 0 12 3.5Z" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg></span>'
				. '<span class="bm-round"><svg viewBox="0 0 24 24" width="18" height="18"><path d="M13.5 20.5v-7h2.4l.4-2.8h-2.8V9c0-.8.3-1.4 1.4-1.4h1.5V5.1a19 19 0 0 0-2.2-.1c-2.2 0-3.6 1.3-3.6 3.7v2h-2.4v2.8h2.4v7" fill="currentColor"/></svg></span>'
				. '<span class="bm-round"><svg viewBox="0 0 24 24" width="18" height="18"><rect x="3.5" y="5.5" width="17" height="13" rx="2.5" fill="none" stroke="currentColor" stroke-width="1.9"/><path d="m4.5 7 7.5 6 7.5-6" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg></span>'
				. '<span class="bm-round"><svg viewBox="0 0 24 24" width="18" height="18"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg></span>'
				. '</div>',
		),
		array(
			'label'  => 'Make logos',
			'tone'   => 'light',
			'area'   => '3 / 1 / 4 / 6',
			'wide'   => true,
			'visual' => '<div class="bm-logos">' . $wmds_logos . '</div>',
		),
		array(
			'label'  => 'CO₂ class and emission sticker',
			'tone'   => 'light',
			'area'   => '4 / 1 / 5 / 6',
			'wide'   => true,
			'visual' => '<div class="bm-row"><div class="bm-co2"><span>A</span><span>B</span><span>C</span><span class="is-on">D</span><span>E</span><span>F</span><span>G</span></div>'
				. '<img class="bm-sticker" src="media/sticker-green.svg" alt="" width="44" height="44" loading="lazy"></div>',
		),
		array(
			'label' => '',
			'tone'  => 'hero',
			'area'  => '3 / 6 / 5 / 10',
			'wide'  => true,
		),
		array(
			'label'  => 'Deletion guards',
			'tone'   => 'dark',
			'area'   => '3 / 10 / 5 / 13',
			'visual' => '<div class="bm-stack">'
				. '<div class="bm-pill">' . $wmds_check . 'Listing complete</div>'
				. '<div class="bm-pill">' . $wmds_check . 'Listing not empty</div>'
				. '<div class="bm-pill">' . $wmds_check . '1 of 42 would go</div>'
				. '</div>',
		),
		array(
			'label'  => 'Enquiries',
			'tone'   => 'accent',
			'area'   => '5 / 1 / 7 / 6',
			'wide'   => true,
			'visual' => '<div class="bm-card">'
				. '<div class="bm-card__head">Enquiries <span class="bm-chip bm-chip--warn">2 new</span></div>'
				. '<div class="bm-line"><span class="bm-avatar">J</span><span>Jonas Weber<small>Volvo XC60 B5 AWD</small></span><span class="bm-chip bm-chip--warn">New</span></div>'
				. '<div class="bm-line"><span class="bm-avatar">M</span><span>Murat Yilmaz<small>Volvo V90 Cross Country</small></span><span class="bm-chip bm-chip--ok">Answered</span></div>'
				. '<div class="bm-line is-muted"><span class="bm-avatar">R</span><span>Rank Boost Ltd<small>3 links, not mailed</small></span><span class="bm-chip">Spam</span></div>'
				. '</div>',
		),
		array(
			'label'  => 'Structured data',
			'tone'   => 'light',
			'area'   => '5 / 6 / 7 / 8',
			'visual' => '<pre class="bm-code"><span class="k">"@type"</span>: <span class="s">"Car"</span>,' . "\n" . '<span class="k">"offers"</span>: {' . "\n" . ' <span class="k">"@type"</span>: <span class="s">"Offer"</span>,' . "\n" . ' <span class="k">"price"</span>: 44990' . "\n" . '}</pre>',
		),
		array(
			'label'  => 'WP-CLI',
			'tone'   => 'dark',
			'area'   => '5 / 8 / 7 / 10',
			'visual' => '<pre class="bm-code bm-code--term"><span class="p">$</span> wp wmds sync' . "\n" . '<span class="c">Batch 7 of 7</span>' . "\n" . '<span class="s">Success:</span> 42' . "\n" . 'vehicles in sync</pre>',
		),
		array(
			'label'  => 'One health verdict',
			'tone'   => 'light',
			'area'   => '5 / 10 / 7 / 13',
			'visual' => '<div class="bm-stack">'
				. '<div class="bm-adminbar"><i class="bm-dot"></i>42 vehicles, in sync</div>'
				. '<div class="bm-stats"><span><b>42</b>published</span><span><b>2 min</b>last run</span></div>'
				. '</div>',
		),
	),
);
