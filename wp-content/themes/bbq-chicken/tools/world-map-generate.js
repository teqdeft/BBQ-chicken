// Regenerates the theme's world map (assets/svg/world-map.svg) and country list (inc/world-countries.php) from
// Natural Earth (world-atlas: 110m shapes, 50m for the small countries the 110m set leaves out) and the country
// names/regions of world-countries. Not loaded by the theme. Copy this file into an empty folder outside the
// site, run there: npm install world-atlas@2.0.2 d3-geo@3.1.1 topojson-client@3.1.0 world-countries@5.1.0
// then: node world-map-generate.js <theme dir>
const fs = require('fs');
const path = require('path');
const d3 = require('d3-geo');
const topo = require('topojson-client');
const wc = require('world-countries');

const theme = process.argv[2];
if (!theme) throw new Error('usage: node gen.js <theme dir>');

const t110 = require('world-atlas/countries-110m.json');
const t50 = require('world-atlas/countries-50m.json');
const f110 = topo.feature(t110, t110.objects.countries).features.filter((f) => f.id !== '010'); // no Antarctica
const f50 = topo.feature(t50, t50.objects.countries).features;

const byNum = new Map(wc.map((c) => [c.ccn3, c]));
const W = 1000;
const projection = d3.geoNaturalEarth1().fitWidth(W, { type: 'FeatureCollection', features: f110 });
const gp = d3.geoPath(projection).digits(1);
const [[, y0], [, y1]] = gp.bounds({ type: 'FeatureCollection', features: f110 });
const top = Math.floor(y0) - 2;
const H = Math.ceil(y1 - top) + 2;

// Display names and regions
const NAMES = { KOR: 'South Korea', USA: 'United States', ARE: 'United Arab Emirates', TUR: 'Türkiye', CZE: 'Czechia', MAC: 'Macau', HKG: 'Hong Kong', TLS: 'Timor-Leste' };
function region(c) {
  if (c.cca3 === 'IRN') return 'middle-east';
  if (c.region === 'Asia') return c.subregion === 'Western Asia' ? 'middle-east' : 'asia';
  if (c.region === 'Europe') return 'europe';
  if (c.region === 'Africa') return 'africa';
  if (c.region === 'Oceania') return 'oceania';
  if (c.region === 'Americas') return c.subregion === 'North America' ? 'north-america' : 'latin-america';
  return '';
}

const countries = {}; // cca3 => [name, region]
const paths = [];
const dots = [];
const r1 = (n) => Math.round(n * 10) / 10;

for (const f of f110) {
  const c = byNum.get(f.id);
  const d = gp(f);
  if (!d) continue;
  if (!c) { paths.push(`<path d="${d}"/>`); continue; } // N. Cyprus, Somaliland, Kosovo: land without an entry
  const reg = region(c);
  if (!reg) continue;
  countries[c.cca3] = [NAMES[c.cca3] || c.name.common, reg];
  paths.push(`<path data-c="${c.cca3}" d="${d}"/>`);
  // countries too small to see get a dot as well (shown when the country is picked)
  if (gp.area(f) < 30) {
    const [x, y] = gp.centroid(f);
    dots.push(`<circle data-c="${c.cca3}" cx="${r1(x)}" cy="${r1(y - top)}" r="4"/>`);
  }
}
// the small countries only the 50m set has: a dot each
for (const f of f50) {
  const c = byNum.get(f.id);
  if (!c || countries[c.cca3] || c.cca3 === 'ATA') continue;
  const reg = region(c);
  if (!reg) continue;
  const [x, y] = gp.centroid(f);
  if (!isFinite(x)) continue;
  countries[c.cca3] = [NAMES[c.cca3] || c.name.common, reg];
  dots.push(`<circle data-c="${c.cca3}" cx="${r1(x)}" cy="${r1(y - top)}" r="4"/>`);
}

const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 ${top} ${W} ${H}" class="world-map__svg">` +
  `<g class="wm-land">${paths.join('')}</g><g class="wm-dots">${dots.join('')}</g></svg>\n`;
fs.writeFileSync(path.join(theme, 'assets/svg/world-map.svg'), svg);

const sorted = Object.keys(countries).sort((a, b) => countries[a][0].localeCompare(countries[b][0], 'en'));
const esc = (s) => s.replace(/\\/g, '\\\\').replace(/'/g, "\\'");
let php = `<?php
/**
 * Countries on the world map (assets/svg/world-map.svg): ISO 3166-1 alpha-3 code => array( name, region ).
 * Generated with the map from Natural Earth (via world-atlas) and world-countries; small countries are drawn as dots.
 */
defined( 'ABSPATH' ) || exit;

return array(
`;
for (const k of sorted) php += `\t'${k}' => array( '${esc(countries[k][0])}', '${countries[k][1]}' ),\n`;
php += ');\n';
fs.writeFileSync(path.join(theme, 'inc/world-countries.php'), php);
console.log('svg', svg.length, 'bytes; viewBox 0', top, W, H, '; countries', sorted.length, '; dots', dots.length);
