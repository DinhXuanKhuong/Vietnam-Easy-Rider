const filters = document.querySelector('[data-filters]');
if (filters) {
  const region = filters.querySelector('select');
  const status = filters.querySelector('output');
  const cards = [...document.querySelectorAll('#tour-results [data-card]')];
  const update = () => {
    for (const card of cards) {
      card.hidden = Boolean(region.value) && card.dataset.card !== region.value;
    }
    status.textContent = status.dataset.label + ' · ' + cards.filter(card => !card.hidden).length;
  };
  region.addEventListener('change', update);
  update();
  filters.hidden = false;
}

const form = document.querySelector('#design-form');
if (form) {
  form.addEventListener('submit', event => {
    event.preventDefault();
    document.querySelector('#form-status').textContent = form.dataset.success;
  });
  const service = new URLSearchParams(location.search).get('service');
  if (['tours', 'hire', 'lessons'].includes(service)) {
    form.elements.service.value = service;
  }
  form.querySelector('fieldset').disabled = false;
}
