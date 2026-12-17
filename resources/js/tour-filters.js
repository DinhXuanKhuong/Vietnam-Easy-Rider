const panel = document.querySelector('[data-tour-filters]');
const form = panel.querySelector('[data-tour-filters-form]');
const trigger = panel.querySelector('summary');
const sheet = document.querySelector('[data-tour-filter-sheet]');
const applyLabel = form.querySelector('[data-tour-filter-apply]');
const resultHeading = document.querySelector('#catalog-results');
const narrowScreen = matchMedia('(width < 48rem)');
const label = applyLabel.firstElementChild;
const fallbackLabel = label.textContent.trim();
const initialLabel = applyLabel.dataset.initialLabel;
label.textContent = initialLabel;

let timer;
let pending;

function focusResults() {
  if (location.hash !== '#catalog-results') return;

  resultHeading.focus({ preventScroll: true });
  resultHeading.scrollIntoView({ block: 'start' });
}

function filterUrl() {
  const url = new URL(form.action);
  const values = [...new FormData(form)].filter(([, value]) => value !== '');
  url.search = new URLSearchParams(values).toString();
  return url;
}

function updateCount() {
  clearTimeout(timer);
  pending?.abort();
  label.textContent = fallbackLabel;

  if (!form.checkValidity()) return;

  const url = filterUrl();
  url.hash = '';
  url.searchParams.set('filter_count', '1');

  const request = new AbortController();
  pending = request;
  timer = setTimeout(async () => {
    try {
      const response = await fetch(url, { signal: request.signal });
      if (!response.ok) return;
      const result = await response.json();
      if (!request.signal.aborted && typeof result.label === 'string') {
        label.textContent = result.label;
      }
    } catch {
      // Native form submission remains available if a preview cannot be loaded.
    }
  }, 250);
}

if (typeof sheet.showModal === 'function') {
  const sheetTitle = sheet.querySelector('h2');
  trigger.addEventListener('click', event => {
    if (!narrowScreen.matches) return;

    event.preventDefault();
    sheet.append(form);
    sheet.showModal();
    sheetTitle.focus();
  });
  sheet.querySelector('[data-close-filters]').addEventListener('click', () => sheet.close());
  sheet.addEventListener('close', () => {
    clearTimeout(timer);
    pending?.abort();
    form.reset();
    label.textContent = initialLabel;
    panel.append(form);
    panel.open = false;
    trigger.focus();
  });
  narrowScreen.addEventListener('change', () => {
    if (!narrowScreen.matches && sheet.open) sheet.close();
  });
}

form.addEventListener('input', updateCount);
form.addEventListener('submit', event => {
  event.preventDefault();
  clearTimeout(timer);
  pending?.abort();
  location.assign(filterUrl());
});

window.addEventListener('hashchange', focusResults);
window.addEventListener('pageshow', event => {
  if (!event.persisted) return;
  if (sheet.open) sheet.close();
  panel.open = false;
});
focusResults();
