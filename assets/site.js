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
            const step = gallery.firstElementChild.getBoundingClientRect().width + 12;
            const behavior = matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth';
            gallery.scrollBy({ left: Number(button.dataset.gallery) * step, behavior });
        });
    }
    gallery.addEventListener('scroll', updateControls, { passive: true });
    new ResizeObserver(updateControls).observe(gallery);
    updateControls();
}

const checkIn = document.querySelector('.public-body input[name="check_in"]');
const checkOut = document.querySelector('.public-body input[name="check_out"]');
if (checkIn && checkOut) {
    checkIn.addEventListener('change', () => {
        if (!checkIn.value) return;
        const next = new Date(checkIn.value + 'T00:00:00Z');
        next.setUTCDate(next.getUTCDate() + 1);
        checkOut.min = next.toISOString().slice(0, 10);
        if (checkOut.value && checkOut.value < checkOut.min) checkOut.value = '';
    });
}
