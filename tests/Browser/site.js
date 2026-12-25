/*
 * What the browser tests share.
 */

import { randomBytes, randomInt, randomUUID } from 'node:crypto';
import { crc32, deflateSync } from 'node:zlib';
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

    // Every test is on a network of its own, so its wrong codes don't count in another.
    extraHTTPHeaders: ({}, use) => use({ 'X-Test-Network': someNetwork() }),

    // Looks in the database for confessions that contain the given words.
    savedRows: ({ request }, use) =>
        use(async (words) => (await request.post('/_test/rows', { data: { containing: words } })).json()),

    // Puts confessions straight into the database.
    save: ({ request }, use) =>
        use(async (rows) => expect(await request.post('/_test/save', { data: rows })).toBeOK()),
});

export const someNetwork = () => `10.${randomInt(256)}.${randomInt(256)}.${randomInt(256)}`;

/** Text that no other test sends, so a test can look up exactly what it saved. */
export const unique = (words = 'Salamat, Onin.') => `${words} ${randomUUID()}`;

/** A button that opens another page is a link that looks like one. */
export const button = (page, name) =>
    page
        .getByRole('button', { name, exact: true })
        .or(page.getByRole('link', { name, exact: true }).and(page.locator('.button')));
/** The error on the page. An error that isn't there yet is an empty line. */
export const alert = (page) => page.getByRole('alert').filter({ hasText: /\S/ });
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

export async function openCode(page, code) {
    await page.getByLabel('Have a code?').fill(code);
    await button(page, 'Open').tap();
}

/** Taps "Add pictures" and picks these files, the way a phone's own picker does. */
export async function addPictures(page, files) {
    const picker = page.waitForEvent('filechooser');
    await button(page, 'Add pictures').tap();
    await (await picker).setFiles(files);
}

/** The pictures that are ready to send. */
export const added = (page) => page.locator('[data-picture-list] img');

/**
 * A picture file of this size to pick. It's plain gray, or noise, which is the
 * hardest thing there is to make small.
 */
export function picture(width, height, isNoise = false) {
    const rowBytes = 1 + width * 3; // A zero, then red, green and blue for each pixel.
    const pixels = isNoise ? randomBytes(rowBytes * height) : Buffer.alloc(rowBytes * height, 0x80);

    for (let row = 0; row < height; row++) {
        pixels[row * rowBytes] = 0;
    }

    const size = Buffer.alloc(13);
    size.writeUInt32BE(width, 0);
    size.writeUInt32BE(height, 4);
    size.set([8, 2], 8);

    return {
        name: `${width} by ${height}.png`,
        mimeType: 'image/png',
        buffer: Buffer.concat([
            Buffer.from('89504e470d0a1a0a', 'hex'),
            pngPart('IHDR', size),
            pngPart('IDAT', deflateSync(pixels)),
            pngPart('IEND'),
        ]),
    };
}

function pngPart(name, content = Buffer.alloc(0)) {
    const part = Buffer.alloc(content.length + 12);
    part.writeUInt32BE(content.length, 0);
    part.write(name, 4);
    content.copy(part, 8);
    part.writeUInt32BE(crc32(part.subarray(4, -4)), content.length + 8);

    return part;
}
