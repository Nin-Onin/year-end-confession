/*
 * "Yes, hide them" on My confessions and "Log out" on Onin's page. The server takes away what
 * opens the confessions. This removes what the browser still has.
 */

import { forgetDraft, hasLeftSince, rememberLeaving } from './draft';

const openedAt = Date.now();

document.querySelector('[data-leave]')?.addEventListener('submit', () => {
    forgetDraft();
    rememberLeaving();
});

// The Back button can bring back a page exactly as it was left. If that was before leaving,
// ask the server for it again, and show nothing until it answers.
window.addEventListener('pageshow', (event) => {
    if (event.persisted && hasLeftSince(openedAt)) {
        document.body.hidden = true;
        window.location.reload();
    }
});
