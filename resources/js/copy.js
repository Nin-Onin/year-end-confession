/*
 * The "Copy link" buttons: on Onin's page, and in the browsers inside other apps.
 */

for (const button of document.querySelectorAll('[data-copy]')) {
    const label = button.querySelector('span');
    const usual = label.textContent;
    let timer;

    button.hidden = false;
    button.addEventListener('click', async () => {
        if (await copy(button.dataset.copy)) {
            label.textContent = 'Copied';
            clearTimeout(timer);
            timer = setTimeout(() => (label.textContent = usual), 2000);
        }

        button.focus();
    });
}

async function copy(text) {
    try {
        await navigator.clipboard.writeText(text);

        return true;
    } catch {
        // Browsers offer the clipboard only over https and on localhost. On a phone
        // that opens the site over Wi-Fi, copy the older way.
        return copyFromBox(text);
    }
}

function copyFromBox(text) {
    const box = document.createElement('textarea');

    box.value = text;
    box.readOnly = true;
    // Out of sight, and at least 16 px so iPhones don't zoom in on it.
    Object.assign(box.style, { position: 'fixed', top: '0', left: '0', opacity: '0', fontSize: '16px' });
    document.body.append(box);
    box.select();
    box.setSelectionRange(0, text.length);

    try {
        return document.execCommand('copy');
    } catch {
        return false;
    } finally {
        box.remove();
    }
}
