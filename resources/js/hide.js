/*
 * "Hide from this device" removes the names and codes on the server's side, and
 * Onin's "Log out" ends the login there. This removes what the browser still has.
 */

import { forgetDraft, rememberHiding, wasHiddenSince } from './draft';

const openedAt = Date.now();

document.querySelector('[data-hide]')?.addEventListener('submit', () => {
    forgetDraft();
    rememberHiding();
});

document.querySelector('[data-log-out]')?.addEventListener('submit', rememberHiding);

// The Back button can bring back a page exactly as it was left. If that was
// before hiding or logging out, ask the server for it again, and show nothing
// until it answers.
window.addEventListener('pageshow', (event) => {
    if (event.persisted && wasHiddenSince(openedAt)) {
        document.body.hidden = true;
        window.location.reload();
    }
});
