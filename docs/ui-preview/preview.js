const filters = document.querySelector('[data-filters]');
if (filters) {
  const destination = filters.querySelector('#region');
  const duration = filters.querySelector('#duration');
  const status = filters.querySelector('output');
  const empty = document.querySelector('#tour-empty');
  const cards = [...document.querySelectorAll('#tour-results [data-duration]')];
  const update = () => {
    for (const card of cards) {
      const matchesDestination = !destination.value || card.firstElementChild.dataset.card === destination.value;
      const matchesDuration = !duration.value || card.dataset.duration === duration.value;
      card.hidden = !matchesDestination || !matchesDuration;
    }
    const count = cards.filter(card => !card.hidden).length;
    status.textContent = status.dataset.label + ': ' + count;
    empty.hidden = count > 0;
  };
  filters.addEventListener('change', update);
  update();
  filters.hidden = false;
}

const mobileMenu = document.querySelector('details.mobile');
if (mobileMenu) {
  const summary = mobileMenu.querySelector('summary');
  mobileMenu.addEventListener('keydown', event => {
    if (event.key === 'Escape' && mobileMenu.open) {
      event.preventDefault();
      mobileMenu.open = false;
      summary.focus();
    }
  });
  mobileMenu.addEventListener('focusout', event => {
    if (event.relatedTarget && !mobileMenu.contains(event.relatedTarget)) mobileMenu.open = false;
  });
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
