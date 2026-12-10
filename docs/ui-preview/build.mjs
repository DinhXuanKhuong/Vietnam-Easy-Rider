import { mkdir, rm, writeFile, copyFile, cp } from 'node:fs/promises';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { copy, bikes } from './content.mjs';
import { start, tours, tourContacts, tourName } from './tours.mjs';

const root = fileURLToPath(new URL('.', import.meta.url));
const dist = join(root, 'dist');
const media = name => '/media/' + name + '.webp';
const images = {
  home: media('vintage-easy-rider-hero'),
  mobileHome: media('vintage-easy-rider-hero'),
  hire: [media('honda-crf300l'), media('honda-air-blade')],
  article: media('highland-waterfall'),
  about: media('riders-at-overlook'),
  lessons: media('scooter-on-road'),
};
const routes = {
  home: ['', ''], tours: ['tours', 'tour'], hire: ['motorbike-rental','thue-xe'],
  lessons: ['riding-lessons','day-lai-xe'], journal: ['blog','blog'], about: ['about','gioi-thieu'], contact: ['contact','lien-he'],
  article: ['blog/planning-a-buon-ma-thuot-ride', 'blog/chuan-bi-chuyen-di-buon-ma-thuot'],
};
for (const tour of tours) {
  routes[tour.id] = [`tours/buon-ma-thuot-${tour.loop ? tour.id : 'to-' + tour.id}`, `tour/buon-ma-thuot-${tour.loop ? 'ngoai-o' : 'di-' + tour.id}`];
}
for (const bike of bikes) routes[bike.id] = routes.hire.map(segment => segment + '/' + bike.id);

const esc = value => String(value).replace(/[&<>"']/g, character => ({
  '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;',
}[character]));
const pathFor = (lang, key) => '/' + [lang, routes[key][lang === 'en' ? 0 : 1]].filter(Boolean).join('/') + '/';

async function generate(lang) {
  const t = copy[lang];
  const index = lang === 'en' ? 0 : 1;
  const alternate = lang === 'en' ? 'vi' : 'en';
  const priceFormat = new Intl.NumberFormat(lang === 'en' ? 'en-US' : 'vi-VN', {
    style: 'currency',
    currency: lang === 'en' ? 'USD' : 'VND',
    currencyDisplay: lang === 'en' ? 'code' : 'symbol',
    maximumFractionDigits: 0,
  });
  const local = key => pathFor(lang, key);
  const link = (key, text, className = '') => `<a class="${className}" href="${local(key)}">${esc(text)}</a>`;
  const photo = (url, alt = '', eager = false) => `<img src="${esc(url)}" alt="${esc(alt)}" ${eager ? 'fetchpriority="high"' : 'loading="lazy"'} decoding="async" referrerpolicy="no-referrer">`;
  const heading = (title, subtitle) => `<header class="section-intro"><h1>${esc(title)}</h1><p>${esc(subtitle)}</p></header>`;
  const brand = `<a class="wordmark" href="${local('home')}"><img class="brand-logo" src="/media/vietnam-easy-rider-logo.png" alt="Vietnam Easy Rider" width="211" height="87"></a>`;
  const navKeys = ['about','tours','hire','lessons','journal','contact'];
  const photoCard = (key, title, summary, url, action, label = '') => `<article class="card${bikes.some(bike => bike.id === key) ? ' rental-card' : ''}" data-card="${key}">${url ? `<div class="photo">${photo(url)}</div>` : ''}<div class="card-body"><h2>${link(key, title)}</h2>${label ? `<p class="meta">${esc(label)}</p>` : ''}<p>${esc(summary)}</p>${link(key, action, 'text-link')}</div></article>`;
  const days = tour => `${tour.legs.length} ${tour.legs.length === 1 ? t.singleDay : t.days}`;
  const duration = tour => tour.nights
    ? `${days(tour)}, ${tour.nights} ${tour.nights === 1 ? t.night : t.nights}`
    : days(tour);
  const card = tour => photoCard(tour.id, tourName(tour, index), tour.summary[index], media(tour.image), t.details, duration(tour));
  const tourCards = tours.map(tour => `<div data-duration="${tour.legs.length}">${card(tour)}</div>`).join('');
  const destinationLinks = tours.map(tour => link(tour.id, tour.destination[index])).join('');
  const services = ['tours','hire','lessons'].map(key => link(key, t[key])).join('');
  const contactLink = (key, label, tour) => {
    const params = new URLSearchParams({ service: key });
    if (tour) params.set('tour', tour.id);
    return `<a class="button" href="${local('contact')}?${esc(params)}">${esc(label)}</a>`;
  };
  const contactRows = [
    ['Mobile', tourContacts.display, tourContacts.mobile],
    ['WhatsApp', tourContacts.display, tourContacts.whatsapp],
    ['Zalo', tourContacts.display, tourContacts.zalo],
    ['WeChat', tourContacts.display],
    ['Instagram', '@vietnam_dalat_easyrider', tourContacts.instagram],
  ];
  const channels = `<ul class="contact-channels">${contactRows.map(([name, text, url]) =>
    `<li><span>${esc(name)}</span> ${url ? `<a href="${esc(url)}">${esc(text)}</a>` : `<span>${esc(text)}</span>`}</li>`
  ).join('')}</ul>`;
  const content = {
    home: [t.home, t.intro, `
      <section class="hero">
        <picture><source media="(max-width: 38rem)" srcset="${images.mobileHome}">${photo(images.home, t.heroAlt, true)}</picture>
        <div class="hero-inner wrap"><div class="hero-copy"><h1>${esc(t.headline)}</h1><p>${esc(t.intro)}</p>${link('tours', t.explore, 'button')}</div></div>
      </section>
      <section class="wrap section"><div class="section-heading"><h2>${esc(t.featured)}</h2>${link('tours', t.allTours, 'text-link')}</div><nav class="destination-links" aria-label="${esc(t.filter)}">${destinationLinks}</nav><div class="cards">${tours.slice(0, 3).map(card).join('')}</div></section>
      <section class="service-band"><div class="wrap section"><h2>${esc(t.services)}</h2><div class="service-list">${services}</div></div></section>
      <section class="wrap section split"><div class="photo feature-photo">${photo(images.about)}</div><div><h2>${esc(t.aboutTitle)}</h2><p>${esc(t.aboutIntro)}</p>${link('about',t.about,'text-link')}</div></section>
    `],
    tours: [t.tourTitle, t.tourIntro, `<section class="wrap section">${heading(t.tourTitle,t.tourIntro)}<div class="filters" data-filters hidden><label for="region">${esc(t.filter)}</label><select id="region"><option value="">${esc(t.any)}</option>${tours.map(tour => `<option value="${tour.id}">${esc(tour.destination[index])}</option>`).join('')}</select><label for="duration">${esc(t.duration)}</label><select id="duration"><option value="">${esc(t.anyDuration)}</option>${[1, 2, 3, 4].map(count => `<option value="${count}">${count} ${esc(count === 1 ? t.singleDay : t.days)}</option>`).join('')}</select><output id="tour-count" data-label="${esc(t.matches)}" aria-live="polite"></output></div><div class="cards" id="tour-results">${tourCards}</div><p id="tour-empty" hidden>${esc(t.empty)}</p></section>`],
    hire: [t.hireTitle, t.hireIntro, `<section class="wrap section">${heading(t.hireTitle,t.hireIntro)}<div class="cards">${bikes.map((bike,i)=>photoCard(bike.id,bike.name,bike.summary[index],images.hire[i],t.hireLink)).join('')}</div><section class="note"><h2>${esc(t.rentalNotes)}</h2><p>${esc(t.rentalText)}</p></section></section>`],
    lessons: [t.lessonTitle, t.lessonIntro,`<section class="wrap section split"><div>${heading(t.lessonTitle,t.lessonIntro)}<ul class="rule-list">${t.lessonList.map(item=>`<li>${esc(item)}</li>`).join('')}</ul>${contactLink('lessons', t.contact)}</div><div class="photo feature-photo">${photo(images.lessons,'',true)}</div></section>`],
    journal: [t.journalTitle,t.journalIntro,`<section class="wrap section">${heading(t.journalTitle,t.journalIntro)}<div class="cards journal-cards">${photoCard('article',t.article,t.articleIntro,images.article,t.read)}</div></section>`],
    article: [t.article,t.articleIntro,`<article class="wrap section article"><p>${link('journal', '← ' + t.journal,'text-link')}</p>${heading(t.article,t.articleIntro)}<div class="photo wide-photo">${photo(images.article,'',true)}</div>${t.sections.map(([title,body])=>`<section><h2>${esc(title)}</h2><p>${esc(body)}</p></section>`).join('')}<p>${link('tours',t.explore,'text-link')}</p></article>`],
    about: [t.aboutTitle,t.aboutIntro,`<section class="wrap section split"><div>${heading(t.aboutTitle,t.aboutIntro)}<p>${esc(t.aboutMore)}</p>${link('tours',t.explore,'button')}</div><div class="photo feature-photo">${photo(images.about,'',true)}</div></section>`],
    contact: [t.contactTitle,t.contactIntro,`<section class="wrap section split contact"><div>${heading(t.contactTitle,t.contactIntro)}<p>${esc(t.preview)}</p><h2>${esc(t.channels)}</h2>${channels}</div><form id="design-form" role="form" class="form" data-success="${esc(t.formValid)}"><fieldset disabled><label>${esc(t.service)}<select name="service"><option value="tours">${esc(t.tours)}</option><option value="hire">${esc(t.hire)}</option><option value="lessons">${esc(t.lessons)}</option></select></label><label>${esc(t.name)}<input autocomplete="name" required maxlength="120"></label><label>${esc(t.email)}<input type="email" autocomplete="email" required maxlength="254"></label><label>${esc(t.message)}<textarea rows="5" required maxlength="1200"></textarea></label><button class="button" type="submit">${esc(t.request)}</button></fieldset><p id="form-status" aria-live="polite"></p></form></section>`],
  };
  for (const tour of tours) {
    const title = tourName(tour, index);
    const route = tour.legs.map(([stage]) => stage[index]);
    const related = tours.filter(item => item !== tour).slice(0, 3);
    const highlights = tour.highlights
      ? `<section class="tour-highlights"><h2>${esc(t.highlights)}</h2><ul class="rule-list">${tour.highlights.map(point => `<li>${esc(point[index])}</li>`).join('')}</ul></section>`
      : '';
    const booking = tour.booking;
    const priceFact = booking
      ? `<span>${esc(t.tourPrice)} <strong>${esc(priceFormat.format(booking.prices[lang]).replace(/\u00a0/g, ' '))} ${esc(t.perPerson)}</strong></span>`
      : '';
    const bookingTerms = booking ? `
      <div class="tour-booking">
        <h3>${esc(t.included)}</h3>
        <ul class="rule-list">${booking.included.map(item => `<li>${esc(item[index])}</li>`).join('')}</ul>
        <h3>${esc(t.changes)}</h3>
        <p>${esc(t.changeNotice(booking.changeNoticeDays))}</p>
        <p>${esc(t.paymentTerms)}</p>
      </div>` : '';
    const whatsapp = tourContacts.whatsapp + '?' + new URLSearchParams({text: title});
    content[tour.id] = [title, tour.summary[index], `<section class="wrap section"><p>${link('tours','← ' + t.tours,'text-link')}</p>${heading(title,tour.summary[index])}<div class="route-facts"><span>${esc(t.starts)} <strong>${esc(start[index])}</strong></span><span>${esc(t.duration)} <strong>${esc(duration(tour))}</strong></span>${priceFact}</div><div class="photo wide-photo">${photo(media(tour.image),'',true)}</div>${highlights}<div class="layout-detail"><section><h2>${esc(t.itinerary)}</h2><ol class="itinerary">${tour.legs.map(([stage, notes],i)=>`<li><span class="meta">${esc(t.day)} ${i+1}</span><div><strong>${esc(stage[index])}</strong><p>${esc(notes[index])}</p></div></li>`).join('')}</ol></section><aside class="note"><h2>${esc(t.route)}</h2><ul class="rule-list">${route.map(stage => `<li>${esc(stage)}</li>`).join('')}</ul><p class="route-note">${esc(booking ? t.routeConfirmation : t.suggested)}</p>${bookingTerms}<div class="trip-actions">${contactLink('tours',t.inquire,tour)} <a class="text-link" href="${esc(whatsapp)}">${esc(t.requestByWhatsApp)}</a></div></aside></div></section><section class="wrap section related"><h2>${esc(t.related)}</h2><div class="cards">${related.map(card).join('')}</div></section>`];
  }
  for (const [i,bike] of bikes.entries()) {
    content[bike.id] = [bike.name,bike.summary[index],`<section class="wrap section"><p>${link('hire','← ' + t.hire,'text-link')}</p><div class="${images.hire[i] ? 'split' : 'article'}">${images.hire[i] ? `<div class="photo feature-photo bike-photo">${photo(images.hire[i],'',true)}</div>` : ''}<div>${heading(bike.name,bike.summary[index])}<h2>${esc(t.rentalNotes)}</h2><p>${esc(t.rentalText)}</p>${contactLink('hire',t.hireCTA)}</div></div></section>`];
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
<body><a class="skip" href="#content">${esc(t.skip)}</a><header class="masthead"><div class="wrap masthead-inner">${brand}<nav class="desktop" aria-label="${esc(t.menu)}">${nav}</nav><div class="language" aria-label="${esc(t.language)}"><span>${lang.toUpperCase()}</span><a data-language-switch href="${alternateLink}" lang="${alternate}" hreflang="${alternate}" aria-label="${alternate === 'en' ? 'English' : 'Tiếng Việt'}">${alternate.toUpperCase()}</a></div><details class="mobile"><summary>${esc(t.menu)}</summary><nav aria-label="${esc(t.menu)}">${nav}</nav></details></div></header><main id="content" tabindex="-1">${body}</main><footer><div class="wrap footer">${brand}<div class="footer-summary"><p>${esc(t.intro)}</p><p>${photoCredits}</p></div><div class="footer-channels"><h2>${esc(t.channels)}</h2>${channels}</div></div></footer></body></html>`;
    await mkdir(directory,{recursive:true});
    await writeFile(join(directory,'index.html'),document);
  }
}

await rm(dist, {recursive:true, force:true});
await mkdir(dist, {recursive:true});
await Promise.all(['en','vi'].map(generate));
await cp(join(root, 'media'),join(dist,'media'),{recursive:true});
await Promise.all(['style.css','preview.js','credits.html'].map(file => copyFile(join(root,file),join(dist,file))));
await writeFile(join(dist,'index.html'),'<!doctype html><html lang="en"><meta charset="utf-8"><meta name="robots" content="noindex"><meta http-equiv="refresh" content="0; url=/en/"><title>Vietnam Easy Rider</title><a href="/en/">Vietnam Easy Rider</a></html>');
