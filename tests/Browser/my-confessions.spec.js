import {
    box,
    button,
    expect,
    logInWithGoogle,
    nameBox,
    passGoogle,
    sendAndWait,
    someEmail,
    test,
    typeName,
    unique,
    writeAs,
} from './site.js';

/*
 * SPEC.md, section 5: only the sender can read a confession, besides Onin.
 */

test('checks 2 and 4: two people with the same name get only their own', async ({ browser, page: ana, savedRows }) => {
    const fromAna = unique('From Ana.');
    await logInWithGoogle(ana, someEmail('ana.reyes'));
    await writeAs(ana, 'Secret Admirer');
    await sendAndWait(ana, fromAna);

    // Everything the server sends to Ben: addresses, headers and pages.
    const ben = await (await browser.newContext()).newPage();
    const received = [];
    ben.on('response', (response) => received.push(everythingIn(response)));

    const fromBen = unique('From Ben.');
    await ben.goto('/');
    await button(ben, 'Continue with Google').tap();
    await passGoogle(ben, someEmail('ben.cruz'));
    await button(ben, 'Message to Onin').tap();
    await typeName(ben, 'Secret Admirer');
    await sendAndWait(ben, fromBen);
    await button(ben, 'My confessions').tap();
    await expect(ben.getByText(fromBen)).toBeVisible();
    await ben.goto('/privacy');

    const everything = (await Promise.all(received)).join('\n').toLowerCase();
    const [account] = await savedRows(fromAna);
    expect(everything).toContain(fromBen.toLowerCase());
    for (const secret of [fromAna, account.google_id, account.google_name, account.google_email]) {
        expect(everything).not.toContain(secret.toLowerCase());
    }

    await ana.goto('/mine');
    await expect(ana.getByRole('listitem')).toHaveCount(1);
    await expect(ana.getByText(fromAna)).toBeVisible();
});

test('check 3: the same Google account opens the same confessions elsewhere', async ({ browser, page }) => {
    const text = unique();
    const email = someEmail();
    await logInWithGoogle(page, email);
    await writeAs(page, 'Secret Admirer');
    await sendAndWait(page, text);

    const fresh = await (await browser.newContext()).newPage();
    await fresh.goto('/mine');
    await expect(fresh.getByText('Log in to read what you sent.')).toBeVisible();
    await button(fresh, 'Continue with Google').tap();
    await passGoogle(fresh, email);
    await expect(fresh.getByText(text)).toBeVisible();
    await expect(fresh.getByText('Secret Admirer')).toBeVisible();

    // The name from last time is filled in.
    await fresh.goto('/name');
    await expect(nameBox(fresh)).toHaveValue('Secret Admirer');

    // Another account finds nothing, even with the same name.
    const other = await (await browser.newContext()).newPage();
    await writeAs(other, 'Secret Admirer');
    await other.goto('/mine');
    await expect(other.getByText('Nothing sent with this account yet.')).toBeVisible();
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

    await checkPlaces(page.getByText('Log in to read what you sent.'));

    await writeAs(page, 'Secret Admirer');
    await checkPlaces(page.getByText('Nothing sent with this account yet.'));

    await writeAs(page, 'Secret Admirer');
    await sendAndWait(page, unique());
    const copy = page.locator('.is-copy');
    await checkPlaces(copy);

    // The copy is as wide as the page, up to the arrow.
    const [sent, back] = await Promise.all([copy, button(page, 'Back')].map((part) => part.boundingBox()));
    expect(Math.abs(sent.x + sent.width - (back.x + back.width))).toBeLessThan(1);
});

test('check 13: logging out hides everything, Back does not undo it, and the same account brings it back', async ({ page }) => {
    const text = unique();
    const email = someEmail();
    // Not "Friend": the animation on Welcome shows that name to everyone.
    const name = 'Quiet Seatmate';
    await logInWithGoogle(page, email);
    await writeAs(page, name);
    await sendAndWait(page, text);
    await button(page, 'Write another').tap();
    await box(page).fill('Not sent yet');

    await page.goto('/mine');
    await expect(page.getByText(text)).toBeVisible();
    await button(page, 'Back').tap();
    await button(page, 'Log out').tap();
    await expect(page).toHaveURL('/');
    await expect(button(page, 'Continue with Google')).toBeVisible();

    for (let i = 0; i < 5; i++) {
        await page.goBack();
        const left = await page.content();
        for (const hidden of [text, email, name, 'Not sent yet']) {
            expect(left, `after going back to ${page.url()}`).not.toContain(hidden);
        }
    }

    await writeAs(page, 'The next person');
    await expect(box(page)).toHaveValue('');

    await logInWithGoogle(page, email);
    await page.goto('/mine');
    await expect(page.getByText(text)).toBeVisible();
});

test('confessions show newest first, each with the name it was sent under', async ({ page }) => {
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
        new RegExp(`Your preferred name\\s+Seatmate\\s.*${mark} Four`, 's'),
        new RegExp(`Your preferred name\\s+Secret Admirer\\s.*${mark} Three.*${mark} Two`, 's'),
        new RegExp(`Your preferred name\\s+Seatmate\\s.*${mark} One`, 's'),
    ]);
    await expect(page.getByRole('listitem')).toHaveCount(4);
});

async function everythingIn(response) {
    // A redirect has no body to read.
    const body = await response.text().catch(() => '');

    return [response.url(), JSON.stringify(await response.allHeaders()), body].join('\n');
}
