export function initializeHeroVideo() {
    const dialog = document.getElementById('hero-video-dialog');
    if (!dialog) return;
    const container = dialog.querySelector('[data-hero-video-frame]');
    const trigger = document.querySelector('[data-dialog-open="hero-video-dialog"]');
    trigger?.addEventListener('click', () => {
        const frame = document.createElement('iframe');
        frame.src = 'https://www.youtube-nocookie.com/embed/lpzEd8gpWVM?autoplay=1&rel=0';
        frame.title = 'BuildSelf promotional video';
        frame.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
        frame.allowFullscreen = true;
        frame.referrerPolicy = 'strict-origin-when-cross-origin';
        container.replaceChildren(frame);
    });
    dialog.addEventListener('close', () => container.replaceChildren());
}
