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
