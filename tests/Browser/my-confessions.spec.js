import {
    box,
    button,
    expect,
    sendAndWait,
    test,
    typeName,
    unique,
    writeAs,
} from './site.js';

/*
 * SPEC.md, section 5: only the sender can read a confession, in the browser it was sent from,
 * and Onin.
 */

test('checks 2 and 4: two people with the same name get only their own', async ({ browser, page: ana, savedRows }) => {
    const fromAna = unique('From Ana.');
    await writeAs(ana, 'Secret Admirer');
    await sendAndWait(ana, fromAna);

    // Everything the server sends to Ben: addresses, headers and pages.
    const ben = await (await browser.newContext()).newPage();
    const received = [];
    ben.on('response', (response) => received.push(everythingIn(response)));

    const fromBen = unique('From Ben.');
    await ben.goto('/');
    await button(ben, 'Say it Anonymously').tap();
    await typeName(ben, 'Secret Admirer');
    await sendAndWait(ben, fromBen);
    await button(ben, 'My confessions').tap();
    await expect(ben.getByText(fromBen)).toBeVisible();
    await ben.goto('/privacy');

    const everything = (await Promise.all(received)).join('\n').toLowerCase();
    const [[anas], [bens]] = await Promise.all([savedRows(fromAna), savedRows(fromBen)]);
    expect(everything).toContain(fromBen.toLowerCase());
    for (const secret of [fromAna, anas.code_hash, bens.code_hash]) {
        expect(everything).not.toContain(secret.toLowerCase());
    }
    // The same name, and nothing else is the same.
    expect(anas.preferred_name).toBe(bens.preferred_name);
    expect(anas.code_hash).not.toBe(bens.code_hash);

    await ana.goto('/mine');
    await expect(ana.getByRole('listitem')).toHaveCount(1);
    await expect(ana.getByText(fromAna)).toBeVisible();
});

test('check 3: another browser sees none of them, even with the same name', async ({ browser, page }) => {
    const text = unique();
    await writeAs(page, 'Secret Admirer');
    await sendAndWait(page, text);

    const other = await (await browser.newContext()).newPage();
    await other.goto('/mine');
    await expect(other.getByText('Nothing sent from this browser yet.')).toBeVisible();

    await button(other, 'Message to Onin').tap();
    await typeName(other, 'Secret Admirer');
    await other.goto('/mine');
    await expect(other.getByText('Nothing sent from this browser yet.')).toBeVisible();
    await expect(other.getByText(text)).toHaveCount(0);
});

test('checks 3 and 29: everything from one browser shows, newest first, and nothing saved connects its names', async ({ page, savedRows }) => {
    const mark = unique();
    for (const [name, words] of [
        ['Seatmate', 'One'],
        ['Secret Admirer', 'Two'],
        ['Secret Admirer', 'Three'],
        ['Seatmate', 'Four'],
    ]) {
        await writeAs(page, name);
        await sendAndWait(page, `${mark} ${words}`);
    }

    await button(page, 'My confessions').tap();
    // Each pink copy has the name at the top. Where the name changes, the next one starts.
    await expect(page.locator('.slip.is-copy')).toContainText([
        new RegExp(`Your anonymous name\\s+Seatmate\\s.*${mark} Four`, 's'),
        new RegExp(`Your anonymous name\\s+Secret Admirer\\s.*${mark} Three.*${mark} Two`, 's'),
        new RegExp(`Your anonymous name\\s+Seatmate\\s.*${mark} One`, 's'),
    ]);
    await expect(page.getByRole('listitem')).toHaveCount(4);

    // A name keeps its key, and the other name has another one.
    const [one, two, three, four] = (await savedRows(mark)).map(({ code_hash }) => code_hash);
    expect([three, four]).toEqual([two, one]);
    expect(two).not.toBe(one);
});

test('the back arrow is at the right of the heading, and everything else is under the two', async ({ page }) => {
    const heading = page.getByRole('heading', { name: 'My confessions' });
    const checkPlaces = async (first) => {
        await page.goto('/mine');

        for (const width of [320, 390, 768, 1024, 1440]) {
            await page.setViewportSize({ width, height: 640 });
            const [title, back, below, main] = await Promise.all(
                [heading, button(page, 'Back'), first, page.getByRole('main')].map((part) => part.boundingBox()),
            );
            const where = `at ${width} px`;

            expect(back.x, where).toBeGreaterThan(title.x + title.width);
            // On one line, so their middles are at the same height.
            expect(Math.abs(title.y + title.height / 2 - (back.y + back.height / 2)), where).toBeLessThan(2);
            expect(below.y, where).toBeGreaterThan(Math.max(title.y + title.height, back.y + back.height));
            expect(Math.abs(below.x - title.x), where).toBeLessThan(1);
            // As far from the right edge as the heading from the left one.
            expect(Math.abs(title.x - main.x - (main.x + main.width - back.x - back.width)), where).toBeLessThan(1);
        }
    };

    await checkPlaces(page.getByText('Nothing sent from this browser yet.'));
    await writeAs(page, 'Secret Admirer');
    await sendAndWait(page, unique());
    const copy = page.locator('.is-copy');
    await checkPlaces(copy);

    // The copy is as wide as the page, up to the arrow.
    const [sent, back] = await Promise.all([copy, button(page, 'Back')].map((part) => part.boundingBox()));
    expect(Math.abs(sent.x + sent.width - (back.x + back.width))).toBeLessThan(1);

    await button(page, 'Back').tap();
    await expect(page).toHaveURL('/');
});

test('check 13: "Yes, hide them" hides everything, Back does not undo it, and Onin keeps them', async ({ page, savedRows }) => {
    const text = unique();
    await writeAs(page, 'Quiet Seatmate');
    await sendAndWait(page, text);
    await button(page, 'Write another').tap();
    await box(page).fill('Not sent yet');

    await page.goto('/mine');
    await expect(page.getByText(text)).toBeVisible();
    // It asks first.
    await expect(button(page, 'Yes, hide them')).toBeHidden();
    await page.getByText('Hide from this device').tap();
    await expect(page.getByText("They'll be gone from this browser for good. I'll still have them.")).toBeVisible();
    await button(page, 'Yes, hide them').tap();
    await expect(page.getByText('Nothing sent from this browser yet.')).toBeVisible();

    for (let i = 0; i < 5; i++) {
        await page.goBack();
        const left = await page.content();
        for (const hidden of [text, 'Quiet Seatmate', 'Not sent yet']) {
            expect(left, `after going back to ${page.url()}`).not.toContain(hidden);
        }
    }

    // Not for the next person either, even with the same name.
    await writeAs(page, 'Quiet Seatmate');
    await expect(box(page)).toHaveValue('');
    await page.goto('/mine');
    await expect(page.getByText('Nothing sent from this browser yet.')).toBeVisible();
    expect(await savedRows(text)).toHaveLength(1);
});

async function everythingIn(response) {
    // A redirect has no body to read.
    const body = await response.text().catch(() => '');

    return [response.url(), JSON.stringify(await response.allHeaders()), body].join('\n');
}
