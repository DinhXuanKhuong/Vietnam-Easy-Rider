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
]);

const googleFontsLinks = '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Lora:wght@500;600;700&display=swap">';
const css = (await readFile(join(preview, 'style.css'), 'utf8'))
  .replace(/^@import url\('https:\/\/fonts\.googleapis\.com\/[^']*'\);\s*/m, '');
await writeFile(join(assets, 'style.css'), css + `
:root {
  --forest: #1f352b;
  --forest-deep: #172820;
  --terracotta: #9a472a;
  --action-active: #7d3720;
  --ivory: #f6f2e9;
  --paper: #fffdf8;
  --sand: #ddd2bf;
  --ink: #20241e;
  --muted: #545a50;
  --radius-sm: 8px;
  --radius-md: 12px;
  --radius-lg: 14px;
  --shadow-card: 0 2px 10px rgb(31 53 43 / .05);
  --shadow-card-hover: 0 8px 24px rgb(31 53 43 / .09);
  --ring-accent: 0 0 0 3px rgb(154 71 42 / .2);
}

@media (prefers-reduced-motion: reduce) {
  html { scroll-behavior: auto !important }
  *, *::before, *::after { animation-duration: 0.01ms !important; animation-iteration-count: 1 !important; transition-duration: 0.01ms !important }
}

.tabular { font-variant-numeric: tabular-nums }
.ui-icon { width: 16px; height: 16px; flex: none; display: inline-block; vertical-align: -2px }

/* Sticky refined masthead */
.masthead {
  position: sticky;
  top: 0;
  z-index: 30;
  background: rgb(246 242 233 / .92);
  backdrop-filter: blur(10px);
  border-bottom: 1px solid var(--sand);
}
.masthead-inner { min-height: 4.5rem; gap: clamp(.75rem, 2.5vw, 1.75rem) }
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
  font-size: .8rem;
  font-weight: 600;
}
.language .lang-active, .language a {
  min-height: 36px;
  min-width: 36px;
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
  font-weight: 600;
  font-size: .875rem;
}
.mobile summary::-webkit-details-marker { display: none }
.mobile nav {
  box-shadow: 0 12px 32px rgb(31 53 43 / .12);
  padding: .75rem 1.25rem 1rem;
  gap: .25rem;
}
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
  border-radius: var(--radius-sm);
  padding: .75rem 1.35rem;
  transition: background-color 180ms ease, border-color 180ms ease, color 180ms ease, transform 160ms ease;
}
.button:active { transform: scale(.99) }
.button-outline-light {
  background: transparent;
  color: var(--white);
  border: 1px solid rgb(255 255 255 / .45);
}
.button-outline-light:hover { background: rgb(255 255 255 / .12); border-color: var(--white); color: var(--white) }
.button-secondary {
  background: var(--paper);
  color: var(--forest);
  border: 1px solid var(--sand);
}
.button-secondary:hover { background: var(--ivory); border-color: var(--forest); color: var(--forest) }
select, input, textarea {
  border: 1px solid var(--sand);
  border-radius: var(--radius-sm);
  background: var(--white);
  padding: .6rem .8rem;
  transition: border-color 160ms ease, box-shadow 160ms ease;
}
select:focus, input:focus, textarea:focus {
  outline: none;
  border-color: var(--terracotta);
  box-shadow: var(--ring-accent);
}

/* Home full-bleed editorial hero & compact search strip */
.hero-band {
  background: var(--forest);
  color: var(--white);
  padding-block: clamp(2.5rem, 5.5vw, 4.5rem);
}
.hero-live {
  background: transparent;
  color: var(--white);
  display: grid;
  grid-template-columns: minmax(0, 1.1fr) minmax(0, .95fr);
  gap: clamp(1.75rem, 4.5vw, 3.5rem);
  align-items: center;
  padding: 0;
  margin-top: 0;
}
.hero-live-copy { display: grid; gap: .9rem; align-content: start }
.hero-live h1 {
  color: var(--white);
  font-size: clamp(2rem, 4.2vw, 3.35rem);
  line-height: 1.12;
  letter-spacing: -.028em;
}
.hero-live .eyebrow {
  color: #e8d5b7;
  font-size: .9rem;
  font-weight: 600;
  margin: 0;
}
.hero-subheadline {
  color: rgb(255 255 255 / .88);
  font-size: clamp(1rem, 1.6vw, 1.12rem);
  margin: 0;
  max-width: 52ch;
}
.hero-note {
  margin: .25rem 0 0;
  padding: .65rem .9rem;
  border-left: 3px solid #d48c6a;
  background: rgb(255 255 255 / .06);
  border-radius: 0 var(--radius-sm) var(--radius-sm) 0;
  color: rgb(255 255 255 / .9);
  font-size: .88rem;
  max-width: 52ch;
}
.hero-actions { display: flex; flex-wrap: wrap; gap: .75rem; margin-top: .5rem }
.hero-live .hero-media {
  margin: 0;
  aspect-ratio: 3 / 2;
  overflow: hidden;
  border-radius: var(--radius-lg);
  background: var(--forest-deep);
  border: 1px solid rgb(255 255 255 / .14);
  box-shadow: 0 18px 40px rgb(0 0 0 / .25);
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
.search-bar label { display: grid; gap: .3rem; flex: 1 1 16rem; font-size: .88rem; font-weight: 600; color: var(--forest) }
.search-bar input, .search-bar select { min-height: 44px; padding: .55rem .8rem; width: 100%; box-sizing: border-box }
.section-compact-top { padding-top: clamp(1.5rem, 3.5vw, 3rem) }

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
  padding: clamp(1.5rem, 3.5vw, 2.5rem);
  max-width: none;
  box-shadow: var(--shadow-card);
}
.story-card > *:first-child { margin-top: 0 }
.story-card > *:last-child { margin-bottom: 0 }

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
.card h3 a:hover { text-decoration: underline }
.card-body { padding: clamp(1.1rem, 2vw, 1.5rem) }
.catalog-facts { font-variant-numeric: tabular-nums }
.cards-two { grid-template-columns: repeat(2, minmax(0, 1fr)) }

/* Contact page & compact paired form */
.eyebrow-tag {
  font-size: .85rem;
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
.form-hint { margin: -.25rem 0 0; font-size: .82rem; font-weight: 500; color: var(--muted) }
.form-status { background: #edf5ef; border: 1px solid var(--forest); border-radius: var(--radius-sm); color: var(--forest); padding: .85rem 1rem; margin-bottom: 1rem }
.form-alert { background: #fdf0ec; border: 1px solid var(--terracotta); border-radius: var(--radius-sm); color: #763a28; padding: .85rem 1rem; margin-bottom: 1rem; font-weight: 600 }
.form .consent { display: flex; gap: .65rem; align-items: flex-start; min-height: 44px; font-weight: 500; color: var(--ink); padding-top: .25rem }
.form .consent input { min-height: 20px; width: 20px; margin-top: 3px; flex: none; accent-color: var(--terracotta) }
.form .field-error { color: #8c2d19; font-size: .84rem; font-weight: 600; margin: 0 }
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
.contact-channels { display: grid; gap: .35rem; margin: 0; padding: 0; list-style: none; font-size: .9rem }
.contact-channels li {
  display: grid;
  grid-template-columns: minmax(6.2rem, 7rem) minmax(0, 1fr);
  min-height: 40px;
  align-items: center;
  gap: .5rem;
}
.channel-label { display: inline-flex; align-items: center; gap: .45rem; color: rgb(255 255 255 / .72); font-size: .85rem }
.contact-channels-light .channel-label { color: var(--muted) }
.contact-channels-light a { color: var(--forest); font-weight: 500; text-decoration: none }
.contact-channels-light a:hover { color: var(--terracotta); text-decoration: underline }

/* Tour detail roadbook layout */
.detail-header { max-width: 58rem; margin-bottom: 1.5rem }
.back-link { margin: 0 0 .5rem }
.route-pill {
  display: inline-flex;
  align-items: center;
  gap: .5rem;
  font-size: .88rem;
  font-weight: 600;
  color: var(--terracotta);
  margin: 0 0 .65rem;
}
.route-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--terracotta); display: inline-block }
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
.fact-label { display: block; font-size: .78rem; color: var(--muted); margin-bottom: .15rem }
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
}
.itinerary-day-head { display: flex; flex-wrap: wrap; align-items: center; gap: .6rem; margin-bottom: .5rem }
.day-badge {
  display: inline-flex;
  align-items: center;
  padding: .2rem .65rem;
  border-radius: 999px;
  background: var(--forest);
  color: var(--white);
  font-size: .78rem;
  font-weight: 600;
}
.day-destination { font-size: .85rem; font-weight: 600; color: var(--terracotta) }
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
}
.stop-name { font-weight: 600; color: var(--forest) }
.stop-chip .text-link { min-height: 36px; font-size: .82rem }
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
.direct-contact-cta { margin-top: 1.25rem; padding-top: 1.1rem; border-top: 1px solid var(--sand) }
.channel-chip {
  display: inline-flex;
  align-items: center;
  min-height: 40px;
  padding: .35rem .8rem;
  border: 1px solid var(--sand);
  border-radius: var(--radius-sm);
  background: var(--ivory);
  color: var(--forest);
  font-size: .86rem;
  font-weight: 600;
  text-decoration: none;
  transition: border-color 160ms ease, background-color 160ms ease;
}
.channel-chip:hover { border-color: var(--terracotta); background: var(--paper); color: var(--terracotta); text-decoration: none }

/* Responsive 4-column editorial footer */
.site-footer { background: var(--forest); color: var(--white) }
.footer-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.45fr) minmax(0, .9fr) minmax(0, 1fr) minmax(0, 1.35fr);
  gap: 2.25rem clamp(1.5rem, 3vw, 2.75rem);
  padding-block: clamp(2.5rem, 5vw, 3.75rem);
  align-items: start;
}
.footer-brand { display: grid; gap: .9rem; align-content: start }
.footer-brand .brand-logo { width: 8.5rem }
.footer-about { margin: 0; font-size: .9rem; line-height: 1.65; color: rgb(255 255 255 / .8); max-width: 34ch }
.footer-location {
  margin: 0;
  display: inline-flex;
  align-items: center;
  gap: .45rem;
  font-size: .85rem;
  color: #e8d5b7;
}
.footer-heading {
  font-family: var(--body);
  font-size: .9rem;
  font-weight: 600;
  letter-spacing: 0;
  color: #e8d5b7;
  margin: 0 0 .85rem;
}
.footer-nav-list { list-style: none; margin: 0; padding: 0; display: grid; gap: .15rem }
.footer-nav-list a {
  display: inline-flex;
  align-items: center;
  min-height: 38px;
  font-size: .9rem;
  color: rgb(255 255 255 / .86);
  text-decoration: none;
  transition: color 160ms ease;
}
.footer-nav-list a:hover { color: var(--white); text-decoration: underline }
.site-footer .contact-channels a {
  color: rgb(255 255 255 / .9);
  text-decoration: none;
  font-size: .88rem;
}
.site-footer .contact-channels a:hover { color: var(--white); text-decoration: underline }
.footer-bottom { border-top: 1px solid rgb(255 255 255 / .14) }
.footer-bottom-inner {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: .75rem 1.5rem;
  padding-block: 1.15rem;
  font-size: .84rem;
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
.faq-list { display: grid; gap: .75rem; max-width: 76ch }
.faq-item {
  background: var(--paper);
  border: 1px solid var(--sand);
  border-radius: var(--radius-md);
  padding: .65rem 1.15rem;
}
.faq-item summary { cursor: pointer; font-weight: 600; color: var(--forest); min-height: 44px; display: flex; align-items: center; justify-content: space-between; gap: 1rem }
.faq-item p { margin: .5rem 0 .4rem; color: var(--muted) }
.search-groups { display: grid; gap: 2rem; margin-top: 1.5rem }
.empty-state { border: 1px dashed var(--sand); background: var(--paper); border-radius: var(--radius-md); padding: 1.25rem; max-width: 68ch }
.review-card blockquote { margin: .5rem 0; font-style: normal; color: var(--ink) }
.review-source { color: var(--muted); font-weight: 500 }

/* Responsive breakpoints */
@media (max-width: 62rem) {
  .footer-grid { grid-template-columns: repeat(2, minmax(0, 1fr)) }
  .detail-grid { grid-template-columns: minmax(0, 1fr) }
  .detail-sidebar { position: static }
}
@media (max-width: 57rem) {
  .hero-live, .contact-layout { grid-template-columns: minmax(0, 1fr) }
  .masthead-actions { margin-inline-start: auto }
  .language { margin-inline-start: 0 }
}
@media (max-width: 38rem) {
  .footer-grid, .form-row, .inclusions-grid, .cards-two { grid-template-columns: minmax(0, 1fr) }
  .aside-quick-buttons { grid-template-columns: minmax(0, 1fr) }
  .footer-bottom-inner { flex-direction: column; align-items: flex-start }
}
`);

const localAssetUrls = html => html
  .replaceAll('"/media/', '"/site-preview/media/')
  .replaceAll('<link rel="stylesheet" href="/style.css">', googleFontsLinks + '<link rel="stylesheet" href="/site-preview/style.css">')
  .replaceAll('"/style.css"', '"/site-preview/style.css"')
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
