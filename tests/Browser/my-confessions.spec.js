import {
    alert,
    box,
    button,
    expect,
    openCode,
    send,
    sendAndGetCode,
    sentHeading,
    someNetwork,
    test,
    TOO_MANY,
    unique,
    writeAs,
    WRONG_CODE,
} from './site.js';

/*
 * SPEC.md, section 5: only the sender can read a confession.
 */

test('checks 2 and 4: two people with the same name get only their own', async ({ browser, page: ana, savedRows }) => {
    const fromAna = unique('From Ana.');
    await writeAs(ana, 'Secret Admirer');
    const codeOfAna = await sendAndGetCode(ana, fromAna);

    // Everything the server sends to Ben: addresses, headers and pages.
    const ben = await (await browser.newContext()).newPage();
    const received = [];
    ben.on('response', (response) => received.push(everythingIn(response)));

    const fromBen = unique('From Ben.');
    await ben.goto('/');
    await writeAs(ben, 'Secret Admirer');
    await sendAndGetCode(ben, fromBen);
    await button(ben, 'My confessions').tap();
    await expect(ben.getByText(fromBen)).toBeVisible();
    await openCode(ben, 'ABCDE-FGH23');
    await expect(alert(ben)).toHaveText(WRONG_CODE);
    await ben.goto('/privacy');

    const everything = (await Promise.all(received)).join('\n').toLowerCase();
    const [{ code_hash: hashOfAna }] = await savedRows(fromAna);
    expect(everything).toContain(fromBen.toLowerCase());
    for (const secret of [fromAna, codeOfAna, codeOfAna.replace('-', ''), hashOfAna]) {
        expect(everything).not.toContain(secret.toLowerCase());
    }

    await ana.goto('/mine');
    await expect(ana.getByRole('listitem')).toHaveCount(1);
    await expect(ana.getByText(fromAna)).toBeVisible();
});

test('check 3: a code opens the same confessions elsewhere, and ten wrong ones mean a wait', async ({ browser, page }) => {
    const text = unique();
    await writeAs(page, 'Secret Admirer');
    const code = await sendAndGetCode(page, text);

    const fresh = await (await browser.newContext()).newPage();
    await fresh.goto('/mine');

    for (let i = 0; i < 10; i++) {
        await openCode(fresh, `ABCDE-FGHJ${'23456789KM'[i]}`);
        await expect(alert(fresh)).toHaveText(WRONG_CODE);
        await expect(fresh.getByLabel('Have a code?')).toHaveValue(`ABCDE-FGHJ${'23456789KM'[i]}`);
    }

    await openCode(fresh, code);
    await expect(alert(fresh)).toHaveText(TOO_MANY);
    await expect(fresh.getByText('Nothing here yet.')).toBeVisible();

    // The wait is per network. In lowercase and without the dash it works too.
    await fresh.setExtraHTTPHeaders({ 'X-Test-Network': someNetwork() });
    await openCode(fresh, code.toLowerCase().replace('-', ''));
    await expect(fresh.getByText(text)).toBeVisible();
    await expect(fresh.getByRole('heading', { name: 'Secret Admirer' })).toBeVisible();
    await expect(fresh.getByText(code)).toBeVisible();
});

test('check 13: hiding empties the list, Back does not undo it, and the code does', async ({ page }) => {
    const text = unique();
    // Not "Secret Admirer": the animation on Welcome shows that name to everyone.
    const name = 'Quiet Seatmate';
    await writeAs(page, name);
    const code = await sendAndGetCode(page, text);
    await button(page, 'Write another').tap();
    await box(page).fill('Not sent yet');

    await page.goto('/mine');
    await expect(page.getByText(text)).toBeVisible();
    await page.getByText('Hide from this device').tap();
    await expect(
        page.getByText('Copy your code first. Onin still has your confessions, and your code still opens them.'),
    ).toBeVisible();
    await button(page, 'Hide').tap();
    await expect(page.getByText('Nothing here yet.')).toBeVisible();

    for (let i = 0; i < 4; i++) {
        await page.goBack();
        const left = await page.content();
        for (const hidden of [text, code, name, 'Not sent yet']) {
            expect(left, `after going back to ${page.url()}`).not.toContain(hidden);
        }
    }

    await writeAs(page, 'The next person');
    await expect(box(page)).toHaveValue('');

    await page.goto('/mine');
    await openCode(page, code);
    await expect(page.getByText(text)).toBeVisible();
});

test('confessions are under the name they were sent as, newest first', async ({ page }) => {
    const mark = unique();
    for (const [name, words] of [
        ['Seatmate', 'One'],
        ['Secret Admirer', 'Two'],
        ['Seatmate', 'Three'],
    ]) {
        await writeAs(page, name);
        await send(page, `${mark} ${words}`);
        await expect(sentHeading(page)).toBeVisible();
    }

    await button(page, 'My confessions').tap();
    const groups = page.locator('main section');
    await expect(groups).toHaveCount(2);
    await expect(groups.nth(0)).toContainText(new RegExp(`Seatmate.*${mark} Three.*${mark} One`, 's'));
    await expect(groups.nth(1)).toContainText(new RegExp(`Secret Admirer.*${mark} Two`, 's'));
});

async function everythingIn(response) {
    // A redirect has no body to read.
    const body = await response.text().catch(() => '');

    return [response.url(), JSON.stringify(await response.allHeaders()), body].join('\n');
}
