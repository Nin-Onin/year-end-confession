/*
 * What the browser tests share.
 */

import { randomInt, randomUUID } from 'node:crypto';
import { test as base, expect } from '@playwright/test';
import { portFor } from '../../playwright.config.js';

export { expect };

export const NOT_SENT = 'Not sent. Your message is still here. Check your connection and try again.';
export const CLOSED = "Onin isn't taking new confessions right now.";
export const LOGGED_OUT = "You're logged out. Your message is still here. Log in again, then send it.";
export const LOGIN_FAILED = "Google didn't log you in. Try again, or use another Google account.";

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

/** Text that no other test sends, so a test can look up exactly what it saved. */
export const unique = (words = 'Salamat, Onin.') => `${words} ${randomUUID()}`;

/** A Google account that no other test uses. */
export const someEmail = (name = 'maria.santos') => `${name}${randomInt(1e12)}@gmail.com`;

/** A button that opens another page is a link that looks like one. */
export const button = (page, name) =>
    page
        .getByRole('button', { name, exact: true })
        .or(page.getByRole('link', { name, exact: true }).and(page.locator('.button')));
/** What the browser inside Messenger says about itself on Android. */
export const MESSENGER_ON_ANDROID =
    'Mozilla/5.0 (Linux; Android 14; SM-A546E Build/UP1A.231005.007; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/131.0.6778.135 Mobile Safari/537.36 [FB_IAB/Orca-Android;FBAV/487.0.0.42.109;]';
/** The error on the page. An error that isn't there yet is an empty line. */
export const alert = (page) => page.getByRole('alert').filter({ hasText: /\S/ });
export const nameBox = (page) => page.getByLabel('What should Onin call you?');
export const box = (page) => page.getByRole('textbox', { name: /What do you want to say to ONIN/ });
/** The name on the slip, on Write. */
export const nameOnSlip = (page) => page.locator('[data-write] .slip-from .slip-text');
export const sentHeading = (page) => page.getByRole('heading', { name: 'Sent to ONIN.' });
/** The pop-up with the fireworks, right after a confession is saved. */
export const newYear = (page) => page.getByRole('dialog', { name: 'Happy New Year!' });

/** Logs in without Google's page. google-login.spec.js goes the whole way. */
export async function logInWithGoogle(page, email) {
    expect(await page.request.get(`/_test/log-in?email=${encodeURIComponent(email)}`)).toBeOK();
}

/** Picks an account on the page that plays Google's part. */
export async function passGoogle(page, email) {
    await page.getByLabel('Email or phone').fill(email);
    await page.getByRole('button', { name: 'Next' }).tap();
}

/** Someone who isn't logged in yet does that first, with an account of their own. */
export async function writeAs(page, name) {
    const cookies = await page.context().cookies();

    if (!cookies.some((cookie) => cookie.name === 'sender')) {
        await logInWithGoogle(page, someEmail());
    }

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

/** Ends the pop-up with a key, so a test doesn't have to wait for all of it. */
export async function goOnToSent(page) {
    await expect(newYear(page)).toBeVisible();
    // It skips a tap or a key in its first 0.4 seconds.
    await page.waitForTimeout(450);
    await page.keyboard.press('Escape');
    await expect(sentHeading(page)).toBeVisible();
}

/** Write is the page that says which Google account is logged in. */
export async function expectAccount(page, email) {
    await writeAs(page, 'Seatmate');
    await expect(page.getByText(`may contact you at ${email}.`)).toBeVisible();
}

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
    await button(page, 'Log in').tap();
}
