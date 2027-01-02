---
version: 1
slug: "resources-views-welcome-blade-php"
primary_target: "resources/views/welcome.blade.php"
related_targets: ["resources/views/write.blade.php","resources/views/sent.blade.php","resources/views/components/answer.blade.php","resources/views/components/layout.blade.php","resources/css/app.css"]
---

# The whole site, starting with Welcome

- **Scope:** every page, redesigned on 2 January 2027, when the site became fully anonymous.
- **Mode:** Persuade on Welcome. Operate on Write, Sent, My confessions and Onin's page. Read on What can Onin see?
- **Audience:** a friend who opens the link from a group chat on a phone and decides in seconds if it's safe to be honest.
- **Job:** make up a name, say the thing, slip it under the door.
- **Proof:** the page asks for nothing but a made-up name, and "What can Onin see?" says everything, also what could still give someone away.
- **Constraints:** SPEC.md, sections 7 to 9. First load under 250 KB, iOS 15 Safari and Chrome 100, forms without JavaScript. The name, the address and the logo stay.

## Direction contract

- **THESIS:** The site is Onin's closed front door, and sending is a knock-knock joke: "Knock, knock." "Who's there?" "Mango Float." "Mango Float who?" The confession is the punch line. A door explains every rule by itself: he finds the note and not the person, nothing comes back out once it's under, and he can't answer because he doesn't know whom. It refuses the usual page for this kind of site, a masked figure and a text box on a dark gradient.
- **OWN-WORLD:** One red paneled door fills every page, its moldings drawn with four flat reds. White paper is the sender, pale yellow is Onin: the light under his door and the note he slides back. Under the door lies a dark floor. Everything Onin says is painted on the door in Archivo at its widest and heaviest, the letters of his logo. Every confession is in the same handwriting, Shantell Sans, so nobody's own can give them away.
- **STORY:** The visitor reads "Knock, knock.", sees that the peephole is taped over, types a silly name right there, and is asked "{name} who?".
- **FIRST VIEWPORT:** The door. "Knock," over "knock." as wide as its panel, with tape across the first "o". Under it three short sentences, then the white note that asks "Who's there?" and the one big button. On a phone all of that fits above 640 px. From 900 px the door has two leaves: this on the left, and the three steps and an example note on the right.
- **FORM:** seed: none (unavailable). The direction step asks the person to decide about sharing usage data first, and that answer is Onin's. Signature interaction: after sending, the sender's own note lies down on the floor and slides under the door. Three knocks. Two feet step into the light. A yellow note slides back out and stands up, with one line for 2027.
- **FINISH:** "unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance"
