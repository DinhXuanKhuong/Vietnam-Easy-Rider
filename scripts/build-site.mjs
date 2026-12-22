import '../docs/ui-preview/build.mjs';
import { copy } from '../docs/ui-preview/content.mjs';
import { tours, tourName } from '../docs/ui-preview/tours.mjs';
import { cp, mkdir, readFile, readdir, rm, writeFile } from 'node:fs/promises';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../', import.meta.url));
const preview = join(root, 'docs/ui-preview/dist');
const views = join(root, 'resources/views/site/generated');
const assets = join(root, 'public/site-preview');

await Promise.all([rm(views, { recursive: true, force: true }), rm(assets, { recursive: true, force: true })]);
await mkdir(assets, { recursive: true });
await Promise.all([
  cp(join(preview, 'media'), join(assets, 'media'), { recursive: true }),
  cp(join(preview, 'preview.js'), join(assets, 'preview.js')),
  cp(join(root, 'resources/js/tour-filters.js'), join(assets, 'tour-filters.js')),
  cp(join(root, 'resources/js/service-actions.js'), join(assets, 'service-actions.js')),
  cp(join(root, 'resources/js/tour-estimate.js'), join(assets, 'tour-estimate.js')),
  cp(join(root, 'resources/js/tour-planner.js'), join(assets, 'tour-planner.js')),
  cp(join(preview, 'fonts'), join(assets, 'fonts'), { recursive: true }),
]);

for (const entry of await readdir(join(assets, 'media'))) {
  if (!entry.endsWith('.b64')) continue;
  const encodedPath = join(assets, 'media', entry);
  const decodedPath = join(assets, 'media', entry.slice(0, -4));
  const encoded = await readFile(encodedPath, 'utf8');
  await writeFile(decodedPath, Buffer.from(encoded.replace(/\s+/g, ''), 'base64'));
  await rm(encodedPath);
}

const css = await readFile(join(preview, 'style.css'), 'utf8');
const stamp = '/* Hallmark · theme: custom · genre: editorial · job: book · hero: Banner · nav: bilingual masthead · footer: service directory · v2.0.0 */';
const critique = '/* Give the riders room, keep trip selection in reach and let longer stories unfold on demand. */';
const addressWrap = '/* Hallmark · waive 49b · two lines for the street address on small phones · keep the full Buon Ma Thuot pickup address legible */';
await writeFile(join(assets, 'style.css'), [stamp, critique, addressWrap, css].join('\n') + `
:root {
  --forest: #193b32;
  --forest-deep: #14221a;
  --terracotta: #ad4728;
  --action-active: #723019;
  --ivory: #f2eadb;
  --paper: #faf7ef;
  --sand: #d2c3a8;
  --brass: #b08b57;
  --ink: #202d29;
  --muted: #5a5347;
  --text-small: .875rem;
  --radius-sm: 6px;
  --radius-md: 10px;
  --radius-lg: 12px;
  --shadow-card: 0 2px 10px rgb(28 46 36 / .06);
  --shadow-card-hover: 0 8px 24px rgb(28 46 36 / .1);
  --bookplate-shadow: inset 0 0 0 4px var(--paper), inset 0 0 0 5px rgb(176 139 87 / .26), var(--shadow-card);
}

body {
  display: flex;
  flex-direction: column;
  min-height: 100dvh;
  background-color: var(--ivory);
  color: var(--ink);
  font-size: clamp(1rem, .96rem + .19vw, 1.125rem);
}
body:has(.hero-live) { background: var(--paper) }
body:has(.hero-live) .masthead { background: var(--paper); box-shadow: none }
html { scroll-padding-top: 5.5rem }
main { flex: 1 0 auto }
.section { padding-block: clamp(1.75rem, 3.8vw, 2.75rem) }

@media (prefers-reduced-motion: reduce) {
  html { scroll-behavior: auto !important }
  *, *::before, *::after { animation-duration: 0.01ms !important; animation-iteration-count: 1 !important; transition-duration: 0.01ms !important }
}

.tabular { font-variant-numeric: tabular-nums }
.ui-icon { width: 16px; height: 16px; flex: none; display: inline-block; vertical-align: -2px }

/* Sticky vintage masthead */
.masthead {
  position: sticky;
  top: 0;
  z-index: 30;
  background: color-mix(in srgb, var(--ivory) 94%, transparent);
  backdrop-filter: blur(10px);
  border-bottom: 1px solid var(--sand);
  box-shadow: 0 3px 0 rgb(176 139 87 / .18);
}
.masthead-inner { min-height: 4.5rem; gap: clamp(.75rem, 2.5vw, 1.75rem) }
.skip { position: fixed; z-index: 40 }
.desktop { gap: clamp(.85rem, 1.8vw, 1.5rem); font-size: .92rem; font-weight: 500 }
.desktop a {
  color: var(--ink);
  position: relative;
  transition: color 180ms ease;
}
.desktop a:hover, .desktop a[aria-current="page"], .desktop a[data-current-section] {
  color: var(--terracotta);
  text-decoration: none;
}
.desktop a[aria-current="page"]::after, .desktop a[data-current-section]::after {
  content: '';
  position: absolute;
  left: 0;
  right: 0;
  bottom: 8px;
  height: 2px;
  background: var(--terracotta);
  border-radius: 2px;
}
.masthead-actions { display: flex; align-items: center; gap: .65rem; flex: none }
.language {
  display: inline-flex;
  align-items: center;
  gap: 2px;
  padding: 3px;
  border: 1px solid var(--sand);
  border-radius: var(--radius-sm);
  background: var(--paper);
  font-size: var(--text-small);
  font-weight: 600;
}
.language .lang-active, .language a {
  min-height: 44px;
  min-width: 44px;
  padding: 0 .6rem;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 6px;
  text-decoration: none;
  transition: background-color 160ms ease, color 160ms ease;
}
.language .lang-active { background: var(--forest); color: var(--white) }
.language a { color: var(--muted) }
.language a:hover { background: var(--ivory); color: var(--forest); text-decoration: none }
.mobile summary {
  display: inline-flex;
  align-items: center;
  gap: .45rem;
  list-style: none;
  padding: 0 .75rem;
  border: 1px solid var(--sand);
  border-radius: var(--radius-sm);
  background: var(--paper);
  color: var(--forest);
  min-height: 44px;
  min-width: 44px;
  justify-content: center;
  font-weight: 600;
  font-size: .875rem;
}
.mobile summary::-webkit-details-marker { display: none }
.mobile nav {
  position: absolute;
  inset: 100% 0 auto;
  display: grid;
  max-height: calc(100dvh - 4.5rem - env(safe-area-inset-bottom, 0px));
  overflow-y: auto;
  overscroll-behavior: contain;
  background: var(--paper);
  border-block: 1px solid var(--sand);
  box-shadow: 0 12px 32px rgb(31 53 43 / .12);
  padding: .75rem 1.25rem 1rem;
  gap: .25rem;
}
.mobile:not([open]) nav { display: none }
.mobile nav a {
  border-radius: var(--radius-sm);
  padding: .25rem .75rem;
  font-weight: 500;
}
.mobile nav a[aria-current="page"] {
  background: var(--ivory);
  color: var(--terracotta);
  font-weight: 600;
  text-decoration: none;
}

/* Buttons & controls */
.button {
  min-width: 44px;
  font-size: 1rem;
  text-align: center;
  border-radius: var(--radius-sm);
  padding: .75rem 1.35rem;
  transition: background-color 180ms ease, border-color 180ms ease, color 180ms ease, transform 160ms ease;
}
.button:active { transform: scale(.99) }
.button-secondary {
  background: var(--paper);
  color: var(--forest);
  border: 1px solid var(--sand);
}
.button-secondary:hover { background: var(--ivory); border-color: var(--forest); color: var(--forest) }
select, input, textarea {
  border: 1px solid var(--stroke-input);
  border-radius: var(--radius-sm);
  background: var(--white);
  padding: .6rem .8rem;
  transition: border-color 160ms ease, box-shadow 160ms ease;
}
select:focus-visible, input:focus-visible, textarea:focus-visible {
  outline: 2px solid var(--terracotta);
  outline-offset: 2px;
  border-color: var(--terracotta);
}

.tour-filter-bar {
  display: flex;
  flex-wrap: wrap;
  align-items: start;
  justify-content: space-between;
  gap: .6rem 1rem;
}
.tour-quick-filters, .tour-active-filters { display: flex; flex-wrap: wrap; gap: .45rem }
.tour-quick-filters .browse-chip, .tour-active-filters .browse-chip {
  min-height: 44px;
  max-width: 100%;
  padding-inline: .75rem;
  overflow-wrap: anywhere;
}
.tour-quick-filters .browse-chip[aria-current="true"] { background: var(--forest); border-color: var(--forest); color: var(--white) }
.tour-filter-bar .tour-filter-panel { margin: 0; border: 1px solid var(--sand); border-radius: var(--radius-sm) }
.tour-filter-bar .tour-filter-panel[open] { flex: 1 0 100%; min-width: 0 }
.tour-filter-bar .tour-filter-panel summary { padding: .5rem .75rem }
.tour-catalog .catalog-filters { display: block; padding: 0; margin: 0; border: 0; border-radius: inherit }
.tour-filter-fields {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 12rem), 1fr));
  align-items: end;
  gap: .65rem 1rem;
  padding: 1rem;
}
.tour-catalog .tour-filter-check {
  display: flex;
  min-height: 44px;
  align-items: center;
  gap: .6rem;
}
.tour-catalog .tour-filter-check input { width: 1.15rem; min-height: auto; height: 1.15rem; flex-shrink: 0; accent-color: var(--forest) }
.tour-duration-note { grid-column: 1 / -1; margin: 0; font-size: var(--text-small); color: var(--muted) }
.tour-catalog .catalog-actions { padding: .75rem 1rem; border-top: 1px solid var(--sand); background: var(--paper) }
.tour-catalog .catalog-actions .text-link, .tour-clear-filters { display: inline-flex; align-items: center; min-height: 44px }
.tour-active-filters { margin-top: .6rem; align-items: center }
.tour-catalog .catalog-count { font-size: 1.2rem; margin-block: 1.1rem .7rem }
.tour-catalog > .destination-links { margin-top: 1.5rem }
.tour-filter-sheet {
  inset: auto 0 0;
  margin: 0 auto;
  width: min(100%, 42rem);
  max-width: none;
  max-height: min(88dvh, 46rem);
  padding: 0;
  color: var(--ink);
  background: var(--paper);
  border: 1px solid var(--sand);
  border-radius: var(--radius-lg) var(--radius-lg) 0 0;
  overflow: hidden;
}
.tour-filter-sheet[open], .tour-filter-sheet .catalog-filters { display: flex; flex-direction: column }
.tour-filter-sheet .catalog-filters { min-height: 0 }
.tour-filter-sheet::backdrop { background: rgb(20 34 26 / .62) }
body:has(.tour-filter-sheet[open]) { overflow: hidden }
.tour-filter-sheet-header { display: flex; align-items: center; justify-content: space-between; gap: .65rem; padding: .75rem 1rem; border-bottom: 1px solid var(--sand) }
.tour-filter-sheet-header h2 { font-size: 1.3rem }
.tour-filter-sheet .tour-filter-fields { overflow-y: auto; overscroll-behavior: contain; grid-template-columns: repeat(2, minmax(0, 1fr)) }
.tour-filter-sheet .tour-filter-check { grid-column: 1 / -1 }
.tour-filter-sheet .catalog-actions { padding-bottom: max(.75rem, env(safe-area-inset-bottom)) }

@media (width < 48rem) {
  .tour-catalog .section-intro { margin-bottom: .85rem }
  .tour-catalog .section-intro p { margin-bottom: 0 }
  .tour-filter-bar { justify-content: flex-start }
  .tour-filter-sheet input, .tour-filter-sheet select { font-size: 1rem }
}

.service-actions {
  position: fixed;
  inset-inline-end: max(1rem, env(safe-area-inset-right));
  bottom: max(1rem, env(safe-area-inset-bottom));
  z-index: 18;
  display: flex;
  align-items: center;
  gap: .5rem;
}
.service-actions[hidden] { display: none }
.service-actions-booking { display: none }
.service-actions-whatsapp {
  border: 1px solid var(--forest);
  border-radius: var(--radius-md);
  background: var(--forest);
  color: var(--white);
  box-shadow: var(--shadow-card);
}
.service-actions-whatsapp:hover, .service-actions-whatsapp:active { background: var(--forest-deep) }
html { scroll-padding-block-end: var(--service-actions-clearance, 0px) }

@media (max-width: 48rem) {
  .service-actions {
    inset-inline: 0;
    bottom: 0;
    gap: .55rem;
    padding: .5rem max(.7rem, env(safe-area-inset-right)) max(.5rem, env(safe-area-inset-bottom)) max(.7rem, env(safe-area-inset-left));
    border-top: 1px solid var(--sand);
    background: var(--paper);
    box-shadow: 0 -4px 16px rgb(28 46 36 / .09);
  }
  .service-actions-booking { display: grid; grid-template-columns: minmax(0, 1fr); gap: .2rem; flex: 1; min-width: 0 }
  .service-actions-rate {
    font-size: .875rem;
    font-weight: 600;
    line-height: 1.25;
    overflow-wrap: anywhere;
    color: var(--forest);
  }
  .service-actions .button { min-height: 44px; padding: .42rem .7rem; text-align: center; line-height: 1.25 }
  .service-actions-whatsapp { align-self: end; box-shadow: none }
}
@media (min-width: 34rem) and (max-width: 48rem) {
  .service-actions-booking { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); align-items: center }
}

/* Custom itinerary planner */
.planner-shell { max-width: 49rem }
.planner-intro { max-width: 40rem; margin-bottom: 1.5rem }
.planner-intro p { font-size: 1.05rem; color: var(--muted) }
.planner-form { min-width: 0 }
.planner-progress { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .5rem; margin: 0 0 .65rem; padding: 0; list-style: none }
.planner-progress li { display: grid; gap: .3rem; padding-top: .5rem; border-top: 2px solid var(--sand); color: var(--muted); font-size: .83rem; line-height: 1.4; overflow-wrap: anywhere }
.planner-progress li span { font-weight: 700 }
.planner-progress [aria-current="step"] { border-color: var(--terracotta); color: var(--forest); font-weight: 700 }
.planner-step { display: grid; min-width: 0; gap: .85rem; padding: 0; margin: 0 0 .75rem; border: 0 }
.planner-step legend { margin-bottom: .7rem; font: 600 clamp(1.3rem, 3vw, 1.65rem)/1.25 var(--display); color: var(--forest); scroll-margin-top: 6rem }
.planner-step > p { margin: 0 }
.planner-options { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .65rem }
.planner-options .planner-option { display: flex; align-items: center; gap: .55rem; min-height: 52px; padding: .65rem .7rem; border: 1px solid var(--stroke-input); border-radius: var(--radius-sm); background: var(--white); cursor: pointer }
.planner-option:has(input:checked) { background: var(--ivory); border-color: var(--forest) }
.planner-options .planner-option input { width: 1.05rem; height: 1.05rem; min-height: 0; flex: none; margin: 0; accent-color: var(--forest) }
.planner-option span { overflow-wrap: anywhere }
.planner-summary { padding: .8rem 1rem; background: var(--ivory); border-inline-start: 2px solid var(--forest); margin-bottom: .2rem }
.planner-summary h2 { font-size: 1.15rem }
.planner-summary dl { margin: .4rem 0 0 }
.planner-summary dl div { display: grid; grid-template-columns: minmax(6rem, 1fr) 2fr; gap: .55rem }
.planner-summary dd { margin: 0; overflow-wrap: anywhere }
.planner-summary dt { font-weight: 600 }
.planner-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: .6rem }
.planner-actions button { min-height: 44px }
.planner-entry { display: inline-flex; align-items: center; min-height: 44px; margin-top: .2rem }
.planner-form [hidden] { display: none }
@media (max-width: 28rem) {
  .planner-progress { gap: .38rem }
  .planner-progress li { font-size: .78rem }
  .planner-actions button { flex: 1 1 auto }
}

/* Guides and guest reviews */
.guide-team {
  display: grid;
  gap: clamp(1.1rem, 3vw, 2.5rem);
  align-items: center;
  padding: clamp(1rem, 3vw, 2rem);
  border: 1px solid var(--sand);
  border-radius: var(--radius-md);
  background: var(--paper);
  scroll-margin-top: 6rem;
}
.guide-team-copy h2 { margin: 0 }
.guide-team-copy p { max-width: 44rem }
.guide-profiles { grid-column: 1 / -1; display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 15rem), 1fr)); gap: 1rem }
.guide-profiles article { min-width: 0; padding: .75rem; border-inline-start: 1px solid var(--sand) }
.guide-profiles img { width: min(100%, 14rem); height: auto; aspect-ratio: 1; object-fit: cover; border-radius: var(--radius-sm) }
.guide-profiles dt { font-weight: 600 }
.guide-profiles dd { margin-inline-start: 0 }
.guest-quotes { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 17rem), 1fr)); gap: 1rem; align-items: stretch }
.guest-quote { margin: 0; padding: clamp(1rem, 2vw, 1.4rem); border-block-start: 2px solid var(--forest); border-radius: 0 0 var(--radius-sm) var(--radius-sm); background: var(--paper) }
.guest-quote blockquote { margin: .75rem 0 1rem; font-family: var(--display); font-size: 1.1rem; line-height: 1.5; overflow-wrap: anywhere }
.guest-quote figcaption { display: grid; gap: .2rem }
.guest-quote figcaption a { justify-self: start; display: inline-flex; align-items: center; min-height: 44px }
.guest-quote-branch { margin: 0; font-weight: 700; color: var(--forest) }
.guide-team-about { margin-block: 1.5rem }

/* Rental catalog and comparison */
.rental-catalog-tools {
  display: grid;
  gap: 1rem;
  margin-block: 1.4rem;
}
.rental-catalog-tools > section {
  min-width: 0;
  padding: clamp(.85rem, 2vw, 1.4rem);
  border: 1px solid var(--sand);
  border-radius: var(--radius-md);
  background: var(--paper);
}
.rental-catalog-tools h2 { margin: 0 0 .8rem }
.rental-controls {
  display: flex;
  flex-wrap: wrap;
  align-items: end;
  gap: .7rem;
}
.rental-controls label { flex: 1 1 12rem; display: grid; gap: .28rem; min-width: 0; font-weight: 600 }
.rental-controls select {
  width: 100%; min-width: 0; min-height: 44px; padding: .5rem;
  color: var(--forest); background: var(--white); border: 1px solid var(--sand);
  border-radius: var(--radius-sm); font: inherit;
}
.rental-controls .button, .rental-controls > .text-link { min-height: 44px }
.rental-controls > .text-link { display: inline-flex; align-items: center }
.rental-compare, #rental-results { scroll-margin-top: 6rem }
.rental-comparison-table { width: 100%; table-layout: fixed; border-collapse: collapse; margin-top: 1rem }
.rental-comparison-table :is(th, td) {
  padding: .65rem; border-bottom: 1px solid var(--sand); text-align: start;
  vertical-align: top; overflow-wrap: anywhere;
}
.rental-comparison-table :is(th, td):first-child { width: 24% }
.rental-comparison-table thead th { background: var(--ivory) }
.rental-compare-action { display: inline-flex; align-items: center; min-height: 44px }
.rental-card-specs { display: flex; flex-wrap: wrap; gap: .35rem .65rem; padding: 0; list-style: none; color: var(--forest) }
.rental-card-specs li + li { border-inline-start: 1px solid var(--sand); padding-inline-start: .65rem }
.rental-price { display: grid; gap: .1rem }
.rental-price-kind { font-size: .875rem }
.rental-card .rental-price { margin-block: auto .65rem; padding-top: .65rem }
.rental-card .rental-price + .text-link { margin-top: 0 }
.rental-card .rental-availability { align-self: flex-start; margin: .1rem 0 .5rem }
.rental-availability { min-height: 44px }
.rental-booking-lead { display: flex; align-items: center; flex-wrap: wrap; gap: .7rem 1rem; margin-block: 1rem }
.rental-booking-lead .rental-price > strong { font-size: 1.3rem }
.rental-specs { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 12rem), 1fr)); gap: .6rem 1rem; max-width: 48rem }
.rental-specs div { padding: .6rem 0; border-bottom: 1px solid var(--sand) }
.rental-specs dt { font-weight: 600 }
.rental-specs dd { margin: 0 }
@media (max-width: 36rem) {
  .rental-controls label { flex-basis: calc(50% - .7rem) }
  .rental-controls .button { flex: 1 0 auto }
  .rental-comparison-table :is(th, td) { padding: .5rem .3rem }
  .rental-comparison-table :is(th, td):first-child { width: 27% }
}

/* Home tour introduction and chooser */
.hero-band { padding-block: clamp(1.75rem, 4vw, 4rem) }
.hero-live {
  display: grid;
  grid-template-columns: minmax(0, .86fr) minmax(0, 1fr);
  gap: clamp(1.5rem, 4vw, 3.5rem);
  align-items: center;
}
.hero-live-copy { display: grid; gap: clamp(1rem, 1.75vw, 1.5rem) }
.hero-live h1 {
  font-size: clamp(2.4rem, 5.1vw, 4.35rem);
  line-height: 1.08;
  letter-spacing: -.04em;
}
.hero-subheadline {
  font-size: clamp(1rem, 1.45vw, 1.2rem);
  margin: 0;
  max-width: 39ch;
  text-wrap: pretty;
}
.hero-actions { display: flex; flex-wrap: wrap; gap: .75rem; margin-top: .25rem }
.hero-actions .button { gap: .55rem; line-height: 1.4; border-color: var(--terracotta) }
.hero-actions .button-secondary { border-color: var(--forest) }
.hero-live .hero-media { margin: 0 }
.hero-live .hero-media img {
  height: auto;
  aspect-ratio: 3 / 2;
  border-radius: var(--radius-md);
  object-fit: cover;
  object-position: center 60%;
}
.hero-live figcaption { margin-top: .5rem; color: var(--muted); font-size: var(--text-small) }
@media (max-width: 62rem) {
  .hero-actions .button { padding-inline: .85rem; font-size: .925rem }
  .hero-live .hero-media img { aspect-ratio: 5 / 4 }
}
.home-picker {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 3fr);
  align-items: center;
  gap: 1rem 2rem;
  padding: 1.5rem clamp(1.25rem, 3vw, 2.5rem);
  border-radius: var(--radius-md);
  color: var(--paper);
  background: var(--forest);
}
.home-picker h2 { font-size: clamp(1.35rem, 2vw, 1.8rem); color: inherit }
.home-picker .planner-entry { color: inherit; font-size: var(--text-small); font-weight: 500 }
.home-picker-form {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr)) auto;
  gap: 1rem;
  align-items: end;
}
.home-picker-form label { display: grid; gap: .45rem; min-width: 0; font-size: var(--text-small) }
.home-picker-form select, .home-picker-form .button { min-height: 3rem; padding-block: .5rem; font-size: 1rem }
.home-picker-form select { width: 100%; min-width: 0; background: var(--paper); border-color: var(--paper) }
.home-picker-form select:focus-visible { outline-color: var(--paper) }
.home-picker-form .button { border-color: var(--paper) }
.home-picker-form .button:focus-visible { outline-color: var(--paper); box-shadow: none }
.home-ride-options, .home-team, .home-story, .home-contact {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: clamp(1.5rem, 4vw, 3.5rem);
  align-items: start;
}
.home-plan-content {
  background: var(--ivory);
  border-radius: var(--radius-md);
  padding: clamp(1.25rem, 3vw, 2.5rem);
}
.home-plan-content .section-heading:not(:first-child) { margin-top: 2.5rem }
.home-plan-content .browse-chip { background: var(--paper) }
.home-ride-option { border-top: 1px solid var(--sand); padding-top: 1rem }
.home-ride-option h3, .home-ride-option p { margin: 0 }
.home-ride-option h3 a { font: 600 1.45rem/1.3 var(--display) }
.home-destinations { list-style: none; margin: 0; padding: 0 }
.home-destinations .browse-chip { min-height: 44px }
.home-reasons ul { margin-bottom: 0; padding-inline-start: 1.25rem }
.home-reasons li { padding: .35rem 0 .35rem .3rem }
.home-reasons li::marker { color: var(--terracotta) }
.home-team .guide-team { padding: 0; border: 0 }
.home-story .vintage-frame { padding: 0; border: 0 }
.home-story figcaption { margin-top: .65rem; font-size: var(--text-small); color: var(--muted) }
.home-story-copy { min-width: 0; overflow-wrap: anywhere }
.home-story-copy > p { font-size: clamp(1rem, 1.5vw, 1.25rem); max-width: 43ch }
/* Keep collapsed rich text out of the layout, including nested images and links. */
:is(.faq-item, .home-story-details):not([open]) > :not(summary) { display: none }
.home-story-details { border-block: 1px solid var(--sand); margin-bottom: 1rem }
.home-story-details summary { padding: 1rem 0 }
.home-story-details .prose-content h2 { font-size: 1.45rem }
.home-story-details .prose-content > :first-child { margin-top: .25rem }
.lesson-banner.home-lessons { margin-block: clamp(1.75rem, 4.25vw, 3.75rem); background: var(--ivory) }
.home-contact { align-items: center }
.home-contact p { max-width: 38ch; margin-block: 1.25rem 1.75rem }
.home-contact img { height: auto; border-radius: var(--radius-md) }
.home-faq { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 2fr); gap: 1rem 2rem }
.home-faq .section-heading { display: block; margin: 0 }
.home-faq .text-link { margin-top: .5rem }
@media (min-width: 48rem) {
  .home-journal .catalog-card:only-child:has(> .photo) {
    grid-column: 1 / -1;
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    align-items: center;
  }
  .home-journal .catalog-card:only-child .card-body { padding: clamp(1.5rem, 4vw, 3rem) }
}
@media (max-width: 62rem) {
  .home-picker { grid-template-columns: minmax(0, 1fr); gap: .5rem }
  .home-picker-intro { display: flex; align-items: center; flex-wrap: wrap; gap: .25rem 1rem; justify-content: space-between }
}
@media (width < 48rem) {
  .home-team, .home-faq, .home-contact { grid-template-columns: minmax(0, 1fr) }
  .home-picker-form { gap: .8rem }
  .home-picker-form select { padding-inline: .4rem }
}
@media (max-width: 30rem) {
  .home-picker { padding: 1rem }
  .home-picker .home-picker-form { grid-template-columns: minmax(0, 1fr) }
}

/* Archival photograph mat & caption */
.vintage-frame {
  margin: 0;
  padding: 10px 10px 12px;
  background: var(--paper);
  border: 1px solid var(--sand);
  border-radius: var(--radius-md);
}
.about-split .vintage-frame { box-shadow: 0 18px 38px rgb(0 0 0 / .24) }
.vintage-frame picture, .vintage-frame img { display: block; width: 100%; height: auto; border-radius: 4px }
.vintage-frame img { aspect-ratio: auto 604 / 403; object-fit: contain }
.vintage-caption {
  margin-top: .65rem;
  padding-inline: .25rem;
  font-family: var(--display);
  font-style: italic;
  font-size: var(--text-small);
  color: var(--muted);
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: .35rem .75rem;
}
.vintage-rule {
  display: flex;
  align-items: center;
  gap: .9rem;
  color: var(--brass);
  font-size: var(--text-small);
  margin: 1.5rem 0;
}
.vintage-rule::before, .vintage-rule::after {
  content: '';
  flex: 1;
  height: 1px;
  background: var(--sand);
}

.search-strip { padding-block: 1.5rem 0 }
.search-bar { display: flex; flex-wrap: wrap; gap: .75rem; align-items: end; margin: 0 }
.search-bar-card {
  background: var(--paper);
  border: 1px solid var(--sand);
  border-radius: var(--radius-md);
  padding: 1rem 1.25rem;
  box-shadow: var(--shadow-card);
}
.search-bar label { display: grid; gap: .3rem; flex: 1 1 16rem; min-width: 0; font-size: .88rem; font-weight: 600; color: var(--forest) }
.search-bar input, .search-bar select { min-height: 44px; padding: .55rem .8rem; width: 100%; box-sizing: border-box }
.section-compact-top { padding-top: clamp(1.5rem, 3.5vw, 3rem) }
.hero-band ~ .section { padding-block: clamp(1.75rem, 4.25vw, 3.75rem) }

/* Editorial banners & story cards */
.lesson-banner {
  background: var(--paper);
  border: 1px solid var(--sand);
  border-radius: var(--radius-lg);
  padding: clamp(1.5rem, 3.5vw, 2.25rem);
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 1.25rem 2rem;
  box-shadow: var(--shadow-card);
}
.lesson-banner h2 { font-size: clamp(1.35rem, 2.5vw, 1.9rem) }
.story-card {
  background: var(--paper);
  border: 1px solid var(--sand);
  border-radius: var(--radius-lg);
  padding: clamp(1.65rem, 3.8vw, 2.75rem);
  max-width: none;
  box-shadow: var(--bookplate-shadow);
}
.story-card > *:first-child { margin-top: 0 }
.story-card > *:last-child { margin-bottom: 0 }

/* Vintage About Us showcase */
.about-split {
  display: grid;
  grid-template-columns: minmax(0, 1.05fr) minmax(0, .95fr);
  gap: clamp(1.5rem, 3.5vw, 2.75rem);
  align-items: center;
  margin-bottom: 2.25rem;
}
.about-heritage-card {
  background: var(--paper);
  border: 1px solid var(--sand);
  border-radius: var(--radius-lg);
  padding: clamp(1.5rem, 3vw, 2.25rem);
  box-shadow: var(--bookplate-shadow);
  display: grid;
  gap: .85rem;
}
.about-heritage-card h2 { font-size: clamp(1.3rem, 2.3vw, 1.7rem); margin: 0 }
.about-heritage-card p { margin: 0; color: var(--muted); line-height: 1.7 }
.heritage-origin-link {
  display: inline-flex;
  align-items: center;
  gap: .45rem;
  font-weight: 600;
  color: var(--terracotta);
  text-decoration: none;
  min-height: 40px;
}
.heritage-origin-link:hover { color: var(--forest); text-decoration: underline }
.about-cta-bar {
  display: flex;
  flex-wrap: wrap;
  gap: .85rem;
  margin-top: 2rem;
}
.footer-origin {
  margin: 0;
  font-size: var(--text-small);
  color: rgb(255 255 255 / .76);
}
.footer-origin a { color: #e8d5b7; text-decoration: underline; text-underline-offset: 3px }
.footer-origin a:hover { color: var(--white) }

/* Cards */
.card {
  border-radius: var(--radius-md);
  overflow: hidden;
  border: 1px solid var(--sand);
  background: var(--paper);
  box-shadow: var(--shadow-card);
  transition: transform 200ms ease, box-shadow 200ms ease, border-color 200ms ease;
}
.card:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-card-hover);
  border-color: #c7b89e;
}
.card h3 { font-family: var(--display); color: var(--forest); line-height: 1.2; margin: 0; font-weight: 600; font-size: clamp(1.2rem, 2vw, 1.55rem); text-wrap: pretty; overflow-wrap: break-word; min-width: 0 }
.card h3 a { text-decoration: none }
.card :is(h2,h3) { text-wrap: balance }
.card h3 a:hover { text-decoration: underline }
.card-body { padding: clamp(1.1rem, 2vw, 1.5rem) }
.card .photo { flex-shrink: 0 }
.catalog-facts { font-variant-numeric: tabular-nums }
.catalog-card .catalog-facts {
  align-self: stretch;
  margin-top: auto;
  overflow-wrap: anywhere;
}
.catalog-card .catalog-facts + .text-link { margin-top: .25rem }
.text-link { min-width: 44px; font-size: 1rem }
.tour-card-photo { position: relative }
.tour-card-photo > a { display: block; height: 100% }
.tour-card-duration {
  position: absolute;
  inset: .75rem auto auto .75rem;
  border-radius: var(--radius-sm);
  background: var(--forest);
  color: var(--white);
  padding: .3rem .65rem;
  font-size: var(--text-small);
  font-weight: 650;
  pointer-events: none;
}
.tour-card-specs {
  display: flex;
  flex-wrap: wrap;
  gap: .3rem .55rem;
  list-style: none;
  margin: .65rem 0 0;
  padding: 0;
  color: var(--forest);
  font-size: var(--text-small);
}
.tour-card-specs li {
  padding: .15rem .45rem;
  background: var(--ivory);
  border-radius: var(--radius-sm);
}
.tour-card .tour-card-highlights { margin-block: .65rem 1rem }
.meta { font-size: var(--text-small) }
.cards-two { grid-template-columns: repeat(2, minmax(0, 1fr)) }

/* Contact page & compact paired form */
.eyebrow-tag {
  font-size: var(--text-small);
  font-weight: 600;
  color: var(--terracotta);
  margin: 0 0 .4rem;
}
.contact-header { margin-bottom: 1.5rem }
.contact-lead { margin-bottom: 1.5rem; color: var(--muted) }
.contact-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.35fr) minmax(0, .95fr);
  gap: clamp(1.5rem, 3.5vw, 2.75rem);
  align-items: start;
  margin-top: 1.25rem;
}
.form {
  background: var(--paper);
  border: 1px solid var(--sand);
  border-radius: var(--radius-lg);
  padding: clamp(1.35rem, 3vw, 2.25rem);
  box-shadow: var(--shadow-card);
}
.form h2 { font-size: clamp(1.35rem, 2.4vw, 1.75rem); margin-bottom: .35rem }
.form-intro { color: var(--muted); margin: 0 0 1.25rem; font-size: .95rem }
.form fieldset { gap: 1rem }
.form-row { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem }
.form-field { display: grid; gap: .3rem; min-width: 0 }
.form label { font-size: .9rem; font-weight: 600; color: var(--forest) }
.form input:not([type="checkbox"]), .form textarea, .form select { width: 100%; font-size: 1rem }
.form-hint { margin: -.25rem 0 0; font-size: var(--text-small); font-weight: 500; color: var(--muted) }
.form-status { background: #edf5ef; border: 1px solid var(--forest); border-radius: var(--radius-sm); color: var(--forest); padding: .85rem 1rem; margin-bottom: 1rem }
.form-alert { background: #fdf0ec; border: 1px solid var(--terracotta); border-radius: var(--radius-sm); color: #763a28; padding: .85rem 1rem; margin-bottom: 1rem; font-weight: 600 }
.form .consent { display: flex; gap: .65rem; align-items: flex-start; min-height: 44px; font-weight: 500; color: var(--ink); padding-top: .25rem }
.form .consent input { min-height: 20px; width: 20px; margin-top: 3px; flex: none; accent-color: var(--terracotta) }
.form .field-error { color: #8c2d19; font-size: var(--text-small); font-weight: 600; margin: 0 }
.form-submit { width: 100% }

.contact-aside { display: grid; gap: 1.25rem; background: transparent; border: 0; padding: 0 }
.aside-card {
  background: var(--paper);
  border: 1px solid var(--sand);
  border-radius: var(--radius-lg);
  padding: clamp(1.35rem, 3vw, 2rem);
  box-shadow: var(--shadow-card);
}
.aside-card h2 { font-size: clamp(1.25rem, 2.2vw, 1.6rem); margin-bottom: .45rem }
.aside-card h3 { font-family: var(--display); color: var(--forest); font-size: 1.15rem; margin: 0 0 .4rem; font-weight: 600 }
.aside-intro { color: var(--muted); font-size: .92rem; margin: 0 0 1rem }
.aside-policy p { margin: 0; font-size: .92rem; color: var(--muted) }
.aside-quick-buttons { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .75rem; margin-top: 1.25rem }
.aside-quick-buttons .contact-directions { grid-column: 1 / -1 }
.contact-channels { display: grid; gap: .35rem; margin: 0; padding: 0; list-style: none; font-size: .9rem }
.contact-channels li {
  display: grid;
  grid-template-columns: minmax(6.2rem, 7rem) minmax(0, 1fr);
  min-height: 40px;
  align-items: center;
  gap: .5rem;
}
.channel-label { display: inline-flex; align-items: center; gap: .45rem; color: rgb(255 255 255 / .72); font-size: var(--text-small) }
.contact-channels-light .channel-label { color: var(--muted) }
.contact-channels-light a { color: var(--forest); font-weight: 500; text-decoration: none }
.contact-channels-light a:hover { color: var(--terracotta); text-decoration: underline }

/* Tour detail roadbook layout */
.detail-header { max-width: 58rem; margin-bottom: 1.5rem }
.detail-header .booking-shortcut { display: none }
.back-link { margin: 0 0 .5rem }
.route-pill {
  display: inline-flex;
  flex-wrap: wrap;
  align-items: center;
  gap: .5rem;
  font-size: .88rem;
  font-weight: 600;
  color: var(--terracotta);
  margin: 0 0 .65rem;
}
.route-pill span { overflow-wrap: anywhere }
.route-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--terracotta); display: inline-block; flex: none }
.route-arrow { color: var(--muted) }
.detail-excerpt { font-size: clamp(1rem, 1.8vw, 1.15rem); color: var(--muted); max-width: 64ch }
.route-facts {
  display: flex;
  flex-wrap: wrap;
  gap: 1rem 2.25rem;
  border-block: 1px solid var(--sand);
  padding-block: 1rem;
  margin-top: 1.25rem;
}
.route-facts > div { min-width: 0; overflow-wrap: anywhere }
.fact-label { display: block; font-size: var(--text-small); color: var(--muted); margin-bottom: .15rem }
.price-accent { color: var(--terracotta) }
.detail-header + .photo.wide-photo { border-radius: var(--radius-lg); margin-bottom: 2rem; border: 1px solid var(--sand) }
.detail-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.55fr) minmax(0, .85fr);
  gap: clamp(1.75rem, 4vw, 3.25rem);
  align-items: start;
}
.detail-main { display: grid; gap: 2.25rem; min-width: 0 }
.detail-section h2 { font-size: clamp(1.35rem, 2.4vw, 1.85rem); margin-bottom: 1rem }
.itinerary-timeline { list-style: none; padding: 0; margin: 0; display: grid; gap: 1.25rem }
.itinerary-day-card {
  background: var(--paper);
  border: 1px solid var(--sand);
  border-radius: var(--radius-md);
  padding: clamp(1.15rem, 2.5vw, 1.65rem);
  box-shadow: var(--shadow-card);
  overflow-wrap: anywhere;
}
.itinerary-day-head { display: flex; flex-wrap: wrap; align-items: center; gap: .6rem; margin-bottom: .5rem }
.day-badge {
  display: inline-flex;
  align-items: center;
  padding: .2rem .65rem;
  border-radius: 999px;
  background: var(--forest);
  color: var(--white);
  font-size: var(--text-small);
  font-weight: 600;
}
.day-destination { font-size: var(--text-small); font-weight: 600; color: var(--terracotta) }
.itinerary-day-card h3 { font-family: var(--display); color: var(--forest); font-size: 1.2rem; margin: 0 0 .5rem; font-weight: 600 }
.itinerary-day-card p { margin: 0 0 .9rem; color: var(--muted) }
.itinerary-photo { border-radius: var(--radius-sm); aspect-ratio: 16 / 9 }
.stops-grid { list-style: none; padding: 0; margin: 0; display: flex; flex-wrap: wrap; gap: .65rem }
.stop-chip {
  display: inline-flex;
  align-items: center;
  gap: .55rem;
  padding: .35rem .85rem;
  border: 1px solid var(--sand);
  border-radius: var(--radius-sm);
  background: var(--paper);
  font-size: .9rem;
  flex-wrap: wrap;
  min-width: 0;
  overflow-wrap: anywhere;
}
.stop-name { font-weight: 600; color: var(--forest); min-width: 0 }
.stop-chip .text-link { font-size: var(--text-small) }
.inclusions-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.25rem }
.inclusion-card {
  background: var(--paper);
  border: 1px solid var(--sand);
  border-radius: var(--radius-md);
  padding: 1.25rem 1.4rem;
}
.inclusion-card h2 { font-size: 1.2rem; margin-bottom: .75rem }
.inclusion-list { margin: 0; padding-left: 1.15rem; display: grid; gap: .45rem; font-size: .94rem; color: var(--ink) }
.gallery-frame { border-radius: var(--radius-md); border: 1px solid var(--sand) }

.detail-sidebar { position: sticky; top: 5.75rem }
.booking-card {
  background: var(--paper);
  border: 1px solid var(--sand);
  border-radius: var(--radius-lg);
  padding: 1.5rem;
  box-shadow: var(--shadow-card);
}
.booking-price { font-family: var(--display); font-size: 1.65rem; font-weight: 600; color: var(--forest); margin: 0 0 .3rem }
.booking-meta { color: var(--muted); font-size: .9rem; margin: 0 0 1.15rem }
.booking-cta { width: 100% }
.tour-detail-page .detail-header { margin-bottom: clamp(1rem, 2vw, 1.5rem) }
.tour-detail-page .detail-header h1 { font-size: clamp(2rem, 4.9vw, 3.55rem) }
.tour-detail-grid > .detail-main { grid-column: 1; grid-row: 1 }
.tour-detail-grid > .detail-sidebar { grid-column: 2; grid-row: 1; min-width: 0 }
.tour-detail-cover { aspect-ratio: 16 / 10; border-radius: var(--radius-lg); border: 1px solid var(--sand) }
.tour-booking-sidebar .booking-card { padding: clamp(1rem, 2.6vw, 1.55rem) }
.tour-booking-sidebar h2 { font-size: clamp(1.25rem, 2.25vw, 1.55rem); margin-bottom: .55rem }
.tour-booking-sidebar .booking-price { color: var(--terracotta); font-size: clamp(1.4rem, 2.6vw, 1.85rem); line-height: 1.22 }
.tour-booking-sidebar .booking-meta { margin: 0 0 .4rem }
.tour-estimate { grid-column: 1 / -1; padding: .8rem .9rem; border-inline-start: 2px solid var(--forest); background: var(--ivory); border-radius: 0 var(--radius-sm) var(--radius-sm) 0 }
.tour-estimate p { margin: 0 }
.tour-estimate-label { font-size: .88rem; font-weight: 700; color: var(--forest) }
.tour-estimate-total { display: block; color: var(--forest); font-size: 1.25rem }
.tour-estimate-formula { display: block; font-size: .875rem; color: var(--ink) }
.tour-estimate .meta { margin-top: .35rem; font-size: .8rem }

.tour-booking-form { display: grid; grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr); gap: .6rem; align-items: end; margin-top: .85rem }
.tour-booking-form label { display: grid; gap: .25rem; font-size: .85rem; font-weight: 600; min-width: 0 }
.tour-booking-form label input { width: 100%; min-width: 0; min-height: 44px; padding: .35rem .5rem; font: inherit; font-size: 1rem; color: var(--ink); background: var(--white); border: 1px solid var(--stroke-input); border-radius: var(--radius-sm) }
.tour-booking-form .booking-cta { grid-column: 1 / -1; justify-content: center }
.booking-policy { color: var(--muted); font-size: .875rem; margin: .7rem 0 0 }
.tour-booking-sidebar .direct-contact-cta { margin-top: .85rem; padding-top: .65rem }
.tour-booking-sidebar .channel-chip { padding-inline: .65rem }
.tour-detail-page .itinerary-timeline { margin-inline-start: .4rem; padding-inline-start: 1rem; border-inline-start: 1px solid var(--sand); gap: .7rem }
.tour-detail-page .itinerary-day-card { padding: 0; position: relative }
.tour-detail-page .itinerary-day-card::before { content: ''; position: absolute; top: 1.3rem; inset-inline-start: -1.27rem; width: .48rem; height: .48rem; border-radius: 50%; background: var(--terracotta) }
.itinerary-day summary { display: grid; grid-template-columns: auto minmax(0, 1fr) 1rem; gap: .6rem; align-items: start; min-height: 44px; padding: .9rem 1rem; cursor: pointer; list-style: none; border-radius: inherit }
.itinerary-day summary::-webkit-details-marker { display: none }
.itinerary-day summary::after { content: '+'; color: var(--terracotta); text-align: center; font-weight: 700 }
.itinerary-day[open] summary::after { content: '−' }
.itinerary-day-label { display: grid; gap: .2rem; min-width: 0 }
.itinerary-day-label strong { color: var(--forest); font: 600 1.08rem/1.35 var(--display) }
.itinerary-day-optional { border-style: dashed }
.itinerary-day-optional .day-badge { color: var(--forest); background: var(--ivory) }
.itinerary-day-body { padding: 0 1rem .95rem }
.itinerary-day-body > :last-child { margin-bottom: 0 }
.itinerary-note { padding: .6rem .85rem; border-inline-start: 3px solid var(--brass); font-size: .95rem; color: var(--muted) }

@media (max-width: 62rem) {
  .tour-detail-grid > .detail-sidebar, .tour-detail-grid > .detail-main { grid-column: auto; grid-row: auto }
}

.direct-contact-cta { margin-top: 1.25rem; padding-top: 1.1rem; border-top: 1px solid var(--sand) }
.channel-chip {
  display: inline-flex;
  align-items: center;
  min-height: 44px;
  padding: .35rem .8rem;
  border: 1px solid var(--sand);
  border-radius: var(--radius-sm);
  background: var(--ivory);
  color: var(--forest);
  font-size: var(--text-small);
  font-weight: 600;
  text-decoration: none;
  transition: border-color 160ms ease, background-color 160ms ease;
}
.channel-chip:hover { border-color: var(--terracotta); background: var(--paper); color: var(--terracotta); text-decoration: none }

/* Compact responsive 4-column editorial footer */
.site-footer { background: var(--forest); color: var(--white) }
.footer-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.55fr) minmax(0, .75fr) minmax(0, .85fr) minmax(0, 1.25fr);
  gap: 1.25rem clamp(1rem, 2.2vw, 2rem);
  padding-block: 1.75rem 1.5rem;
  align-items: start;
}
.footer-brand { display: grid; gap: .5rem; align-content: start }
.footer-brand .brand-logo { width: 6.25rem }
.footer-about { margin: 0; font-size: var(--text-small); line-height: 1.5; color: rgb(255 255 255 / .78); max-width: 32ch }
.footer-origin { margin: 0; font-size: var(--text-small); line-height: 1.4; color: rgb(255 255 255 / .74) }
.footer-location {
  margin: 0;
  display: inline-flex;
  align-items: center;
  gap: .375rem;
  font-size: var(--text-small);
  line-height: 1.4;
  color: #e8d5b7;
}
.footer-heading {
  font-family: var(--body);
  font-size: var(--text-small);
  font-weight: 600;
  letter-spacing: 0;
  color: #e8d5b7;
  margin: 0 0 .5rem;
  line-height: 1.3;
}
.footer-nav-list { list-style: none; margin: 0; padding: 0; display: grid; gap: 0 }
.footer-nav-list a {
  display: inline-flex;
  align-items: center;
  min-height: 44px;
  padding-block: 2px;
  font-size: var(--text-small);
  line-height: 1.35;
  color: rgb(255 255 255 / .84);
  text-decoration: none;
  transition: color 160ms ease;
}
.footer-nav-list a:hover { color: var(--white); text-decoration: underline }
.site-footer .contact-channels { gap: 0 }
.site-footer .contact-channels li {
  min-height: 44px;
  padding-block: 2px;
  grid-template-columns: 5.75rem minmax(0, 1fr);
  gap: .5rem;
}
.site-footer .channel-label { font-size: var(--text-small); gap: .375rem }
.site-footer .contact-channels a {
  color: rgb(255 255 255 / .9);
  text-decoration: none;
  font-size: var(--text-small);
  line-height: 1.35;
}
.site-footer .contact-channels a:hover { color: var(--white); text-decoration: underline }
.site-footer .ui-icon { width: 15px; height: 15px; flex: none }
.footer-bottom { border-top: 1px solid rgb(255 255 255 / .12) }
.footer-bottom-inner {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: .5rem 1.25rem;
  padding-block: .75rem;
  font-size: var(--text-small);
  color: rgb(255 255 255 / .72);
}
.footer-copy { margin: 0 }
.footer-lang { display: inline-flex; align-items: center; gap: .5rem }
.footer-lang a { color: rgb(255 255 255 / .88); text-decoration: none }
.footer-lang a:hover { color: var(--white); text-decoration: underline }
.footer-lang [aria-current="true"] { color: #e8d5b7; font-weight: 600 }
.footer-lang .sep { opacity: .45 }

/* Prose, FAQ, Search, Reviews */
.prose-content { max-width: 72ch; overflow-wrap: anywhere }
.prose-content h2, .prose-content h3 { margin-top: 1.5rem }
.article-body img, .prose-content img { max-width: 100%; height: auto }
.prose-content table { display: block; max-width: 100%; overflow-x: auto }
.prose-content pre { overflow-x: auto; max-width: 100% }
.story-card, .story-card.prose-content {
  max-width: 56rem;
  margin-inline: auto;
}
.story-card h2, .story-card h3, .story-card p, .story-card li {
  max-width: 68ch;
}
.about-cta-bar {
  max-width: 56rem;
  margin-inline: auto;
  justify-content: center;
}
.faq-list { display: grid; gap: .75rem; max-width: 76ch }
.faq-item {
  background: var(--paper);
  border: 1px solid var(--sand);
  border-radius: var(--radius-md);
  padding: .65rem 1.15rem;
}
.faq-item summary, .home-story-details summary {
  cursor: pointer;
  font-weight: 600;
  color: var(--forest);
  min-height: 44px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  list-style: none;
}
:is(.faq-item, .home-story-details) summary::-webkit-details-marker { display: none }
:is(.faq-item, .home-story-details) > summary::after {
  content: '';
  flex: none;
  width: .55rem;
  height: .55rem;
  border: solid currentColor;
  border-width: 0 2px 2px 0;
  transform: translateY(-.15rem) rotate(45deg);
}
:is(.faq-item, .home-story-details)[open] > summary::after {
  transform: translateY(.15rem) rotate(225deg);
}
:is(.faq-item, .home-story-details) > summary:hover { color: var(--terracotta) }
.faq-item p { margin: .5rem 0 .4rem; color: var(--muted) }
/* Search page & clean empty/browse cards */
.search-page-form { margin-top: 1.5rem; margin-bottom: 1.75rem }
.search-browse-card, .empty-state {
  border: 1px solid var(--sand);
  background: var(--paper);
  border-radius: var(--radius-lg);
  padding: clamp(1.35rem, 3vw, 2rem);
  margin-top: 1.5rem;
  max-width: none;
  box-shadow: var(--bookplate-shadow);
}
.search-browse-head { margin-bottom: 1.15rem }
.search-browse-head h2 { font-size: clamp(1.2rem, 2.2vw, 1.5rem); margin: 0 0 .35rem }
.search-browse-head p { margin: 0; color: var(--muted); max-width: 66ch }
.browse-chips {
  display: flex;
  flex-wrap: wrap;
  gap: .65rem;
  margin-top: 1rem;
}
.browse-chip {
  display: inline-flex;
  align-items: center;
  gap: .45rem;
  min-height: 44px;
  padding: .45rem 1rem;
  border: 1px solid var(--sand);
  border-radius: var(--radius-sm);
  background: var(--ivory);
  color: var(--forest);
  font-size: .9rem;
  font-weight: 600;
  text-decoration: none;
  transition: border-color 160ms ease, background-color 160ms ease, color 160ms ease;
}
.browse-chip:hover {
  border-color: var(--terracotta);
  background: var(--white);
  color: var(--terracotta);
  text-decoration: none;
}
.inquiry-switcher { margin: 0 0 1rem }
.inquiry-switcher .browse-chip[aria-current="page"] {
  background: var(--forest);
  border-color: var(--forest);
  color: var(--white);
}
#inquiry-start { scroll-margin-top: 6rem; min-width: 0 }
.search-groups { display: grid; gap: 2rem; margin-top: 1.75rem }
.review-card blockquote { margin: .5rem 0; font-style: normal; color: var(--ink) }
.review-source { color: var(--muted); font-weight: 500 }

/* A lone featured card uses the full next row on tablets. */
@media (38rem < width <= 68rem) {
  .cards.featured-cards { grid-template-columns: repeat(2, minmax(0, 1fr)) }
  .featured-cards > .catalog-card:nth-child(odd):last-child {
    grid-column: 1 / -1;
  }
  .featured-cards > .catalog-card:nth-child(odd):last-child:has(> .photo) {
    display: grid;
    grid-template-columns: minmax(0, 2fr) minmax(0, 3fr);
  }
  .featured-cards > .catalog-card:nth-child(odd):last-child > .photo {
    position: relative;
    aspect-ratio: auto;
    min-height: 11rem;
  }
  .featured-cards > .catalog-card:nth-child(odd):last-child > .photo img {
    position: absolute;
    inset: 0;
  }
}

/* Responsive breakpoints */
@media (max-width: 68rem) {
  .masthead .desktop { display: none }
  .masthead .mobile { display: block; flex: none }
  .footer-grid { grid-template-columns: repeat(2, minmax(0, 1fr)) }
}
@media (max-width: 62rem) {
  .detail-grid { grid-template-columns: minmax(0, 1fr) }
  .detail-sidebar { position: static }
  .detail-header .booking-shortcut { display: inline-flex }
}
@media (max-width: 57rem) {
  .contact-layout, .about-split { grid-template-columns: minmax(0, 1fr) }
  .cards:not(.journal-cards) { grid-template-columns: repeat(2, minmax(0, 1fr)) }
  .masthead-actions { margin-inline-start: auto }
  .language { margin-inline-start: 0 }
}
@media (width < 48rem) {
  .hero-live, .home-story { grid-template-columns: minmax(0, 1fr) }
  .hero-live .hero-media img { aspect-ratio: 16 / 9 }
  .hero-live h1 { font-size: clamp(2.15rem, 8.75vw, 3.2rem) }
}
@media (max-width: 68rem), (pointer: coarse) {
  .footer-location a,
  .footer-nav-list a,
  .contact-channels a,
  .footer-lang a { display: inline-flex; align-items: center; min-height: 44px }
}
@media (max-width: 38rem) {
  .home-ride-options { grid-template-columns: minmax(0, 1fr) }
  .home-picker-form { grid-template-columns: repeat(2, minmax(0, 1fr)) }
  .home-picker-form > .button { grid-column: 1 / -1 }
  .form-row, .inclusions-grid, .cards:not(.journal-cards) { grid-template-columns: minmax(0, 1fr) }
  .footer-brand, .footer-channels { grid-column: 1 / -1 }
  .footer-grid { gap: 1.35rem 1rem }
  .aside-quick-buttons { grid-template-columns: minmax(0, 1fr) }
  .search-bar > label:has(input[type="search"]) { flex-basis: 100% }
  .search-bar > .button, .search-bar .catalog-actions .button,
  .catalog-filters .catalog-actions .button { flex: 1 1 auto }
  .search-bar .catalog-actions { width: 100% }
  .search-bar input, .search-bar select, .catalog-filters input, .catalog-filters select { font-size: 1rem }
  .footer-bottom-inner { flex-direction: column; align-items: flex-start }
}
@media (max-width: 23rem) {
  .hero-actions .button { flex: 1 0 100% }
  .footer-grid .footer-col { grid-column: 1 / -1 }
  .site-footer .contact-channels li { grid-template-columns: minmax(0, 1fr); gap: 0 }
}
@media (max-width: 24rem) {
  .masthead-inner, .masthead-actions { gap: .5rem }
  .masthead .brand-logo { width: 6rem }
  .masthead .mobile summary { width: 44px; padding-inline: 0 }
  .mobile summary .menu-label {
    position: absolute;
    width: 1px;
    height: 1px;
    padding: 0;
    overflow: hidden;
    clip-path: inset(50%);
    white-space: nowrap;
  }
}
`);

const localAssetUrls = html => html
  .replace('<meta charset="utf-8">', '<meta charset="utf-8">\n' + "@include('site.favicon')")
  .replaceAll('"/media/', '"/site-preview/media/')
  .replaceAll('<link rel="stylesheet" href="/style.css">', '<link rel="stylesheet" href="/site-preview/style.css?v=20261222-168">')
  .replaceAll('"/style.css"', '"/site-preview/style.css?v=20261222-168"')
  .replaceAll('"/preview.js"', '"/site-preview/preview.js"');

const injectSeoHead = (html, alternate, alternatePath) => html
  .replace(/<meta name="robots" content="[^"]*">\s*/i, '')
  .replace(/<title>.*?<\/title>/, "@include('site.seo-head')")
  .replace(/<meta name="description" content="[^"]*">\s*/, '')
  .replace(new RegExp(`<link rel="alternate" hreflang="${alternate}" href="${alternatePath}">\\s*`), '')
  .replaceAll(`href="${alternatePath}" lang="${alternate}" hreflang="${alternate}"`, `href="{{ $alternateUrl }}" lang="${alternate}" hreflang="${alternate}"`);

for (const page of await readdir(preview, { recursive: true })) {
  if (!page.endsWith('index.html') || page === 'index.html') continue;

  const lang = page.split('/')[0];
  let html = localAssetUrls(await readFile(join(preview, page), 'utf8'));
  if (page === 'en/tours/index.html' || page === 'vi/tour/index.html') {
    const alternate = lang === 'en' ? 'vi' : 'en';
    const alternatePath = lang === 'en' ? '/vi/tour/' : '/en/tours/';
    const shell = injectSeoHead(html, alternate, alternatePath)
      .replace(/<main id="content" tabindex="-1">[\s\S]*?<\/main>/, '<main id="content" tabindex="-1">@yield("tour-content")</main>')
      .replaceAll(' aria-current="page"', ' data-current-section');
    await mkdir(join(views, lang), { recursive: true });
    await writeFile(join(views, lang, 'tour-shell.blade.php'), shell);
  }
  if (page === 'en/motorbike-rental/index.html' || page === 'vi/thue-xe/index.html') {
    const alternate = lang === 'en' ? 'vi' : 'en';
    const alternatePath = lang === 'en' ? '/vi/thue-xe/' : '/en/motorbike-rental/';
    const shell = injectSeoHead(html, alternate, alternatePath)
      .replace(/<main id="content" tabindex="-1">[\s\S]*?<\/main>/, '<main id="content" tabindex="-1">@yield("rental-content")</main>')
      .replaceAll(' aria-current="page"', ' data-current-section');
    await mkdir(join(views, lang), { recursive: true });
    await writeFile(join(views, lang, 'rental-shell.blade.php'), shell);
  }
  if (page === 'en/riding-lessons/index.html' || page === 'vi/day-lai-xe/index.html') {
    const alternate = lang === 'en' ? 'vi' : 'en';
    const alternatePath = lang === 'en' ? '/vi/day-lai-xe/' : '/en/riding-lessons/';
    const shell = injectSeoHead(html, alternate, alternatePath)
      .replace(/<main id="content" tabindex="-1">[\s\S]*?<\/main>/, '<main id="content" tabindex="-1">@yield("lesson-content")</main>')
      .replaceAll(' aria-current="page"', ' data-current-section');
    await mkdir(join(views, lang), { recursive: true });
    await writeFile(join(views, lang, 'lesson-shell.blade.php'), shell);
  }
  if (page === 'en/blog/index.html' || page === 'vi/blog/index.html') {
    const alternate = lang === 'en' ? 'vi' : 'en';
    const alternatePath = lang === 'en' ? '/vi/blog/' : '/en/blog/';
    const shell = injectSeoHead(html, alternate, alternatePath)
      .replace(/<main id="content" tabindex="-1">[\s\S]*?<\/main>/, '<main id="content" tabindex="-1">@yield("article-content")</main>')
      .replaceAll(' aria-current="page"', ' data-current-section');
    await mkdir(join(views, lang), { recursive: true });
    await writeFile(join(views, lang, 'article-shell.blade.php'), shell);
  }
  if (page === 'en/contact/index.html' || page === 'vi/lien-he/index.html') {
    if (!html.includes('id="design-form"')) throw new Error(`Contact template changed: ${page}`);
    html = html.replace(/data-language-switch href="[^"]*"/, 'data-language-switch href="{{ $alternateContactUrl }}"')
      .replace(`<p>${copy[lang].preview}</p>`, '')
      .replace(/<form\b[^>]*id="design-form"[\s\S]*?<\/form>/, "@include('site.inquiry')");
  }

  const target = join(views, page.replace(/\.html$/, '.blade.php'));
  await mkdir(dirname(target), { recursive: true });
  await writeFile(target, html);
}

const tourTitles = Object.fromEntries(tours.map(tour => [tour.id, { en: tourName(tour, 0), vi: tourName(tour, 1) }]));
await writeFile(join(views, 'tour-titles.json'), JSON.stringify(tourTitles));

await writeFile(join(views, 'credits.blade.php'), localAssetUrls(await readFile(join(preview, 'credits.html'), 'utf8')));
