import {
    alert,
    answer,
    BLANK,
    box,
    button,
    CLOSED,
    expect,
    goOnToSent,
    nameBox,
    NOT_SENT,
    send,
    sendAndWait,
    sentHeading,
    test,
    typeName,
    unique,
    writeAs,
} from './site.js';

/*
 * SPEC.md, section 4: "Never lose what someone wrote."
 */

test('check 6: offline the text stays, and online it is saved once', async ({ context, page, savedRows }) => {
    const text = unique();
    await writeAs(page, 'Mango Float');

    await context.setOffline(true);
    await send(page, text);
    await expect(alert(page)).toHaveText(NOT_SENT);
    await expect(box(page)).toHaveValue(text);

    await context.setOffline(false);
    await button(page, 'Let it go').tap();
    await goOnToSent(page);
    expect(await savedRows(text)).toHaveLength(1);
});

for (const { problem, breakIt, fixIt = (page) => page.unroute('**/write'), alreadySaved = 0 } of [
    {
        problem: 'the answer gets lost after the text was saved',
        breakIt: (page) =>
            page.route('**/write', async (route) => {
                await route.fetch();
                await route.abort();
            }),
        alreadySaved: 1,
    },
    {
        problem: 'nothing answers for 30 seconds',
        breakIt: (page) => page.route('**/write', () => page.clock.fastForward(30_000)),
    },
    {
        problem: 'the login page of a public Wi-Fi answers',
        breakIt: (page) => page.route('**/write', (route) => route.fulfill({ contentType: 'text/html', body: 'Log in' })),
    },
    {
        problem: 'the database is down',
        breakIt: (page) => page.setExtraHTTPHeaders({ 'X-Test-Database-Down': '1' }),
        fixIt: (page) => page.setExtraHTTPHeaders({}),
    },
]) {
    test(`the text stays and is saved once when ${problem}`, async ({ page, savedRows }) => {
        const text = unique('Two lines\nand 😀');
        await page.clock.install();
        await writeAs(page, 'Mango Float');

        await breakIt(page);
        await send(page, text);
        await expect(alert(page)).toHaveText(NOT_SENT);
        await expect(box(page)).toHaveValue(text);
        // A note that goes under the door would say that it worked.
        await expect(answer(page)).toBeHidden();
        expect(await savedRows(text)).toHaveLength(alreadySaved);

        await fixIt(page);
        await button(page, 'Let it go').tap();
        await goOnToSent(page);
        expect(await savedRows(text)).toHaveLength(1);
    });
}

test('an expired page is put right without the sender noticing', async ({ context, page, savedRows }) => {
    const text = unique();
    const answers = [];
    page.on('response', (response) => response.url().endsWith('/write') && answers.push(response.status()));

    // Phones older than iOS 16.4 still need the page's token.
    await page.setExtraHTTPHeaders({ 'X-Test-Old-Phone': '1' });
    await writeAs(page, 'Mango Float');
    await context.clearCookies({ name: /session/ });
    answers.length = 0;

    await sendAndWait(page, text);
    expect(answers).toEqual([419, 200]);
    expect(await savedRows(text)).toHaveLength(1);
});

test('someone whose browser threw its cookies away while they wrote can still send', async ({ context, page, savedRows }) => {
    const text = unique();
    await writeAs(page, 'Mango Float');
    await box(page).fill(text);
    await context.clearCookies();

    await button(page, 'Slip it under the door').tap();
    await button(page, 'Let it go').tap();
    await goOnToSent(page);
    await expect(page.getByText(text)).toBeVisible();
    expect(await savedRows(text)).toMatchObject([{ preferred_name: 'Mango Float' }]);
});

test('a reload and "Change name" keep the text, and sending lets go of it', async ({ page, savedRows }) => {
    const text = unique();
    await writeAs(page, 'Mango Float');
    await box(page).fill(text);

    await page.reload();
    await expect(box(page)).toHaveValue(text);

    await page.getByRole('link', { name: 'Change name' }).tap();
    await expect(nameBox(page)).toHaveValue('Mango Float');
    await typeName(page, 'Extra Rice');
    await expect(box(page)).toHaveValue(text);

    await button(page, 'Slip it under the door').tap();
    await button(page, 'Let it go').tap();
    await goOnToSent(page);
    await expect(page.locator('.signature bdi')).toHaveText('Extra Rice');
    expect(await savedRows(text)).toHaveLength(1);

    await button(page, 'Knock again').tap();
    await expect(box(page)).toHaveValue('');
});

test('check 12: shut while someone writes, the text stays and My confessions works', async ({ page, savedRows }) => {
    const sent = unique('Sent before.');
    const text = unique('Too late.');
    await writeAs(page, 'Mango Float');
    await sendAndWait(page, sent);
    await button(page, 'Knock again').tap();

    await box(page).fill(text);
    await page.setExtraHTTPHeaders({ 'X-Test-Switched-Off': '1' });
    await button(page, 'Slip it under the door').tap();
    await button(page, 'Let it go').tap();

    await expect(alert(page)).toHaveText(CLOSED);
    await expect(box(page)).toHaveValue(text);
    await expect(button(page, 'Let it go')).toBeHidden();
    await expect(button(page, 'Slip it under the door')).toBeHidden();
    expect(await savedRows(text)).toHaveLength(0);

    await page.goto('/mine');
    await expect(page.getByText(sent)).toBeVisible();
});

test.describe('without the script', () => {
    test.use({ javaScriptEnabled: false });

    test('sending works and the text always comes back', async ({ page, savedRows }) => {
        const mark = unique();
        const text = `\n\n${mark}\n<b>bold</b> 😀\n`;
        await writeAs(page, 'Mango Float');

        await button(page, 'Slip it under the door').tap();
        await expect(alert(page)).toHaveText(BLANK);

        await box(page).fill(text);
        await button(page, 'Slip it under the door').tap();
        await button(page, 'Not yet').tap();
        await expect(box(page)).toHaveValue(text);
        await button(page, 'Slip it under the door').tap();

        await page.setExtraHTTPHeaders({ 'X-Test-Database-Down': '1' });
        await button(page, 'Let it go').tap();
        await expect(alert(page)).toHaveText(NOT_SENT);
        await expect(box(page)).toHaveValue(text);

        await page.setExtraHTTPHeaders({});
        await button(page, 'Let it go').tap();
        await expect(sentHeading(page)).toBeVisible();
        // The yellow note is here too, without the animation before it.
        expect(await (await page.request.get('/_test/quotes')).json()).toContain(
            (await page.locator('.is-yellow .quote').textContent()).trim(),
        );
        expect((await savedRows(mark)).map((row) => row.confession)).toEqual([text]);

        await button(page, 'My confessions').tap();
        await expect(page.getByText(mark)).toBeVisible();
    });
});
