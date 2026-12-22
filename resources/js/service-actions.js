const bar = document.querySelector('[data-service-actions]');
const header = document.querySelector('.masthead');
const footer = document.querySelector('.site-footer');
const inlineBooking = document.querySelector('[data-inline-service-booking]');
const bookingForm = inlineBooking?.form;
const inlineWhatsApp = document.querySelector('[data-inline-service-whatsapp]');
const mobile = matchMedia('(max-width: 48rem)');
const root = document.documentElement;
const viewport = window.visualViewport;
let frame;
let barHeight = 112;

function fullyVisible(element, top, bottom) {
  if (!element) return false;
  const rect = element.getBoundingClientRect();
  return rect.height > 0 && rect.top >= top && rect.bottom <= bottom;
}

function update() {
  const active = document.activeElement;
  const onBar = bar.contains(active);
  const top = header?.getBoundingClientRect().bottom ?? 0;
  const bottom = viewport ? viewport.offsetTop + viewport.height : window.innerHeight;
  const keyboard = mobile.matches && (
    active?.matches('input, textarea, select, [contenteditable]:not([contenteditable="false"])')
    || (viewport?.scale === 1 && viewport.height < window.innerHeight - 140)
  );
  const overlay = document.querySelector('dialog[open], details.mobile[open]');
  // Keep service actions available until the footer reaches the main reading area on short pages.
  const footerThreshold = mobile.matches ? top + (bottom - top) * .4 : bottom - barHeight;
  const nearFooter = footer && footer.getBoundingClientRect().top < footerThreshold;
  const focusNeedsSpace = !onBar && active?.matches(':focus-visible') && active !== document.body
    && active.getBoundingClientRect().bottom > bottom - barHeight;
  // A tour's date fields and submit button can meet the bottom edge before
  // its inline WhatsApp link scrolls into view, even on wide screens.
  const formRect = bookingForm?.getBoundingClientRect();
  const formInView = formRect && formRect.top < bottom && formRect.bottom > top;
  const hasInlineAction = formInView || fullyVisible(inlineWhatsApp, top, bottom)
    || (mobile.matches && fullyVisible(inlineBooking, top, bottom));

  bar.hidden = Boolean(overlay || keyboard || (!onBar && (nearFooter || hasInlineAction || focusNeedsSpace)));
  if (!bar.hidden) barHeight = bar.offsetHeight;
  root.style.setProperty('--service-actions-clearance', bar.hidden ? '0px' : `${barHeight + 12}px`);
}

function schedule() {
  cancelAnimationFrame(frame);
  frame = requestAnimationFrame(update);
}

window.addEventListener('scroll', schedule, { passive: true });
window.addEventListener('resize', schedule);
window.addEventListener('pageshow', schedule);
viewport?.addEventListener('resize', schedule);
viewport?.addEventListener('scroll', schedule);
mobile.addEventListener('change', schedule);
document.addEventListener('focusin', schedule);
document.addEventListener('focusout', schedule);
document.addEventListener('toggle', schedule, true);
new ResizeObserver(schedule).observe(document.querySelector('main'));
schedule();
