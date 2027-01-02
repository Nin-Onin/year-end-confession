/*
 * The floor at the end of Welcome (SPEC.md, section 9). Once, when it comes into sight, a white
 * note slides under the door and a yellow one slides back. app.css moves them. Without this
 * script, the yellow one just lies there.
 */

const ENOUGH = 0.6;

const scene = document.querySelector('[data-scene]');

if (scene && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    // So nobody sees the end before the start.
    scene.classList.add('is-waiting');

    new IntersectionObserver(
        (changes, observer) => {
            if (changes.some(({ isIntersecting }) => isIntersecting)) {
                observer.disconnect();
                scene.classList.replace('is-waiting', 'is-playing');
            }
        },
        { threshold: ENOUGH },
    ).observe(scene);
}
