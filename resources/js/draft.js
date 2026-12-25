/*
 * Keeps unsent text and pictures in this tab, so a reload or "Change name" doesn't
 * lose them. They stay on the phone, and the browser forgets them when the tab
 * closes.
 *
 * Some browsers inside other apps block this storage. The text is still in the
 * box then, so carry on without it.
 */

const DRAFT = 'draft';
const PICTURES = 'pictures';
const HIDDEN_AT = 'hidden-at';

/** The unsent text and, if sending was tried, the key that went with it. */
export function readDraft() {
    return attempt(() => JSON.parse(sessionStorage.getItem(DRAFT)));
}

export function saveDraft(draft) {
    if (!save(DRAFT, draft)) {
        // Pictures can fill up what the browser gives this tab. The words matter more.
        savePictures([]);
        save(DRAFT, draft);
    }
}

/** Unsent pictures, each as a "data:" address. */
export function readPictures() {
    return attempt(() => JSON.parse(sessionStorage.getItem(PICTURES))) ?? [];
}

export function savePictures(pictures) {
    if (!save(PICTURES, pictures)) {
        // Better none after a reload than the ones from before.
        attempt(() => sessionStorage.removeItem(PICTURES));
    }
}

export function forgetDraft() {
    attempt(() => sessionStorage.removeItem(DRAFT));
    attempt(() => sessionStorage.removeItem(PICTURES));
}

/** Remembers when "Hide from this device" or "Log out" was used in this tab. */
export function rememberHiding() {
    attempt(() => sessionStorage.setItem(HIDDEN_AT, String(Date.now())));
}

export function wasHiddenSince(moment) {
    return Number(attempt(() => sessionStorage.getItem(HIDDEN_AT))) > moment;
}

/** Returns true if there was room for it. */
function save(name, value) {
    return attempt(() => {
        sessionStorage.setItem(name, JSON.stringify(value));

        return true;
    });
}

function attempt(action) {
    try {
        return action();
    } catch {
        return null;
    }
}
