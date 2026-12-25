/*
 * "Hide from this device" removes the names and codes on the server's side. This
 * removes what the browser itself still has.
 */

import { forgetDraft, rememberHiding, wasHiddenSince } from './draft';

const openedAt = Date.now();

document.querySelector('[data-hide]')?.addEventListener('submit', () => {
    forgetDraft();
    rememberHiding();
});

// The Back button can bring back a page exactly as it was left. If that was
// before hiding, ask the server for it again.
window.addEventListener('pageshow', (event) => {
    if (event.persisted && wasHiddenSince(openedAt)) {
        window.location.reload();
    }
});
