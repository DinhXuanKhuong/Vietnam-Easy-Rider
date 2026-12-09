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

const css = await readFile(join(preview, 'style.css'), 'utf8');
await writeFile(join(assets, 'style.css'), css + `
.form .consent { display: flex; gap: .65rem; align-items: center; min-height: 44px }
.form .consent input { min-height: 24px; width: 24px; flex: none }
.form .field-error { color: var(--terracotta); margin: 0 }
.footer-links { display: flex; flex-wrap: wrap; gap: .5rem 1rem; margin: .75rem 0 }
.footer-links a { min-height: 44px; display: inline-flex; align-items: center }
.prose-content { max-width: 72ch; overflow-wrap: anywhere }
.prose-content h2, .prose-content h3 { margin-top: 1.5rem }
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
`);

const localAssetUrls = html => html
  .replaceAll('"/media/', '"/site-preview/media/')
  .replaceAll('"/style.css"', '"/site-preview/style.css"')
  .replaceAll('"/preview.js"', '"/site-preview/preview.js"');

for (const page of await readdir(preview, { recursive: true })) {
  if (!page.endsWith('index.html') || page === 'index.html') continue;

  const lang = page.split('/')[0];
  let html = localAssetUrls(await readFile(join(preview, page), 'utf8'));
  if (page === 'en/tours/index.html' || page === 'vi/tour/index.html') {
    const alternate = lang === 'en' ? 'vi' : 'en';
    const alternatePath = lang === 'en' ? '/vi/tour/' : '/en/tours/';
    const shell = html
      .replace(/<title>.*?<\/title>/, '<title>{{ $pageTitle }} | Vietnam Easy Rider</title>')
      .replace(/<meta name="description" content="[^"]*">/, '<meta name="description" content="{{ $pageDescription }}">')
      .replaceAll(`href="${alternatePath}" lang="${alternate}" hreflang="${alternate}"`, `href="{{ $alternateUrl }}" lang="${alternate}" hreflang="${alternate}"`)
      .replace(`hreflang="${alternate}" href="${alternatePath}"`, `hreflang="${alternate}" href="{{ $alternateUrl }}"`)
      .replace(/<main id="content" tabindex="-1">[\s\S]*?<\/main>/, '<main id="content" tabindex="-1">@yield("tour-content")</main>')
      .replaceAll(' aria-current="page"', ' data-current-section');
    await mkdir(join(views, lang), { recursive: true });
    await writeFile(join(views, lang, 'tour-shell.blade.php'), shell);
  }
  if (page === 'en/motorbike-rental/index.html' || page === 'vi/thue-xe/index.html') {
    const alternate = lang === 'en' ? 'vi' : 'en';
    const alternatePath = lang === 'en' ? '/vi/thue-xe/' : '/en/motorbike-rental/';
    const shell = html
      .replace(/<title>.*?<\/title>/, '<title>{{ $pageTitle }} | Vietnam Easy Rider</title>')
      .replace(/<meta name="description" content="[^"]*">/, '<meta name="description" content="{{ $pageDescription }}">')
      .replaceAll(`href="${alternatePath}" lang="${alternate}" hreflang="${alternate}"`, `href="{{ $alternateUrl }}" lang="${alternate}" hreflang="${alternate}"`)
      .replace(`hreflang="${alternate}" href="${alternatePath}"`, `hreflang="${alternate}" href="{{ $alternateUrl }}"`)
      .replace(/<main id="content" tabindex="-1">[\s\S]*?<\/main>/, '<main id="content" tabindex="-1">@yield("rental-content")</main>')
      .replaceAll(' aria-current="page"', ' data-current-section');
    await mkdir(join(views, lang), { recursive: true });
    await writeFile(join(views, lang, 'rental-shell.blade.php'), shell);
  }
  if (page === 'en/riding-lessons/index.html' || page === 'vi/day-lai-xe/index.html') {
    const alternate = lang === 'en' ? 'vi' : 'en';
    const alternatePath = lang === 'en' ? '/vi/day-lai-xe/' : '/en/riding-lessons/';
    const shell = html
      .replace(/<title>.*?<\/title>/, '<title>{{ $pageTitle }} | Vietnam Easy Rider</title>')
      .replace(/<meta name="description" content="[^"]*">/, '<meta name="description" content="{{ $pageDescription }}">')
      .replaceAll(`href="${alternatePath}" lang="${alternate}" hreflang="${alternate}"`, `href="{{ $alternateUrl }}" lang="${alternate}" hreflang="${alternate}"`)
      .replace(`hreflang="${alternate}" href="${alternatePath}"`, `hreflang="${alternate}" href="{{ $alternateUrl }}"`)
      .replace(/<main id="content" tabindex="-1">[\s\S]*?<\/main>/, '<main id="content" tabindex="-1">@yield("lesson-content")</main>')
      .replaceAll(' aria-current="page"', ' data-current-section');
    await mkdir(join(views, lang), { recursive: true });
    await writeFile(join(views, lang, 'lesson-shell.blade.php'), shell);
  }
  if (page === 'en/blog/index.html' || page === 'vi/blog/index.html') {
    const alternate = lang === 'en' ? 'vi' : 'en';
    const alternatePath = lang === 'en' ? '/vi/blog/' : '/en/blog/';
    const shell = html
      .replace(/<title>.*?<\/title>/, '<title>{{ $pageTitle }} | Vietnam Easy Rider</title>')
      .replace(/<meta name="description" content="[^"]*">/, '<meta name="description" content="{{ $pageDescription }}">')
      .replaceAll(`href="${alternatePath}" lang="${alternate}" hreflang="${alternate}"`, `href="{{ $alternateUrl }}" lang="${alternate}" hreflang="${alternate}"`)
      .replace(`hreflang="${alternate}" href="${alternatePath}"`, `hreflang="${alternate}" href="{{ $alternateUrl }}"`)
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
