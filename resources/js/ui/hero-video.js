/**
 * Starts the homepage clip by itself. The tag already carries autoplay, muted and playsinline;
 * this helper makes sure the muted flags are set as properties too and asks the clip to play at
 * every point a phone may allow it: as soon as data arrives, when the hero is on screen and when
 * the page comes back into view. A phone in battery or data saver mode can still refuse autoplay,
 * so the first touch anywhere on the page tries once more. Until frames move, the poster photo shows.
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
            video.setAttribute('muted', '');
            video.playsInline = true;
            video.autoplay = true;

            const play = () => {
                if (! video.paused || document.hidden) {
                    return;
                }

                const attempt = video.play();

                if (attempt && typeof attempt.catch === 'function') {
                    attempt.catch(() => {});
                }
            };

            video.addEventListener('playing', () => video.setAttribute('data-playing', ''));

            ['loadedmetadata', 'loadeddata', 'canplay', 'canplaythrough'].forEach((type) => {
                video.addEventListener(type, play);
            });

            ['touchstart', 'touchend', 'click', 'keydown', 'scroll'].forEach((type) => {
                window.addEventListener(type, play, { once: true, passive: true });
            });

            document.addEventListener('visibilitychange', play);
            window.addEventListener('pageshow', play);

            if ('IntersectionObserver' in window) {
                new IntersectionObserver((entries) => {
                    if (entries.some((entry) => entry.isIntersecting)) {
                        play();
                    }
                }).observe(video);
            }

            if (video.readyState === 0 && video.networkState === HTMLMediaElement.NETWORK_EMPTY) {
                video.load();
            }

            play();
        },
    }));
}
