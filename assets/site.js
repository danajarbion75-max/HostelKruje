'use strict';

const heroPhotos = document.querySelector('.hero-photos');
if (heroPhotos && 'IntersectionObserver' in window) {
  const photos = heroPhotos.querySelectorAll('img');
  const motion = window.matchMedia('(prefers-reduced-motion: no-preference)');
  let inView = false;
  let current = 0;
  let timer;

  function showNextPhoto() {
    if (!photos[current].complete) return;
    for (let step = 1; step < photos.length; step++) {
      const next = (current + step) % photos.length;
      // Wait for slow photos to keep the sequence, skipping only failed loads.
      if (!photos[next].complete) return;
      if (!photos[next].naturalWidth) continue;
      photos[current].setAttribute('aria-hidden', 'true');
      photos[next].removeAttribute('aria-hidden');
      current = next;
      break;
    }
  }

  function updateMotion() {
    const running = inView && motion.matches && !document.hidden;
    heroPhotos.classList.toggle('in-view', running);
    clearInterval(timer);
    if (running) timer = setInterval(showNextPhoto, 4000);
  }

  const observer = new IntersectionObserver(([entry]) => {
    inView = entry.isIntersecting;
    updateMotion();
  });
  observer.observe(heroPhotos);
  motion.addEventListener('change', updateMotion);
  document.addEventListener('visibilitychange', updateMotion);
}

const menu = document.querySelector('.menu');
const menuOpen = () => menu.getAttribute('aria-expanded') === 'true';
menu.addEventListener('click', () => menu.setAttribute('aria-expanded', String(!menuOpen())));
document.addEventListener('click', event => {
  if (!menu.contains(event.target)) menu.setAttribute('aria-expanded', 'false');
});
document.addEventListener('keydown', event => {
  if (event.key === 'Escape' && menuOpen()) {
    menu.setAttribute('aria-expanded', 'false');
    menu.focus();
  }
});

const booking = document.querySelector('#booking');
const stay = booking.querySelector('form');
const {room, guests, check_in: arrival, check_out: departure} = stay.elements;
const estimate = stay.querySelector('.estimate');
const day = 86400000;

function updateStay() {
  // HTML date controls represent calendar days in UTC, regardless of local daylight saving.
  const start = arrival.value && arrival.validity.valid ? arrival.valueAsNumber : Date.parse(arrival.min);
  const earliestEnd = start + day;
  departure.min = new Date(earliestEnd).toISOString().slice(0, 10);
  if (departure.valueAsNumber < earliestEnd) departure.value = '';

  const {rate, unit} = room.selectedOptions[0].dataset;
  const nights = (departure.valueAsNumber - arrival.valueAsNumber) / day;
  const total = rate * nights * (unit === 'bed' ? guests.value : 1);
  estimate.textContent = '€' + rate + ' per ' + unit + ' per night';
  if (nights > 0 && arrival.validity.valid && departure.validity.valid) {
    estimate.textContent += ' · ' + nights + (nights === 1 ? ' night' : ' nights') + ' · €' + total + ' total';
  }
}

function updateRoom() {
  const capacity = Number(room.selectedOptions[0].dataset.capacity);
  const count = Math.min(Number(guests.value) || 1, capacity);
  guests.replaceChildren();
  for (let i = 1; i <= capacity; i++) guests.add(new Option(i, i));
  guests.value = count;
  updateStay();
}
room.addEventListener('change', updateRoom);
for (const field of [arrival, departure, guests]) field.addEventListener('input', updateStay);

function clearFeedback(dialog) {
  dialog.querySelector('[role="status"]').textContent = '';
  dialog.querySelector('[role="alert"]').textContent = '';
  dialog.querySelector('.fallback').hidden = true;
}

function openDialog(dialog) {
  const form = dialog.querySelector('form');
  if (form && form.getAttribute('aria-busy') !== 'true') {
    form.hidden = false;
    clearFeedback(dialog);
  }
  if (menuOpen()) menu.focus();
  dialog.showModal();
  dialog.scrollTop = 0;
}

for (const button of document.querySelectorAll('[data-book]')) {
  button.addEventListener('click', () => {
    if (button.dataset.book) room.value = button.dataset.book;
    updateRoom();
    openDialog(booking);
  });
}
for (const button of document.querySelectorAll('[data-contact]')) {
  button.addEventListener('click', () => openDialog(document.querySelector('#contact')));
}
document.querySelector('[data-privacy]').addEventListener('click', () => openDialog(document.querySelector('#privacy')));
for (const dialog of document.querySelectorAll('dialog')) {
  dialog.querySelector('.close').addEventListener('click', () => dialog.close());
  dialog.addEventListener('click', event => {
    if (event.target !== dialog) return;
    const {top, right, bottom, left} = dialog.getBoundingClientRect();
    if (event.clientX < left || event.clientX > right || event.clientY < top || event.clientY > bottom) dialog.close();
  });
}

function emailFallback(dialog, data) {
  const link = dialog.querySelector('.fallback');
  const subject = dialog === booking ? 'Availability request' : 'Contact Hostel Krujë';
  const details = dialog === booking
    ? [room.querySelector('option[value="' + data.get('room') + '"]').text, 'Guests: ' + data.get('guests'),
       'Check-in: ' + data.get('check_in'), 'Check-out: ' + data.get('check_out')].join('\n')
    : data.get('message');
  const body = [data.get('name'), data.get('email'), '', details].join('\n');
  link.href = link.href.split('?')[0] + '?subject=' + encodeURIComponent(subject) + '&body=' + encodeURIComponent(body);
  link.hidden = false;
}

async function sendRequest(event) {
  event.preventDefault();
  const form = event.currentTarget;
  const dialog = form.closest('dialog');
  const button = form.querySelector('[type="submit"]');
  if (button.disabled) return;

  const data = new FormData(form);
  const label = button.firstChild;
  const original = label.textContent;
  label.textContent = 'Sending… ';
  button.disabled = true;
  form.setAttribute('aria-busy', 'true');
  clearFeedback(dialog);
  try {
    const response = await fetch(form.action, {method: 'POST', body: data});
    const result = await response.json();
    if (response.ok && result.ok) {
      form.hidden = true;
      form.reset();
      dialog.querySelector('[role="status"]').textContent = result.message;
    } else {
      dialog.querySelector('[role="alert"]').textContent = result.message;
      if (response.status >= 500) emailFallback(dialog, data);
    }
  } catch {
    dialog.querySelector('[role="alert"]').textContent = 'We couldn’t verify delivery. Please check your connection or email us directly.';
    emailFallback(dialog, data);
  } finally {
    button.disabled = false;
    label.textContent = original;
    form.removeAttribute('aria-busy');
    if (dialog.open) dialog.querySelector('.feedback').focus();
  }
}
for (const form of document.querySelectorAll('dialog form')) form.addEventListener('submit', sendRequest);
