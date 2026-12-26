/*
 * "Log out" ends the login on the server's side. This removes what the browser still has.
 */

import { forgetDraft, rememberLogOut, wasLoggedOutSince } from './draft';

const openedAt = Date.now();

document.querySelector('[data-log-out]')?.addEventListener('submit', () => {
    forgetDraft();
    rememberLogOut();
});

// The Back button can bring back a page exactly as it was left. If that was before
// logging out, ask the server for it again, and show nothing until it answers.
window.addEventListener('pageshow', (event) => {
    if (event.persisted && wasLoggedOutSince(openedAt)) {
        document.body.hidden = true;
        window.location.reload();
    }
});
