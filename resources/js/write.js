/*
 * The Write page. Its one rule: never lose what someone wrote (SPEC.md, section 4).
 *
 * The form also works without this script, as an ordinary form post.
 */

import { forgetDraft, readDraft, saveDraft } from './draft';
import { setUpPictures } from './pictures';

const SECONDS_TO_WAIT = 30;
// Pictures get more time, enough for a weak phone signal.
const SLOWEST_BYTES_PER_SECOND = 10_000;
const SHOW_COUNTER_FROM = 500;
// As long as the animation "tear" in app.css.
const TEARING_TAKES = 600;
// The second tap of a double tap comes sooner than this.
const DOUBLE_TAP_TAKES = 400;

const form = document.querySelector('[data-write]');

if (form) {
    setUp(form);
}

function setUp(form) {
    const box = form.querySelector('textarea');
    const message = form.querySelector('[data-message]');
    const counter = form.querySelector('[data-counter]');
    const spokenCounter = form.querySelector('[data-counter-spoken]');
    const starters = form.querySelector('[data-starters]');
    const foot = form.querySelector('#send');
    const steps = foot.querySelectorAll('[data-step]');
    // "button", because a hidden field has the sender's name as its value. It could be "send".
    const sendButton = form.querySelector('button[value="send"]');
    const sendLabel = sendButton?.querySelector('span');
    const max = Number(form.dataset.max);
    // Picking a picture goes back a step, so "Send this?" always means everything
    // that's on the page.
    const pictures = setUpPictures(form.querySelector('[data-pictures]'), () => show('write'));

    // Each text gets a key of its own, and keeps it for every retry until a
    // confession is saved. The server saves one text with one key only once.
    const keys = new Map([[box.defaultValue, form.elements.submit_key.value]]);

    // The buttons are missing while Onin isn't taking new confessions.
    let isOpen = steps.length > 0;
    let isSending = false;
    let spokenTimer;

    const draft = readDraft();

    if (draft?.key) {
        keys.set(draft.text, draft.key);
    }

    if (draft && box.value === '') {
        box.value = draft.text;
    }

    // The box can already have text in it: typed before this script loaded, or sent
    // back by the server.
    keepDraft();

    box.addEventListener('input', () => {
        keepDraft();
        clearError();
        fit();
        countDown();
    });

    // On a phone, "Send to ONIN" stays in sight from now on.
    box.addEventListener('focus', () => document.documentElement.classList.add('is-writing'));

    starters.hidden = false;
    starters.addEventListener('click', (event) => {
        const chosen = event.target.closest('button');

        if (chosen) {
            box.placeholder = chosen.dataset.hint;
            starters.querySelectorAll('button').forEach((starter) => {
                starter.setAttribute('aria-pressed', String(starter === chosen));
            });
        }
    });

    onClick('review', async () => {
        await pictures.ready();

        const problem = problemWith(box.value);

        if (problem) {
            say(problem, true);
        } else {
            clearError();
            show('confirm');
            form.querySelector('[data-step="confirm"] p').focus();
        }
    });

    onClick('edit', () => {
        if (!isSending) {
            clearError();
            show('write');
            box.focus();
        }
    });

    onClick('send', send);

    window.addEventListener('pageshow', (event) => {
        // Back from another page, the browser can show this one exactly as it was
        // left, even halfway through sending.
        if (event.persisted && steps.length > 0) {
            isOpen = true;
            document.body.classList.remove('is-torn');
            setSending(false);
            clearError();
            show('write');
        }

        fit();
        countDown();
    });
    window.addEventListener('resize', fit);
    // The site's own font can arrive after the page, and breaks lines in other places.
    document.fonts.addEventListener('loadingdone', fit);

    fit();
    countDown();

    async function send() {
        if (isSending) {
            return;
        }

        const text = box.value;
        const problem = problemWith(text);

        if (problem) {
            show('write');
            say(problem, true);

            return;
        }

        if (!keys.has(text)) {
            keys.set(text, newKey());
        }

        keepDraft();
        clearError();
        setSending(true);

        const answer = await deliver(text, keys.get(text));

        if (answer.saved === true) {
            // Only now is it safe to let go of the text.
            forgetDraft();
            keys.clear();
            await tearOff();
            box.value = '';
            pictures.clear();
            window.location.assign('/sent');

            return;
        }

        setSending(false);

        if (typeof answer.refused !== 'string') {
            say(form.dataset.notSent);
        } else if (answer.isOpen === false) {
            isOpen = false;
            show(null);
            say(answer.refused);
        } else {
            show('write');
            say(answer.refused, [form.dataset.blank, form.dataset.tooLong].includes(answer.refused));
        }
    }

    /** Tears the page off the calendar, unless the phone asks for less motion. */
    async function tearOff() {
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.body.classList.add('is-torn');
            await new Promise((resolve) => setTimeout(resolve, TEARING_TAKES));
        }
    }

    /**
     * Sends the text with its pictures and returns the server's answer, or {} if
     * none came.
     */
    async function deliver(text, key) {
        let answer = {};

        // An expired page, or a missing cookie, is put right by the server's answer.
        // Each can happen once, so try again straight away.
        for (let tries = 0; tries < 3; tries++) {
            answer = await post(text, key);

            if (typeof answer.token === 'string') {
                form.elements._token.value = answer.token;
            }

            if (answer.again !== true) {
                break;
            }
        }

        return answer;
    }

    async function post(text, key) {
        const files = pictures.files();
        const body = new FormData();

        for (const [field, value] of Object.entries({
            _token: form.elements._token.value,
            anonymous_name: form.elements.anonymous_name.value,
            subject: form.elements.subject.value,
            confession: text,
            submit_key: key,
            step: 'send',
        })) {
            body.append(field, value);
        }

        files.forEach((file) => body.append('pictures[]', file, 'picture.jpg'));

        const bytes = files.reduce((sum, file) => sum + file.size, 0);
        const stop = new AbortController();
        const timer = setTimeout(() => stop.abort(), (SECONDS_TO_WAIT + bytes / SLOWEST_BYTES_PER_SECOND) * 1000);

        try {
            const response = await fetch('/write', {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body,
                signal: stop.signal,
            });

            return Object(await response.json());
        } catch {
            // No connection, no answer in time, or a page that isn't from this site,
            // such as a public Wi-Fi login. None of them means it was saved.
            return {};
        } finally {
            clearTimeout(timer);
        }
    }

    function problemWith(text) {
        if (text.trim() === '') {
            return form.dataset.blank;
        }

        return count(text) > max ? form.dataset.tooLong : '';
    }

    function say(words, isAboutTheText = false) {
        message.textContent = words;
        box.setAttribute('aria-invalid', String(isAboutTheText));
    }

    function clearError() {
        // While Onin isn't taking confessions, that message stays.
        if (isOpen) {
            say('');
        }
    }

    function keepDraft() {
        saveDraft({ text: box.value, key: keys.get(box.value) });
    }

    /** Shows one set of buttons, or neither. Then pictures can't be sent either. */
    function show(name) {
        steps.forEach((step) => (step.hidden = step.dataset.step !== name));
        pictures.show(name !== null);

        // "Yes, send it" comes right under the finger that tapped "Send to ONIN". A double
        // tap must not press it before the sender has read the question.
        foot.style.pointerEvents = 'none';
        setTimeout(() => (foot.style.pointerEvents = ''), DOUBLE_TAP_TAKES);
    }

    function setSending(sending) {
        isSending = sending;
        box.readOnly = sending;
        pictures.lock(sending);

        if (sendButton) {
            // Not "disabled", which would drop the keyboard's place on the page.
            sendButton.setAttribute('aria-disabled', String(sending));
            sendLabel.textContent = sending ? 'Sending…' : 'Yes, send it';
        }
    }

    /** Makes the box as tall as its text. */
    function fit() {
        const scrolledTo = window.scrollY;

        box.style.height = 'auto';
        box.style.height = `${box.scrollHeight + box.offsetHeight - box.clientHeight}px`;

        // Shrinking the box for a moment can make the page jump.
        if (window.scrollY !== scrolledTo) {
            window.scrollTo(0, scrolledTo);
        }
    }

    function countDown() {
        const left = max - count(box.value);
        const words = left <= SHOW_COUNTER_FROM ? `${left} ${Math.abs(left) === 1 ? 'character' : 'characters'} left` : '';

        counter.textContent = words;
        counter.hidden = words === '';

        // Screen readers would otherwise read out every single letter's count.
        clearTimeout(spokenTimer);
        spokenTimer = setTimeout(() => (spokenCounter.textContent = words), 1000);
    }

    function onClick(step, action) {
        form.querySelector(`button[value="${step}"]`)?.addEventListener('click', (event) => {
            event.preventDefault();
            action();
        });
    }
}

/** Counts characters the way the server does. "length" counts most emoji as two. */
function count(text) {
    let characters = 0;

    for (const _ of text) {
        characters++;
    }

    return characters;
}

/**
 * A random UUID. crypto.randomUUID is missing on early iOS 15 and on pages
 * without https.
 */
function newKey() {
    const bytes = crypto.getRandomValues(new Uint8Array(16));

    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;

    const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');

    return hex.replace(/^(.{8})(.{4})(.{4})(.{4})(.{12})$/, '$1-$2-$3-$4-$5');
}
