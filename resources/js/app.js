const root = document.documentElement;
try { root.dataset.theme = localStorage.getItem('vp-theme') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'); } catch { root.dataset.theme = 'light'; }
document.querySelector('[data-theme-toggle]')?.addEventListener('click', () => {
    root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
    try { localStorage.setItem('vp-theme', root.dataset.theme); } catch {}
});
document.querySelectorAll('[data-auto-submit]').forEach(el => el.addEventListener('change', () => el.form.requestSubmit()));
document.querySelectorAll('form').forEach(form => form.addEventListener('submit', event => {
    if (form.dataset.confirm && !confirm(form.dataset.confirm)) { event.preventDefault(); return; }
    const button = event.submitter;
    if (button) { button.classList.add('busy'); setTimeout(() => { button.disabled = true; }, 0); }
}));
// Un solo riquadro aperto alla volta; si chiude cliccando fuori o con Esc.
const closePops = except => document.querySelectorAll('.pop[open]').forEach(pop => { if (pop !== except) pop.open = false; });
document.addEventListener('click', event => closePops(event.target.closest('.pop')));
document.addEventListener('keydown', event => { if (event.key === 'Escape') closePops(); });
