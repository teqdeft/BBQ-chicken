<?php
/**
 * "Where is bb.q Chicken?" world map pop-up. Fields: Website settings (ACF options page) → World map pop-up.
 *
 * Printed once per page (footer.php) as <template id="world-map-content">; assets/js/world-map.js opens it
 * from every link to "#world-map" (the Markets section's second button by default), loads the map
 * (assets/svg/world-map.svg, one shape per country, dots for the small ones) and colours the countries below.
 * Countries: inc/world-countries.php (ISO alpha-3 code => name, region).
 */
defined( 'ABSPATH' ) || exit;

$bbq_world = include BBQ_DIR . '/inc/world-countries.php';
$choices   = array();
foreach ( $bbq_world as $code => $c ) {
	$choices[ $code ] = $c[0];
}
// Default: the countries on bbqglobal.com's own world map ("Guess where bb.q is!", November 2026), plus the United Kingdom.
$default_codes = array(
	'KOR', 'CHN', 'HKG', 'MAC', 'JPN', 'TWN', 'MNG',
	'IDN', 'MYS', 'PHL', 'VNM', 'BRN', 'KHM', 'TLS', 'LAO', 'MMR', 'SGP', 'THA',
	'AFG', 'BGD', 'BTN', 'IND', 'MDV', 'NPL', 'PAK', 'LKA', 'KAZ',
	'BHR', 'IRN', 'IRQ', 'ISR', 'JOR', 'KWT', 'LBN', 'OMN', 'QAT', 'SAU', 'SYR', 'TUR', 'ARE', 'YEM',
	'DEU', 'ESP', 'GBR',
	'CAN', 'USA', 'MEX',
	'BHS', 'CRI', 'HND', 'JAM', 'PAN', 'SLV', 'GTM', 'NIC', 'COL',
	'FJI', 'NZL', 'AUS', 'PNG',
	'ETH', 'ZAF',
);

bbq_section( 'World map pop-up (Markets)' );
$eyebrow = bbq_get( 'world_eyebrow', 'bb.q worldwide', 'Label' );
$title   = bbq_get( 'world_title', 'Where is bb.q Chicken?', 'Heading' );
$lead    = bbq_get( 'world_lead', 'Born in Korea in 1995, bb.q Chicken now runs more than 3,500 restaurants around the world. These are the countries and territories where you\'ll find us today, and Europe is only getting started.', 'Intro text', 'textarea' );
$legend  = bbq_get( 'world_legend', 'bb.q is here', 'Map legend' );
$list_h  = bbq_get( 'world_list_title', 'Countries and territories', 'Heading above the list of countries' );
$codes   = bbq_multiselect( 'world_countries', $default_codes, 'Countries where bb.q operates', $choices, array( 'help' => 'Coloured red on the map and listed under it, by region in alphabetical order. Small countries show as a dot.' ) );
$cta     = bbq_link( 'world_cta', array( 'label' => 'Bring bb.q to your market', 'url' => 'page:franchise' ), 'Button under the list (empty text = no button)' );

if ( bbq_schema_mode() ) {
	return;
}

$regions = array(
	'asia'          => 'Asia',
	'middle-east'   => 'Middle East',
	'europe'        => 'Europe',
	'north-america' => 'North America',
	'latin-america' => 'Latin America and the Caribbean',
	'oceania'       => 'Oceania',
	'africa'        => 'Africa',
);
$grouped = array_fill_keys( array_keys( $regions ), array() );
foreach ( $codes as $code ) {
	$region = $bbq_world[ $code ][1];
	if ( isset( $grouped[ $region ] ) ) {
		$grouped[ $region ][ $code ] = $bbq_world[ $code ][0];
	}
}
foreach ( $grouped as &$list ) {
	uasort( $list, 'strnatcasecmp' );
}
unset( $list );
?>
<template id="world-map-content">
  <div class="world-modal__head">
    <?php if ( '' !== trim( $eyebrow ) ) : ?><span class="eyebrow eyebrow--glass"><?php bbq_e( $eyebrow ); ?></span><?php endif; ?>
    <h2 class="h2" id="world-map-title"><?php bbq_e( $title ); ?></h2>
    <?php if ( '' !== trim( $lead ) ) : ?><p class="lead"><?php bbq_e( $lead ); ?></p><?php endif; ?>
  </div>
  <figure class="world-modal__map" data-world-svg="<?php echo esc_url( bbq_asset( 'svg/world-map.svg' ) . '?ver=' . bbq_ver( 'svg/world-map.svg' ) ); ?>" data-countries="<?php echo esc_attr( implode( ' ', $codes ) ); ?>">
    <div class="world-modal__canvas" aria-hidden="true"></div>
    <figcaption class="world-modal__legend"><span class="pill pill--open"><?php bbq_e( $legend ); ?></span></figcaption>
    <span class="world-modal__tip" aria-hidden="true" hidden></span>
  </figure>
  <div class="world-modal__list">
    <h3 class="world-modal__list-title"><?php bbq_e( $list_h ); ?></h3>
    <div class="world-modal__regions">
      <?php foreach ( $grouped as $region => $list ) : ?>
        <?php if ( ! $list ) { continue; } ?>
      <div class="world-modal__region">
        <h4 class="world-modal__region-title"><?php bbq_e( $regions[ $region ] ); ?></h4>
        <ul>
          <?php foreach ( $list as $code => $name ) : ?>
          <li data-c="<?php echo esc_attr( $code ); ?>"><?php bbq_e( $name ); ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endforeach; ?>
    </div>
    <?php if ( '' !== trim( (string) $cta['label'] ) ) : ?>
    <div class="btn-row world-modal__cta"><a class="btn btn--cream"<?php bbq_link_attrs( $cta ); ?>><?php bbq_e( $cta['label'] ); ?> <span class="btn__chip"><?php bbq_icon( 'arrow' ); ?></span></a></div>
    <?php endif; ?>
  </div>
</template>
