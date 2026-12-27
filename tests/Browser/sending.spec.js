import {
    alert,
    box,
    button,
    expect,
    goOnToSent,
    logInWithGoogle,
    nameBox,
    newYear,
    passGoogle,
    sendAndWait,
    sentHeading,
    someEmail,
    test,
    typeName,
    unique,
    writeAs,
} from './site.js';

test("check 1: a first-time visitor sends in five button taps, besides Google's page", async ({ page, savedRows }) => {
    const text = unique();
    const email = someEmail();

    await page.goto('/');
    await button(page, 'Continue with Google').tap();
    await passGoogle(page, email);
    await button(page, 'Message to Onin').tap();
    await nameBox(page).fill('Secret Admirer');
    await button(page, 'Continue to write your confession').tap();
    await box(page).fill(text);
    await button(page, 'Send to ONIN').tap();
    await button(page, 'Yes, send it').tap();

    // The pop-up ends by itself, so it's still five taps.
    await expect(newYear(page)).toBeVisible();
    await expect(sentHeading(page)).toBeVisible();
    await expect(page.getByText(/^As Secret Admirer, \d{1,2} \w{3} \d{4}, \d{1,2}:\d\d [AP]M\.$/)).toBeVisible();
    await expect(page.getByText(email)).toHaveCount(0);
    expect(await savedRows(text)).toMatchObject([
        { preferred_name: 'Secret Admirer', google_name: expect.stringContaining('Maria Santos'), google_email: email },
    ]);
});

test('check 7: after sending, Back and other text: both are saved', async ({ page, savedRows }) => {
    const mark = unique();

    await writeAs(page, 'Secret Admirer');
    await sendAndWait(page, `${mark} First`);

    await page.goBack();
    await expect(box(page)).toHaveValue('');
    await expect(newYear(page)).toBeHidden();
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
    await expect(page.getByText(`As ${name},`)).toBeVisible();
    // On the pink copy. innerText is what's on the screen, line breaks and spaces included.
    const copy = page.locator('.slip.is-copy');
    await expect(copy.locator('.slip-from .slip-text')).toHaveText(name);
    expect(await copy.locator('.slip-confession .slip-text').innerText()).toBe(text);

    await button(page, 'My confessions').tap();
    await expect(copy.locator('.slip-name .slip-text')).toHaveText(name);
    expect(await page.getByRole('listitem').locator('.slip-text').innerText()).toBe(text);
    expect((await savedRows(mark))[0].confession).toBe(text);
    expect(alerts).toBe(0);
});

test('check 9: 5,000 characters are saved, 5,001 are refused and stay in the box', async ({ page, savedRows }) => {
    const mark = unique();
    const longest = [...`${mark}\n${'Salamat, ñ 😀\n'.repeat(500)}`].slice(0, 5000).join('');
    const tooLong = `${longest}x`;

    await writeAs(page, 'Secret Admirer');
    await box(page).fill(tooLong);
    await button(page, 'Send to ONIN').tap();

    await expect(alert(page)).toHaveText("That's over 5,000 characters. Shorten it a little and send again.");
    await expect(box(page)).toHaveValue(tooLong);
    expect(await savedRows(mark)).toHaveLength(0);

    await sendAndWait(page, longest);
    expect((await savedRows(mark)).map((row) => row.confession)).toEqual([longest]);
});

test('check 11: after New Year the year is gone, and sending still works', async ({ page, savedRows }) => {
    const text = unique();
    await logInWithGoogle(page, someEmail());
    await page.setExtraHTTPHeaders({ 'X-Test-Clock': '2027-01-02 09:00' });

    await page.goto('/');
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('What do you want to say to ONIN?');
    await expect(page.locator('main')).not.toContainText(/2026|left in|Last day/);

    await button(page, 'Message to Onin').tap();
    await typeName(page, 'Secret Admirer');
    await expect(page.getByRole('heading')).toHaveText('What do you want to say to ONIN?');
    // What's on the screen. The pop-up, which is still hidden, thanks people for 2026.
    await expect(page.locator('main')).not.toContainText('2026', { useInnerText: true });

    await sendAndWait(page, text);
    expect(await savedRows(text)).toHaveLength(1);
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

    await writeAs(page, 'Secret Admirer');
    await box(page).fill(text);

    // The next buttons appear in the same place: one on the left, one on the right.
    for (const across of [0.2, 0.5, 0.8]) {
        await doubleTap('Send to ONIN', across);
        await expect(page.getByText("Send this? You can't edit or delete it after.")).toBeVisible();
        await expect(button(page, 'Yes, send it')).toBeVisible();
        expect(await savedRows(text)).toHaveLength(0);

        await doubleTap('Keep writing');
        await expect(button(page, 'Send to ONIN')).toBeVisible();
        await expect(button(page, 'Yes, send it')).toBeHidden();
    }

    await button(page, 'Send to ONIN').tap();
    await doubleTap('Yes, send it');
    await goOnToSent(page);
    expect(await savedRows(text)).toHaveLength(1);
});

test('a starter only changes the hint in the empty box', async ({ page }) => {
    await writeAs(page, 'Secret Admirer');

    for (const [starter, hint] of Object.entries({
        Thought: "I've been thinking about…",
        Question: "I've always wanted to ask you…",
        Opinion: 'If you ask me, I think…',
        Admiration: "I've always admired how you…",
        Displeasure: 'It bothered me when you…',
        Criticism: 'I think you could be better at…',
    })) {
        await button(page, starter).tap();
        await expect(box(page)).toHaveAttribute('placeholder', hint);
        await expect(box(page)).toHaveValue('');
    }
});

test('the box grows, and the counter shows only for the last 500', async ({ page }) => {
    const counter = page.locator('[data-counter]');
    await writeAs(page, 'Secret Admirer');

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
