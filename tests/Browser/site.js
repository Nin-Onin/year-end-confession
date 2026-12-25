/*
 * What the browser tests share.
 */

import { randomInt, randomUUID } from 'node:crypto';
import { test as base, expect } from '@playwright/test';
import { portFor } from '../../playwright.config.js';

export { expect };

export const NOT_SENT = 'Not sent. Your message is still here. Check your connection and try again.';
export const CLOSED = "Onin isn't taking new confessions right now.";
export const WRONG_CODE = "That code doesn't open anything. Check it and try again.";
export const TOO_MANY = 'Too many wrong codes. Wait 10 minutes and try again.';

export const test = base.extend({
    // Every worker has a server of its own.
    baseURL: ({}, use, testInfo) => use(`http://127.0.0.1:${portFor(testInfo.parallelIndex)}`),

    // Every test is on a network of its own, so its wrong codes don't count in another.
    extraHTTPHeaders: ({}, use) => use({ 'X-Test-Network': someNetwork() }),

    // Looks in the database for confessions that contain the given words.
    savedRows: ({ request }, use) =>
        use(async (words) => (await request.post('/_test/rows', { data: { containing: words } })).json()),
});

export const someNetwork = () => `10.${randomInt(256)}.${randomInt(256)}.${randomInt(256)}`;

/** Text that no other test sends, so a test can look up exactly what it saved. */
export const unique = (words = 'Salamat, Onin.') => `${words} ${randomUUID()}`;

/** A button that opens another page is a link that looks like one. */
export const button = (page, name) =>
    page
        .getByRole('button', { name, exact: true })
        .or(page.getByRole('link', { name, exact: true }).and(page.locator('.button')));
export const alert = (page) => page.getByRole('alert');
export const box = (page) => page.getByRole('textbox', { name: /What do you want to say to ONIN/ });
export const sentHeading = (page) => page.getByRole('heading', { name: 'Sent to ONIN.' });

export async function writeAs(page, name) {
    await page.goto('/name');
    await typeName(page, name);
}

export async function typeName(page, name) {
    await page.getByLabel('Your anonymous name').fill(name);
    await button(page, 'Continue').tap();
    await expect(page.getByText(`Writing as ${name}`)).toBeVisible();
}

export async function send(page, text) {
    await box(page).fill(text);
    await button(page, 'Send to ONIN').tap();
    await button(page, 'Yes, send it').tap();
}

/** Sends a confession and returns its code. */
export async function sendAndGetCode(page, text) {
    await send(page, text);
    await expect(sentHeading(page)).toBeVisible();

    return page.locator('strong').textContent();
}

export async function openCode(page, code) {
    await page.getByLabel('Have a code?').fill(code);
    await button(page, 'Open').tap();
}
