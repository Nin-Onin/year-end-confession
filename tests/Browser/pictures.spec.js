import { readFileSync } from 'node:fs';
import {
    added,
    addPictures,
    alert,
    box,
    button,
    expect,
    NOT_SENT,
    picture,
    send,
    sendAndGetCode,
    sentHeading,
    test,
    typeName,
    unique,
    writeAs,
} from './site.js';

/*
 * SPEC.md, checks 27 to 30: pictures, from picking them to opening them again.
 */

const NO_PICTURES = "Pictures can't be sent right now. Remove them and send just your words.";

// The phone was held upright, so the file lies on its side and says to turn it: red
// above blue, 200 wide and 300 high. It also says where and on which phone.
const PHOTO = { name: 'photo.jpg', mimeType: 'image/jpeg', buffer: readFileSync('tests/photo.jpg') };

/** The pictures on My confessions, once they've loaded. */
const sent = (page) => page.locator('main li img');

/** The width and height of each picture, once they've all loaded. */
async function sizes(pictures) {
    await expect(async () => {
        const loaded = await pictures.evaluateAll((images) => images.map((image) => image.complete && image.naturalWidth > 0));
        expect(loaded).not.toContain(false);
    }).toPass();

    return pictures.evaluateAll((images) => images.map((image) => [image.naturalWidth, image.naturalHeight]));
}

test('checks 27 and 28: a photo arrives upright and small, and only its sender can open it', async ({ browser, page }) => {
    const text = unique();
    await writeAs(page, 'Secret Admirer');

    // Send straight away. It has to wait until the big one is ready.
    await addPictures(page, [PHOTO, picture(4000, 3000)]);
    await send(page, text);
    await expect(sentHeading(page)).toBeVisible();
    await button(page, 'My confessions').tap();

    await expect(sent(page)).toHaveCount(2);
    const [photo, big] = await sizes(sent(page));
    expect(photo).toEqual([200, 300]);
    expect(big[0] / big[1]).toBeCloseTo(4 / 3, 2);
    expect(big[0] * big[1]).toBeLessThanOrEqual(1_500_000);
    expect(big[0] * big[1]).toBeGreaterThan(1_490_000);
    expect(await topAndBottom(sent(page).first())).toEqual(['red', 'blue']);

    const complaints = [];
    page.on('console', (message) => message.type() === 'error' && complaints.push(message.text()));
    const link = page.getByRole('link', { name: 'Picture 1' });
    const address = await link.getAttribute('href');
    await link.tap();
    await expect(page).toHaveURL(address);
    expect(await sizes(page.locator('img'))).toEqual([[200, 300]]);
    // The browser's own picture viewer isn't blocked by the site's security policy.
    expect(complaints).toEqual([]);

    const stranger = await (await browser.newContext()).newPage();
    expect((await stranger.goto(address)).status()).toBe(404);
});

test('pictures can be removed again, and only four fit', async ({ page }) => {
    await writeAs(page, 'Secret Admirer');
    await addPictures(page, [1, 2, 3, 4, 5].map((number) => picture(number * 10, 10)));

    await expect(alert(page)).toHaveText('You can add up to 4 pictures.');
    expect(await sizes(added(page))).toEqual([[10, 10], [20, 10], [30, 10], [40, 10]]);
    await expect(button(page, 'Add pictures')).toBeHidden();

    await button(page, 'Remove picture 2').tap();
    expect(await sizes(added(page))).toEqual([[10, 10], [30, 10], [40, 10]]);
    await expect(alert(page)).toHaveCount(0);
    await expect(button(page, 'Add pictures')).toBeFocused();

    await addPictures(page, [{ name: 'notes.jpg', mimeType: 'image/jpeg', buffer: Buffer.from('Not a picture') }, picture(60, 10)]);
    await expect(alert(page)).toHaveText("That picture can't be opened. Try a JPG or PNG.");
    expect(await sizes(added(page))).toEqual([[10, 10], [30, 10], [40, 10], [60, 10]]);
});

test('on a slow phone, "Send this?" waits until the picture is ready', async ({ page }) => {
    await writeAs(page, 'Secret Admirer');
    await box(page).fill('Salamat, Onin.');
    // This phone needs a second to open a picture.
    await page.evaluate(() => {
        const src = Object.getOwnPropertyDescriptor(HTMLImageElement.prototype, 'src');
        const openLater = function (address) {
            setTimeout(() => src.set.call(this, address), 1000);
        };
        Object.defineProperty(HTMLImageElement.prototype, 'src', { ...src, set: openLater });
    });

    await addPictures(page, picture(20, 10));
    await expect(button(page, 'Adding…')).toBeVisible();
    await button(page, 'Send to ONIN').tap();

    await expect(button(page, 'Yes, send it')).toBeVisible();
    expect(await added(page).count()).toBe(1);
});

test('a picture that is picked after "Send this?" is asked about too', async ({ page, savedRows }) => {
    const text = unique();
    await writeAs(page, 'Secret Admirer');
    await box(page).fill(text);
    await button(page, 'Send to ONIN').tap();
    await expect(button(page, 'Yes, send it')).toBeVisible();

    // Or it could be left out without the sender noticing, and nobody can add it later.
    await addPictures(page, { name: 'notes.jpg', mimeType: 'image/jpeg', buffer: Buffer.from('Not a picture') });
    await expect(button(page, 'Yes, send it')).toBeHidden();
    await expect(alert(page)).toHaveText("That picture can't be opened. Try a JPG or PNG.");
    expect(await savedRows(text)).toHaveLength(0);

    await button(page, 'Send to ONIN').tap();
    await button(page, 'Yes, send it').tap();
    await expect(sentHeading(page)).toBeVisible();
});

test('pictures are sent under a name that is also the value of a button', async ({ page }) => {
    for (const name of ['send', 'review']) {
        await writeAs(page, name);
        await addPictures(page, picture(20, 10));
        await sendAndGetCode(page, unique());

        await button(page, 'My confessions').tap();
        await expect(page.getByRole('region', { name }).locator('li img')).toHaveCount(1);
    }
});

test('pictures need words with them', async ({ page, savedRows }) => {
    const text = unique();
    await writeAs(page, 'Secret Admirer');
    await addPictures(page, picture(20, 10));

    await button(page, 'Send to ONIN').tap();
    await expect(alert(page)).toHaveText('Write something first.');
    await expect(added(page)).toHaveCount(1);

    await send(page, text);
    await expect(sentHeading(page)).toBeVisible();
    expect(await savedRows(text)).toHaveLength(1);
});

test('check 29: pictures survive a reload, "Change name" and a lost answer, and are saved once', async ({ page, savedRows }) => {
    const text = unique();
    await writeAs(page, 'Secret Admirer');
    await box(page).fill(text);
    await addPictures(page, [picture(20, 10), picture(10, 20)]);
    await expect(added(page)).toHaveCount(2);

    await page.reload();
    await expect(added(page)).toHaveCount(2);
    await page.getByRole('link', { name: 'Change name' }).tap();
    await typeName(page, 'Seatmate');
    await expect(added(page)).toHaveCount(2);

    // It is saved, but the phone never hears back.
    await page.setExtraHTTPHeaders({ 'X-Test-Answer-Gets-Lost': '1' });
    await button(page, 'Send to ONIN').tap();
    await button(page, 'Yes, send it').tap();
    await expect(alert(page)).toHaveText(NOT_SENT);
    await expect(box(page)).toHaveValue(text);
    await expect(added(page)).toHaveCount(2);
    expect(await savedRows(text)).toHaveLength(1);

    await page.setExtraHTTPHeaders({});
    await page.reload();
    // The same picture, taken out and picked again, is still the same picture.
    await button(page, 'Remove picture 2').tap();
    await addPictures(page, picture(10, 20));
    await button(page, 'Send to ONIN').tap();
    await button(page, 'Yes, send it').tap();
    await expect(sentHeading(page)).toBeVisible();
    expect(await savedRows(text)).toHaveLength(1);

    await button(page, 'My confessions').tap();
    await expect(page.getByRole('listitem')).toHaveCount(1);
    expect(await sizes(sent(page))).toEqual([[20, 10], [10, 20]]);

    // Sending lets go of them.
    await page.goto('/write');
    await expect(added(page)).toHaveCount(0);
});

test('pictures get more time than words, for a weak signal', async ({ page }) => {
    await page.clock.install();
    await writeAs(page, 'Secret Admirer');
    await addPictures(page, picture(700, 700, true));

    // Words alone would give up after 30 seconds.
    await page.route('**/write', async (route) => {
        await page.clock.fastForward(31_000);
        await route.continue();
    });
    await send(page, unique());
    await expect(sentHeading(page)).toBeVisible();
});

test('check 30: when pictures are refused, words can still be sent', async ({ page, savedRows }) => {
    const text = unique();
    await writeAs(page, 'Secret Admirer');
    await addPictures(page, picture(20, 10));
    await page.route('**/write', (route) => route.fulfill({ status: 422, json: { refused: NO_PICTURES, isOpen: true } }));

    await send(page, text);
    await expect(alert(page)).toHaveText(NO_PICTURES);
    await expect(added(page)).toHaveCount(1);

    await page.unroute('**/write');
    await button(page, 'Remove picture 1').tap();
    await send(page, text);
    await expect(sentHeading(page)).toBeVisible();
    expect(await savedRows(text)).toHaveLength(1);

    await button(page, 'My confessions').tap();
    await expect(page.getByText(text)).toBeVisible();
    await expect(sent(page)).toHaveCount(0);
});

test('"Hide from this device" also forgets pictures that were never sent', async ({ page }) => {
    await writeAs(page, 'Secret Admirer');
    await sendAndGetCode(page, unique());
    await button(page, 'Write another').tap();
    await addPictures(page, picture(20, 10));
    await expect(added(page)).toHaveCount(1);

    await page.goto('/mine');
    await page.getByText('Hide from this device').tap();
    await button(page, 'Hide').tap();
    await expect(page.getByText('Nothing here yet.')).toBeVisible();

    await writeAs(page, 'The next person');
    await expect(added(page)).toHaveCount(0);
});

test('when the browser has no room left for both, it keeps the words', async ({ page }) => {
    const text = 'Salamat, Onin. '.repeat(300);
    await writeAs(page, 'Secret Admirer');
    await addPictures(page, picture(1200, 1200, true));
    await expect(added(page)).toHaveCount(1);

    // Fill up what the browser gives this tab, down to the last few letters.
    await page.evaluate(() => {
        for (let size = 2 ** 23, i = 0; size >= 1; i++) {
            try {
                sessionStorage.setItem(`other-${i}`, 'x'.repeat(size));
            } catch {
                size /= 2;
            }
        }
    });
    await box(page).fill(text);
    await expect(added(page)).toHaveCount(1);

    await page.reload();
    await expect(box(page)).toHaveValue(text);
    await expect(added(page)).toHaveCount(0);
});

test.describe('without the script', () => {
    test.use({ javaScriptEnabled: false });

    test('there is no picture part, because nothing could make them small', async ({ page }) => {
        await writeAs(page, 'Secret Admirer');

        await expect(button(page, 'Send to ONIN')).toBeVisible();
        await expect(button(page, 'Add pictures')).toBeHidden();
    });
});

/** The colors near the top and the bottom of a picture. */
const topAndBottom = (image) =>
    image.evaluate((element) => {
        const canvas = document.createElement('canvas');
        const pen = canvas.getContext('2d');
        canvas.width = element.naturalWidth;
        canvas.height = element.naturalHeight;
        pen.drawImage(element, 0, 0);

        return [0.1, 0.9].map((part) => {
            const [red, , blue] = pen.getImageData(canvas.width / 2, Math.round(canvas.height * part), 1, 1).data;

            return red > 150 && blue < 80 ? 'red' : blue > 150 && red < 80 ? 'blue' : `${red}, ${blue}`;
        });
    });
