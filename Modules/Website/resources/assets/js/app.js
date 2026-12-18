import { initializeHeroVideo } from './hero-video';
import { initializeContactForm } from './contact-form';
initializeHeroVideo();
initializeContactForm();
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-promo-video]');
    if (!button) return;
    const frame = document.createElement('iframe');
    frame.src = 'https://www.youtube-nocookie.com/embed/' + button.dataset.promoVideo + '?autoplay=1&rel=0';
    frame.title = 'BuildSelf promotional video';
    frame.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
    frame.allowFullscreen = true;
    frame.referrerPolicy = 'strict-origin-when-cross-origin';
    button.replaceWith(frame);
    frame.focus();
});

document.querySelectorAll('.home-faq-item').forEach((item) => {
    const summary = item.querySelector('summary');
    item.addEventListener('toggle', () => summary.setAttribute('aria-expanded', String(item.open)));
});
