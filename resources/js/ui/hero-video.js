/**
 * Keeps the homepage clip playing on phones. Some phones (battery saver, data saver) refuse
 * autoplay, so it tries again on the first touch and whenever the page comes back into view.
 * The clip fades in only once frames are moving; until then the photo under it shows.
 */
export function registerHeroVideo(Alpine) {
    Alpine.data('heroVideo', () => ({
        init() {
            const video = this.$el;

            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                video.removeAttribute('autoplay');
                video.preload = 'none';
                video.pause();

                return;
            }

            video.muted = true;
            video.defaultMuted = true;
            video.playsInline = true;

            const play = () => {
                const attempt = video.play();

                if (attempt && typeof attempt.catch === 'function') {
                    attempt.catch(() => {});
                }
            };

            video.addEventListener('playing', () => video.setAttribute('data-playing', ''));

            ['touchend', 'click', 'keydown'].forEach((type) => {
                window.addEventListener(type, play, { once: true, passive: true });
            });

            document.addEventListener('visibilitychange', () => {
                if (! document.hidden && video.paused) {
                    play();
                }
            });

            if (video.readyState >= 2) {
                play();
            } else {
                video.addEventListener('canplay', play, { once: true });
                play();
            }
        },
    }));
}
