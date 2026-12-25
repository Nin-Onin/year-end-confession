import { box, button, expect, send, sentHeading, test, unique, writeAs } from './site.js';

/*
 * SPEC.md, section 8: after a confession is saved, the page tears off the calendar.
 */

test('the written page tears off in 600 ms, and then Sent opens', async ({ page, savedRows }) => {
    const text = unique();
    await page.clock.install();
    await writeAs(page, 'Secret Admirer');
    // Taller than the page, so a page that falls too far would make the window scroll.
    await page.setViewportSize({ width: 1024, height: 1400 });
    await box(page).fill(text);
    await button(page, 'Send to ONIN').tap();
    await button(page, 'Yes, send it').tap({ trial: true });

    // The clock stands still, so there's time to look at the page while it falls.
    await page.clock.pauseAt(Date.now() + 60_000);
    await button(page, 'Yes, send it').tap();
    await expect(page.locator('body')).toHaveClass('is-torn');
    expect(await savedRows(text)).toHaveLength(1);
    await expect(box(page)).toHaveValue(text);

    // Only the page moves. The strip stays where it is.
    const { moving, takes, changes, tooWide, tooLong } = await page.evaluate(async () => {
        const [tear, ...others] = document.getAnimations();
        const steps = tear.effect.getKeyframes().map(({ offset, computedOffset, easing, composite, ...changes }) => changes);
        await tear.finished;

        return {
            moving: [tear, ...others].map(({ effect }) => effect.target.className),
            takes: tear.effect.getTiming().duration,
            changes: [...new Set(steps.flatMap(Object.keys))].sort(),
            tooWide: document.documentElement.scrollWidth - window.innerWidth,
            tooLong: document.documentElement.scrollHeight - window.innerHeight,
        };
    });
    expect(moving).toEqual(['leaf']);
    expect(takes).toBe(600);
    expect(changes).toEqual(['opacity', 'transform']);
    expect([tooWide, tooLong]).toEqual([0, 0]);

    await page.clock.runFor(599);
    await expect(page).toHaveURL('/write');
    await page.clock.runFor(1);
    await expect(sentHeading(page)).toBeVisible();
});

test('with reduced motion, nothing tears', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await writeAs(page, 'Secret Admirer');
    await page.evaluate(() => {
        window.changes = [];
        new MutationObserver(() => window.changes.push(document.body.className)).observe(document.body, { attributes: true });
    });

    // The page stays, so there's something left to look at.
    const leaving = page.waitForResponse('**/sent');
    await page.route('**/sent', (route) => route.fulfill({ status: 204 }));
    await send(page, unique());
    await leaving;

    expect(await page.evaluate(() => window.changes)).toEqual([]);
    expect(await page.evaluate(() => document.getAnimations().length)).toBe(0);
    await expect(button(page, 'Sending…')).toBeVisible();
});
