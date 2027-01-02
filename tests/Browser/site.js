/*
 * What the browser tests share.
 */

import { randomInt, randomUUID } from 'node:crypto';
import { test as base, expect } from '@playwright/test';
import { portFor } from '../../playwright.config.js';

export { expect };

export const BLANK = 'Write something first.';
export const TOO_LONG = "That's over 5,000 characters. Shorten it a little and send again.";
export const NOT_SENT = 'Not sent. Your message is still here. Check your connection and try again.';
export const CLOSED = "Onin isn't taking new confessions right now.";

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
export const nameBox = (page) => page.getByLabel('What should I call you?');
export const box = (page) => page.getByRole('textbox', { name: /What do you need me to know/ });
/** The name on the slip, on Write. */
export const nameOnSlip = (page) => page.locator('[data-write] .slip-from .slip-text');
export const sentHeading = (page) => page.getByRole('heading', { name: 'Sent to ONIN.' });
/** What fills the screen right after a confession is saved. */
export const answer = (page) => page.getByRole('dialog', { name: /^Thank you / });

/** Makes up a name, which leads to Write. */
export async function writeAs(page, name) {
    await page.goto('/name');
    await typeName(page, name);
}

export async function typeName(page, name) {
    await nameBox(page).fill(name);
    await button(page, 'Continue to write your confession').tap();
    await expect(nameOnSlip(page)).toHaveText(name);
}

/** Writes this and sends it, without waiting for the answer. */
export async function send(page, text) {
    await box(page).fill(text);
    await button(page, 'Send to ONIN').tap();
    await button(page, 'Yes, send it').tap();
}

/** Sends it, and goes on to Sent as soon as it's saved. */
export async function sendAndWait(page, text) {
    await send(page, text);
    await goOnToSent(page);
}

/** Ends the animation with a key, so a test doesn't have to wait for all of it. */
export async function goOnToSent(page) {
    await expect(answer(page)).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(sentHeading(page)).toBeVisible();
}

/**
 * On a real phone, Back can show a page straight from memory, exactly as it was left.
 * Playwright's browsers never do, so this acts it out: the next page never arrives, and this
 * one is told it has just come back from memory. Returns what is on the screen right after,
 * before the server could answer.
 */
export const comeBackFromMemory = (page) =>
    page.evaluate(() => {
        window.dispatchEvent(new PageTransitionEvent('pagehide', { persisted: true }));
        window.dispatchEvent(new PageTransitionEvent('pageshow', { persisted: true }));

        return document.documentElement.innerText;
    });

/** Logs in as Onin, who then sees only confessions with these words in the name or the text. */
export async function logIn(page, words, headers = {}) {
    const email = await (await page.request.post('/_test/account')).text();
    await page.setExtraHTTPHeaders({ 'X-Test-Only': words, ...headers });
    await page.goto('/admin/login');
    await typeLogin(page, email, 'password');
    await expect(page.getByRole('heading', { name: /^Confessions: \d+$/ })).toBeVisible();
}

export async function typeLogin(page, email, password) {
    await page.getByLabel('Email').fill(email);
    await page.getByLabel('Password').fill(password);
    // The next page can have the same error as this one, so its text doesn't say that it's there.
    const nextPage = page.waitForEvent('domcontentloaded');
    await button(page, 'Log in').tap();
    await nextPage;
}
