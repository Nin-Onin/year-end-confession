# Say It to Onin: new look

**This is the brief of an older look.** It was for the message slip, from 26 December 2026. Onin replaced that look on 2 January 2027 with the red door. SPEC.md, sections 7 to 9, and DESIGN.md have the one that counts.

This file is the design brief. SPEC.md still decides how the site works. Its sections 7 (wireframes), 8 (visual design) and 9 (animation) describe the old look, and this file replaces them.

## 1. The job

Replace the whole look. Don't polish the old one.

**Keep:** every feature, route, form field name, check, cookie, database rule and admin rule, light and dark mode, and every word on the pages now. There's no sending limit and no closing date.

**New words allowed:** From, To, Date, Confession, Your copy, What you can send, What Onin sees, Never asked for. If you need any others, list them and ask.

## 2. The idea: one slip, two copies

The site is a printed message slip, like the ones people fill in at a mail counter. It has boxes for From, To, Date and Confession. The white copy goes to Onin in a red envelope. The pink copy stays with the sender.

That's how the site already works: nobody can change a sent message, and senders can read their copy later with a code. Every page shows the same slip at a different moment:

| Page | The slip |
|---|---|
| Welcome | It fills itself in (the how-to animation) |
| Name | The From box is open, the rest waits |
| Write | From is filled, the Confession box is open |
| Sent | The white copy is in the envelope, the pink copy is yours |
| My confessions | Your pink copies |
| Admin | The copies Onin received, as a table |

Build it as one shared Blade component with these states, not six different designs.

## 3. The pictures in this folder

- `design_inspiration-1`, `-2` and `-3` show the quality to reach: a solid red bar, black lines instead of cards and shadows, strong headings on the left, real tables, one clear figure beside the heading and square corners.
- **Don't copy from them:** the name, logo, words, icons, diagram, tiny code-style labels, numbered headings or the grid pattern behind the figure. They suit a page about computer chips. Here they'd be a costume.
- `target/` shows each page in the new look, on a computer and a phone. Follow the layout and style. The words, names and dates in them are samples, so use the site's real words.

## 4. Take out all of this

- The navy background and the coral button.
- The calendar sheet: the binding strip, dashed tear line, giant date number and tear-off effect.
- Narrow, heavy headings, and the small capital label above a heading ("DECEMBER 2026").
- Centered buttons under left-aligned text.
- Shadows, gradients, glows, blur, rounded corners, emoji icons and small boxes floating on an empty page.

## 5. Colors

| Name | Light | Dark | Use |
|---|---|---|---|
| page | `#FFFFFF` | `#131313` | Background and white copy |
| fill | `#EEF0EF` | `#1F1F1E` | Boxes that wait, table headings |
| copy | `#FDE4E7` | `#3A1C21` | The sender's pink copy only |
| ink | `#141414` | `#F4F4F2` | Text, open box, small buttons |
| soft | `#4D4D4D` | `#BDBDBA` | Box labels, help text |
| rule | `#141414` | `#8C8C89` | Lines around boxes and inputs |
| thin | `#B4B8B6` | `#4B4B49` | Lines between table rows |
| red | `#CF1020` | `#CF1020` | Red bar, main button, envelope |
| on-red | `#FFFFFF` | `#FFFFFF` | Text on red |
| error | `#B50D1B` | `#FF8F8F` | Error text, always with an icon |

- Red means "send" or "next". The only other red is the line through the words under Never asked for.
- Dark mode is plain black, not blue. The red bar stays the same in both modes.
- Every text color passes 4.5:1 on page, fill and copy, and white on red is 5.6:1. Check again if you change a color.
- Set the browser's `theme-color` to the red, so the phone's top bar matches.

## 6. Type

**Archivo**, already in the project, is for everything the site says.

- Headings: weight 800, `font-stretch: 94%`, letter spacing `-0.022em`, line height 1.
- Welcome heading: `clamp(2.6rem, 5.5vw, 4.6rem)`. Other pages: `clamp(2.1rem, 4.4vw, 3.7rem)`, and `1.85rem` for Write on phones.
- Section headings: 23 px, weight 750. Body: 18 px with 1.55 line height, 17 px on phones.
- Box labels: 15 px, weight 600, normal capitals, soft color.

**Courier Prime** is for everything people type or receive: names, confessions, dates and codes. Host it in the project from `@fontsource/courier-prime`, weights 400 and 700, Latin files only.

- Boxes 21 px, name input 26 px, codes 25 px bold. Never under 16 px.

Nothing is under 15 px. Only the codes are in capitals. All font files together are about 130 KB.

## 7. Boxes, buttons and spacing

- Square corners. 2 px line around a slip, 1 px lines inside it.
- The open box has a 4 px ink line inside it. A waiting box uses the fill color.
- Content is 1160 px wide. From 900 px up: the question on the left (5 parts), a 72 px gap and the slip on the right (6 parts), both starting at the same height. Under 900 px: the question, then the slip, with 16 px side margins.
- **Main button:** red, 60 px high, words on the left and the logo's solid arrow on the right. On Name and Write it's the last row of the slip, edge to edge. One per page.
- **Second button:** 2 px outline. **Small buttons** such as Copy and Open: ink background.
- **States:** hover darkens the red to `#B00C1A`. Focus is a 3 px ink line, 3 px away from the button (white on the red bar). While sending, the button says so and can't be pressed twice.
- Draw the few icons in one style: sun, moon, pause, play, plus, error. 2.4 px lines with square ends.

## 8. Pages

**Every page:** the red bar with the logo on the left. On the right are "My confessions" and the light/dark switch. On phones the bar keeps only the logo and the switch, and "My confessions" sits beside the countdown under the main button on Welcome.

**Welcome:** heading, text, main button and countdown on the left. The slip with the how-to animation on the right. Under them, one row split by lines:
- What you can send: the six kinds of message, in two columns.
- What Onin sees: a small table with exactly what the admin page shows.
- Never asked for: Real name, Email, Phone number and Location, each crossed out with a red line.

**Name:** the question and both help lines on the left. On the slip, From is the real input, To and Date are filled in, and Confession waits. Last row: Continue.

**Write:** the question, help and six starters on the left. The top line "Writing as…" becomes the From box, with Change name in it. Confession is the real text box. Under it are four picture boxes in one row, with the picture rules the site has now. Last row: Send to ONIN. When it's tapped, that row becomes the question "Send this? You can't edit or delete it after." with Keep writing and Yes, send it. On phones, hide the To box here to save space.

**Sent:** the red envelope with "Onin" on it, then the pink copy with the code first and a Copy button. On phones the code comes before the buttons.

**My confessions:** the "Have a code?" box and "Hide from this device" on the left. One pink copy for each name on the right, with its code, then each message with its date.

**What Onin can see:** a table with what he sees and what is never asked for, then the paragraphs as they are now. Keep the crisis hotline words and numbers exactly, in plain strong text, with numbers people can tap to call. No red, pink or motion near them.

**Admin and its login:** the total as the heading, the switch and the CSV button beside it, then the same table columns as now. On phones each row becomes its own slip.

**Also design these:** every error message, wrong code, too many wrong codes, nothing here yet, messages switched off, the wording after New Year, and the 404, 419, 429 and 500 pages.

## 9. Motion

Only two moments. Both move with `transform` and `opacity` only.

1. **How-to animation on Welcome.** Keep the three steps, their captions, the 13-second loop, the Pause button, playing only while it's on screen, the still pictures for reduced motion and the text list for screen readers. New drawing: the name types itself into From, the message types itself into Confession, the white slip slides into a red envelope, and the pink copy stays with its code. No blinking cursor.
2. **After sending.** The white copy slides into the envelope and the pink copy stays. 600 ms, once. With reduced motion, show the end right away.

Every page must be readable before any script runs.

## 10. Logo and icons

Everything is in `logo/`. Copy these files to `public/logo/`, and never copy the rest of this folder to `public/`.

- `logo.svg`: only on the red bar, in both modes. 36 px high on computers, 30 px on phones. It links to Welcome, and its alt text is "Say It to Onin".
- `icon.svg` for the browser tab. Also replace `public/favicon.ico` with the new `favicon.ico`.
- `apple-touch-icon.png` for iPhone, `icon-192.png` and `icon-512.png` for the web manifest.
- `link-preview.png` (1200 x 630) for the Open Graph image, with a full address.

Then remove the old logo files that nothing uses.

## 11. Limits

- Sections 11, 12 and 13 of SPEC.md still apply: first load under 250 KB with fonts, iOS 15 Safari and Chrome 100, and no outside fonts, trackers or embeds.
- Don't use CSS nesting, `:has()`, container queries or `<dialog>`.
- Tap targets are at least 44 px, and forms work without JavaScript.

## 12. Order of the pages

Stage 1: shared parts and Welcome. Stage 2: Name, Write, Sent, My confessions, What Onin can see, admin login, Admin, then everything under "Also design these". Stage 3: checks.

## 13. Done when

Run every check. Never mark one as passed if you didn't run it.

1. Nothing from section 4 is left. Search the code for the old colors `#DDE8E4`, `#111926`, `#1C2737`, `#C0141C` and `#FF7D76`.
2. No page scrolls sideways at 320, 360, 390, 430, 768, 1024 and 1440 px, in light and dark mode.
3. On a 360 x 640 screen, the main button on Welcome and the start of the Confession box on Write are visible without scrolling.
4. Text contrast is at least 4.5:1, and input lines are at least 3:1, in both modes.
5. Someone can go from Welcome to Sent with only a keyboard, and with JavaScript off.
6. Reduced motion shows the finished state of both moments.
7. Every state in section 8 was opened and looked at, in light and dark mode.
8. First load is under 250 KB, fonts included.
9. Every test passes. None was deleted or made easier. List each test you changed and why.
10. The Impeccable design checker finds no sign of AI design on any page. Explain any note you leave.
11. Compared with the version before the redesign, no feature or word is missing, and only the words in section 1 are new.
12. Each page has the same structure as its picture in `target/`.
