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
@media (prefers-reduced-motion: reduce) {
  html { scroll-behavior: auto !important }
  *, *::before, *::after { animation-duration: 0.01ms !important; animation-iteration-count: 1 !important; transition-duration: 0.01ms !important }
}
.hero-live { background: var(--forest); color: var(--white); display: grid; grid-template-columns: minmax(0, 1.1fr) minmax(0, .9fr); gap: clamp(1.5rem, 4vw, 3rem); align-items: center; padding: clamp(1.5rem, 4vw, 3rem); margin-top: 1.5rem }
.hero-live .section-intro { margin-bottom: 0 }
.hero-live h1, .hero-live p { color: var(--white) }
.hero-live .eyebrow, .hero-live .meta { color: #f3e6d0; font-weight: 600; margin: 0 0 .5rem }
.hero-live .text-link { color: var(--white); text-decoration: underline }
.hero-live .hero-media { margin: 0; aspect-ratio: 3 / 2; overflow: hidden; background: var(--sand) }
.card h3 { font-family: var(--display); color: var(--forest); line-height: 1.15; margin: 0; font-weight: 600; font-size: clamp(1.33rem, 2.35vw, 1.78rem); text-wrap: pretty; overflow-wrap: break-word; min-width: 0 }
.card h3 a { text-decoration: none }
.card h3 a:hover { text-decoration: underline }
.contact-layout { display: grid; grid-template-columns: minmax(0, 1.3fr) minmax(0, .9fr); gap: clamp(1.5rem, 4vw, 3rem); align-items: start; margin-top: 1.5rem }
.contact-aside { background: var(--paper); border: 1px solid var(--sand); padding: clamp(1rem, 3vw, 2rem) }
.form-status { background: #edf5ef; border: 1px solid var(--forest); color: var(--forest); padding: .85rem 1rem; margin-bottom: 1rem }
.form-alert { background: #fdf0ec; border: 1px solid var(--terracotta); color: #763a28; padding: .85rem 1rem; margin-bottom: 1rem; font-weight: 600 }
.form .consent { display: flex; gap: .65rem; align-items: center; min-height: 44px }
.form .consent input { min-height: 24px; width: 24px; flex: none }
.form .field-error { color: #763a28; font-weight: 600; margin: 0 }
.direct-contact-cta { margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid var(--sand) }
.footer-links { display: flex; flex-wrap: wrap; gap: .5rem 1rem; margin: .75rem 0 }
.footer-links a { min-height: 44px; display: inline-flex; align-items: center }
.prose-content { max-width: 72ch; overflow-wrap: anywhere }
.prose-content h2, .prose-content h3 { margin-top: 1.5rem }
.article-body img, .prose-content img { max-width: 100%; height: auto }
.prose-content table { display: block; max-width: 100%; overflow-x: auto }
.prose-content pre { overflow-x: auto; max-width: 100% }
.faq-list { display: grid; gap: .75rem; max-width: 76ch }
.faq-item { border: 1px solid var(--line, rgba(0, 0, 0, .14)); border-radius: .5rem; padding: .75rem 1rem }
.faq-item summary { cursor: pointer; font-weight: 600; min-height: 44px; display: flex; align-items: center }
.faq-item p { margin: .5rem 0 0 }
.search-bar { display: flex; flex-wrap: wrap; gap: .75rem; align-items: end; margin: 1.25rem 0 }
.search-bar label { display: grid; gap: .25rem; flex: 1 1 14rem }
.search-bar input, .search-bar select { min-height: 44px; padding: .5rem .75rem; width: 100%; box-sizing: border-box }
.search-groups { display: grid; gap: 2rem; margin-top: 1.5rem }
.empty-state { border: 1px dashed var(--line, rgba(0, 0, 0, .2)); border-radius: .5rem; padding: 1.25rem; max-width: 68ch }
.review-card blockquote { margin: .5rem 0; font-style: italic }
@media (max-width: 57rem) {
  .hero-live, .contact-layout { grid-template-columns: minmax(0, 1fr) }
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
