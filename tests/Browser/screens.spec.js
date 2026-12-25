import { check } from './layout.js';
import {
    added,
    addPictures,
    alert,
    box,
    button,
    CLOSED,
    expect,
    logIn,
    NOT_SENT,
    openCode,
    picture,
    send,
    sendAndGetCode,
    test,
    TOO_MANY,
    typeLogin,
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

const PHONES = [320, 360, 390, 430, 699];
const COMPUTERS = [700, 768, 1440, 1024];

test("Onin's login", async ({ page }) => {
    await page.goto('/admin/login');
    await check(page, 'login');
    for (let i = 0; i < 5; i++) {
        await typeLogin(page, `${'someone.with.a.long.name'.repeat(2)}@example.com`, 'another password');
        await expect(alert(page)).toHaveText("That email or password isn't right. Try again.");
    }
    await check(page, 'login-wrong');
    await typeLogin(page, 'someone@example.com', 'another password');
    await expect(alert(page)).toHaveText('Too many failed logins. Wait 15 minutes and try again.');
    await check(page, 'login-too-many');
});

test("Onin's page", async ({ page, save }) => {
    const id = unique('').trim();
    await logIn(page, id);
    await check(page, 'admin-empty', [...PHONES, 360]);
    await check(page, 'admin-empty-wide', COMPUTERS);

    await save([
        [LONGEST_NAME, LONG_TEXT],
        ['Seatmate', 'It bothered me when you stopped replying. I thought I did something wrong. '.repeat(3)],
        ['Secret Admirer', 'Salamat, Onin. You helped me more than you know.'],
        ['Ñ 😀', `=1+1\n\n\n${'w'.repeat(300)}`],
        ...Array.from({ length: 23 }, (_, i) => [`Sender ${i + 1}`, 'Salamat, Onin.']),
    ].map(([anonymous_name, confession], i) => ({
        anonymous_name,
        confession: `${confession}\n${id}`,
        confessed_at: new Date(Date.UTC(2026, 11, 28, 13, 14) - i * 3_600_000).toISOString(),
    })));
    await page.goto('/admin');
    await expect(page.getByText('Page 1 of 2')).toBeVisible();
    await check(page, 'admin', [...PHONES, 360]);
    await check(page, 'admin-wide', COMPUTERS);

    while ((await button(page, 'Read all').count()) > 0) {
        await button(page, 'Read all').first().tap();
    }
    await check(page, 'admin-read-all', [...PHONES, 360]);
    await check(page, 'admin-read-all-wide', COMPUTERS);

    await page.getByRole('link', { name: 'Older' }).tap();
    await expect(page.getByText('Page 2 of 2')).toBeVisible();
    await check(page, 'admin-last-page', [...PHONES, 360]);
});

test("Onin's page with pictures, switched off", async ({ browser, page }) => {
    const text = unique();
    const sender = await (await browser.newContext()).newPage();
    await writeAs(sender, 'Secret Admirer');
    // Upright, wide, very tall and tiny.
    await addPictures(sender, [picture(300, 400), picture(1200, 400), picture(100, 1500), picture(2, 2)]);
    await sendAndGetCode(sender, text);
    await button(sender, 'My confessions').tap();
    await allLoaded(sender.locator('main li img'));
    await check(sender, 'mine-four-pictures');

    await logIn(page, text, { 'X-Test-Switched-Off': '1' });
    await expect(page.getByText('Accept new confessions: OFF')).toBeVisible();
    await allLoaded(page.locator('td img'));
    await check(page, 'admin-pictures', [...PHONES, 360]);
    await check(page, 'admin-pictures-wide', COMPUTERS);
});

async function allLoaded(images) {
    await expect(images).toHaveCount(4);
    for (const image of await images.all()) {
        await image.scrollIntoViewIfNeeded();
        await expect(image).toHaveJSProperty('complete', true);
    }
}
