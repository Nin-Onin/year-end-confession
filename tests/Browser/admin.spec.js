import { readFileSync } from 'node:fs';
import {
    alert,
    box,
    button,
    CLOSED,
    expect,
    logIn,
    logInWithGoogle,
    send,
    sendAndWait,
    someEmail,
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
/** What the first cell of a row has in it: the name, and the Google account behind the eye. */
const partsOfTheFirstCell = (row) => ({
    name: cell(row, 1).locator('summary bdi'),
    eye: cell(row, 1).locator('summary'),
    account: cell(row, 1).locator('a'),
    open: cell(row, 1).locator('svg').first(),
    crossed: cell(row, 1).locator('svg').last(),
});
const lines = (text) =>
    text.evaluate((element) => Math.round(element.clientHeight / parseFloat(getComputedStyle(element).lineHeight)));

test('check 14: only the right login opens the page, and Back shows nothing after logging out', async ({ page, save }) => {
    const text = unique();
    await save([{ preferred_name: 'Secret Admirer', confession: text }]);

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
    await sendAndWait(sender, text);

    await logIn(page, id);
    await button(page, 'Read all').tap();
    // innerText is what's on the screen, line breaks and spaces included.
    expect(await textIn(rows(page)).innerText()).toBe(text);
    await expect(cell(rows(page), 1).locator('bdi').first()).toHaveText(name);
    // A web address in a confession never becomes a link.
    await expect(cell(rows(page), 2).getByRole('link')).toHaveCount(0);
    expect(alerts).toBe(0);
});

test('check 30: the eye shows the Google account under the name, and hides it again', async ({ browser, page }) => {
    const text = unique();
    const email = someEmail();
    const sender = await (await browser.newContext()).newPage();
    await logInWithGoogle(sender, email);
    await writeAs(sender, 'Secret Admirer');
    await sendAndWait(sender, text);

    await logIn(page, text);
    const { name, eye, account, open, crossed } = partsOfTheFirstCell(rows(page));
    await expect(name).toBeVisible();
    await expect(open).toBeVisible();
    await expect(crossed).toBeHidden();
    await expect(account).toBeHidden();

    // On the eye itself, at the right side of the card.
    const { x, y, width, height } = await open.boundingBox();
    const card = await rows(page).boundingBox();
    expect(x + width).toBeGreaterThan(card.x + card.width - 40);
    await page.touchscreen.tap(x + width / 2, y + height / 2);
    await expect(account).toBeVisible();
    await expect(account).toHaveAttribute('href', `mailto:${email}`);
    await expect(rows(page).getByText('Maria Santos')).toBeVisible();
    await expect(open).toBeHidden();
    await expect(crossed).toBeVisible();
    expect((await account.boundingBox()).y).toBeGreaterThan((await name.boundingBox()).y + 20);

    await eye.tap();
    await expect(account).toBeHidden();
    await expect(open).toBeVisible();

    // The next time someone opens the page, nothing shows.
    await eye.tap();
    await page.reload();
    await expect(account).toBeHidden();
});

test('check 30: the eye works with the keyboard and without the script, and old ones have none', async ({ browser, page, request, save }) => {
    const id = newId();
    await save([{ preferred_name: 'Secret Admirer', confession: `New ${id}`, confessed_at: '2026-12-28 13:14:00+00' }]);
    expect(await request.post('/_test/save-old', {
        data: { preferred_name: 'Seatmate', confession: `Old ${id}`, confessed_at: '2026-12-25 13:14:00+00' },
    })).toBeOK();
    await logIn(page, id);
    const { cookies } = await page.context().storageState();
    const noScript = await browser.newContext({
        storageState: { cookies, origins: [] },
        javaScriptEnabled: false,
        viewport: { width: 1024, height: 640 },
        extraHTTPHeaders: { 'X-Test-Only': id },
    });
    const plain = await noScript.newPage();
    await plain.goto('/admin');

    const [recent, old] = await rows(plain).all();
    const { eye, account } = partsOfTheFirstCell(recent);
    await eye.press('Enter');
    await expect(account).toHaveText('maria.santos@gmail.com');
    await eye.press('Enter');
    await expect(account).toBeHidden();

    await expect(cell(old, 1)).toHaveText('Seatmate');
    await expect(cell(old, 1).locator('summary')).toHaveCount(0);
    await noScript.close();
});

test('a long confession shows three lines, and "Read all" opens the rest in place', async ({ page, save }) => {
    const id = newId();
    const paragraph = 'You helped me more than you know. '.repeat(4).trim();
    await save([
        { preferred_name: `A ${id}`, confession: 'One\nTwo\nThree', confessed_at: '2026-12-28 13:03:00+00' },
        { preferred_name: `B ${id}`, confession: 'One\nTwo\nThree\nFour', confessed_at: '2026-12-28 13:02:00+00' },
        { preferred_name: `C ${id}`, confession: paragraph, confessed_at: '2026-12-28 13:01:00+00' },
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
    await page.setViewportSize({ width: 1440, height: 640 });
    await expect(button(long, 'Read all')).toHaveCount(0);
    expect(await lines(textIn(long))).toBeLessThanOrEqual(3);
    await page.setViewportSize({ width: 360, height: 640 });
    await button(long, 'Read all').tap();
    expect(await textIn(long).innerText()).toBe(paragraph);

    // What is open stays open when the phone is turned.
    await page.setViewportSize({ width: 340, height: 640 });
    expect(await lines(textIn(four))).toBe(4);
});

test('check 27: pictures from before are small under the text, and only Onin can open them', async ({ addPictures, browser, page, save }) => {
    const text = unique();
    await save([{ preferred_name: 'Secret Admirer', confession: text }]);
    await addPictures(text, [[300, 400], [1200, 300]]);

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

    // The browser's own picture viewer isn't blocked by the site's security policy.
    const complaints = [];
    page.on('console', (message) => message.type() === 'error' && complaints.push(message.text()));
    const address = await rows(page).getByRole('link', { name: 'Picture 1' }).getAttribute('href');
    await rows(page).getByRole('link', { name: 'Picture 1' }).tap();
    await expect(page).toHaveURL(address);
    await expect(page.locator('img')).toHaveJSProperty('naturalWidth', 300);
    expect(complaints).toEqual([]);
    await page.goBack();
    await expect(textIn(rows(page))).toHaveText(text);

    const stranger = await (await browser.newContext()).newPage();
    expect((await stranger.goto(address)).status()).toBe(404);
});

test('check 28: the trash can asks first, and then only that confession is gone', async ({ page, save, savedRows }) => {
    const id = newId();
    const texts = ['One', 'Two', 'Three', 'Four', 'Five', 'Six'].map((word) => `${word} ${id}`);
    await save(texts.map((confession, i) => ({
        preferred_name: 'Secret Admirer',
        confession,
        confessed_at: `2026-12-28 13:0${9 - i}:00+00`,
    })));
    await logIn(page, id);
    const five = rows(page).filter({ hasText: 'Five' });
    const ask = five.locator('.delete summary');
    const question = five.getByText("Delete this? You can't get it back.");
    // The place on the page, and not on the screen, because a tap can scroll.
    const placeOnPage = (part) =>
        part.evaluate((element) => {
            const { top, left, width, height } = element.getBoundingClientRect();
            return { top: top + window.scrollY, left, width, height };
        });
    const placeOfSix = async () => (await placeOnPage(rows(page).nth(5))).top;
    const before = await placeOfSix();

    // It's only an icon, so screen readers need its name.
    await expect(question).toBeHidden();
    await expect(ask).toHaveText(/^\s*Delete\s*$/, { useInnerText: true });
    const { width, height } = await ask.boundingBox();
    expect([width, height]).toEqual([44, 44]);

    // A double tap opens the question and closes it again.
    await ask.tap();
    await ask.tap();
    await expect(question).toBeHidden();
    await expect(ask).toHaveText(/^\s*Delete\s*$/, { useInnerText: true });

    // The "x" is where the trash can was, and the question lies over the next row, so nothing
    // on the page jumps.
    const trashCan = await placeOnPage(ask);
    await ask.tap();
    await expect(question).toBeVisible();
    await expect(ask).toHaveText(/^\s*Cancel\s*$/, { useInnerText: true });
    expect(await placeOnPage(ask)).toEqual(trashCan);
    expect(await placeOfSix()).toBe(before);

    // Opening another one closes it, so two questions never lie over each other.
    await rows(page).filter({ hasText: 'Two' }).locator('.delete summary').tap();
    await expect(question).toBeHidden();
    await ask.tap();
    await expect(question).toBeVisible();
    expect(await savedRows(id)).toHaveLength(6);

    await button(five, 'Yes, delete it').tap();
    await expect(page.getByRole('heading', { name: 'Confessions: 5' })).toBeVisible();
    const left = texts.filter((text) => !text.startsWith('Five'));
    expect((await savedRows(id)).map(({ confession }) => confession)).toEqual(left);
    await expect(rows(page).locator('[data-fold]')).toHaveText(left);
    // Back where Onin was, and not at the top of the page.
    await expect(rows(page).filter({ hasText: 'Four' })).toBeInViewport();
    expect(await page.evaluate(() => window.scrollY)).toBeGreaterThan(0);
});

test('the trash can works with the keyboard, on a wide screen and without the script', async ({ browser, page, save, savedRows }) => {
    const id = newId();
    await save(['One', 'Two'].map((word) => ({ preferred_name: 'Secret Admirer', confession: `${word} ${id}` })));
    await logIn(page, id);
    const { cookies } = await page.context().storageState();
    const noScript = await browser.newContext({
        storageState: { cookies, origins: [] },
        javaScriptEnabled: false,
        viewport: { width: 1024, height: 640 },
        extraHTTPHeaders: { 'X-Test-Only': id },
    });
    const plain = await noScript.newPage();
    await plain.goto('/admin');

    const ask = rows(plain).filter({ hasText: 'One' }).locator('.delete summary');
    await ask.press('Enter');
    await expect(button(plain, 'Yes, delete it')).toBeVisible();
    await plain.keyboard.press('Tab');
    await expect(button(plain, 'Yes, delete it')).toBeFocused();
    await plain.keyboard.press('Enter');

    await expect(plain.getByRole('heading', { name: 'Confessions: 1' })).toBeVisible();
    expect((await savedRows(id)).map(({ confession }) => confession)).toEqual([`Two ${id}`]);
    await noScript.close();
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
    await sendAndWait(sender, text);
    expect(await savedRows(text)).toHaveLength(1);
});

test('"Download CSV" saves a file with every confession', async ({ page, save }) => {
    const id = newId();
    await save([{ preferred_name: 'Señor 😀', confession: `=1+1 "${id}"\nñ`, confessed_at: '2026-12-28 13:14:00+00' }]);
    await logIn(page, id);

    const download = page.waitForEvent('download');
    await button(page, 'Download CSV').tap();
    const file = await download;

    expect(file.suggestedFilename()).toMatch(/^confessions-\d{4}-\d\d-\d\d\.csv$/);
    expect(readFileSync(await file.path(), 'utf8')).toBe(
        '\uFEFF"Preferred Name","Google Name","Google Email","Confession","Date Confessed"\r\n' +
            `"Señor 😀","Maria Santos","maria.santos@gmail.com","'=1+1 ""${id}""\nñ","2026-12-28, 21:14"\r\n`,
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
    await save([{ preferred_name: 'Secret Admirer', confession: `Salamat, Onin.\n${id}`, confessed_at: '2026-12-28 13:14:00+00' }]);
    await logIn(page, id);
    const areas = () => Promise.all([1, 2, 3].map((number) => cell(rows(page), number).boundingBox()));
    const heads = page.getByRole('table').getByRole('columnheader');

    await page.setViewportSize({ width: 699, height: 640 });
    const [name, text, date] = await areas();
    expect(name.y + name.height).toBeLessThanOrEqual(text.y);
    expect(text.y + text.height).toBeLessThanOrEqual(date.y);
    const time = cell(rows(page), 3).locator('time');
    expect(await time.innerText()).toBe('28 Dec 2026, 9:14 PM');
    await expect(heads).toHaveText(['Preferred Name', 'Confession', 'Date Confessed']);

    await page.setViewportSize({ width: 700, height: 640 });
    const columns = await areas();
    expect(columns.map(({ y }) => y)).toEqual(Array(3).fill(columns[0].y));
    expect(columns[0].x + columns[0].width).toBeLessThanOrEqual(columns[1].x);
    expect(columns[1].x + columns[1].width).toBeLessThanOrEqual(columns[2].x);
    expect(await time.innerText()).toBe('28 Dec 2026\n9:14 PM');
    await expect(heads).toHaveText(['Preferred Name', 'Confession', 'Date Confessed']);
});
