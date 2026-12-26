/* User-selected appearance, persisted locally. No server-side profile changes. */
(() => {
  const key = 'luma-theme';
  let current = 'light';
  try {
    const stored = localStorage.getItem(key);
    if (stored === 'dark' || stored === 'light') current = stored;
    else if (window.matchMedia?.('(prefers-color-scheme: dark)').matches) current = 'dark';
  } catch (_) { /* Storage may be unavailable in private browsing. */ }
  const apply = theme => {
    document.documentElement.dataset.theme = theme;
    document.querySelectorAll('.luma-theme-toggle').forEach(button => {
      button.setAttribute('aria-label', theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');
      const icon = button.querySelector('i');
      if (icon) icon.className = theme === 'dark' ? 'fa-solid fa-sun' : 'fa-regular fa-moon';
    });
  };
  apply(current);
  const composer = document.getElementById('composer-panel');
  const composerTrigger = document.querySelector('.luma-create-trigger');
  function openComposer() {
    if (!composer || !composerTrigger) return;
    composer.hidden = false;
    composerTrigger.setAttribute('aria-expanded', 'true');
  }
  if (location.hash === '#new-post-form') openComposer();
  window.addEventListener('hashchange', () => {
    if (location.hash === '#new-post-form') openComposer();
  });
  composerTrigger?.addEventListener('click', () => {
    const opening = composer.hidden;
    composer.hidden = !opening;
    composerTrigger.setAttribute('aria-expanded', String(opening));
    if (opening) document.getElementById('post-content')?.focus();
  });
  document.addEventListener('click', event => {
    const button = event.target.closest('.luma-theme-toggle');
    if (!button) return;
    current = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    apply(current);
    try { localStorage.setItem(key, current); } catch (_) {}
  });
})();