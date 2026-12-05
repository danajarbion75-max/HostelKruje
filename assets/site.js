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

for (const link of document.querySelectorAll('[data-reveal]')) {
    link.addEventListener('click', () => {
        const details = document.getElementById(link.hash.slice(1));
        if (details instanceof HTMLDetailsElement) details.open = true;
    });
}
const linkedDetails = document.getElementById(location.hash.slice(1));
if (linkedDetails instanceof HTMLDetailsElement) linkedDetails.open = true;

const gallery = document.querySelector('.gallery-grid');
const controls = document.querySelector('.gallery-controls');
if (gallery && controls) {
    const buttons = [...controls.querySelectorAll('button')];
    const updateControls = () => {
        const maximum = gallery.scrollWidth - gallery.clientWidth;
        controls.hidden = maximum <= 1;
        buttons[0].disabled = gallery.scrollLeft <= 1;
        buttons[1].disabled = gallery.scrollLeft >= maximum - 1;
    };
    for (const button of buttons) {
        button.addEventListener('click', () => {
            const step = gallery.firstElementChild.getBoundingClientRect().width + parseFloat(getComputedStyle(gallery).columnGap);
            const behavior = matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth';
            gallery.scrollBy({ left: Number(button.dataset.gallery) * step, behavior });
        });
    }
    gallery.addEventListener('scroll', updateControls, { passive: true });
    new ResizeObserver(updateControls).observe(gallery);
    updateControls();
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
