# Product

<!-- impeccable:product-schema 1 -->

What is true about the product, from SPEC.md, Part 2, sections 1 to 6. SPEC.md decides if the two ever disagree. How it looks is in SPEC.md, sections 7 to 9.

## Platform

web

## Users

- **Senders:** anyone who gets the link in a group chat. Most of them open it on a phone, inside the Messenger, Facebook or Instagram browser, on mobile data. They decide in seconds if it's easy and if they believe that it's anonymous. Their job: tell Onin something honest that they wouldn't say with their name on it.
- **Onin:** the one person who receives everything. Reads all confessions on a private page, on a phone or a computer, and has no idea who sent them.

## Product Purpose

Say It to Onin is a small website with one job: anyone with the link can tell Onin something honest, without saying who they are. It's open all year.

It works when:

- a first-time visitor gets from the link to "You said it." in three button taps plus typing, without a login;
- nothing that the site saves can tell Onin who sent something;
- only the sender, in the browser they used, and Onin can read a confession;
- every statement on the site is true, also the ones about privacy;
- the words make people smile, and then make it easier to say the thing.

## Positioning

Fully anonymous, and honest about it. The site asks for nothing but a made-up name, and the database itself refuses anything that says who a confession is from. One page says what Onin gets, what Onin never gets, and what can still give someone away: their own stories. A sent confession is final. After sending, a note slides back with a small push for 2027.

## Operating Context

- The path: the link, a made-up name on Welcome, Write, one last question, the note that slides back, Sent. After that, My confessions.
- Every made-up name has a secret key in the sender's own browser, and that opens what was sent under it. Another browser opens nothing. The browser inside Messenger counts as another one.
- Phones are often shared, so "Hide these" on My confessions throws the keys away.
- Dates and times are in Manila time.
- The site is online at `https://sayitonin.up.railway.app`. Every push to `master` goes online by itself.

## Capabilities and Constraints

- Screens: Welcome, Write, Sent, My confessions, What can Onin see?, and Onin's own login and page, plus the error pages.
- Six starters for a confession: Thank you, Sorry, Question, Secret, Crush, That hurt. They only change the hint in the empty box.
- A made-up name has up to 40 characters, and a confession up to 5,000. Names are only labels, so two people can use the same one.
- There's no sending limit and no closing date. Never add either.
- Nobody can edit a confession, and senders can't delete one. Only Onin can delete, one at a time.
- Onin can shut the door for new confessions. People can still read what they sent.
- The text is never lost: it stays in the box until the server says it was saved.
- Every form works without JavaScript. iOS 15 Safari and Chrome 100 are the oldest browsers. The first load stays under 250 KB, with fonts.
- Never saved: an account, an email, an IP address, browser details, location. Never logged: names, keys, confessions.
- Not in the product, on purpose: logins for senders, a public wall, replies on the site, reactions, new pictures, voice messages, email alerts, analytics.
- Words: "confession" for what people send, "made-up name" or "fake name" for the name, and "the door" for the site.

## Brand Commitments

- Name: Say It to Onin.
- Logo and icons: `public/logo/`. Never redraw them, unless Onin asks. The logo sits only on its own red.
- Voice: Onin talks, in short, simple sentences. First a wink, then something warm. Never a joke about what someone wrote. Never the year 2026.
- The exact words on the screens are in SPEC.md, section 4. Ask Onin before adding or changing any.

## Evidence on Hand

- The site itself, the tests, and SPEC.md.
- There are no testimonials, user numbers, press or awards. Never make any up.
- The confession on Welcome is made up, and the page says so. Real confessions are private and are never shown anywhere else.

## Product Principles

1. Ask for nothing that says who someone is.
2. One thing to do on each page.
3. Never lose what someone wrote.
4. Every sentence on the site must be true.
5. It has to work on an old phone, on mobile data, for someone who has never been here.

## Accessibility & Inclusion

- WCAG 2.2 AA: real labels, visible focus, errors that screen readers announce, everything usable by keyboard.
- Text can grow to twice its size without breaking a page. Tap targets are at least 44 px.
- With reduced motion on, nothing moves, and nothing is missing.
