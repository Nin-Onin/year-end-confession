/*
 * On Onin's page, a long confession shows three lines and "Read all". Without this
 * script, every confession shows in full.
 */

const THREE_LINES = 'line-clamp-3';
const folded = new Set(document.querySelectorAll('[data-fold]'));

for (const text of folded) {
    const button = text.nextElementSibling;

    button.addEventListener('click', () => {
        folded.delete(text);
        text.classList.remove(THREE_LINES);
        button.hidden = true;
        // The button is gone, so move the keyboard to the text that just opened.
        text.focus({ preventScroll: true });
    });
}

function fold() {
    for (const text of folded) {
        text.classList.add(THREE_LINES);
        text.nextElementSibling.hidden = text.scrollHeight <= text.clientHeight;
    }
}

fold();
// Turning the phone changes how much fits in three lines, and so does the site's own
// font when it arrives after the page.
window.addEventListener('resize', fold);
document.fonts.addEventListener('loadingdone', fold);
