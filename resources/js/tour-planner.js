const form = document.querySelector('[data-tour-planner]');

if (form) {
  const panels = [...form.querySelectorAll('[data-planner-step]')];
  const progress = form.querySelector('[data-planner-progress]');
  const status = form.querySelector('[data-step-status]');
  const back = form.querySelector('[data-planner-back]');
  const next = form.querySelector('[data-planner-next]');
  const submit = form.querySelector('[data-planner-submit]');
  const summary = form.querySelector('[data-planner-summary]');
  const other = form.querySelector('[data-planner-other]');
  const otherInput = form.elements.namedItem('planner_other');
  const email = form.elements.namedItem('email');
  const phone = form.elements.namedItem('phone');
  const submitLabel = submit.textContent;
  let step = 0;
  let sending = false;

  function selected(name) {
    return form.querySelector(`input[name="${name}"]:checked`);
  }

  function syncDestination() {
    const useOther = selected('planner_destination')?.value === 'other';
    other.hidden = !useOther;
    otherInput.required = useOther;
    otherInput.disabled = !useOther;
  }

  function updateSummary() {
    const destination = selected('planner_destination');
    const duration = selected('planner_duration');
    const interests = [...form.querySelectorAll('input[name="planner_interests[]"]:checked')];
    const label = (input) => input?.nextElementSibling.textContent ?? '';
    summary.querySelector('[data-summary="destination"]').textContent = destination?.value === 'other' ? otherInput.value : label(destination);
    summary.querySelector('[data-summary="duration"]').textContent = label(duration);
    summary.querySelector('[data-summary="interests"]').textContent = interests.map(label).join(', ');
    summary.querySelector('[data-interest-summary]').hidden = interests.length === 0;
  }

  function show(index, focus = true) {
    step = index;
    panels.forEach((panel, number) => panel.hidden = number !== step);
    [...progress.children].forEach((item, number) => {
      if (number === step) item.setAttribute('aria-current', 'step');
      else item.removeAttribute('aria-current');
    });
    status.textContent = status.dataset.template.replace(':step', String(index + 1));
    back.hidden = index === 0;
    next.hidden = index === panels.length - 1;
    submit.hidden = !next.hidden;
    if (index === panels.length - 1) updateSummary();
    if (focus) panels[index].querySelector('legend').focus();
  }

  function invalidIn(panel) {
    email.setCustomValidity(!phone.value.trim() && !email.value.trim() ? form.dataset.contactHint : '');
    return [...panel.querySelectorAll('input, select, textarea')].find(control => control.willValidate && !control.validity.valid);
  }

  form.addEventListener('input', syncDestination);
  back.addEventListener('click', () => show(step - 1));
  next.addEventListener('click', () => {
    const invalid = invalidIn(panels[step]);
    if (invalid) invalid.reportValidity();
    else show(step + 1);
  });
  form.addEventListener('submit', (event) => {
    if (sending || step < panels.length - 1) {
      event.preventDefault();
      if (!sending) next.click();
      return;
    }

    for (const [index, panel] of panels.entries()) {
      const invalid = invalidIn(panel);
      if (invalid) {
        event.preventDefault();
        show(index);
        invalid.reportValidity();
        return;
      }
    }

    sending = true;
    submit.disabled = true;
    submit.textContent = form.dataset.submitting;
  });
  window.addEventListener('pageshow', () => {
    sending = false;
    submit.disabled = false;
    submit.textContent = submitLabel;
    syncDestination();
    if (step === panels.length - 1) updateSummary();
  });

  form.noValidate = true;
  progress.hidden = false;
  summary.hidden = false;
  syncDestination();
  show(Number(form.dataset.start) - 1, false);
}
