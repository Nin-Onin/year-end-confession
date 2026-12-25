import {
    added,
    addPictures,
    alert,
    box,
    button,
    CLOSED,
    expect,
    NOT_SENT,
    openCode,
    picture,
    send,
    sendAndGetCode,
    test,
    TOO_MANY,
    unique,
    writeAs,
    WRONG_CODE,
} from './site.js';

/*
 * Opens every screen on a small phone and saves a picture of each one in
 * test-results/screens. Look at the pictures too: a test can't see everything.
 */

const LONGEST_NAME = 'W'.repeat(40);
const LONG_TEXT = `Salamat, Onin.\n\nhttps://example.com/${'a-very-long-address/'.repeat(8)}\n\n${'You helped me more than you know. '.repeat(6)}`;

test('Welcome, Name and What Onin can see', async ({ page }) => {
    await page.goto('/');
    await check(page, 'welcome');
    await page.goto('/privacy');
    await check(page, 'privacy');

    await page.goto('/name');
    await check(page, 'name');
    await button(page, 'Continue').tap();
    await expect(alert(page)).toHaveText('Type a name first. Anything works.');
    await check(page, 'name-blank');
    await page.getByLabel('Your anonymous name').fill(`${LONGEST_NAME}W`);
    await button(page, 'Continue').tap();
    await expect(alert(page)).toHaveText("That's over 40 characters. Shorten it a little and try again.");
    await check(page, 'name-too-long');
});

test('Write', async ({ page }) => {
    await writeAs(page, LONGEST_NAME);
    await button(page, 'Criticism').tap();
    await check(page, 'write');

    await button(page, 'Send to ONIN').tap();
    await expect(alert(page)).toHaveText('Write something first.');
    await check(page, 'write-blank');

    await box(page).fill('Salamat, Onin. '.repeat(310));
    await check(page, 'write-counter');
    await box(page).fill('Salamat, Onin. '.repeat(334));
    await button(page, 'Send to ONIN').tap();
    await expect(alert(page)).toContainText("That's over 5,000 characters.");
    await check(page, 'write-too-long');

    await page.setExtraHTTPHeaders({ 'X-Test-Database-Down': '1' });
    await box(page).fill(LONG_TEXT);
    await button(page, 'Send to ONIN').tap();
    await check(page, 'write-confirm');
    await button(page, 'Yes, send it').tap();
    await expect(alert(page)).toHaveText(NOT_SENT);
    await check(page, 'write-not-sent');

    await page.setExtraHTTPHeaders({ 'X-Test-Switched-Off': '1' });
    await button(page, 'Yes, send it').tap();
    await expect(alert(page)).toHaveText(CLOSED);
    await check(page, 'write-switched-off');
});

test('Write with pictures', async ({ page }) => {
    await writeAs(page, 'Secret Admirer');
    // Upright, wide, very tall and tiny.
    await addPictures(page, [picture(300, 400), picture(1200, 400)]);
    await expect(added(page)).toHaveCount(2);
    await check(page, 'write-two-pictures');

    await addPictures(page, [picture(100, 1500), picture(2, 2), picture(300, 300)]);
    await expect(alert(page)).toHaveText('You can add up to 4 pictures.');
    await check(page, 'write-too-many-pictures');

    await button(page, 'Remove picture 4').tap();
    await addPictures(page, { name: 'notes.jpg', mimeType: 'image/jpeg', buffer: Buffer.from('Not a picture') });
    await expect(alert(page)).toHaveText("That picture can't be opened. Try a JPG or PNG.");
    await box(page).fill('Salamat, Onin.');
    await button(page, 'Send to ONIN').tap();
    await check(page, 'write-not-a-picture');

    await button(page, 'Yes, send it').tap();
    await button(page, 'My confessions').tap();
    const images = page.locator('main li img');
    await expect(images).toHaveCount(3);
    for (const image of await images.all()) {
        await image.scrollIntoViewIfNeeded();
        await expect(image).toHaveJSProperty('complete', true);
    }
    await check(page, 'mine-pictures');
});

test('Sent and My confessions', async ({ page }) => {
    await page.goto('/mine');
    await check(page, 'mine-empty');

    await writeAs(page, 'Seatmate');
    await sendAndGetCode(page, unique());
    await writeAs(page, LONGEST_NAME);
    await sendAndGetCode(page, unique(LONG_TEXT));
    await check(page, 'sent');

    await button(page, 'My confessions').tap();
    await check(page, 'mine');
    await page.getByText('Hide from this device').tap();
    await check(page, 'mine-hide');

    await openCode(page, 'ABCDE-FGH23');
    await expect(alert(page)).toHaveText(WRONG_CODE);
    await check(page, 'mine-wrong-code');

    await page.evaluate(async () => {
        const body = new FormData(document.querySelector('#have-a-code'));
        await Promise.all(Array.from({ length: 9 }, () => fetch('/mine', { method: 'POST', body })));
    });
    await openCode(page, 'ABCDE-FGH23');
    await expect(alert(page)).toHaveText(TOO_MANY);
    await check(page, 'mine-too-many-codes');
});

test('switched off', async ({ page }) => {
    await writeAs(page, 'Secret Admirer');
    await page.setExtraHTTPHeaders({ 'X-Test-Switched-Off': '1' });

    for (const [path, name] of [
        ['/', 'welcome'],
        ['/name', 'name'],
        ['/write', 'write'],
        ['/mine', 'mine'],
    ]) {
        await page.goto(path);
        await expect(page.getByText(CLOSED)).toBeVisible();
        await check(page, `switched-off-${name}`);
    }
});

async function check(page, name) {
    for (const width of [320, 360]) {
        await page.setViewportSize({ width, height: 640 });
        expect(await page.evaluate(problems), `${name} at ${width} px`).toEqual([]);
    }

    // Check 5: nobody can edit or delete a confession. Pictures that aren't sent yet
    // are the only thing that can still be removed.
    for (const control of await page.locator(':is(a, button, summary, input):not([data-pictures] *)').all()) {
        await expect(control).not.toContainText(/edit|delete|remove/i);
    }

    const browser = test.info().project.name;
    await page.screenshot({ path: `test-results/screens/${name}-${browser}.png`, fullPage: true });
}

/** Runs in the page. Returns what sticks out, is cut off, overlaps, touches or is hard to tap. */
function problems() {
    const found = [];
    const width = document.documentElement.clientWidth;
    const describe = (element) => `<${element.localName}> ${(element.textContent.trim() || element.value || '').slice(0, 40)}`;
    const isShown = (element) => element.getClientRects().length > 0 && !element.closest('.sr-only');
    const controls = [...document.querySelectorAll('a, button, summary, input, textarea')].filter(isShown);
    const texts = [...document.querySelectorAll('h1, h2, p, li, label')].filter(isShown);

    if (document.documentElement.scrollWidth > width) {
        found.push(`the page scrolls sideways: ${document.documentElement.scrollWidth} px`);
    }

    for (const element of [...controls, ...texts]) {
        const { left, right } = element.getBoundingClientRect();

        if (left < 0 || right > width) {
            found.push(`sticks out: ${describe(element)}`);
        }
        if (element.localName !== 'input' && element.scrollWidth > element.clientWidth + 1 && element.clientWidth > 0) {
            found.push(`cut off: ${describe(element)}`);
        }
    }

    for (const control of controls) {
        const { left, right, top, bottom, height } = control.getBoundingClientRect();

        if (height < 44) {
            found.push(`only ${height} px high: ${describe(control)}`);
        }

        for (const other of [...controls, ...texts]) {
            const area = other.getBoundingClientRect();
            // Two controls also need 8 px between them, or a thumb hits the wrong one.
            const gap = controls.includes(other) ? 7 : -1;
            const isTooClose =
                left < area.right + gap && right > area.left - gap && top < area.bottom + gap && bottom > area.top - gap;

            if (isTooClose && !control.contains(other) && !other.contains(control)) {
                found.push(`too close: ${describe(control)} and ${describe(other)}`);
            }
        }
    }

    return found;
}
