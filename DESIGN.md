---
name: Say It to Onin
description: Onin's closed red door, with paper taped to it and light under it
colors:
  door: "#CF1020"
  door-1: "#970915"
  door-2: "#B30C1A"
  door-3: "#DF2C3B"
  door-4: "#EA4B59"
  on-door: "#FFFFFF"
  logo: "#CF1020"
  paper: "#FFFFFF"
  line: "#C7D9EE"
  ink: "#1D0E10"
  soft: "#5F4C4E"
  hint: "#786668"
  error: "#B50D1B"
  tape: "#F1DDB0"
  light: "#FFE589"
  button: "#1D0E10"
  on-button: "#FFFFFF"
  floor: "#2A1214"
  on-floor: "#FFFFFF"
  room: "#FFFFFF"
  on-room: "#1D0E10"
  room-soft: "#5F4C4E"
  room-line: "#D9CCCC"
  delete: "#CF1020"
  on-delete: "#FFFFFF"
  door-dark: "#4A0A11"
  door-1-dark: "#2C0509"
  door-2-dark: "#3A070D"
  door-3-dark: "#5F111A"
  door-4-dark: "#78202A"
  on-door-dark: "#FFF4EA"
  paper-dark: "#EBDFD1"
  line-dark: "#C5BDBB"
  soft-dark: "#564244"
  hint-dark: "#6B5759"
  error-dark: "#A30A17"
  tape-dark: "#C4AE83"
  light-dark: "#FFD968"
  button-dark: "#FFF4EA"
  on-button-dark: "#1D0E10"
  floor-dark: "#120405"
  on-floor-dark: "#FFF4EA"
  room-dark: "#1A1011"
  on-room-dark: "#FBF1E8"
  room-soft-dark: "#C9B8B4"
  room-line-dark: "#4B3A3B"
typography:
  knock-knock:
    fontFamily: "Archivo Variable, system-ui, sans-serif"
    fontSize: "min(7.25rem, 18.4vw)"
    fontWeight: 900
    fontStretch: "125%"
    lineHeight: 0.86
    letterSpacing: "-0.045em"
  heading:
    fontFamily: "Archivo Variable, system-ui, sans-serif"
    fontSize: "min(2.5rem, 10vw)"
    fontWeight: 900
    fontStretch: "125%"
    lineHeight: 0.98
    letterSpacing: "-0.03em"
  heading-small:
    fontFamily: "Archivo Variable, system-ui, sans-serif"
    fontSize: "min(1.5rem, 7.4vw)"
    fontWeight: 900
    fontStretch: "125%"
    lineHeight: 1.08
    letterSpacing: "-0.02em"
  quote:
    fontFamily: "Archivo Variable, system-ui, sans-serif"
    fontSize: "min(1.75rem, 7.4vw)"
    fontWeight: 800
    fontStretch: "112%"
    lineHeight: 1.15
    letterSpacing: "-0.02em"
  body:
    fontFamily: "Archivo Variable, system-ui, sans-serif"
    fontSize: "1.0625rem"
    lineHeight: 1.5
  button:
    fontFamily: "Archivo Variable, system-ui, sans-serif"
    fontSize: "1.25rem"
    fontWeight: 800
    fontStretch: "115%"
    letterSpacing: "-0.01em"
  handwriting:
    fontFamily: "Shantell Sans, Comic Sans MS, Chalkboard SE, cursive"
    fontSize: "1.3125rem"
    fontWeight: 500
    lineHeight: "2rem"
rounded:
  none: "0"
spacing:
  edge: "0.625rem"
  molding: "0.5rem"
  inside: "1.125rem"
  edge-wide: "1.25rem"
  molding-wide: "0.75rem"
  inside-wide: "2rem"
  between-panels: "1rem"
components:
  panel:
    backgroundColor: "{colors.door}"
    textColor: "{colors.on-door}"
    rounded: "{rounded.none}"
    padding: "{spacing.inside}"
  note:
    backgroundColor: "{colors.paper}"
    textColor: "{colors.ink}"
    typography: "{typography.handwriting}"
    rounded: "{rounded.none}"
    padding: "1.25rem 1.125rem 1rem"
  note-yellow:
    backgroundColor: "{colors.light}"
    textColor: "{colors.ink}"
    typography: "{typography.quote}"
  button-main:
    backgroundColor: "{colors.button}"
    textColor: "{colors.on-button}"
    typography: "{typography.button}"
    rounded: "{rounded.none}"
    height: "3.75rem"
    padding: "0 1.75rem"
  button-outlined:
    textColor: "{colors.on-door}"
    typography: "{typography.body}"
    rounded: "{rounded.none}"
    height: "2.75rem"
    padding: "0 1rem"
  button-delete:
    backgroundColor: "{colors.delete}"
    textColor: "{colors.on-delete}"
---

# Design System: Say It to Onin

This is a short version for design tools. **SPEC.md, sections 7 to 9, decides.** Change the look there first, and then here. The colors come from `tailwind.config.js`, and the rest from `resources/css/app.css`.

## Overview

**Creative North Star: "Onin's closed door"**

The whole page is a red door with real moldings. People tape a made-up name to it, write a note and slip it under. The light below shows that someone is there, but nobody can see through a door. Onin's own page is the room behind it.

**Key Characteristics:**

- One red, in four flat shades, from edge to edge
- White paper is the sender, and yellow is Onin
- Two typefaces: one that's painted on the door, and one handwriting for everybody
- The strip of light under the door always says how things are: on, off, or with two feet in it

## Colors

A red door, white paper, warm light and a dark floor. With the lights off, it's the same door at night.

- **Door** (#CF1020, dark #4A0A11): the page itself. **Door 1 to 4:** the moldings, from the deepest shade to the lightest edge.
- **Paper** (#FFFFFF, dark #EBDFD1): what the sender writes on, and nothing else.
- **Light** (#FFE589, dark #FFD968): the light under the door, the notes from Onin, and a starter that was tapped.
- **Button** (#1D0E10, dark #FFF4EA): the one main button of a page. It's the opposite of the door around it.
- **Tape** (#F1DDB0, dark #C4AE83): on every note, and over the peephole.
- **Floor** (#2A1214, dark #120405): under the door.
- **Room** (#FFFFFF, dark #1A1011): Onin's own page.

**The One Yellow Rule.** Yellow is Onin. Never use it for anything that doesn't come from him.

**The One Red Button Rule.** Only "Yes, delete it" is red. On the door a red button would be invisible, and in the room it's the one thing that nobody can undo.

## Typography

**Painted:** Archivo, the letters of the logo. Headings are as wide and as heavy as it goes. **Written:** Shantell Sans, for names and confessions. Everybody gets the same handwriting, so Onin can't recognize anyone by theirs.

- **Knock, knock.:** only on Welcome, and as wide as its half of the door.
- **Headings:** up to 64 px on a computer and 40 px on a phone.
- **Quote:** the line for 2027 on a yellow note, in Onin's letters and not in handwriting.
- **Body:** 18 px, and 17 px on phones. Nothing is smaller than 15 px.

## Layout

The door is up to 1,280 px wide inside. Below 900 px it has one leaf, and everything is in one column. From 900 px on it has two leaves with a gap between them: the question on the left, and the note on the right. Where there's nothing for the right one, it's a plain leaf. My confessions uses the whole door. Below 700 px, every row of Onin's table stands by itself.

## Elevation & Depth

The only depth is in the moldings. A panel lies deeper than the door around it: its upper and left edges are in the shade, and its lower and right ones catch the light. They're flat borders in four reds that meet at an angle. No shadows, no gradients.

## Shapes

Square corners everywhere. Tape is a little crooked, and so is the one example note on Welcome. Everything else is straight.

## Components

- **The door** (`x-layout`): the rail with the logo and the light switch, the panels, the light and the floor.
- **Note** (`x-note`): white or yellow paper with a piece of tape. Confessions are on ruled lines, with the name as a signature.
- **Main button:** one per page, 60 px high, and from edge to edge on a phone. **Outlined button:** everything else that's a button. **Cells:** buttons that share their lines, such as the six starters.
- **Light switch** (`x-theme-switch`): it says what a tap does, "Lights off" or "Lights on", and its lever is up or down.
- **Back arrow** (`x-back`) and **trash can:** outlined squares. The trash can becomes an "x" while it asks.
- **What slides back** (`x-answer`): right after sending, the door fills the screen. The sender's note goes under it, someone knocks back and steps into the light, and a yellow note comes out with a line for 2027.
- **The floor of Welcome** (`data-scene`): the same in small, once, when someone scrolls there.
- **Focus:** a line of 3 px, 3 px away, in the color of the text on that surface.

## Do's and Don'ts

### Do:

- **Do** put everything that a sender writes on white paper, and everything that Onin gives back on yellow.
- **Do** keep every tap target at least 44 px high, and text at 4.5:1 or more.
- **Do** move only `transform` and `opacity`, only in the moments from SPEC.md, section 9, and show their end right away with reduced motion.

### Don't:

- **Don't** bring back the calendar sheet, the message slip with its pink copy and envelope, the fireworks, the navy background, the coral button, the narrow heavy headings or the small capital labels above a heading.
- **Don't** use shadows, gradients, glows, blur, rounded corners, confetti, emoji as icons, or small boxes on an empty page.
- **Don't** add parts of a door that do nothing: a knob, a doormat, a bell, wood.
- **Don't** joke about what people write. The jokes are about the door, about Onin and about the made-up names.
- **Don't** add or change a word without asking Onin. The words are in SPEC.md, section 4.
