/*
 * Pictures on the Write page.
 *
 * Each picture is made smaller right here, so it sends quickly on mobile data and
 * fits in the copy that survives a reload. Drawing it again also leaves out what a
 * photo file hides, such as where it was taken.
 */

import { readPictures, savePictures } from './draft';

// Four of these fit in what a browser stores for one tab.
const ENOUGH_BYTES = 300 * 1024;
const QUALITIES = [0.8, 0.6, 0.4];

/**
 * @param part The part of the page for pictures. It's missing while Onin isn't
 *             taking confessions or pictures.
 * @param onPick Called when someone has picked pictures, before they're ready.
 */
export function setUpPictures(part, onPick) {
    let adding = Promise.resolve();

    if (!part) {
        return { files: () => [], ready: () => adding, show: () => {}, lock: () => {}, clear: () => {} };
    }

    const list = part.querySelector('[data-picture-list]');
    const template = part.querySelector('template');
    const input = part.querySelector('input');
    const addButton = part.querySelector('[data-add]');
    const addLabel = addButton.querySelector('span');
    const message = part.querySelector('[role="alert"]');
    const max = Number(part.dataset.max);

    // Each one is a small JPEG, written as a "data:" address.
    let pictures = readPictures();
    let isAdding = false;
    let isLocked = false;

    addButton.addEventListener('click', () => {
        if (!isAdding && !isLocked) {
            input.click();
        }
    });

    input.addEventListener('change', () => {
        onPick();
        adding = add([...input.files]);
        // Emptied, so the same picture can be picked again after removing it.
        input.value = '';
    });

    show(true);
    draw();

    return {
        files: () => pictures.map(toFile),
        /** Resolves when every picture that was picked is in the list. */
        ready: () => adding,
        show,
        /** While sending, the pictures stay as they are. */
        lock(shouldLock) {
            isLocked = shouldLock;
            part.querySelectorAll('button').forEach((button) => disable(button, shouldLock));
        },
        clear() {
            pictures = [];
            draw();
        },
    };

    function show(shouldShow) {
        part.hidden = !shouldShow;
    }

    async function add(files) {
        setAdding(true);
        message.textContent = '';

        for (const file of files) {
            if (pictures.length >= max) {
                message.textContent = part.dataset.tooMany;
                break;
            }

            const small = await shrink(file, Number(part.dataset.maxPixels)).catch(() => null);

            if (small) {
                pictures.push(small);
                draw();
            } else {
                message.textContent = part.dataset.bad;
            }
        }

        setAdding(false);
        savePictures(pictures);
    }

    function setAdding(isBusy) {
        isAdding = isBusy;
        disable(addButton, isBusy);
        addLabel.textContent = isBusy ? 'Adding…' : 'Add pictures';
    }

    function remove(place) {
        if (isLocked) {
            return;
        }

        pictures.splice(place, 1);
        message.textContent = '';
        draw();
        savePictures(pictures);
        // The button that was tapped is gone, so give the keyboard a place to go on.
        addButton.focus();
    }

    function draw() {
        list.replaceChildren(
            ...pictures.map((picture, place) => {
                const item = template.content.firstElementChild.cloneNode(true);
                const image = item.querySelector('img');
                const button = item.querySelector('button');

                image.src = picture;
                image.alt = `Picture ${place + 1}`;
                button.setAttribute('aria-label', `Remove picture ${place + 1}`);
                button.addEventListener('click', () => remove(place));

                return item;
            }),
        );
        list.hidden = pictures.length === 0;
        addButton.hidden = pictures.length >= max;
    }
}

/** Not the "disabled" attribute, which would drop the keyboard's place on the page. */
function disable(button, isDisabled) {
    button.setAttribute('aria-disabled', String(isDisabled));
}

/** Returns a small JPEG as a "data:" address. Fails when the file isn't a picture. */
async function shrink(file, maxPixels) {
    const address = URL.createObjectURL(file);

    try {
        const image = new Image();

        await new Promise((resolve, reject) => {
            image.onload = resolve;
            image.onerror = reject;
            image.src = address;
        });

        const { naturalWidth: width, naturalHeight: height } = image;
        const scale = Math.min(1, Math.sqrt(maxPixels / (width * height)));
        const canvas = document.createElement('canvas');
        const pen = canvas.getContext('2d');

        canvas.width = Math.max(1, Math.floor(width * scale));
        canvas.height = Math.max(1, Math.floor(height * scale));
        // A JPEG can't be see-through. Those parts would turn black.
        pen.fillStyle = '#fff';
        pen.fillRect(0, 0, canvas.width, canvas.height);
        pen.drawImage(image, 0, 0, canvas.width, canvas.height);

        return smallest(canvas);
    } finally {
        URL.revokeObjectURL(address);
    }
}

/** Lowers the quality until the picture is small enough, but never below the last one. */
function smallest(canvas) {
    let picture;

    for (const quality of QUALITIES) {
        picture = canvas.toDataURL('image/jpeg', quality);

        // Four letters hold three bytes.
        if (picture.length * 0.75 <= ENOUGH_BYTES) {
            break;
        }
    }

    if (!picture.startsWith('data:image/jpeg')) {
        throw new Error('This browser could not make a JPEG.');
    }

    return picture;
}

function toFile(picture) {
    const bytes = Uint8Array.from(atob(picture.split(',')[1]), (letter) => letter.charCodeAt(0));

    return new Blob([bytes], { type: 'image/jpeg' });
}
