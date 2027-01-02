/*
 * Keeps unsent text in this tab, so a reload or "Change name" doesn't lose it. It stays on
 * the phone, and the browser forgets it when the tab closes.
 *
 * Some browsers inside other apps block this storage. The text is still in the
 * box then, so carry on without it.
 */

const DRAFT = 'draft';
const LEFT_AT = 'left-at';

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

/** Remembers when "Yes, hide them" or "Log out" was used in this tab. */
export function rememberLeaving() {
    attempt(() => sessionStorage.setItem(LEFT_AT, String(Date.now())));
}

export function hasLeftSince(moment) {
    return Number(attempt(() => sessionStorage.getItem(LEFT_AT))) > moment;
}

function attempt(action) {
    try {
        return action();
    } catch {
        return null;
    }
}
