# Product

<!-- impeccable:product-schema 1 -->

What is true about the product, from SPEC.md, Part 2, sections 1 to 6. SPEC.md decides if the two ever disagree. How it looks is in SPEC.md, sections 7 to 9.

## Platform

web

## Users

- **Senders:** anyone who gets the link in a group chat. Most of them open it on a phone, inside the Messenger, Facebook or Instagram browser, on mobile data. They decide in seconds if it's easy and if they can trust it. Their job: tell Onin something honest, and be sure that only Onin reads it.
- **Onin:** the one person who receives everything. Reads all confessions on a private page, on a phone or a computer, and may contact a sender about one.

## Product Purpose

Say It to Onin is a small website with one job: anyone with the link can tell Onin something honest. It was made for the end of 2026 and stays open after that.

Onin wants to know who writes, to be able to talk with them. It works when:

- a first-time visitor gets from the link to "Sent to ONIN." in five button taps plus typing, besides Google's own page;
- only the sender and Onin can read a confession;
- everyone knows before they log in, and again before they send, that Onin sees their Google name and email;
- every other statement on the site is true too.

## Positioning

Not anonymous, and it says so before the login. The sender picks the name that Onin calls them, and Onin also sees their Google name and email. A sent message is final: the database itself refuses changes. The sender can always read it again by logging in with the same Google account.

## Operating Context

- The path: the link, the login page, Google's login, Welcome, Name, Write, "Send this?", the "Happy New Year!" pop-up, Sent. After that, My confessions.
- Google doesn't allow its login in a browser inside another app. In Messenger, Facebook and Instagram, "Continue with Google" opens the login in Chrome or Safari. In any other app, the site asks people to open the page there.
- Phones are often shared, so Google asks every time which account to use, and "Log out" is on Welcome.
- Dates and times are in Manila time. From 1 January 2027 the headings stop naming 2026.
- Onin runs it on localhost for now and puts it online later.

## Capabilities and Constraints

- Screens: login page, Welcome, Name, Write, Sent, My confessions, What Onin can see, and Onin's own login and page, plus the error pages.
- Six starters for a message: Thought, Question, Opinion, Admiration, Displeasure, Criticism. They only change the hint in the empty box.
- A preferred name has up to 40 characters, and a confession up to 5,000. Names are only labels, so two people can use the same one.
- There's no sending limit and no closing date. Never add either.
- Nobody can edit a confession, and senders can't delete one. Only Onin can delete, one at a time.
- Onin can turn new confessions off. People can still log in and read then.
- The text is never lost: it stays in the box until the server says it was saved.
- Every form works without JavaScript. iOS 15 Safari and Chrome 100 are the oldest browsers. The first load stays under 250 KB, with fonts.
- Never saved with a confession: IP address, browser details, location. Never logged: names, Google accounts, confessions.
- Not in the product, on purpose: a public wall, replies on the site, reactions, new pictures, voice messages, email alerts, analytics.
- Words: "confession" for what people send, "preferred name" for the name they pick, and "ONIN" in capitals in the headings and buttons of the sending pages.

## Brand Commitments

- Name: Say It to Onin.
- Logo and icons: `public/logo/`. Never redraw them, unless Onin asks. The originals, with their first arrow, are in `design/logo/`.
- "Continue with Google" follows Google's own rules for that button. Never recolor its sign.
- Voice: short, simple sentences that anyone can read.
- The exact words on the screens are in SPEC.md, section 4. Ask Onin before adding or changing any.

## Evidence on Hand

- The site itself, the tests, and SPEC.md.
- There are no testimonials, user numbers, press or awards. Never make any up.
- Sample messages and names in pictures are samples. Real confessions are private and are never shown anywhere else.

## Product Principles

1. Say who reads it, and what they see, before asking for anything.
2. One thing to do on each page.
3. Never lose what someone wrote.
4. Every sentence on the site must be true.
5. It has to work on an old phone, on mobile data, for someone who has never been here.

## Accessibility & Inclusion

- WCAG 2.2 AA: real labels, visible focus, errors that screen readers announce, everything usable by keyboard.
- Text can grow to twice its size without breaking a page. Tap targets are at least 44 px.
- With reduced motion on, nothing moves, and nothing is missing.
