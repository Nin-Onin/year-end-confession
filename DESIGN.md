---
name: Say It to Onin
description: A printed message slip in two copies, under a solid red bar
colors:
  page: "#FFFFFF"
  fill: "#EEF0EF"
  copy: "#FDE4E7"
  ink: "#141414"
  soft: "#4D4D4D"
  rule: "#141414"
  thin: "#B4B8B6"
  red: "#CF1020"
  red-touched: "#B00C1A"
  red-ink: "#CF1020"
  on-red: "#FFFFFF"
  error: "#B50D1B"
  trail: "#CF1020"
  ribbon: "#CF1020"
  page-dark: "#131313"
  fill-dark: "#1F1F1E"
  copy-dark: "#3A1C21"
  ink-dark: "#F4F4F2"
  soft-dark: "#BDBDBA"
  rule-dark: "#8C8C89"
  thin-dark: "#4B4B49"
  error-dark: "#FF8F8F"
  red-ink-dark: "#FF4450"
  trail-dark: "#FF8F8F"
  ribbon-dark: "#FF8F8F"
typography:
  first-heading:
    fontFamily: "Archivo Variable, system-ui, sans-serif"
    fontSize: "clamp(2.6rem, 5.5vw, 4.6rem)"
    fontWeight: 800
    lineHeight: 1
    letterSpacing: "-0.022em"
  never:
    fontFamily: "Instrument Serif, Times New Roman, serif"
    fontSize: "1.2em"
    fontWeight: 400
    lineHeight: 0
    letterSpacing: "-0.01em"
  heading:
    fontFamily: "Archivo Variable, system-ui, sans-serif"
    fontSize: "clamp(2.1rem, 4.4vw, 3.7rem)"
    fontWeight: 800
    lineHeight: 1
    letterSpacing: "-0.022em"
  body:
    fontFamily: "Archivo Variable, system-ui, sans-serif"
    fontSize: "1.125rem"
    lineHeight: 1.55
  button:
    fontFamily: "Archivo Variable, system-ui, sans-serif"
    fontSize: "1.1875rem"
    fontWeight: 700
    lineHeight: 1.3
  label:
    fontFamily: "Archivo Variable, system-ui, sans-serif"
    fontSize: "0.9375rem"
    fontWeight: 600
    lineHeight: "1.375rem"
  typed:
    fontFamily: "Courier Prime, Courier New, Courier, monospace"
    fontSize: "1.3125rem"
    fontWeight: 400
    lineHeight: "1.8125rem"
  typed-name:
    fontFamily: "Courier Prime, Courier New, Courier, monospace"
    fontSize: "1.625rem"
    fontWeight: 400
    lineHeight: "2.25rem"
rounded:
  none: "0"
spacing:
  edge-phone: "1rem"
  edge: "2rem"
  between-sides: "4.5rem"
  between-copies: "1.75rem"
  box: "0.75rem 1rem 1rem"
components:
  button-main:
    backgroundColor: "{colors.red}"
    textColor: "{colors.on-red}"
    typography: "{typography.button}"
    rounded: "{rounded.none}"
    height: "3.75rem"
    padding: "0 1.375rem"
  button-main-hover:
    backgroundColor: "{colors.red-touched}"
  button-second:
    backgroundColor: "{colors.page}"
    textColor: "{colors.ink}"
    typography: "{typography.button}"
    rounded: "{rounded.none}"
    height: "3.75rem"
  button-ink:
    backgroundColor: "{colors.ink}"
    textColor: "{colors.page}"
    rounded: "{rounded.none}"
    height: "2.75rem"
  slip-box:
    backgroundColor: "{colors.page}"
    textColor: "{colors.ink}"
    typography: "{typography.typed}"
    rounded: "{rounded.none}"
    padding: "{spacing.box}"
  slip-box-waiting:
    backgroundColor: "{colors.fill}"
  slip-box-copy:
    backgroundColor: "{colors.copy}"
---

# Design System: Say It to Onin

This is a short version for design tools. **SPEC.md, sections 7 to 9, decides.** Change the look there first, and then here. The colors come from `tailwind.config.js`, and the rest from `resources/css/app.css`.

## Overview

**Creative North Star: "One slip, two copies"**

The site is a printed message slip, like the ones people fill in at a mail counter. The white copy goes to Onin in a red envelope, and the pink copy stays with the sender. Every page shows the same slip at another moment: it waits, a box is open, it's in the envelope, or it's the sender's copy.

**Key Characteristics:**

- Black-lined boxes on white, under one solid red bar
- Two typefaces: one for what the site says, one for what people type. Only the word "never" on Welcome has a third one.
- The heading on the left and the slip on the right, or under it on a phone
- Flat. Nothing floats, and nothing has a shadow.

## Colors

White paper, black ink and one red. Dark mode is plain black, and the red stays the same.

- **Red** (#CF1020): the bar, the one main button of a page, and the envelope. It means "send" or "next".
- **Copy** (#FDE4E7, dark #3A1C21): the sender's own copy, and the sky after sending.
- **Fill** (#EEF0EF, dark #1F1F1E): boxes that wait, and the headings of a table.
- **Ink, soft, rule, thin:** text, labels, lines around boxes, and lines between the rows of a table.
- **Error** (#B50D1B, dark #FF8F8F): error text, always with its icon.
- **Trail** and **ribbon** (#CF1020, dark #FF8F8F): after sending, the dashed line behind the paper plane, and the name and "I made it.", like the red half of a typewriter's ribbon.

**The One Red Rule.** One red button on each page. "Turn off", "Yes, delete it", "Yes, hide them" and "Copy link" are black. The only other red is the word "never" on Welcome (**red-ink**, #CF1020, dark #FF4450), the line through the words under "Never asked for", and what the paper plane brings after sending.

## Typography

**Display and body:** Archivo, with `font-stretch: 94%` in headings. **Typed:** Courier Prime, for names, confessions, dates and the quote after sending.

- **First heading:** Welcome. Its word "never" is in Instrument Serif, in italics and in red. Onin picked that.
- **Heading:** every other page. On Write it's `clamp(1.7rem, 7.6vw, 1.85rem)` on phones, so the text box starts on the first screen.
- **Body:** 18 px, and 17 px on phones.
- **Label:** 15 px in the soft color, over each box. Nothing is smaller.

## Layout

The page is 1,160 px wide. From 900 px up it has two sides, 5 parts to 6, with 72 px between them, and both start at the same height. Below 900 px, everything is in one column with 16 px at both sides. On My confessions, the copies are always under the heading, as wide as the page. Below 700 px, the name is above "To" and "Date", and each row of Onin's table is a slip of its own.

## Elevation & Depth

No shadows and no layers. The boxes of a slip lie on a dark ground with 1 px between them, and that ground is what makes the lines.

## Shapes

Square corners everywhere. A slip has a line of 2 px around it, 1 px between its boxes, and 2 px above its last row. The open box has a line of 4 px inside it.

## Components

- **The slip** (`x-slip`, `x-slip-box`): "Your anonymous name", "To", "Date" and "Write your confession here". A box is filled in, open or waiting. The same part of the code draws it on every page.
- **Main button:** the words on the left and an arrow on the right: one line with round ends and an open head. On Name, Write and Onin's login it's the last row of the slip. Darker red under a mouse or a finger. While it sends, it says so and keeps its place.
- **Second button:** a 2 px outline. **Small buttons:** ink. **Cells:** buttons that share their lines, like the boxes of a slip.
- **Back arrow** (`x-back`): a small outlined square with the main button's arrow, turned around. At the right end of the heading's line on My confessions. **Trash can:** the same square on Onin's page. It becomes an "x" while it asks.
- **Envelope** (`x-envelope`): the red envelope that the white copy slides into.
- **After sending** (`x-answer`): the sender's own slip folds itself into a paper plane, white with a red back, and lands on another slip with Onin's thank-you. Under that, a quote types itself. It stays until the sender taps "See your copy".
- **Focus:** an ink line of 3 px, 3 px away. White on red.

## Do's and Don'ts

### Do:

- **Do** use the slip for anything that people fill in, send or get back.
- **Do** keep every tap target at least 44 px high, and text at 4.5:1 or more.
- **Do** move things only in the three moments from SPEC.md, section 9, and show their end right away with reduced motion.

### Don't:

- **Don't** bring back the calendar sheet, the navy background, the coral button, the narrow heavy headings or the small capital labels above a heading.
- **Don't** use shadows, gradients, glows, blur, rounded corners, confetti, fireworks, emoji as icons, or small boxes on an empty page.
- **Don't** bring back the red door, as the look of the site or after sending.
- **Don't** add decoration that only plays "old post office": stamps, barcodes, form numbers or torn paper.
- **Don't** add or change a word without asking Onin. The words are in SPEC.md, section 4.
