/*
 * Keeps unsent text in this tab, so a reload or "Change name" doesn't lose it.
 * It stays on the phone, and the browser forgets it when the tab closes.
 *
 * Some browsers inside other apps block this storage. The text is still in the
 * box then, so carry on without it.
 */

const DRAFT = 'draft';
const HIDDEN_AT = 'hidden-at';

/** The unsent text and, if sending was tried, the key that went with it. */
export function readDraft() {
    return attempt(() => JSON.parse(sessionStorage.getItem(DRAFT)));
}

export function saveDraft(draft) {
    attempt(() => sessionStorage.setItem(DRAFT, JSON.stringify(draft)));
}

export function forgetDraft() {
    attempt(() => sessionStorage.removeItem(DRAFT));
}

/** Remembers when "Hide from this device" or "Log out" was used in this tab. */
export function rememberHiding() {
    attempt(() => sessionStorage.setItem(HIDDEN_AT, String(Date.now())));
}

export function wasHiddenSince(moment) {
    return Number(attempt(() => sessionStorage.getItem(HIDDEN_AT))) > moment;
}

function attempt(action) {
    try {
        return action();
    } catch {
        return null;
    }
}
