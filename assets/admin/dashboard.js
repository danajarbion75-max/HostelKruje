'use strict';

const modal = document.querySelector('.detail-dialog');
if (modal && typeof modal.showModal === 'function') {
  modal.removeAttribute('open');
  modal.showModal();
  modal.addEventListener('cancel', event => {
    event.preventDefault();
    window.location.assign(modal.querySelector('.dismiss').href);
  });
  modal.querySelector('form')?.addEventListener('submit', event => {
    if (event.currentTarget.dataset.submitting) {
      event.preventDefault();
      return;
    }
    event.currentTarget.dataset.submitting = 'true';
    event.currentTarget.setAttribute('aria-busy', 'true');
  });
}

const menu = document.querySelector('#menu');
if (menu) {
  const narrow = matchMedia('(max-width:900px)');
  function toggle(open) {
    document.body.classList.toggle('toggle', open === narrow.matches);
    menu.setAttribute('aria-expanded', String(open));
  }
  toggle(!narrow.matches);
  narrow.addEventListener('change', () => toggle(!narrow.matches));
  menu.onclick = () => toggle(menu.getAttribute('aria-expanded') !== 'true');
  document.addEventListener('click', e => {
    if (narrow.matches && !e.target.closest('#menu, aside') && document.body.classList.contains('toggle')) {
      e.preventDefault();
      toggle(false);
    }
  }, true);
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && narrow.matches) toggle(false);
  });
}
