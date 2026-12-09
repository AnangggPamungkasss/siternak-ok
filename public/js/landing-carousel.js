const carousel = document.querySelector('[data-carousel]');

if (carousel) {
    const slides = [...carousel.querySelectorAll('.hero-image')];
    const controls = carousel.querySelector('.hero-controls');
    const indicators = [...controls.querySelectorAll('[data-slide]')];
    const toggle = controls.querySelector('[data-toggle]');
    const status = carousel.querySelector('[data-slide-status]');
    const motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
    const interval = 6500;
    let current = 0;
    let timer;
    let paused = motionPreference.matches;
    let hovered = false;
    let focused = false;
    let resumedOnToggle = false;

    function show(index, announce = false) {
        current = (index + slides.length) % slides.length;

        slides.forEach((slide, position) => {
            const selected = position === current;
            slide.classList.toggle('is-active', selected);
            slide.setAttribute('aria-hidden', String(!selected));

            if (selected) indicators[position].setAttribute('aria-current', 'true');
            else indicators[position].removeAttribute('aria-current');
        });

        if (announce) status.textContent = `Slide ${current + 1} dari ${slides.length}`;
    }

    function schedule() {
        window.clearTimeout(timer);
        if (paused || hovered || (focused && !resumedOnToggle) || document.hidden) return;

        timer = window.setTimeout(() => {
            show(current + 1);
            schedule();
        }, interval);
    }

    function updateToggle() {
        toggle.textContent = paused ? 'Putar' : 'Jeda';
        toggle.setAttribute('aria-label', paused ? 'Mulai putar otomatis' : 'Jeda putar otomatis');
        schedule();
    }

    controls.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button) return;

        if (button === toggle) {
            paused = !paused;
            resumedOnToggle = !paused && document.activeElement === toggle;
            if (!paused) hovered = false;
            updateToggle();
            return;
        }

        const index = button.dataset.slide ?? current + Number(button.dataset.direction);
        show(Number(index), true);
        schedule();
    });

    controls.addEventListener('keydown', event => {
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;

        event.preventDefault();
        show(current + (event.key === 'ArrowLeft' ? -1 : 1), true);
        schedule();
    });

    carousel.addEventListener('pointerenter', event => {
        hovered = event.pointerType === 'mouse';
        schedule();
    });
    carousel.addEventListener('pointerleave', () => {
        hovered = false;
        schedule();
    });
    carousel.addEventListener('focusin', () => {
        focused = true;
        schedule();
    });
    carousel.addEventListener('focusout', event => {
        focused = carousel.contains(event.relatedTarget);
        resumedOnToggle = false;
        schedule();
    });
    motionPreference.addEventListener('change', event => {
        if (event.matches) {
            paused = true;
            updateToggle();
        }
    });
    document.addEventListener('visibilitychange', schedule);

    controls.hidden = false;
    updateToggle();
}
