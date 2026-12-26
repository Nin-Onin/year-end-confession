---
version: 1
slug: "resources-views-welcome-blade-php"
primary_target: "resources/views/welcome.blade.php"
related_targets: ["resources/views/google-login.blade.php","resources/views/components/slip.blade.php","resources/views/components/how-to.blade.php","resources/views/components/layout.blade.php","resources/css/app.css"]
---

# The whole site, starting with Welcome

- **Scope:** every page of the site, built in three stages. Stage 1: the shared parts, the login page and Welcome. Stage 2: the other pages. Stage 3: critique, audit and SPEC.md.
- **Mode:** Persuade on the login page and Welcome. Operate on Name, Write, Sent, My confessions and Onin's page. Read on What Onin can see.
- **Audience:** someone who opens the link from a group chat on a phone and decides in seconds if they can trust it.
- **Job:** pick a name, write, send, and know what Onin sees.
- **Proof:** the slip that fills itself in, the table of what Onin sees with the visitor's own Google account in it, and the list of what is never asked for.
- **Constraints:** SPEC.md, sections 7 to 9, has the measured values, and `DESIGN.md` is its short version. Every feature, route, word and rule of the site stays. First load under 250 KB, iOS 15 Safari and Chrome 100, forms without JavaScript.
- **Answered by Onin on 26 December 2026:** the Google login stays, and the button says "Message to Onin". The pink strip reads "Your copy" and "My confessions", because there are no codes anymore. "Never asked for" lists Phone number, Location, Contacts and Files. The countdown and the crisis hotline come back in their old words.

## Direction contract

- **THESIS:** One message slip with two copies runs the whole site: the white copy goes to Onin, the pink one stays with you. It refuses the usual page for this kind of site, a soft card with a text box floating on a tinted page.
- **OWN-WORLD:** A printed slip from a mail counter. White ground, one solid red bar, black ruled boxes with small printed labels, typed Courier Prime inside them, Archivo at weight 800 for everything the site says. The pink copy and the red envelope are the only other colored things. Square corners, no shadows. In dark mode the paper is plain black and the red stays.
- **STORY:** The visitor sees a slip being filled in and sent, understands that they pick a name, write, and keep a copy, reads exactly what Onin sees and what is never asked for, and presses the one red button.
- **FIRST VIEWPORT:** Red bar, 68 px, with the logo left and "My confessions" and the light/dark button right. Below it, 5 parts to 6 with a 72 px gap, both starting at the same height: left the heading in four lines at up to 4.6rem, the text, and the red 60 px button with the countdown beside it; right the slip with From, To, Date and Confession, a row with the three steps and Pause, and the pink strip. On phones the slip comes under the button.
- **FORM:** seed: none (pinned). Onin's words: "THE LOOK IS DECIDED. Skip the style roll, the layout options and the decision page." and "World: a printed message slip from a mail counter. Black-lined boxes on white (From, To, Date, Confession) under a solid red bar. It has two copies: the white one goes to Onin in a red envelope, and the pink one stays with the sender." and "First screen: my logo on the red bar. On the left, the heading, the text and the red "Message as Anonymous" button. On the right, the slip fills itself in to show the three how-to steps". Signature interaction: the white copy slides down into the red envelope and uncovers the pink copy that was under it all along.
- **FINISH:** "unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance"

## Open decisions

- The login page came after the brief, so it isn't in it. It gets the layout of Welcome with a still, empty slip.
- "How to use" was the title of the last picture in the old animation. It becomes the caption under the slip.
