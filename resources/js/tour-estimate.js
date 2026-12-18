const estimate = document.querySelector('[data-tour-estimate]');
const form = estimate.closest('form');
const guests = form.elements.namedItem('party_size');
const date = form.elements.namedItem('start_date');
const groups = JSON.parse(estimate.dataset.groups);
const total = estimate.querySelector('[data-estimate-total]');
const formula = estimate.querySelector('[data-estimate-formula]');

function updateEstimate() {
  const selection = Object.hasOwn(groups, guests.value) ? groups[guests.value] : null;
  guests.setCustomValidity(guests.value && !selection ? estimate.dataset.invalid : '');
  total.textContent = selection?.total ?? '';
  formula.textContent = selection?.formula ?? estimate.dataset.invalid;

  for (const link of document.querySelectorAll('a[data-language-switch], .footer-lang a[hreflang]')) {
    const destination = new URL(link.href);
    if (selection) destination.searchParams.set('party_size', guests.value);
    else destination.searchParams.delete('party_size');

    if (date?.value && date.validity.valid) destination.searchParams.set('start_date', date.value);
    else destination.searchParams.delete('start_date');
    link.href = destination.pathname + destination.search + destination.hash;
  }
}

guests.addEventListener('input', updateEstimate);
date?.addEventListener('change', updateEstimate);
window.addEventListener('pageshow', updateEstimate);
