import { access, mkdir, writeFile, copyFile, cp } from 'node:fs/promises';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { copy, tours, bikes } from './content.mjs';

const root = fileURLToPath(new URL('.', import.meta.url));
const dist = join(root, 'dist');
const availablePhoto = async name => {
  try {
    await access(join(root, 'media', name + '.webp'));
    return '/media/' + name + '.webp';
  } catch (error) {
    if (error.code !== 'ENOENT') throw error;
    return null;
  }
};
const images = {
  home: ['/media/ma-pi-leng.webp'],
  tours: [await availablePhoto('da-lat'), '/media/mountain-road.webp', await availablePhoto('hai-van')],
  hire: [await availablePhoto('honda-xr150l'), await availablePhoto('honda-wave')],
  article: ['/media/mountain-road.webp'],
  about: ['/media/mountain-road.webp'],
  lessons: ['/media/ma-pi-leng.webp'],
};
const routes = {
  home: ['', ''], tours: ['tours', 'tour'], hire: ['motorbike-rental','thue-xe'],
  lessons: ['riding-lessons','day-lai-xe'], journal: ['blog','blog'], about: ['about','gioi-thieu'], contact: ['contact','lien-he'],
  article: ['blog/northern-mountain-riding-seasons', 'blog/mua-di-deo-mien-bac'],
};
for (const tour of tours) routes[tour.id] = tour.paths.map((slug, index) => routes.tours[index] + '/' + slug);
for (const bike of bikes) routes[bike.id] = routes.hire.map(segment => segment + '/' + bike.id);

const esc = value => String(value).replace(/[&<>"']/g, character => ({
  '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;',
}[character]));
const pathFor = (lang, key) => '/' + [lang, routes[key][lang === 'en' ? 0 : 1]].filter(Boolean).join('/') + '/';

async function generate(lang) {
  const t = copy[lang];
  const index = lang === 'en' ? 0 : 1;
  const alternate = lang === 'en' ? 'vi' : 'en';
  const local = key => pathFor(lang, key);
  const link = (key, text, className = '') => `<a class="${className}" href="${local(key)}">${esc(text)}</a>`;
  const photo = (url, alt = '', eager = false) => `<img src="${esc(url)}" alt="${esc(alt)}" ${eager ? 'fetchpriority="high"' : 'loading="lazy"'} decoding="async" referrerpolicy="no-referrer">`;
  const heading = (title, subtitle) => `<header class="section-intro"><h1>${esc(title)}</h1><p>${esc(subtitle)}</p></header>`;
  const navKeys = ['tours','hire','lessons','journal','about','contact'];
  const photoCard = (key, title, summary, url, action, label = '') => `<article class="card" data-card="${key}">${url ? `<div class="photo">${photo(url)}</div>` : ''}<div class="card-body"><h2>${link(key, title)}</h2>${label ? `<p class="meta">${esc(label)}</p>` : ''}<p>${esc(summary)}</p>${link(key, action, 'text-link')}</div></article>`;
  const tourCards = tours.map((tour, i) => photoCard(tour.id, tour.name[index], tour.summary[index], images.tours[i], t.details, `${tour.region[index]}, ${tour.days} ${tour.days === 1 ? t.singleDay : t.days}`)).join('');
  const services = ['tours','hire','lessons'].map(key => link(key, t[key])).join('');
  const contactLink = (key, label) => `<a class="button" href="${local('contact')}?service=${key}">${esc(label)}</a>`;
  const content = {
    home: [t.home, t.intro, `
      <section class="hero">
        ${photo(images.home[0], t.heroAlt, true)}
        <div class="hero-inner wrap"><div class="hero-copy"><h1>${esc(t.headline)}</h1><p>${esc(t.intro)}</p>${link('tours', t.explore, 'button')}</div></div>
      </section>
      <section class="wrap section"><div class="section-heading"><h2>${esc(t.featured)}</h2>${link('tours', t.allTours, 'text-link')}</div><div class="cards">${tourCards}</div></section>
      <section class="service-band"><div class="wrap section"><h2>${esc(t.services)}</h2><div class="service-list">${services}</div></div></section>
      <section class="wrap section split"><div class="photo feature-photo">${photo(images.about[0])}</div><div><h2>${esc(t.aboutTitle)}</h2><p>${esc(t.aboutIntro)}</p>${link('about',t.about,'text-link')}</div></section>
    `],
    tours: [t.tourTitle, t.tourIntro, `<section class="wrap section">${heading(t.tourTitle,t.tourIntro)}<div class="filters" data-filters hidden><label for="region">${esc(t.filter)}</label><select id="region"><option value="">${esc(t.any)}</option>${tours.map(tour => `<option value="${tour.id}">${esc(tour.region[index])}</option>`).join('')}</select><output id="tour-count" data-label="${esc(t.matches)}" aria-live="polite"></output></div><div class="cards" id="tour-results">${tourCards}</div></section>`],
    hire: [t.hireTitle, t.hireIntro, `<section class="wrap section">${heading(t.hireTitle,t.hireIntro)}<div class="cards">${bikes.map((bike,i)=>photoCard(bike.id,bike.name,bike.summary[index],images.hire[i],t.hireLink)).join('')}</div><section class="note"><h2>${esc(t.rentalNotes)}</h2><p>${esc(t.rentalText)}</p></section></section>`],
    lessons: [t.lessonTitle,t.lessonIntro,`<section class="wrap section split"><div>${heading(t.lessonTitle,t.lessonIntro)}<ul class="rule-list">${t.lessonList.map(item=>`<li>${esc(item)}</li>`).join('')}</ul>${contactLink('lessons', t.contact)}</div><div class="photo feature-photo">${photo(images.lessons[0],'',true)}</div></section>`],
    journal: [t.journalTitle,t.journalIntro,`<section class="wrap section">${heading(t.journalTitle,t.journalIntro)}<div class="cards journal-cards">${photoCard('article',t.article,t.articleIntro,images.article[0],t.read)}</div></section>`],
    article: [t.article,t.articleIntro,`<article class="wrap section article"><p>${link('journal', '← ' + t.journal,'text-link')}</p>${heading(t.article,t.articleIntro)}<div class="photo wide-photo">${photo(images.article[0],'',true)}</div>${t.sections.map(([title,body])=>`<section><h2>${esc(title)}</h2><p>${esc(body)}</p></section>`).join('')}<p>${link('tours',t.explore,'text-link')}</p></article>`],
    about: [t.aboutTitle,t.aboutIntro,`<section class="wrap section split"><div>${heading(t.aboutTitle,t.aboutIntro)}<p>${esc(t.aboutMore)}</p>${link('tours',t.explore,'button')}</div><div class="photo feature-photo">${photo(images.about[0],'',true)}</div></section>`],
    contact: [t.contactTitle,t.contactIntro,`<section class="wrap section split contact"><div>${heading(t.contactTitle,t.contactIntro)}<p>${esc(t.preview)}</p></div><form id="design-form" role="form" class="form" data-success="${esc(t.formValid)}"><fieldset disabled><label>${esc(t.service)}<select name="service"><option value="tours">${esc(t.tours)}</option><option value="hire">${esc(t.hire)}</option><option value="lessons">${esc(t.lessons)}</option></select></label><label>${esc(t.name)}<input autocomplete="name" required maxlength="120"></label><label>${esc(t.email)}<input type="email" autocomplete="email" required maxlength="254"></label><label>${esc(t.message)}<textarea rows="5" required maxlength="1200"></textarea></label><button class="button" type="submit">${esc(t.request)}</button></fieldset><p id="form-status" aria-live="polite"></p></form></section>`],
  };
  for (const [i,tour] of tours.entries()) {
    const stops = tour.stops.map(stop => stop.split('|')[index]);
    content[tour.id] = [tour.name[index], tour.summary[index], `<section class="wrap section"><p>${link('tours','← ' + t.tours,'text-link')}</p>${heading(tour.name[index],tour.summary[index])}${images.tours[i] ? `<div class="photo wide-photo">${photo(images.tours[i],'',true)}</div>` : ''}<div class="layout-detail"><section><h2>${esc(t.itinerary)}</h2><ol class="itinerary">${stops.map((stop,i)=>`<li><span class="meta">${esc(t.day)} ${i+1}</span><span>${esc(stop)}</span></li>`).join('')}</ol></section><aside class="note"><h2>${esc(t.route)}</h2><p>${stops.map(esc).join(' → ')}</p>${contactLink('tours',t.inquire)}</aside></div></section>`];
  }
  for (const [i,bike] of bikes.entries()) {
    content[bike.id] = [bike.name,bike.summary[index],`<section class="wrap section"><p>${link('hire','← ' + t.hire,'text-link')}</p><div class="${images.hire[i] ? 'split' : 'article'}">${images.hire[i] ? `<div class="photo feature-photo">${photo(images.hire[i],'',true)}</div>` : ''}<div>${heading(bike.name,bike.summary[index])}<h2>${esc(t.rentalNotes)}</h2><p>${esc(t.rentalText)}</p>${contactLink('hire',t.hireCTA)}</div></div></section>`];
  }

  const photoCredits = '<a href="/credits.html">' + esc(t.credits) + '</a>';
  for (const [key,[title,summary,body]] of Object.entries(content)) {
    const page = local(key);
    const directory = join(dist, ...page.split('/').filter(Boolean));
    const alternateLink = pathFor(alternate,key);
    const pageSection = tours.some(tour=>tour.id===key) ? 'tours' : bikes.some(bike=>bike.id===key) ? 'hire' : key === 'article' ? 'journal' : key;
    const nav = navKeys.map(item=>`<a href="${local(item)}" ${pageSection === item ? (key === item ? 'aria-current="page"' : 'data-current-section') : ''}>${esc(t[item])}</a>`).join('');
    const document = `<!doctype html>
<html lang="${lang}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><meta name="description" content="${esc(summary)}"><title>${esc(title)} | Vietnam Easy Rider</title><link rel="alternate" hreflang="${alternate}" href="${alternateLink}"><link rel="stylesheet" href="/style.css"><script src="/preview.js" defer></script></head>
<body><a class="skip" href="#content">${esc(t.skip)}</a><header class="masthead"><div class="wrap masthead-inner"><a class="wordmark" href="${local('home')}">Vietnam<br><strong>Easy Rider</strong></a><nav class="desktop" aria-label="${esc(t.menu)}">${nav}</nav><div class="language" aria-label="${esc(t.language)}"><span>${lang.toUpperCase()}</span><a href="${alternateLink}" lang="${alternate}" hreflang="${alternate}">${alternate.toUpperCase()}</a></div><details class="mobile"><summary>${esc(t.menu)}</summary><nav aria-label="${esc(t.menu)}">${nav}</nav></details></div></header><main id="content">${body}</main><footer><div class="wrap footer"><a class="wordmark" href="${local('home')}">Vietnam<br><strong>Easy Rider</strong></a><p>${esc(t.sample)} ${photoCredits}</p>${link('contact',t.contact,'text-link')}</div></footer></body></html>`;
    await mkdir(directory,{recursive:true});
    await writeFile(join(directory,'index.html'),document);
  }
}

await mkdir(dist, {recursive:true});
await Promise.all(['en','vi'].map(generate));
await cp(join(root, 'media'),join(dist,'media'),{recursive:true});
await Promise.all(['style.css','preview.js','credits.html'].map(file => copyFile(join(root,file),join(dist,file))));
await writeFile(join(dist,'index.html'),'<!doctype html><html lang="en"><meta charset="utf-8"><meta name="robots" content="noindex"><meta http-equiv="refresh" content="0; url=/en/"><title>Vietnam Easy Rider</title><a href="/en/">Vietnam Easy Rider</a></html>');
