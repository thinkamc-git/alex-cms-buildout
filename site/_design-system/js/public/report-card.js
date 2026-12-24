/* report-card.js — locked report cards on /reports/<client>/.
   "View report" unfolds the password form in place; submitting checks it with
   the server (lib/reports.php) and opens the report, or shows the error. */
document.querySelectorAll('.report-card').forEach((card) => {
  const form = card.querySelector('form');
  if (!form) return;

  const view     = card.querySelector('[data-unlock]');
  const foot     = card.querySelector('.report-card-foot');
  const panel    = card.querySelector('.report-card-panel');
  const spacer   = card.querySelector('.report-card-spacer');
  const password = form.elements.password;
  const error    = card.querySelector('.report-card-error');
  const eye      = card.querySelector('.report-card-eye');
  const cancel   = card.querySelector('.report-card-cancel');
  const submit   = form.querySelector('[type="submit"]');
  const FOLD_MS  = 320; // matches .report-card-fold in reports.css
  let spacerTimer;

  const showError = (text) => {
    error.textContent = text;
    card.classList.toggle('is-error', text !== '');
  };

  const setOpen = (open) => {
    // Pin the spacer while folding, so a card stretched to its row's height
    // grows downward instead of pulling its divider up.
    clearTimeout(spacerTimer);
    spacer.style.cssText = `flex:none;height:${spacer.getBoundingClientRect().height}px`;
    if (!open) spacerTimer = setTimeout(() => { spacer.style.cssText = ''; }, FOLD_MS + 40);

    card.classList.toggle('is-open', open);
    foot.inert = open;
    panel.inert = !open;
    if (!open) { form.reset(); showError(''); }
    setTimeout(() => (open ? password : view).focus({ preventScroll: true }), FOLD_MS);
  };

  view.addEventListener('click', (event) => {
    if (event.metaKey || event.ctrlKey || event.shiftKey) return; // new tab
    event.preventDefault();
    setOpen(true);
  });
  if (cancel) {
    cancel.addEventListener('click', () => setOpen(false));
    form.addEventListener('keydown', (event) => { if (event.key === 'Escape') setOpen(false); });
  }

  eye.addEventListener('click', () => {
    const show = password.type === 'password';
    password.type = show ? 'text' : 'password';
    eye.setAttribute('aria-pressed', String(show));
    eye.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    password.focus();
  });
  password.addEventListener('input', () => showError(''));

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    showError('');
    submit.disabled = true;
    submit.textContent = 'Checking…';
    let message = 'Something went wrong. Please try again.';
    try {
      const response = await fetch(form.action, {
        method: 'POST',
        headers: { Accept: 'application/json' },
        body: new FormData(form),
      });
      const result = await response.json();
      if (result.ok) { window.location.assign(form.action); return; }
      message = result.error;
    } catch { /* keep the generic message */ }
    submit.disabled = false;
    submit.textContent = 'Continue';
    showError(message);
    card.classList.remove('is-shaking');
    void card.offsetWidth; // restart the animation
    card.classList.add('is-shaking');
    password.select();
  });
});

// Coming back with the browser's Back button can restore the locked page.
window.addEventListener('pageshow', (event) => { if (event.persisted) window.location.reload(); });
