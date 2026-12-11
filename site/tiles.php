<?php

$wmds_check = '<svg viewBox="0 0 16 16" width="16" height="16"><path d="M4 8.5 6.8 11 12 5.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
$wmds_dot   = '<span class="mock-dot"></span>';

return array(
	'changes-only-on-a-schedule'           => '<div class="mock mock--stack">'
		. '<div class="mock-seg"><span>5 min</span><span class="is-on">15 min</span><span>Hourly</span><span>Daily</span></div>'
		. '<div class="mock-note">' . $wmds_dot . 'Next run in 4 min · changes only</div>'
		. '</div>',

	'sold-means-gone'                      => '<div class="mock mock--stack">'
		. '<div class="mock-row"><span class="mock-thumb"></span>Tiguan 2.0 TDI<span class="mock-chip mock-chip--ok">in stock</span></div>'
		. '<div class="mock-row is-gone"><span class="mock-thumb"></span><s>V90 B5 AWD</s><span class="mock-chip mock-chip--warn">removed</span></div>'
		. '</div>',

	'any-size-of-inventory'                => '<div class="mock mock--stack">'
		. '<div class="mock-meta"><strong>Batch 4 of 7</strong><span>80 / 140 vehicles</span></div>'
		. '<div class="mock-progress"><span style="width:57%"></span></div>'
		. '<div class="mock-steps"><i class="is-on"></i><i class="is-on"></i><i class="is-on"></i><i class="is-on"></i><i></i><i></i><i></i></div>'
		. '</div>',

	'guarded'                              => '<div class="mock mock--stack">'
		. '<div class="mock-wrap"><span class="mock-pill">' . $wmds_check . 'Complete</span><span class="mock-pill">' . $wmds_check . 'Not empty</span><span class="mock-pill">' . $wmds_check . 'Under 30 %</span></div>'
		. '<div class="mock-row"><span class="mock-avatar"><svg viewBox="0 0 16 16" width="14" height="14"><rect x="3" y="7" width="10" height="7" rx="2" fill="currentColor"/><path d="M5.5 7V5a2.5 2.5 0 0 1 5 0v2" fill="none" stroke="currentColor" stroke-width="1.6"/></svg></span>One run at a time<span class="mock-chip">locked</span></div>'
		. '</div>',

	'vehicle-overview-with-filters'        => '<div class="mock mock--stack">'
		. '<div class="mock-wrap"><span class="mock-pill is-on">Car <b>31</b></span><span class="mock-pill">Van <b>6</b></span><span class="mock-pill">Motorhome <b>3</b></span></div>'
		. '<div class="mock-range"><span class="mock-range__fill"></span><i style="left:22%"></i><i style="left:74%"></i></div>'
		. '<div class="mock-meta"><span>20,000 €</span><span>60,000 €</span></div>'
		. '</div>',

	'a-vehicle-page-with-everything-on-it' => '<div class="mock mock--stack">'
		. '<div class="mock-gallery"><span class="is-on"></span><span></span><span></span><span></span><span></span></div>'
		. '<div class="mock-facts"><span><small>Mileage</small>15,200 km</span><span><small>Power</small>142 kW</span><span><small>Fuel</small>Diesel</span></div>'
		. '</div>',

	'pkw-envkv-included'                   => '<div class="mock mock--stack">'
		. '<div class="mock-meta"><span>CO₂ class</span><strong>5.9 l/100 km · 154 g/km</strong></div>'
		. '<div class="mock-co2"><span>A</span><span>B</span><span>C</span><span class="is-on">D</span><span>E</span><span>F</span><span>G</span></div>'
		. '</div>',

	'share-buttons'                        => '<div class="mock mock--row">'
		. '<span class="mock-round"><svg viewBox="0 0 24 24" width="20" height="20"><path d="M12 3.5a8.5 8.5 0 0 0-7.3 12.8L3.5 20.5l4.3-1.1A8.5 8.5 0 1 0 12 3.5Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg></span>'
		. '<span class="mock-round"><svg viewBox="0 0 24 24" width="20" height="20"><path d="M13.5 20.5v-7h2.4l.4-2.8h-2.8V9c0-.8.3-1.4 1.4-1.4h1.5V5.1a19 19 0 0 0-2.2-.1c-2.2 0-3.6 1.3-3.6 3.7v2h-2.4v2.8h2.4v7" fill="currentColor"/></svg></span>'
		. '<span class="mock-round"><svg viewBox="0 0 24 24" width="20" height="20"><rect x="3.5" y="5.5" width="17" height="13" rx="2.5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="m4.5 7 7.5 6 7.5-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg></span>'
		. '<span class="mock-round is-on"><svg viewBox="0 0 24 24" width="20" height="20"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span>'
		. '<span class="mock-note">Link copied</span>'
		. '</div>',

	'no-dead-ends'                         => '<div class="mock mock--stack">'
		. '<div class="mock-url"><s>/fahrzeuge/volvo-v90-b5-awd/</s></div>'
		. '<div class="mock-row">No longer available. Here is our current inventory.</div>'
		. '</div>',

	'structured-data'                      => '<pre class="mock mock-code"><span class="k">"@type"</span>: <span class="s">"Car"</span>,'
		. "\n" . '<span class="k">"fuelType"</span>: <span class="s">"Diesel"</span>,'
		. "\n" . '<span class="k">"offers"</span>: {'
		. "\n" . '  <span class="k">"@type"</span>: <span class="s">"Offer"</span>,'
		. "\n" . '  <span class="k">"price"</span>: 44990 }</pre>',

	'google-vehicle-ads'                   => '<div class="mock mock--stack">'
		. '<div class="mock-meta"><strong>Merchant Center feed</strong><span>42 vehicles</span></div>'
		. '<div class="mock-split"><span style="flex:38"></span><span style="flex:4"></span></div>'
		. '<div class="mock-meta"><span>' . $wmds_dot . '38 ready</span><span><span class="mock-dot mock-dot--warn"></span>4 missing a picture</span></div>'
		. '</div>',

	'your-theme-your-look'                 => '<div class="mock mock--stack">'
		. '<div class="mock-swatches"><span style="background:#380050"></span><span style="background:#fa3c00"></span><span style="background:#0a7d5a"></span><span style="background:#1f5fbf"></span></div>'
		. '<code class="mock-token">--wmds-accent: #fa3c00;</code>'
		. '</div>',

	'a-form-on-every-vehicle-page'         => '<div class="mock mock--stack">'
		. '<div class="mock-input">Is the XC60 still available?</div>'
		. '<div class="mock-button">Send enquiry</div>'
		. '</div>',

	'stored-not-just-mailed'               => '<div class="mock mock--stack">'
		. '<div class="mock-row"><span class="mock-avatar">J</span>Jonas · XC60 B5 AWD<span class="mock-chip mock-chip--warn">New</span></div>'
		. '<div class="mock-row"><span class="mock-avatar">M</span>Murat · V90 Cross Country<span class="mock-chip mock-chip--ok">Answered</span></div>'
		. '</div>',

	'spam-protection-without-captcha'      => '<div class="mock mock--stack">'
		. '<div class="mock-check">' . $wmds_check . 'Checked while you typed. No captcha.</div>'
		. '<div class="mock-row is-gone"><span class="mock-avatar">R</span>Rank Boost Ltd · 3 links<span class="mock-chip">Spam</span></div>'
		. '</div>',

	'contact-form-7-and-mail-checks'       => '<div class="mock mock--stack">'
		. '<div class="mock-row"><span class="mock-avatar">@</span>Test mail sent<span class="mock-chip mock-chip--ok">delivered</span></div>'
		. '</div>',

	'one-health-verdict-everywhere'        => '<div class="mock mock--stack">'
		. '<div class="mock-adminbar"><span>Autohaus</span><span class="mock-pill is-ok">' . $wmds_dot . '42 vehicles, in sync</span></div>'
		. '</div>',

	'five-tabs'                            => '<div class="mock mock--row">'
		. '<div class="mock-tabs"><span class="is-on">Overview</span><span>Settings</span><span>Enquiries</span><span>Embedding</span><span>Tools</span></div>'
		. '</div>',

	'wp-cli'                               => '<pre class="mock mock-code"><span class="p">$</span> wp wmds sync --full --all'
		. "\n" . '<span class="c">Batch 7 of 7 … done</span>'
		. "\n" . '<span class="s">Success:</span> 42 vehicles in sync.</pre>',
);
