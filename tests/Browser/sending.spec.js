import {
    alert,
    answer,
    box,
    button,
    expect,
    goOnToSent,
    nameBox,
    sendAndWait,
    sentHeading,
    test,
    TOO_LONG,
    unique,
    writeAs,
} from './site.js';

test('check 1: a first-time visitor sends in three button taps, without a login', async ({ page, savedRows }) => {
    const text = unique();

    await page.goto('/');
    await nameBox(page).fill('Definitely Not Me');
    await button(page, "That's me. Sort of.").tap();
    await box(page).fill(text);
    await button(page, 'Slip it under the door').tap();
    await button(page, 'Let it go').tap();

    // What comes now ends by itself, so it's still three taps.
    await expect(answer(page)).toBeVisible();
    await expect(sentHeading(page)).toBeVisible({ timeout: 15_000 });
    await expect(page.locator('.note', { hasText: text }).locator('.signature')).toHaveText(
        /^\s*Definitely Not Me\s+\d{1,2} \w{3} \d{4}, \d{1,2}:\d\d [AP]M\s*$/,
    );
    expect(await savedRows(text)).toMatchObject([
        { preferred_name: 'Definitely Not Me', google_id: null, google_name: null, google_email: null },
    ]);
});

test('check 7: after sending, Back and other text: both are saved', async ({ page, savedRows }) => {
    const mark = unique();

    await writeAs(page, 'Mango Float');
    await sendAndWait(page, `${mark} First`);

    await page.goBack();
    await expect(box(page)).toHaveValue('');
    await expect(answer(page)).toBeHidden();
    await sendAndWait(page, `${mark} Second`);

    expect((await savedRows(mark)).map((row) => row.confession)).toEqual([`${mark} First`, `${mark} Second`]);
});

test('check 8: a confession shows exactly as typed', async ({ page, savedRows }) => {
    const mark = unique();
    const text = `\n${mark}\n<script>alert(1)</script> <b>&amp;</b> 😀 ñ\n\n\n\n\n\n\n\n\n\n   after ten line breaks`;
    const name = '<script>alert(2)</script> ñ 😀';
    let alerts = 0;
    page.on('dialog', (dialog) => {
        alerts++;
        dialog.dismiss();
    });

    await writeAs(page, name);
    await sendAndWait(page, text);
    // innerText is what's on the screen, line breaks and spaces included.
    await expect(page.locator('.signature bdi')).toHaveText(name);
    expect(await page.locator('.writing').innerText()).toBe(text);

    await button(page, 'My confessions').tap();
    const sent = page.getByRole('listitem');
    await expect(sent.locator('.signature bdi')).toHaveText(name);
    expect(await sent.locator('.writing').innerText()).toBe(text);
    expect((await savedRows(mark))[0].confession).toBe(text);
    expect(alerts).toBe(0);
});

test('check 9: 5,000 characters are saved, 5,001 are refused and stay in the box', async ({ page, savedRows }) => {
    const mark = unique();
    const longest = [...`${mark}\n${'Salamat, ñ 😀\n'.repeat(500)}`].slice(0, 5000).join('');
    const tooLong = `${longest}x`;

    await writeAs(page, 'Mango Float');
    await box(page).fill(tooLong);
    await button(page, 'Slip it under the door').tap();

    await expect(alert(page)).toHaveText(TOO_LONG);
    await expect(box(page)).toHaveValue(tooLong);
    expect(await savedRows(mark)).toHaveLength(0);

    await sendAndWait(page, longest);
    expect((await savedRows(mark)).map((row) => row.confession)).toEqual([longest]);
});

test('a quick double tap never sends by accident, or twice', async ({ page, savedRows }) => {
    const text = unique();
    const doubleTap = async (name, across = 0.5) => {
        // Waits until the button can be tapped.
        await button(page, name).tap({ trial: true });
        const { x, y, width, height } = await button(page, name).boundingBox();
        await page.touchscreen.tap(x + width * across, y + height / 2);
        await page.touchscreen.tap(x + width * across, y + height / 2);
    };

    await writeAs(page, 'Mango Float');
    await box(page).fill(text);

    // The next buttons appear in the same place: one on the left, one on the right.
    for (const across of [0.2, 0.5, 0.8]) {
        await doubleTap('Slip it under the door', across);
        await expect(page.getByText("Once it's under, you can't pull it back. No edits, no take-backs.")).toBeVisible();
        await expect(button(page, 'Let it go')).toBeVisible();
        expect(await savedRows(text)).toHaveLength(0);

        await doubleTap('Not yet');
        await expect(button(page, 'Slip it under the door')).toBeVisible();
        await expect(button(page, 'Let it go')).toBeHidden();
    }

    await button(page, 'Slip it under the door').tap();
    await doubleTap('Let it go');
    await goOnToSent(page);
    expect(await savedRows(text)).toHaveLength(1);
});

test('the second tap of a double tap never goes to what is behind the button', async ({ page }) => {
    await writeAs(page, 'Mango Float');
    // While someone writes, the button floats over the note.
    await box(page).fill('Line\n'.repeat(20));

    // All in one moment, so that no waiting hides a mistake.
    const reached = await page.evaluate(() => {
        const bar = document.querySelector('#send');
        bar.querySelector('button[value="review"]').click();
        const { left, top, width, height } = bar.getBoundingClientRect();
        const reached = new Set();

        for (let across = 0.05; across < 1; across += 0.1) {
            for (let down = 0.05; down < 1; down += 0.1) {
                const part = document.elementFromPoint(left + width * across, top + height * down);
                reached.add(part === bar ? 'the bar' : `${part?.localName}: ${part?.textContent.trim()}`);
            }
        }

        return [...reached];
    });

    expect(reached).toEqual(['the bar']);
    await button(page, 'Let it go').tap({ trial: true });
});

test('until it is saved, the text stays on the screen and the button says "Sliding it under…"', async ({ page, savedRows }) => {
    const text = unique();
    await writeAs(page, 'Mango Float');

    // The answer waits, so there's time to look at this page.
    let letItCome;
    const waiting = new Promise((resolve) => (letItCome = resolve));
    await page.route('**/write', async (route) => {
        const response = await route.fetch();
        await waiting;
        await route.fulfill({ response });
    });
    await box(page).fill(text);
    await button(page, 'Slip it under the door').tap();
    const before = await button(page, 'Let it go').boundingBox();
    await button(page, 'Let it go').tap();

    await expect.poll(() => savedRows(text)).toHaveLength(1);
    await expect(box(page)).toHaveValue(text);
    await expect(button(page, 'Sliding it under…')).toBeVisible();
    // It keeps its place, so nothing moves under the finger.
    const { x, width } = await button(page, 'Sliding it under…').boundingBox();
    expect([x, width]).toEqual([before.x, before.width]);
    // This page doesn't know yet that it worked.
    await expect(answer(page)).toBeHidden();

    letItCome();
    await goOnToSent(page);
});

test('a starter only changes the hint in the empty box', async ({ page }) => {
    await writeAs(page, 'Mango Float');

    for (const [starter, hint] of Object.entries({
        'Thank you': 'You probably forgot this, but I never did…',
        Sorry: 'I should have said this a long time ago…',
        Question: "I've always wanted to ask you…",
        Secret: 'Nobody knows this, but…',
        Crush: "Okay. Don't laugh. I like…",
        'That hurt': 'You may not know it, but it hurt when you…',
    })) {
        await button(page, starter).tap();
        await expect(box(page)).toHaveAttribute('placeholder', hint);
        await expect(box(page)).toHaveValue('');
        await expect(page.locator('[aria-pressed="true"]')).toHaveText(starter);
    }
});

test('the box grows, and the counter shows only for the last 500', async ({ page }) => {
    const counter = page.locator('[data-counter]');
    await writeAs(page, 'Mango Float');

    await box(page).fill('😀'.repeat(4499));
    await expect(counter).toBeHidden();

    for (const [length, words] of [
        [4500, '500 characters left'],
        [4520, '480 characters left'],
        [4999, '1 character left'],
        [5000, '0 characters left'],
    ]) {
        await box(page).fill('😀'.repeat(length));
        await expect(counter).toHaveText(words);
    }

    await box(page).fill('one more line\n'.repeat(60));
    expect(await box(page).evaluate((box) => box.scrollHeight - box.clientHeight)).toBeLessThanOrEqual(0);
});
