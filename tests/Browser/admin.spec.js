import { readFileSync } from 'node:fs';
import {
    addPictures,
    alert,
    box,
    button,
    CLOSED,
    expect,
    logIn,
    picture,
    send,
    sentHeading,
    test,
    typeLogin,
    unique,
    writeAs,
} from './site.js';

/*
 * SPEC.md, section 6: Onin's page. tests/Feature covers what the server sends, with
 * 1,000 confessions. These cover what only a browser can show.
 */

/** Something to recognize one test's confessions by. */
const newId = () => unique('').trim();

const rows = (page) => page.locator('tbody').getByRole('row');
const cell = (row, number) => row.getByRole('cell').nth(number - 1);
/** The text of a confession, in its cell. */
const textIn = (row) => cell(row, 2).locator('p').first();
const lines = (text) =>
    text.evaluate((element) => Math.round(element.clientHeight / parseFloat(getComputedStyle(element).lineHeight)));

test('check 14: only the right login opens the page, and Back shows nothing after logging out', async ({ page, save }) => {
    const text = unique();
    await save([{ anonymous_name: 'Secret Admirer', confession: text }]);

    await page.goto('/admin');
    await expect(page).toHaveURL('/admin/login');
    await typeLogin(page, 'someone@example.com', 'another password');
    await expect(alert(page)).toHaveText("That email or password isn't right. Try again.");
    await expect(page.getByLabel('Email')).toHaveValue('someone@example.com');
    await expect(page.getByLabel('Password')).toHaveValue('');
    await expect(page.getByLabel('Password')).toBeFocused();

    await logIn(page, text);
    await expect(textIn(rows(page))).toHaveText(text);
    await page.reload();
    await expect(textIn(rows(page))).toHaveText(text);

    await button(page, 'Log out').tap();
    await expect(page).toHaveURL('/admin/login');
    for (let i = 0; i < 3; i++) {
        await page.goBack();
        expect(await page.content(), `after going back to ${page.url()}`).not.toContain(text);
    }
    await page.goto('/admin');
    await expect(page).toHaveURL('/admin/login');
});

test('check 8: Onin sees a confession exactly as it was typed', async ({ browser, page }) => {
    const id = newId();
    const name = '<script>alert(2)</script> ñ 😀';
    const text = `\n${id}\n<script>alert(1)</script> <b>&amp;</b> 😀 ñ https://example.com\n\n\n\n\n\n\n\n\n\n   after ten line breaks`;
    let alerts = 0;
    page.on('dialog', (dialog) => {
        alerts++;
        dialog.dismiss();
    });

    const sender = await (await browser.newContext()).newPage();
    await writeAs(sender, name);
    await send(sender, text);
    await expect(sentHeading(sender)).toBeVisible();

    await logIn(page, id);
    await button(page, 'Read all').tap();
    // innerText is what's on the screen, line breaks and spaces included.
    expect(await textIn(rows(page)).innerText()).toBe(text);
    await expect(cell(rows(page), 1)).toHaveText(name);
    // A web address in a confession never becomes a link.
    await expect(rows(page).getByRole('link')).toHaveCount(0);
    expect(alerts).toBe(0);
});

test('a long confession shows three lines, and "Read all" opens the rest in place', async ({ page, save }) => {
    const id = newId();
    const paragraph = 'You helped me more than you know. '.repeat(4).trim();
    await save([
        { anonymous_name: `A ${id}`, confession: 'One\nTwo\nThree', confessed_at: '2026-12-28 13:03:00+00' },
        { anonymous_name: `B ${id}`, confession: 'One\nTwo\nThree\nFour', confessed_at: '2026-12-28 13:02:00+00' },
        { anonymous_name: `C ${id}`, confession: paragraph, confessed_at: '2026-12-28 13:01:00+00' },
    ]);
    await logIn(page, id);
    const [three, four, long] = [0, 1, 2].map((n) => rows(page).nth(n));

    expect(await lines(textIn(three))).toBe(3);
    await expect(button(three, 'Read all')).toHaveCount(0);

    // With the keyboard, which then goes on from the text and not from the top.
    expect(await lines(textIn(four))).toBe(3);
    await button(four, 'Read all').press('Enter');
    expect(await lines(textIn(four))).toBe(4);
    await expect(button(four, 'Read all')).toHaveCount(0);
    await expect(textIn(four)).toBeFocused();

    // On a wider screen this one fits, so there's nothing more to read.
    expect(await lines(textIn(long))).toBe(3);
    await expect(button(long, 'Read all')).toBeVisible();
    await page.setViewportSize({ width: 1024, height: 640 });
    await expect(button(long, 'Read all')).toHaveCount(0);
    expect(await lines(textIn(long))).toBeLessThanOrEqual(3);
    await page.setViewportSize({ width: 360, height: 640 });
    await button(long, 'Read all').tap();
    expect(await textIn(long).innerText()).toBe(paragraph);

    // What is open stays open when the phone is turned.
    await page.setViewportSize({ width: 340, height: 640 });
    expect(await lines(textIn(four))).toBe(4);
});

test("check 27: pictures are small under the text, and only Onin can open anyone's", async ({ browser, page }) => {
    const text = unique();
    const sender = await (await browser.newContext()).newPage();
    await writeAs(sender, 'Secret Admirer');
    await addPictures(sender, [picture(300, 400), picture(1200, 300)]);
    await send(sender, text);
    await expect(sentHeading(sender)).toBeVisible();

    await logIn(page, text);
    const pictures = rows(page).getByRole('img');
    await expect(pictures).toHaveCount(2);
    const { y, height } = await textIn(rows(page)).boundingBox();
    for (const [i, shape] of [[0, 300 / 400], [1, 1200 / 300]]) {
        await expect(pictures.nth(i)).toHaveJSProperty('complete', true);
        const area = await pictures.nth(i).boundingBox();
        expect(area.y).toBeGreaterThanOrEqual(y + height);
        expect(area.height).toBeLessThanOrEqual(112);
        expect(area.width / area.height).toBeCloseTo(shape, 1);
    }

    const address = await rows(page).getByRole('link', { name: 'Picture 1' }).getAttribute('href');
    await rows(page).getByRole('link', { name: 'Picture 1' }).tap();
    await expect(page).toHaveURL(address);
    await expect(page.locator('img')).toHaveJSProperty('naturalWidth', 300);
    await page.goBack();
    await expect(textIn(rows(page))).toHaveText(text);

    const stranger = await (await browser.newContext()).newPage();
    expect((await stranger.goto(address)).status()).toBe(404);
});

test('turning the switch off stops someone who is already writing, and their text stays', async ({ browser, page, savedRows }) => {
    const text = unique();
    const ownSwitch = { 'X-Test-Own-Switch': newId() };
    const sender = await (await browser.newContext()).newPage();
    await sender.setExtraHTTPHeaders(ownSwitch);
    await writeAs(sender, 'Secret Admirer');
    await box(sender).fill(text);

    await logIn(page, text, ownSwitch);
    await expect(page.getByText('Accept new confessions: ON')).toBeVisible();
    await button(page, 'Turn off').tap();
    await expect(page.getByText('Accept new confessions: OFF')).toBeVisible();

    await send(sender, text);
    await expect(alert(sender)).toHaveText(CLOSED);
    await expect(box(sender)).toHaveValue(text);
    expect(await savedRows(text)).toEqual([]);

    await button(page, 'Turn on').tap();
    await expect(page.getByText('Accept new confessions: ON')).toBeVisible();
    await sender.reload();
    await send(sender, text);
    await expect(sentHeading(sender)).toBeVisible();
    expect(await savedRows(text)).toHaveLength(1);
});

test('"Download CSV" saves a file with every confession', async ({ page, save }) => {
    const id = newId();
    await save([{ anonymous_name: 'Señor 😀', confession: `=1+1 "${id}"\nñ`, confessed_at: '2026-12-28 13:14:00+00' }]);
    await logIn(page, id);

    const download = page.waitForEvent('download');
    await button(page, 'Download CSV').tap();
    const file = await download;

    expect(file.suggestedFilename()).toMatch(/^confessions-\d{4}-\d\d-\d\d\.csv$/);
    expect(readFileSync(await file.path(), 'utf8')).toBe(
        `\uFEFF"Anonymous Name","Confession","Date Confessed"\r\n"Señor 😀","'=1+1 ""${id}""\nñ","2026-12-28, 21:14"\r\n`,
    );
    // The page itself stays.
    await expect(rows(page)).toHaveCount(1);
});

test('with no confessions, "Copy link" copies the address of the site', async ({ page, baseURL }) => {
    // A stand-in, so the tests never touch the real clipboard.
    await page.addInitScript(() => {
        Object.defineProperty(navigator, 'clipboard', { value: { writeText: async (text) => (window.copied = text) } });
    });
    await logIn(page, newId());

    await expect(page.getByText('No confessions yet. Share your link to get the first one.')).toBeVisible();
    await expect(page.getByRole('table')).toHaveCount(0);
    await button(page, 'Copy link').tap();
    await expect(button(page, 'Copied')).toBeVisible();
    expect(await page.evaluate(() => window.copied)).toBe(baseURL);
    await expect(button(page, 'Copy link')).toBeVisible();
});

test('below 700 px every row is a card, and it stays a table for screen readers', async ({ page, save }) => {
    const id = newId();
    await save([{ anonymous_name: 'Secret Admirer', confession: `Salamat, Onin.\n${id}`, confessed_at: '2026-12-28 13:14:00+00' }]);
    await logIn(page, id);
    const areas = () => Promise.all([1, 2, 3].map((number) => cell(rows(page), number).boundingBox()));
    const heads = page.getByRole('table').getByRole('columnheader');

    await page.setViewportSize({ width: 699, height: 640 });
    const [name, text, date] = await areas();
    expect(name.y + name.height).toBeLessThanOrEqual(text.y);
    expect(text.y + text.height).toBeLessThanOrEqual(date.y);
    expect(await cell(rows(page), 3).innerText()).toBe('28 Dec 2026, 9:14 PM');
    await expect(heads).toHaveText(['Anonymous Name', 'Confession', 'Date Confessed']);

    await page.setViewportSize({ width: 700, height: 640 });
    const columns = await areas();
    expect(columns.map(({ y }) => y)).toEqual(Array(3).fill(columns[0].y));
    expect(columns[0].x + columns[0].width).toBeLessThanOrEqual(columns[1].x);
    expect(columns[1].x + columns[1].width).toBeLessThanOrEqual(columns[2].x);
    expect(await cell(rows(page), 3).innerText()).toBe('28 Dec 2026\n9:14 PM');
    await expect(heads).toHaveText(['Anonymous Name', 'Confession', 'Date Confessed']);
});
