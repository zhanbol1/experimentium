// Phone menu: the button opens and closes the header menu. Without JS the menu stays visible.
(() => {
  const header = document.querySelector('.chemlab-header');
  const toggle = header?.querySelector('.chemlab-header__toggle');
  if (!toggle) return;

  header.classList.add('has-menu-js');

  const setOpen = (open) => {
    header.classList.toggle('is-open', open);
    toggle.setAttribute('aria-expanded', String(open));
  };

  toggle.addEventListener('click', () => setOpen(!header.classList.contains('is-open')));

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && header.classList.contains('is-open')) {
      setOpen(false);
      toggle.focus();
    }
  });

  // Back on a wide screen the menu is always shown, so reset the phone state.
  window.matchMedia('(min-width: 901px)').addEventListener('change', (event) => {
    if (event.matches) setOpen(false);
  });
})();
