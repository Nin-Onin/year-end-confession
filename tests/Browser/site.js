/*
 * What the browser tests share.
 */

import { randomInt, randomUUID } from 'node:crypto';
import { test as base, expect } from '@playwright/test';
import { portFor } from '../../playwright.config.js';

export { expect };

export const BLANK = "The page is still blank. Even 'hi' counts.";
export const TOO_LONG = "That's over 5,000 characters, too thick to fit under a door. Split it into two.";
export const NOT_SENT = "It didn't make it under the door. Your words are still here. Check your connection and try again.";
export const CLOSED = "The door is shut for now. I'm not taking new confessions.";

export const test = base.extend({
    // Every worker has a server of its own.
    baseURL: ({}, use, testInfo) => use(`http://127.0.0.1:${portFor(testInfo.parallelIndex)}`),

    // Whatever a test does, its page never asks another site for anything (SPEC.md, section 5).
    page: async ({ page, baseURL }, use) => {
        const elsewhere = [];
        page.on('request', (request) => {
            if (/^(http|ws)/.test(request.url()) && !request.url().startsWith(baseURL)) {
                elsewhere.push(request.url());
            }
        });
        await use(page);
        expect(elsewhere).toEqual([]);
    },

    // Every test is on a network of its own, so its failed logins don't count in another.
    extraHTTPHeaders: ({}, use) =>
        use({ 'X-Test-Network': `10.${randomInt(256)}.${randomInt(256)}.${randomInt(256)}` }),

    // Looks in the database for confessions that contain the given words.
    savedRows: ({ request }, use) =>
        use(async (words) => (await request.post('/_test/rows', { data: { containing: words } })).json()),

    // Puts confessions straight into the database.
    save: ({ request }, use) =>
        use(async (rows) => expect(await request.post('/_test/save', { data: rows })).toBeOK()),

    // Adds pictures, each as [width, height], to the confession that contains the given
    // words. Senders can't add any, but the ones from before still show.
    addPictures: ({ request }, use) =>
        use(async (words, sizes) => {
            expect(await request.post('/_test/pictures', { data: { containing: words, sizes } })).toBeOK();
        }),
});

/** Text that no other test sends, so a test can look up exactly what it saved. Its parts are short, so they fit on a line. */
export const unique = (words = 'Salamat, Onin.') => `${words} ${randomUUID().match(/\w{4}/g).slice(0, 5).join('-')}`;

/** A button that opens another page is a link that looks like one. */
export const button = (page, name) =>
    page
        .getByRole('button', { name, exact: true })
        .or(page.getByRole('link', { name, exact: true }).and(page.locator('.button')));
/** The error on the page. An error that isn't there yet is an empty line. */
export const alert = (page) => page.getByRole('alert').filter({ hasText: /\S/ });
export const nameBox = (page) => page.getByLabel("Who's there?");
export const box = (page) => page.getByRole('textbox', { name: 'Say it here' });
export const sentHeading = (page) => page.getByRole('heading', { name: 'You said it.' });
/** What fills the screen right after a confession is saved. */
export const answer = (page) => page.getByRole('dialog', { name: 'A note slides back under the door' });

/** Makes up a name on the first page, which leads to Write. */
export async function writeAs(page, name) {
    await page.goto('/');
    await typeName(page, name);
}

export async function typeName(page, name) {
    await nameBox(page).fill(name);
    await button(page, "That's me. Sort of.").tap();
    await expect(page.getByRole('heading', { level: 1 })).toHaveText(`${name} who?`);
}

/** Writes this and sends it, without waiting for the answer. */
export async function send(page, text) {
    await box(page).fill(text);
    await button(page, 'Slip it under the door').tap();
    await button(page, 'Let it go').tap();
}

/** Sends it, and goes on to Sent as soon as it's saved. */
export async function sendAndWait(page, text) {
    await send(page, text);
    await goOnToSent(page);
}

/** Ends the animation with a key, so a test doesn't have to wait for all of it. */
export async function goOnToSent(page) {
    await expect(answer(page)).toBeVisible();
    // It skips a tap or a key in its first 0.4 seconds.
    await page.waitForTimeout(450);
    await page.keyboard.press('Escape');
    await expect(sentHeading(page)).toBeVisible();
}

/** Logs in as Onin, who then sees only confessions with these words in the name or the text. */
export async function logIn(page, words, headers = {}) {
    const email = await (await page.request.post('/_test/account')).text();
    await page.setExtraHTTPHeaders({ 'X-Test-Only': words, ...headers });
    await page.goto('/admin/login');
    await typeLogin(page, email, 'password');
    await expect(page.getByRole('heading', { name: /^Under the door: \d+$/ })).toBeVisible();
}

export async function typeLogin(page, email, password) {
    await page.getByLabel('Email').fill(email);
    await page.getByLabel('Password').fill(password);
    await button(page, 'Unlock').tap();
}
