const menu = document.querySelector('.menu-toggle');
const nav = document.querySelector('#public-nav');
if (menu && nav) {
    document.documentElement.classList.add('has-menu');
    const closeMenu = () => menu.setAttribute('aria-expanded', 'false');
    menu.addEventListener('click', () => {
        menu.setAttribute('aria-expanded', String(menu.getAttribute('aria-expanded') !== 'true'));
    });
    nav.addEventListener('click', (event) => {
        if (event.target.closest('a')) closeMenu();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu.getAttribute('aria-expanded') === 'true') {
            closeMenu();
            menu.focus();
        }
    });
}

const carousel = document.querySelector('[data-carousel]');
const carouselControls = carousel?.querySelector('[data-carousel-controls]');
if (carouselControls) {
    const slides = [...carousel.querySelectorAll('[data-slide]')];
    const counter = carouselControls.querySelector('[data-current]');
    let current = 0;
    function showSlide(index) {
        current = (index + slides.length) % slides.length;
        slides.forEach((slide, position) => {
            const active = position === current;
            slide.classList.toggle('is-active', active);
            slide.setAttribute('aria-hidden', String(!active));
        });
        counter.textContent = String(current + 1).padStart(2, '0');
    }
    for (const button of carouselControls.querySelectorAll('[data-step]')) {
        button.addEventListener('click', () => showSlide(current + Number(button.dataset.step)));
    }
    carouselControls.hidden = false;
}

const gallery = [...document.querySelectorAll('[data-gallery-item]')];
const galleryDialog = document.querySelector('.gallery-dialog');
if (galleryDialog && typeof galleryDialog.showModal === 'function') {
    const image = galleryDialog.querySelector('img');
    const caption = galleryDialog.querySelector('figcaption');
    let current = 0;
    let opener;
    function showPhoto(index) {
        current = (index + gallery.length) % gallery.length;
        const thumbnail = gallery[current].querySelector('img');
        image.src = gallery[current].href;
        image.alt = thumbnail.alt;
        caption.textContent = thumbnail.alt;
    }
    for (const link of document.querySelectorAll('[data-gallery-item], .life-photos a[href="#rooftop"]')) {
        const index = gallery.indexOf(link.hash === '#rooftop' ? document.querySelector('#rooftop') : link);
        if (index < 0) continue;
        link.addEventListener('click', (event) => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            opener = link;
            showPhoto(index);
            galleryDialog.showModal();
        });
    }
    for (const button of galleryDialog.querySelectorAll('[data-gallery-step]')) {
        button.hidden = gallery.length < 2;
        button.addEventListener('click', () => showPhoto(current + Number(button.dataset.galleryStep)));
    }
    galleryDialog.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
            event.preventDefault();
            showPhoto(current + (event.key === 'ArrowLeft' ? -1 : 1));
        }
    });
    galleryDialog.addEventListener('close', () => opener?.focus());
}

for (const form of document.querySelectorAll('.public-body form')) {
    const checkIn = form.querySelector('input[name="check_in"]');
    const checkOut = form.querySelector('input[name="check_out"]');
    if (!checkIn || !checkOut) continue;
    const initialMinimum = checkOut.min;
    const updateMinimum = (clearInvalid = false) => {
        checkOut.min = initialMinimum;
        if (!checkIn.value) return;
        const next = new Date(checkIn.value + 'T00:00:00Z');
        next.setUTCDate(next.getUTCDate() + 1);
        const minimum = next.toISOString().slice(0, 10);
        checkOut.min = minimum > initialMinimum ? minimum : initialMinimum;
        if (clearInvalid && checkOut.value && checkOut.value < checkOut.min) checkOut.value = '';
    };
    checkIn.addEventListener('change', () => updateMinimum(true));
    updateMinimum();
}
