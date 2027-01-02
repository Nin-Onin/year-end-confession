# Progress

The phases come from SPEC.md, Part 2, section 14. Do one phase, then stop and wait for Onin.

Phases 1 to 6 made the anonymous site, with private codes for reading later. Phase 7 took all of that out, for the Google login. Phase 11 made it anonymous again, with a new look, and phase 12 brought the look from before back. Phase 13 changed only what happens right after sending. The newest results are at the end of this file.

## Phase 1: Foundation

- [x] Deny rule for .env, and the project rules in CLAUDE.md
- [x] Laravel set up as section 13 says: search path, Tailwind 3.4, older-phone build target, no sessions, password reset, cache or jobs tables
- [x] `app` and `app_test` schemas, with the section 10 migration run on `app`
- [x] Tests run on Postgres, in `app_test` only
- [x] Tests for update, delete, truncate, a repeated submit_key and the 5,000 character limit
- [x] Security headers from section 11
- [x] Names, confessions and codes kept out of the error log
- [x] Plain Welcome page

## Phase 2: Sending

- [x] Name, Write, Sent, My confessions and What Onin can see, with plain styling
- [x] Codes, with the limit on wrong guesses
- [x] The New Year wording, from 1 January 2027 Manila time
- [x] Every message in section 4, and the "Switched off by Onin" state
- [x] Tests for checks 1 to 13 in section 15, in Chromium and WebKit
- [x] Every screen looked at in 360 px, with nothing cut off or overlapping

Run the browser tests with `npm run test:browser`, never at the same time as `php artisan test`, because both use `app_test`. Pictures of every screen land in `test-results/screens`. A new computer first needs `npx playwright install chromium webkit`.

Onin approved these, and they aren't in SPEC.md:

- "Copy" says "Copied" for two seconds, and "Yes, send it" says "Sending…" while it sends.
- The other five hints: "I've been thinking about…" (Thought), "If you ask me, I think…" (Opinion), "I've always admired how you…" (Admiration), "It bothered me when you…" (Displeasure) and "I think you could be better at…" (Criticism).

## Added after Phase 2

Onin asked for these on 25 December 2026.

- [x] Short, simple text that says what the code is for, on Sent and My confessions
- [x] Up to 4 pictures with a confession, shown to the sender on My confessions. A day later Onin decided that senders can't add pictures. The old ones still show.

## Phase 3: Admin

- [x] Login, and `php artisan admin:create`
- [x] The starter test user removed from DatabaseSeeder, because its password is public
- [x] Table of confessions, with their pictures
- [x] "Accept new confessions" switch
- [x] CSV download, and the empty page with "Copy link"
- [x] Tests for checks 14 to 16, and the admin half of checks 8 and 27
- [x] Onin's pages looked at from 320 to 1440 px, with nothing cut off or overlapping

Onin runs `php artisan admin:create` himself, in PowerShell. The tests run it only in `app_test`, with made-up answers.

Check 16 was also done by hand on 25 December 2026. A downloaded file with names and confessions that start with `=`, `+`, `-`, `@` and a tab was opened in Excel. All of it was plain text, with ñ, emoji and line breaks in place.

## Phase 4: Design

- [x] Calendar look on every screen, Onin's pages too
- [x] Light and dark mode, with the choice kept in the cookie `theme`
- [x] The page tears off after a confession is saved
- [x] Link preview image
- [x] Error pages: page not found, page expired and server error
- [x] `resources/js/read-all.js` counts the lines again once the new font has loaded, because it changes where lines break
- [x] Tests for checks 17 and 18
- [x] Every screen looked at in light and dark at 320, 390, 768 and 1440 px, next to the wireframes

Onin approved the words on the error pages, the year in the dates on My confessions, "Write another" as the red button, and the text of the link preview. They're all in SPEC.md now.

On an iPhone with the keyboard open, people may have to scroll a little to reach "Send to ONIN". Safari can't keep it above the keyboard yet.

After changing the colors in `tailwind.config.js`, restart `composer run dev`. Until then it keeps the old ones, and pages can lose their design.

The link preview image from this phase was replaced with the new look, and so was the page that made it.

## Phase 5: How-to animation

- [x] The animation in section 9, with its Pause/Play button and its three still pictures for reduced motion
- [x] Tests for check 19 (`tests/Browser/how-to.spec.js`)
- [x] Looked at 2, 6 and 10 seconds, in light and dark, at 360 and 1440 px, in Chromium and WebKit
- [x] A mistake from Phase 4 fixed: from 900 to at least 1024 px wide, the date on Welcome broke in two, with "2" above "8". The layout check now notices this on every screen.

Onin approved these, and they're in SPEC.md now: it plays only while at least half of it is on screen, its buttons are outlined, and it stays on Welcome while new confessions are turned off.

The times are at the top of `resources/js/how-to.js`. What moves is at the end of `resources/css/app.css`.

## Phase 6: Final checks

- [x] Checks 1 to 21, 27 and 28 in section 15, on a built version. All passed. The newest results are at the end of this file.
- [x] Review against the spec in each of the four roles from section 1. What it found is fixed.
- [x] Text at twice its size: no word breaks and nothing sticks out, from 320 px wide. The layout check now looks at this on every screen.
- [x] README

### What the review found

Fixed. All but the last two have a test, and those two were tried by hand:

- With `SESSION_LIFETIME` or `DB_SSLMODE` left empty in `.env`, the site wouldn't have worked, and confessions could have traveled without encryption.
- With confessions turned off, Sent still offered "Write another", and Name showed "Continue" again after an error.
- Wide pictures were squeezed on Write.
- Laravel's own page at `/up` loaded things from other sites. It's gone.
- When the database didn't answer at all, visitors could wait 30 seconds and get no page. Now "Something went wrong" shows within 15.
- `composer run setup` made a new `APP_KEY`. On a copied project that would have logged everybody out. Now it leaves `.env` alone.

Onin then opened the site on his Android phone, inside Messenger, and the pages had no design. When `composer run dev` was stopped with Ctrl+C, its file `public/hot` had stayed behind, and it sent the phone to a dev server that was gone. Other devices now always get the built version, and that has a test too.

## Changes after Phase 6

Onin asked for these on 25 December 2026, and they're in SPEC.md now:

- [x] The light/dark switch is a sun and a moon instead of words.
- [x] The button on the animation shows the signs for Pause and Play instead of words.
- [x] The name in the animation is "Friend" instead of "Secret Admirer".

Screen readers still say "Light", "Dark", "Pause" and "Play".

## Changes on 26 December 2026

Onin asked for these, and they're in SPEC.md now:

- [x] The name is "Say It to Onin". The logo is at the top of every public page and in the link preview.
- [x] A new heading and text on Welcome, and no countdown
- [x] Senders can't add pictures. The ones from before still show.
- [x] A new, shorter text on What Onin can see. The crisis hotline isn't on the site anymore.
- [x] The last picture in the animation says "How to use" instead of "My confessions".
- [x] One light/dark button that shows only the other choice, on every screen size
- [x] A Delete button in Onin's table. It asks first, and deleting is forever.
- [x] Every screen looked at again in light and dark, on a phone and on a wide screen. An accessibility check (axe-core) found no mistakes, also with the question of Delete open.

The database still refuses every other delete. The migration `let_onin_delete_a_confession` makes the one exception (SPEC.md, section 10).

The logo files from this phase were replaced with the new look. They're still in the git history.

"Download CSV" used to fail on Windows once the file was bigger than 2 MB. That's fixed too, with a test (`DevServerTest`).

- [ ] Onin changes one line in `.env` to `APP_NAME="Say It to Onin"`, and can delete the two lines that start with `PICTURES_`.

## Phase 7: Google login

Onin decided this on 26 December 2026: the site isn't anonymous anymore, everyone logs in with Google, and Onin can see who wrote.

- [x] "Continue with Google" is the way in. Nobody can write or read without it.
- [x] Everything anonymous is gone from the design, the texts and the code: the old button, the anonymous name, the private codes, "Have a code?" and "Hide from this device".
- [x] Senders pick a preferred name. "What should Onin call you?"
- [x] Every confession is saved with the Google name, email and ID number of its sender. The migration `say_who_sent_a_confession` ran on the real table too.
- [x] Onin's table has "Preferred Name", with an eye button that shows and hides the Google name and email. The CSV has them too.
- [x] People read that Onin sees their Google name and email before they log in, while they pick a name, and once more before they send.
- [x] Someone who was logged out while writing keeps the text. One person's words are never saved under another person's account.
- [x] In the browsers inside Messenger, Facebook and Instagram, where Google refuses its login, the site says how to open it in Chrome or Safari.
- [x] New tests, and every screen looked at again
- [x] The two Google keys are in `.env`. "Continue with Google" opens Google's real login page, and Google accepts both keys.
- [ ] Onin tries the real login. The tests can't: in them, a stand-in plays Google's part.

The 3 confessions from before stayed as they were. They had no Google account, so they had no eye, and their senders couldn't open them anymore, because the codes are gone. On the afternoon of 26 December 2026 the real table was empty. The database lets only the Delete button on Onin's page do that.

## After Phase 7: the login page comes first

Onin asked for this on 26 December 2026, and it's in SPEC.md now:

- [x] The link opens a login page. It says what people can do here, and that Onin sees the Google name and email of everyone who sends something.
- [x] After Google's login comes Welcome, with the button "Message to Onin". My confessions has the same button.
- [x] Someone who is still logged in gets Welcome right away.
- [x] While confessions are turned off, people can still log in to read what they sent.
- [x] Tests for check 31, and the new pages looked at in light and dark, on a phone and on a wide screen
- [ ] Onin reads the new texts on the login page. They're in SPEC.md, section 4.

Sending takes five taps now instead of four, because Welcome comes between the login and the name.

## Results of the checks, 26 December 2026

On a built version, after everything above. All 221 PHP tests pass, and all 173 browser tests in Chromium and WebKit. Check 10 runs only in Chromium: any limit would be on the server, so one browser is enough.

The new look came after this table. Every test ran again at the end of its stage 3, with the same results. Only the numbers in check 20 are different, and check 32 is new.

"B" is a browser test (`tests/Browser`) and "P" a PHP test (`tests/Feature`).

| Check | Result | Evidence |
|---|---|---|
| 1. Five taps to send | Passed | B `sending`: on a 360 × 640 screen, besides Google's own page |
| 2. Same name, two people | Passed | B `my-confessions`, P `MyConfessionsTest` |
| 3. Same Google account in another browser | Passed | B `my-confessions`, P `MyConfessionsTest` |
| 4. Nothing of other senders | Passed | B `my-confessions` searches every address, header and page that the second browser gets |
| 5. No edit or delete for senders | Passed | P `ConfessionRoutesTest`, `ConfessionsTableTest`, `PicturesTableTest`. B `layout` looks for such a button on every screen. The triggers are on in the real tables too. |
| 6. No network, then again | Passed | B `nothing-is-lost`: the text stays, and one row is saved |
| 7. Back, and send again | Passed | B `sending`, `back-button`: both are saved |
| 8. Shown exactly as typed | Passed | B `sending`, `admin`, P `SendingTest`, `AdminPageTest` |
| 9. 5,000 characters | Passed | B `sending`, P `SendingTest`, `ConfessionsTableTest`: 5,001 are refused and stay in the box |
| 10. 100 in a row | Passed | B `a-hundred-in-a-row`, only in Chromium: 100 rows, no warning, no wait |
| 11. 2 January 2027 | Passed | B `sending`, P `WelcomePageTest` |
| 12. Switched off | Passed | B `nothing-is-lost`, `admin`, P `SendingTest` |
| 13. Log out | Passed | B `my-confessions`, `back-button`, P `MyConfessionsTest`, `GoogleLoginTest` |
| 14. Login needed on /admin, no register | Passed | B `admin`, `back-button`, P `LoginTest`, `ConfessionRoutesTest` |
| 15. 1,000 confessions | Passed | P `AdminPageTest`: 25 on a page, newest first, Manila time, three columns |
| 16. CSV in Excel | Passed | P `AdminPageTest`. A file with made-up rows was opened in Excel again, with the two new columns, and no formula ran. |
| 17. Nothing sideways | Passed | B `screens`, `how-to`: every screen at 11 widths from 320 to 1440 px, also with a very long email address |
| 18. Light and dark | Passed | B `theme`, P `ThemeTest`, and `screens` in both |
| 19. The animation | Passed | B `how-to` |
| 20. Size and speed | Passed | The first load is 146 to 150 KB, and 250 is allowed. Lighthouse for phones, with its usual setting: 100 for speed and 100 for accessibility on the login page, Welcome and Write, twice in a row. Earlier that day, when the computer was much slower, Write got 88 to 99 for speed. Measure again on the live site. |
| 21. No traces | Passed | P `NoTracesTest`. All test tables and the logs of the test servers were also searched after 590 made-up confessions. Google accounts are only in the `confessions` table, and IP addresses and browser names are nowhere. |
| 27. No new pictures, and old ones stay private | Passed | B `admin`, P `PicturesTest` |
| 28. Delete asks first, and removes only that one | Passed | B `admin`, P `AdminPageTest`, `ConfessionsTableTest`, `LoginTest` |
| 29. Nobody writes without Google's login | Passed, with a stand-in for Google | B `google-login`, P `GoogleLoginTest`, `SendingTest`, `NothingIsLostTest`. With the real Google, the button opens its login page and the keys are accepted. The login itself needs a person, so Onin tries that. |
| 30. The eye | Passed | B `admin`, P `AdminPageTest` |
| 31. The login page comes first | Passed, with a stand-in for Google | B `google-login`, `screens`, P `WelcomePageTest`, `GoogleLoginTest` |
| 32. The new look | Passed | B `screens`, `after-sending`, and "New look, stage 3" at the end |

An accessibility check (axe-core) found no mistakes in 23 pages and states, in light and dark, at 360 and 1440 px.

Checks 22 to 26 wait for the live site: the link in Messenger, 100 people in one minute, the scheduled read of the database, https with secure cookies, and a real iPhone and Android phone with Google's real login.

## New look, stage 1: the shared parts, the login page and Welcome

Onin's brief is in `design/BRIEF.md`: a printed message slip in two copies instead of the calendar. It's done in three stages, and nothing on the site works differently. The results above are from before it.

Onin decided on 26 December 2026:

- The Google login stays, and so does the button "Message to Onin". "Never asked for" lists only what's true: phone number, location, contacts and files.
- The pink strip of the slip says "Your copy" and "My confessions", because the private codes are gone.
- The countdown is back with its old words. The crisis hotline comes back with stage 2.

- [x] New colors, a second font (Courier Prime) for what people type or receive, the red bar with the new logo, buttons, boxes and icons
- [x] One slip for all pages, `resources/views/components/slip.blade.php`. Each page shows it at another moment.
- [x] Welcome with the countdown and the row "What you can send", "What Onin sees" and "Never asked for"
- [x] The how-to animation with the slip: the name and the message type themselves, the white copy goes to Onin in a red envelope, and the pink one stays.
- [x] The login page in the same look, with the slip still empty
- [x] New tab icon, home screen icons and link preview image, all from `design/logo`
- [x] The old logo files, and the two scripts that made them and the link preview, are gone.
- [x] Stage 2: all the other pages (below)
- [x] Stage 3: the last checks, and new sections 7, 8 and 9 in SPEC.md (at the end)

Results on a built version: all 227 PHP tests and all 173 browser tests in Chromium and WebKit pass. The first visit loads 151 KB, and 250 is allowed. An accessibility check (axe-core) found no mistakes on the login page and Welcome, at 390 and 1366 px, in light and dark. Impeccable's design checker had one note, that the heading on Welcome is large. The brief sets that size.

After this change, `composer run dev` has to be restarted, because the colors in `tailwind.config.js` are new.

No test was deleted. These changed ("B" and "P" as in the table above):

| Test | Why |
|---|---|
| B `how-to` | The drawing is new: the slip, the envelope and the pink copy. The three steps, their times, Pause, the still pictures and the list for screen readers are checked as before. |
| B `layout` | The background has new colors. Text under 15 px counts as a mistake now, and not only under 14. |
| B `theme` | There's one logo on a red bar, and not one for each theme. |
| B `screens` | The line around the control in use is black or white, and not blue. On a computer, the button on Welcome has to be in sight without scrolling. Before, it had to end above the end of the animation. |
| B `sending` | Welcome has four headings now, so the test for 2027 names the main one. |
| P `WelcomePageTest` | The texts are in a new order. The tests of the countdown are back, and a new one checks that "What Onin sees" shows the visitor's own Google account. |
| P `CalendarTest` | The login page and Welcome show the date on the slip. The other pages still have the calendar. |
| P `SecurityHeadersTest` | Its made-up build has the second font too. |

## New look, stage 2: all the other pages

Every page shows the same slip now, each at another moment, and the calendar is gone from the code. The site works as before. One thing is new to senders: Sent shows them the text they sent, on their pink copy.

- [x] Name: the box "From" is where people type, and the last row of the slip is "Continue".
- [x] Write: the box "Confession" grows with the text. On a phone it starts on the first screen, and "Send to ONIN", "Send this?" and the button to log in again stay in sight at the bottom.
- [x] Sent: right after sending, the white copy slides into a red envelope, once. The pink copy under it shows what was sent.
- [x] My confessions: pink copies with the name once, and under it each message with its date. A new copy starts where the name changes, so the newest message always comes first.
- [x] What Onin can see: the two lists, the same three paragraphs, and the crisis hotline again with its old words
- [x] Onin's login and table. Below 700 px every row is a slip of its own. "Log out" is in the red bar.
- [x] Every other state: error messages, being logged out while writing, the browser inside Messenger, nothing sent yet, confessions turned off, after New Year, and the error pages with an empty slip
- [x] In the high contrast mode of Windows, the logo and the lines of the slip stay.
- [ ] Onin compares the three hotline numbers with ncmh.gov.ph before the site goes online. They match what the Department of Health gave the news in December 2025 and January 2026 ([SunStar](https://www.sunstar.com.ph/cebu/nearly-700-call-ncmh-during-the-holidays), [Manila Bulletin](https://mb.com.ph/2026/01/03/doh-nearly-1000-callers-seek-help-from-mental-health-hotline)). The center's own page couldn't be opened by a program.

Results on a built version: all 224 PHP tests and all 177 browser tests in Chromium and WebKit pass. The first visit loads 155 KB, and 250 is allowed. An accessibility check (axe-core) found no mistakes in 27 pages and states, at 390 and 1366 px, in light and dark. Impeccable's design checker found nothing on the pages of this stage. In both browsers, it's possible to go from Welcome to Sent with only a keyboard, and with JavaScript off. Safari skips links on a computer unless its setting for that is on.

Six of the eleven days in `CalendarTest` are gone. They only checked which dates the calendar printed in red, and there's no calendar anymore. Nothing else was deleted. These tests changed ("B" and "P" as in the table above):

| Test | Why |
|---|---|
| B `tear` | It's `after-sending` now, because the white copy slides into the envelope instead of the page tearing off. It checks the same things: once, 600 ms, only `transform`, and the end right away with reduced motion. New: the text stays on the screen until Sent opens. |
| B `back-button` | It also acts out leaving the page, because the text box is emptied then. It checks that the box is empty and that "Sending…" is gone. |
| B `a-hundred-in-a-row` | It doesn't ask for less motion anymore, because nobody has to wait for an animation before the next page. |
| B `sending` | Sent shows the text now, so the test looks at it there too. |
| B `my-confessions` | The order is checked on the pink copies, with one name that comes back later. |
| B `admin` | The typed letters are wider, so the test of a long confession uses 1440 px instead of 1024. |
| B `screens` | The line around the box in use goes around the whole box, and is white on the red last row. A line of typed text is 32 px high and not 36. A new test: on a phone, the box to write in starts on the first screen (360 and 390 by 640 px). |
| B `layout` | Buttons that share a line, such as "Keep writing" and "Yes, send it", may touch, but then they have to be at least 48 px high. The word on the envelope is measured against the red of the drawing. |
| B `site` | This helper finds the name in the box "From" instead of "Writing as". |
| P `CalendarTest` | It's `SlipDateTest` now, and checks the date on the slip of every page that has one. |
| P `NameTest` | The account comes after the help text, and the name is in the box "From". |
| P `MyConfessionsTest` | The order is checked on the pink copies. A new test: the text of a confession opens only for its sender. |
| P `PrivacyPageTest` | It compares every word with SPEC.md, the lists and the hotline too. A new test: tapping a number calls it. |
| P `NothingIsLostTest` | Without the database, Sent has no box "Confession". |
| P `SendingTest` | It checks the exact text on Sent too. A new test: the white copy slides only right after sending. |

## New look, stage 3: the last checks

The whole site was tried like a nervous first-time sender would, on a phone and inside Messenger. This already worked well: the login page says what Onin sees before anyone logs in, every page has one main button, "Send this?" says what can't be undone, and a text survives a reload, "Change name" and a new login. These things are better now:

- [x] Name: on a small phone, "Continue" was below the first screen. Now the box that waits is closed there, and the account takes fewer lines.
- [x] Write: the question had three lines on small phones. Now it has two, and the box "Confession" starts 30 px higher.
- [x] Write: "Yes, send it" moved a little when it became "Sending…". Now it keeps its place.
- [x] Sent: "My confessions" on the pink copy looked like a link, but nothing happened. Now it opens that page.
- [x] A long email address breaks after the "@", and not in the middle of "gmail.com".
- [x] SPEC.md: sections 7, 8 and 9 describe the new look, with a list of what must never come back. Check 32 is new. `DESIGN.md` is a short version for design tools. SPEC.md decides.

The list "Done when" from `design/BRIEF.md`, on a built version ("B" and "P" as in the table above):

| Done when | Result | Evidence |
|---|---|---|
| 1. Nothing of the old look is left | Passed | The five old colors are only in the brief itself. The code has no shadows, gradients, blur or round corners. |
| 2. Nothing scrolls sideways | Passed | B `screens`, `how-to`: every page and state at 11 widths from 320 to 1440 px, in light and dark, also with text at twice its size |
| 3. First screen of a phone, 360 × 640 px | Passed | B `screens`. "Message to Onin" ends at 457 px, "Continue" at 616 px, and the box "Confession" starts at 496 px. |
| 4. Contrast | Passed | B `layout` measures every page and state. The lowest text has 5.6:1, and the lowest line around a box 4.6:1. |
| 5. Only a keyboard, and no JavaScript | Passed | Both ways lead from Welcome to Sent, in Chromium and WebKit. B `nothing-is-lost` also sends without the script. |
| 6. Reduced motion | Passed | B `how-to`, `after-sending` |
| 7. Every state looked at | Passed | 44 pages and states, on a phone and a computer, in light and dark |
| 8. First visit under 250 KB | Passed | 154 KB for the login page and 156 KB for Welcome, with the fonts |
| 9. Tests | Passed | All 224 PHP tests and all 181 browser tests in Chromium and WebKit. In all three stages, only six days in `CalendarTest` were deleted. They checked which dates the calendar printed in red. |
| 10. Design checker | Passed, with one note | 12 pages and states at 390 and 1366 px. The note: the heading on Welcome is large, 74 px on a computer. The brief sets that size, and the main button and the whole slip are still on the first screen. |
| 11. Nothing is missing | Passed | Compared with the version before (`4ea1f16`): the same addresses, form fields and checks. Only the words "Writing as" are gone, because that's the box "From" now, and the animation shows the slip instead of three small pages. New are the words from the brief, "Contacts" and "Files", "Your message" from Onin's picture, and the old words of the countdown and the hotline. |
| 12. The same structure as the pictures | Passed | Every page compared with its picture in `design/target`. The differences come from what Onin decided: the Google login, no codes and no picture boxes. |

An accessibility check (axe-core) found no mistakes in 27 pages and states, at 390 and 1366 px, in light and dark. Lighthouse for phones, with its usual setting, on the login page, Welcome, Name, Write and Sent: 98 or 99 for speed, 100 for accessibility and 100 for best practices.

No test was deleted or made easier in this stage. These changed:

| Test | Why |
|---|---|
| B `after-sending` | "Yes, send it" has to keep its place while it says "Sending…". A new test: a tap on "My confessions" on the pink copy opens them. |
| B `screens` | A new test: on a phone, the box for the name and "Continue" are on the first screen (360 and 390 by 640 px). |

Not checked, because it needs the real thing: a real phone with its keyboard, Messenger's own browser, Google's real login, an iPhone with iOS 15 and Chrome 100. The high contrast mode of Windows was only imitated in Chromium.

## After the new look: "Open in Chrome" on Android

Google refuses its login inside Messenger. Until now people had to copy the link and open Chrome themselves, and a nervous sender may give up there. Onin said yes to a button for it.

- [x] In Messenger, Facebook and Instagram on Android, a red "Open in Chrome" button opens the same page in Chrome. It's a plain link, so it works without the script too.
- [x] "Copy link" is still there as the other way. It has an outline there, because a page has only one main button.
- [x] Under the button, the text now says "If the button doesn't work, use the app's menu, or copy the link." The old text sounded like people have to use the menu too. Onin agreed to the new one.
- [x] iPhones and other apps keep the page they had. In an app that doesn't know such a link, a tap ends on "Webpage not available".

| Check | Result |
|---|---|
| Android 14, in an emulator on this computer | Messenger itself wasn't on it, because that needs an account. The page was opened in a small test app that says it's Messenger and passes such links on to Android. A tap opened the same page in Chrome, from the login page and from My confessions. Back led to the app again, and "Copy link" worked too. |
| PHP tests | All 226 passed. New: the right link in each of the three apps, and no button on iPhones, in other apps and in real browsers. The test of the text checks that each kind of app gets its own sentence, and not the other one. |
| Browser tests | All 185 passed in Chromium and WebKit. New: the link in Messenger on Android, with and without the script. `screens` also checks that the button is on the first screen, 560 px high at 320, 360, 390 and 768 px wide. |
| Accessibility and design checker | No mistakes and no notes on the login page and My confessions, at 390 and 1366 px |

No test was deleted or made easier.

Not checked: Messenger, Facebook and Instagram themselves. [A table of tests](https://github.com/shalanah/inapp-debugger) from 2024 says that such a link works in all three, and [daily.dev](https://github.com/dailydotdev/apps/pull/7486) has used it in Facebook and Instagram since November 2026. [A guide](https://plugwith.me/blog/what-escapes-instagram-in-app-browser-in-2026/) says that Facebook asks first. The apps can change, so try it on a real Android phone before the link goes out. The README says how, under "Try it on your phone".

## After Onin's test in Messenger: straight to "Continue with Google"

Onin tried "Open in Chrome" on an Android phone, inside Messenger. It worked: Chrome opened the same page. So the page before it isn't needed anymore, and Onin asked to take it out.

- [x] In Messenger, Facebook and Instagram, the link now opens the same login page as everywhere, with "Continue with Google". A tap on it opens Google's login in the phone's own browser. That's one step less.
- [x] "Open in Chrome" and its text are gone. The old text with "Copy link" appears only if no browser has opened after 2.5 seconds, so nobody gets stuck.
- [x] It's made for iPhones too. There it opens Safari. Apple has nothing official for this, but [a list of tests](https://github.com/shalanah/inapp-debugger) from March 2026 says which links work in which app.
- [x] In any other app, the old text still takes the place of the button.

| Check | Result |
|---|---|
| Android 14, in an emulator on this computer | With the small test app from the part above. One tap on "Continue with Google" opened Chrome at a page that plays Google, and after the login Welcome came up. Back in the app, the page was as before. When the app did nothing with the link, the old text came up after 2.5 seconds. |
| PHP tests | All 225 passed. New: the exact link in each of the three apps, on Android and on an iPhone. The two tests of "Open in Chrome" are gone with the button. |
| Browser tests | All 197 passed in Chromium and WebKit. New: in Messenger and Facebook the button has the right link and is on the first screen (320 by 560 px), the old text stays away when another browser opens and comes up when none does, and the login works in a browser that never opened the site before. "Copy link" is tested in both places. |
| Accessibility (axe) | No mistakes on the login page in Messenger, before and after a tap that opens nothing, and on My confessions in any other app |

Not checked: an iPhone. If the link to Safari doesn't work there, the old text comes up after the tap. Facebook and Instagram on a real phone aren't checked either.

## Onin's list: shorter pages, a back arrow and "Happy New Year!"

On 27 December 2026, Onin sent a list of changes with two pictures. All of them are in, and SPEC.md, DESIGN.md and PRODUCT.md say the same.

- [x] Welcome: the countdown, "Logged in as" and the row "What you can send", "What Onin sees" and "Never asked for" are gone. "Log out" is across from "How to use".
- [x] My confessions and Name: a back arrow to Welcome takes the place of "Logged in as" and "Log out".
- [x] Name: the box "Confession" is gone, because people could try to write in it. The button says "Continue to write your confession".
- [x] Name and Write: "From" is now "Your preferred name".
- [x] Write: "Send this? You can't edit or delete it after."
- [x] After "Yes, send it", a pop-up with fireworks says "Happy New Year!" and "Thank you for being part of my 2026." After 4.8 seconds, Sent opens by itself. A tap or a key ends it sooner. It comes up only when the confession is saved.
- [x] Sent: "Onin may contact you at…" is gone. After logging out, "You're logged out…" is gone.

Onin wrote "Thank you of being part of my 2026." The pop-up says "for", because that's the correct word.

The site still says that Onin sees the Google account: before the login, on Welcome, on Name, and on Write with the email address.

| Check | Result |
|---|---|
| PHP tests | All 220 passed. New: the back arrow on My confessions, before and after the login. |
| Browser tests | All 215 passed in Chromium and WebKit. New: `new-year` for the pop-up (check 33), and someone who leaves during the pop-up and comes back with the Back button. `screens` also measures the pop-up on 11 screen sizes, in light and dark and with text twice as big. |
| Accessibility (axe) and design checker | No accessibility mistakes in 29 pages and states, at 390 and 1366 px, in light and dark. The design checker has the same note as before about the large heading on Welcome, and a new one: it takes the back arrow for a decoration above the heading. It's a button that Onin asked for. |
| Speed | With the browser slowed down six times, the fireworks still run at 60 pictures a second, at 390 and 1366 px. |

No test was made easier. Where the pages changed, the tests look for the new words and go past the pop-up. Only the tests of the countdown and of the visitor's own Google account on Welcome are gone, because those parts are gone.

Not checked: a real phone, and old ones with iOS 15 or Chrome 100.

## "Your preferred name" on every slip

On Name and Write, Onin had already changed "From". On 27 December 2026, Onin wanted the same on the other pages.

- [x] On Sent, on My confessions and in the animation on Welcome, the box "From" is now "Your preferred name".
- [x] The login page and the error pages show the same slip, so they say it too. "From" isn't on any page anymore.

| Check | Result |
|---|---|
| PHP tests | All 220 passed. The test of Sent now also reads the slip on it. |
| Browser tests | All 215 passed in Chromium and WebKit |
| How the label fits | On one line at 29 widths from 320 to 1440 px, in both browsers. With text twice as big, it takes two lines at 320 and 340 px. |
| Accessibility (axe) and design checker | No accessibility mistakes in 29 pages and states, at 390 and 1366 px, in light and dark. The design checker has the same two notes as before. |

No test was deleted or made easier.

Still open: whether the "Happy New Year!" pop-up should stop on some date.

## Onin's second list: My confessions, Name, Write and the trash can

On 27 December 2026, Onin sent a second list, with a picture of an arrow. All of it is in, and SPEC.md, DESIGN.md and README.md say the same.

- [x] My confessions: everything sent is under the heading, as wide as the page. The back arrow is at the right end of the heading's line. When there's room, the name and the dates are beside their texts.
- [x] Name: the back arrow is gone. The logo still leads to Welcome.
- [x] Write: the box is called "Write your confession here", and the text above it is "Make it an honest confession. Onin can't reply here."
- [x] Onin's page: a trash can takes the place of the button "Delete". While it asks, it's an "x" of the same size at the same place, so a double tap still deletes nothing.
- [x] Every arrow looks like the one in the picture: one line with round ends and an open head. The logo came right after (next section).

| Check | Result |
|---|---|
| PHP tests | All 220 passed. New: Name has no back arrow, and Write doesn't show the email address. |
| Browser tests | All 217 passed in Chromium and WebKit. New: the arrow is at the right of the heading and the messages are under it, at 5 widths, before the login, with no messages and with some. The test of the trash can (check 28) now also measures its size and its place. |
| Found by the tests | On the smallest phone with text twice as big, "Continue to write your confession" didn't fit beside the new arrow, which is a little wider than the old one. Now the arrow gets narrower there. |
| Accessibility (axe) and design checker | No accessibility mistakes in 29 pages and states, at 390 and 1366 px, in light and dark. The design checker has only its old note about the large heading on Welcome. |

No test was deleted or made easier. Where Write showed the email address, the tests now read the hidden field with it. The server still compares that field with the login before it saves anything.

Not checked: a real phone, and old ones with iOS 15 or Chrome 100.

Still open:

- Whether the "Happy New Year!" pop-up should stop on some date.
- No page shows a sender's Google address anymore. On a shared phone, the next person can't see that someone else is still logged in.

## The new arrow in the logo

On 27 December 2026, Onin wanted the new arrow in the logo too. SPEC.md and PRODUCT.md say the same.

- [x] Logo: the arrow comes out of the "t", and its head lies on the envelope. The envelope has no notch around the arrow anymore, because at 36 px nobody could make out the thin head in it.
- [x] Browser tab, phone icons and link preview: the same arrow. In the browser tab the line is thicker, so it stays sharp at 16 px.
- [x] The originals with the first arrow are still in `design/logo/`.

| Check | Result |
|---|---|
| PHP tests | All 220 passed |
| Browser tests | All 217 passed in Chromium and WebKit |
| Only the arrow changed | The old files were drawn again in the same way first, and they matched the originals. So the letters, the envelope, the colors and the sizes are as before. |
| At the real sizes | Looked at the logo on a phone and a computer, in both browsers, light and dark, and at the tab icon from 16 to 48 px. |

No test was changed.

Not checked: the icon on the home screen of a real phone.

## Phase 9: Ready for hosting

On 27 December 2026, Onin asked for a last check of everything behind the pages, from the login to the end, so that the site is ready to go online. No text and no design changed. The steps for going online are in GO-LIVE.md, and only Onin can do them.

What was wrong, and is fixed now:

- [x] **The login could end on an error page of the host.** After Google's login, the headers of the site's answer were about 3,950 bytes for an ordinary account. Many servers allow 4,096, so someone with a long name or a school address would have got "502 Bad Gateway". Now it's about 2,800, and about 3,100 with a long name and a school address.
- [x] **Laravel Cloud collects every error by itself,** with the visitor's IP address, the browser and Google's code. SPEC.md forbids that, so errors go only to the site's own log now.
- [x] **Someone who came over `http` stayed there.** Now they go on over `https`.
- [x] **The database would have paused after a quiet week.** Once the host's scheduler is on, the site reads the database every six hours and writes "The database is awake." to the log.
- [x] **A login from another version of the site** gave an error page. Now it counts as logged out.
- [x] **Two security holes in the package Carbon,** made public on 26 December 2026. It's updated.
- [x] **Capital letters in `APP_URL`** stopped every Google login. Now they don't matter.
- [x] **The host's build could leave a file in the folder where wrong passwords are counted,** and the pages might not be able to change it. Commands don't write there anymore, and the folder is in git.
- [x] **A very slow Google could take 20 seconds,** and then the host stops the page. Now it's 16 at most, so the site's own message shows.
- [x] **A page number with 18 digits** on Onin's page gave an error. Now it opens the last page.
- [x] README.md: the code is on GitHub too, and PHP has to be 8.5 or newer.

Then a rehearsal: exactly the files in git, set up with the commands and settings from GO-LIVE.md, behind a server that does what Laravel Cloud's does (https, a proxy, a new and empty Postgres database). Only Google was played by a stand-in.

| Check | Result |
|---|---|
| The whole way, from the link to "Log out", and Onin's page | Passed in Chromium and WebKit, on a phone and on a computer |
| 23. 100 people at the same moment, all from one network, and everyone sends the same thing twice | 100 saved, each one once |
| The database breaks again and again, and then is gone for a while, while 40 people send | Passed three times. Every message was saved once. 9 times it was already saved, but the sender didn't hear it and tried again. Nobody read "sent" for something that wasn't saved. |
| A phone is at "Yes, send it" when the database goes away | "Not sent. Your message is still here." A reload and a second try later, it's saved once. |
| Forms on other sites, and old browsers without the page's token | Refused: send, change the name, log out, delete, switch off |
| 950 odd and broken requests to every address, as nobody, as a sender and as Onin | No error of the server |
| 21. No traces | No IP address and no browser name in the database or in any file, and no name, account or message in the log. No other site was asked. |
| 24. The task that keeps the database awake | It runs. The live site still has to show that it runs every six hours. |
| 25. Only https, `Secure` cookies, HSTS, and the count of wrong passwords for each visitor | Passed behind the stand-in for the proxy. To be checked once more on the live site. |
| PHP tests | All 243 passed, on PHP 8.5 and on PHP 8.6, which Laravel Cloud uses for new sites |
| Browser tests | All 217 passed in Chromium and WebKit |

No test was deleted or made easier. In the login tests, Google's answer is now as long as the real one.

Not checked, because it needs the live site: Laravel Cloud itself with its firewall, the link in Messenger, and a real iPhone and Android phone with Google's real login. GO-LIVE.md, step 5, has these checks.

Still open:

- Whether the "Happy New Year!" pop-up should stop on some date.
- Whether the live site should refuse the command `php artisan migrate:fresh`. It would delete every confession, and the database can't stop it. Onin said yes the same day (next section).

## "Write your confession here" in the animation, and a lock on the live database

On 27 December 2026, Onin asked for two changes. SPEC.md, DESIGN.md and GO-LIVE.md say the same.

- [x] In the how-to animation on Welcome, the box for the text is called "Write your confession here" in all three steps, like the one on Write. Everywhere else the slip still says "Confession": on the login page, on My confessions before the first message, and on the copy after sending.
- [x] The live site refuses `php artisan migrate:fresh`, which would delete every confession. It also refuses `db:wipe`, which does the same, and the three commands that undo migrations. On Onin's computer they still work.

| Check | Result |
|---|---|
| PHP tests | All 249 passed. New: the five commands are refused on the live site, and also on a copy of it with another name. Without the lock, these tests fail. |
| Browser tests | All 217 passed in Chromium and WebKit |
| The lock in a real console | Passed in a copy of the project that can't reach any database, also after `php artisan optimize`. `php artisan migrate`, which every deployment runs, isn't refused. |
| How the new words fit | On one line at 29 widths from 320 to 1440 px, in both browsers, and at the same place in all three steps. With text twice as big, they take two lines on phones and from 900 to 940 px, and still fit. |
| Nothing else changed | All 360 pictures of the pages were compared with the ones from before. On Welcome, only this one line changed. Elsewhere only the random texts and the times of the tests differ. In two pictures of Write, the row with the button was caught a moment too early. Taken again, they were the same as before. |

No test was deleted or made easier. The tests of the animation now look for the new words.

Still open: whether the "Happy New Year!" pop-up should stop on some date.

## Phase 10: Railway

On 27 December 2026, Onin chose Railway as the host, because it's free, with the address `sayitonin.up.railway.app`. No text and no design changed. GO-LIVE.md has the new steps, and only Onin can do them.

What the site needed for Railway:

- [x] **Each visitor's own address.** On Railway, the usual setting would have taken the address of Railway's own proxy. Then everyone shares one count of wrong passwords, and a stranger could keep Onin out. The site now takes the one header that a visitor can't fake, and only on Railway. This also makes every page and cookie https there.
- [x] **No visitors in the log.** Railway's own settings for the web server write every visitor's IP address and browser, and Google's code, to the log. SPEC.md forbids that, so the site brings settings of its own (`Caddyfile`).
- [x] **A quick start.** On the Free plan the site sleeps when nobody visits. `start-container.sh` does only what has to happen each time it wakes up.
- [x] **The database stays awake.** Railway's Free plan has no timer. So Supabase's own timer opens the site every six hours. It's a part of the text that Onin pastes in step 1.
- [x] GO-LIVE.md and SPEC.md say Railway instead of Laravel Cloud. The site still works on Laravel Cloud too.

Then a rehearsal: exactly the files of this commit, built with the same steps as Railway's builder, with the settings copied out of GO-LIVE.md, on the web server that Railway uses (FrankenPHP 1.14.3), with a new and empty Postgres database that allows 15 connections. A stand-in played Railway's proxy, in the way that Railway's own test page showed on the same day. Another one played Google.

| Check | Result |
|---|---|
| The whole way, from the link to "Log out", and Onin's page | Passed in Chromium and WebKit on a phone, and in Chromium on a computer |
| 23. 100 people at the same moment, all from one network, and everyone sends the same thing twice | 100 saved, each one once |
| 25. Wrong passwords | A stranger who pretends to be someone else each time has to wait after five. Onin gets in from another network. |
| Forms on other sites, and old browsers without the page's token | Refused: send, change the name, log out, delete, switch off |
| 21. No traces | Nothing private in the log, also after errors. With Railway's own settings, the same visit left the address, the browser and Google's code there. |
| The database goes away and comes back | "Something went wrong", and then the site works again by itself |
| Memory | 154 MB at most with 100 people, and 257 MB in the browser tests. The Free plan gives 512 MB. |
| Waking up | About 2 seconds on Onin's computer. Railway adds its own time to that. |
| Far from the database | On the Free plan, Railway chooses the region. With the site in America or Europe and the database in Singapore, a page takes 2.6 to 3.9 seconds instead of 0.1. Everything still works. |
| PHP tests | All 257 passed. New: https and the count of wrong passwords on Railway, made-up headers, and the two files for Railway. Without the changes, the tests for them fail. |
| Browser tests | 216 of 217 passed in Chromium and WebKit. In the last one, WebKit stood still for a minute before a tap. Repeated ten times, together with its twin, it passed every time. The 109 tests in Chromium also passed on Railway's web server. |

No test was deleted or made easier.

Not checked, because it needs the live site: Railway itself, the timer in Supabase, the link in Messenger, and a real iPhone and Android phone with Google's real login. GO-LIVE.md, step 5, has these checks.

Still open: whether the "Happy New Year!" pop-up should stop on some date.

## Phase 11: anonymous again, behind a red door

On 2 January 2027, Onin asked for a new design and a new purpose: an open, fully anonymous confession site. Open the link, make up a name, write, send. No Google login, no 2026, witty words that touch people, a new animation after sending, and a page for Onin that fits. SPEC.md is rewritten and has every text.

- [x] **The Google login is gone**, with its pages, its code, its package and its settings. The cookie it left in people's browsers is thrown away unread.
- [x] **Anonymous in the database too.** Each made-up name gets a random key that only the sender's own browser has. The database gets a scrambled one that can't be turned back. Nothing saved connects two names, and the database refuses a new confession with a Google account.
- [x] **The new look is Onin's closed door.** The whole site is one red door, and a confession goes under it. White paper comes from the sender, and yellow paper from the other side. Everyone has the same handwriting. On the floor, the strip of light is on while the door is open.
- [x] **New words on every page**, from "Knock, knock." to the error pages and the link preview. "Who's there?" asks for the made-up name, and the next page answers "Secret Admirer who?"
- [x] **The new animation.** The sender's own note slides under the door, someone knocks back, and a yellow note slides out with one of 12 lines for 2027. A tap goes on sooner. The same line is on the page after it, to keep as a screenshot. It replaces "Happy New Year!", so the open question about its last day is gone too.
- [x] **What can Onin see?** says what is saved, what isn't, what can still give someone away, and that the company with the servers keeps a list of visits.
- [x] **Onin's page is the room behind the door:** "Under the door" with the number, "Shut the door" and "Open the door", and "Anonymous Name" in the table and the CSV. The eye button and the Google names and emails are gone.
- [x] README.md, GO-LIVE.md, DESIGN.md and PRODUCT.md say the same.

What stays from before: the name, the logo, the address, "My confessions", the trash can, the pictures from the first days, and the rules in CLAUDE.md.

The migration `make_confessions_anonymous` changes no confession. The ones from the days of the Google login keep their Google name, email and ID in the database, and no page shows them anymore. Their senders can't open them in My confessions, because that now needs the key in the browser.

| Check | Result |
|---|---|
| PHP tests | All 202 passed. Phase 10 had 257. The ones for the Google login and the slip's date went with their code, and new ones are for the made-up names, the keys and the old cookie. |
| Browser tests | All 153 passed in Chromium and WebKit, with 10. 100 sends in a row (only in Chromium). The tests for the how-to animation, the Google login and "Happy New Year!" went with them. New: the knock on Welcome and the animation after sending. |
| The double tap | A test found a mistake on the way: on a short text, the second tap of a double tap could land on "Change name" behind the button. That's fixed, and a new test fails without the fix. |
| 16. The CSV in Excel | Passed in a hidden Excel. `=1+1`, `+63`, `-5` and `@SUM(1)` open as text. ñ, emoji, quotes and line breaks are right. |
| 17 and 18. Every screen | Looked at on a phone and on a wide screen, in both lights, and the animation at ten moments and in four sizes. |
| 20. Size and speed | The first load is at most 181 KB, and 250 is allowed. Lighthouse for phones, twice each on Welcome, Write and Sent: 99 or 100 for speed, 100 for accessibility and 100 for best practices. |
| Accessibility | axe-core found no mistakes in 84 pages and states, at 390 and 1366 px, in both lights. It does find two mistakes that were put in on purpose. |
| The real table on this computer | The migration ran. All 8 rows are still there. |

Not checked, because it needs the live site and real phones: the new link picture in Messenger, and the whole flow on a real iPhone and a real Android phone.

Still open: whether the Google names, emails and IDs of older confessions should be erased from the live database.

## Phase 12: the slip comes back

On 2 January 2027, a few hours after phase 11 went online, Onin wanted the design from before back, completely. Only three things were to change in it: a new animation after sending, no Google login, and nothing about 2026. So the site is the message slip again, and still anonymous.

- [x] **The look and the words from before are back** on every page: the red bar, the slip, the how-to animation, the envelope, the sun and the moon, and Onin's page with "Turn off" and "Download CSV". The files come from the version before phase 11 (`5e747c7`).
- [x] **No Google login.** "Say it Anonymously" leads straight to the name. Everything under the surface is from phase 11: the keys in the sender's browser, the database that refuses a Google account, and no Google names on Onin's page or in the CSV. The eye is gone.
- [x] **Nothing about 2026.** Only a confession from that year shows its real date.
- [x] **The new animation after sending** is the one from phase 11, drawn like the slip: the sender's own white slip goes under Onin's red door, "Tok. Tok. Tok.", someone comes to the door, and a note slides back with one of the 12 lines. Then Sent opens, where the white copy slides into the envelope as before. It replaces "Happy New Year!" and the fireworks.
- [x] SPEC.md, README.md, GO-LIVE.md, PRODUCT.md and DESIGN.md say the same.

**The words that had to change**

| Page | Before | Now |
|---|---|---|
| Welcome, and the link in a chat | "Before 2026 ends, say what you never could." | "Say what you never could." |
| Name | "…keep me wondering all the way into 2027." | "…keep me wondering." |
| Write | "Before 2026 ends, what do you need me to know?" | "What do you need me to know?" |
| Sent | "To read it later, just open My confessions." | "To read it later, just open My confessions in this browser." |
| My confessions, empty | "Nothing sent with this account yet." | "Nothing sent from this browser yet." |
| My confessions | "Log out", which was on Welcome | "Hide from this device", with "They'll be gone from this browser for good. I'll still have them." and "Yes, hide them" |
| What Onin can see | "2026 is almost over. What do you wish I knew?" | "What do you wish I knew?" |
| Onin's page and the CSV | "Preferred Name", and a line about the eye | "Anonymous Name" |

"Hide from this device" is the only new part on a page. Without a login there's nothing to log out of, and people who share a phone need a way to hide what they sent.

| Check | Result |
|---|---|
| The design from before | Compared with the version before phase 11 in pictures: 15 pages and states, at 11 widths from 320 to 1440 px, and at three of them also in the dark. With the old words put back in, and without "Log out", the eye and "Hide from this device", all 210 pictures are the same to the last pixel. |
| PHP tests | All 208 passed. |
| Browser tests | All 183 passed in Chromium and WebKit, with 10. 100 sends in a row (only in Chromium). Two of them failed at first because they looked at the page a moment too early. They now wait for it, and passed 8 and 10 times in a row. |
| Very large text | The browser tests found a flaw that the old design already had: with text twice as big, "Say it Anonymously" made Welcome scroll sideways on a narrow phone. That's fixed. At the usual size, nothing looks different. |
| The animation on a low screen | On a phone on its side, the slip lost its bottom edge on the way to the door. That's fixed too. Looked at in seven moments and six sizes. |
| Accessibility | axe-core found no mistakes in 92 pages and states, at 390 and 1366 px, in both themes. It does find two mistakes that were put in on purpose. |
| 20. Size and speed | The first load is at most 160 KB, and 250 is allowed. Lighthouse for phones, twice each on Welcome, Write and Sent: 95 to 100 for speed, 100 for accessibility and 100 for best practices. |
| 16. The CSV in Excel | Not repeated. Its code is the same as in phase 11. |

The tests of the old design are back, without the ones for the Google login and "Happy New Year!". The ones for the animation and for the double tap stay.

Not checked, because it needs real phones: the link in Messenger, and the whole flow on a real iPhone and a real Android phone.

Still open:

- Whether the Google names, emails and IDs of older confessions should be erased from the live database.
- Whether "What Onin can see" should say that the company with the servers keeps a list of visits. Phase 11 had a sentence about it, and the page from before doesn't.

## Phase 13: the paper plane

On 2 January 2027 Onin asked for another animation after sending, and wrote both texts for it. No page changed.

- [x] **The sender's own slip becomes a paper plane.** It lifts off from where it was written, with the name, the date and the first lines on it. Then it folds itself like a real one: both corners, both sides and the wings. The words stay on its white side, and the other side is red.
- [x] **It flies off, comes back and lands on the thank-you:** "Thank you Secret Admirer for finally hitting send on what your heart kept saving as a draft…", with the name that the sender made up. "landed safely" comes just as the plane lands.
- [x] **Under that, the quote types itself.** The word "shook" shakes until "I made it." is there. That comes slowly, letter by letter, and in red.
- [x] **It stays until the sender taps "See your copy".** The door went on to Sent by itself after 9 seconds. These texts are longer, and nobody should have to hurry. A tap next to the button shows all of it at once. "See your copy" is the only text in it that isn't from Onin.
- [x] The door, "Tok. Tok. Tok." and the 12 lines are gone, and their code too.
- [x] SPEC.md, PRODUCT.md and DESIGN.md say the same.

| Check | Result |
|---|---|
| PHP tests | All 207 passed. Phase 12 had 208. The one for the 12 lines went with them. |
| Browser tests | All 197 passed in Chromium and WebKit, with 10. 100 sends in a row (only in Chromium). In earlier runs, a few failed in the same second in which this computer lost its Wi-Fi, because the test database is on the internet. They passed when they ran again. |
| The other pages | Compared with the design from before phase 11, as in phase 12: all 210 pictures are the same to the last pixel. |
| The animation | Looked at in both themes and in many sizes, from a phone of 320 px to a screen of 1920 px, also with a name of 40 W's, with emoji, with Arabic and Chinese letters, and with text twice as big. No part of the plane gets more than 1 px into the slip it lands on. |
| Slow phones | On a processor slowed down 6 times, it opens in about 0.3 seconds. At first it took 2, because the browser had to measure the plane's way. Now the script works it out. Slowed down 4 times, it shows 31 to 58 pictures a second. |
| A browser that's too old | Sent opens right away. That's tested too, so nobody gets stuck after sending. |
| Accessibility | axe-core found no mistakes in 104 pages and states, at 390 and 1366 px, in both themes, and at four moments of the animation. It does find two mistakes that were put in on purpose. Screen readers get both texts in one piece. |
| 20. Size and speed | The first load is at most 170 KB, and 250 is allowed. Lighthouse for phones, twice each on Welcome, Write and Sent: 99 or 100 for speed, 100 for accessibility and 100 for best practices. |

Not checked, because it needs real phones: the animation on a real iPhone and a real Android phone.

Still open, from phase 12:

- Whether the Google names, emails and IDs of older confessions should be erased from the live database.
- Whether "What Onin can see" should say that the company with the servers keeps a list of visits.

## The word "never" in red

On 2 January 2027 Onin sent a picture of a font, and wanted the word "never" on Welcome in that font and in red.

- [x] **The font is Instrument Serif, in italics.** Several fonts like it were laid over the picture. The letters of this one cover 86% of the same area, and the ones of the next best only 25%. It's free to use, and the site has its own copy.
- [x] **The red is the one from the red bar.** On the black page that red is too dark to read, so dark mode has a brighter one.
- [x] **The word is a little bigger than the others,** because its letters are thin. The line is as high as before.
- [x] SPEC.md and DESIGN.md say the same.

| Check | Result |
|---|---|
| PHP tests | All 207 passed. |
| Browser tests | All 199 passed in Chromium and WebKit, with 10. 100 sends in a row (only in Chromium). They used a small database on this computer, so the Wi-Fi couldn't disturb them. |
| Everything else | Compared with the design from before phase 11, as in phases 12 and 13, with the old heading put back in: all 210 pictures are the same to the last pixel. At first, three pictures of the error on Name differed, each time at other sizes. That was the check's own mistake: it didn't wait until the box had its focus. |
| The heading | Measured at 162 sizes, from a phone of 320 px to a wide screen, in Chromium and WebKit, and with text twice as big. It has as many lines as before, except at exactly 510 px, where it fits on one line now. Nothing sticks out. |
| Accessibility | axe-core found no mistakes in 104 pages and states, at 390 and 1366 px, in both themes. The red has a contrast of at least 4.5 on every background, in both themes. |
| 20. Size and speed | The first load of Welcome is 191 KB now, 21 more than before, and 250 is allowed. The other pages don't load the new font. Lighthouse for phones, twice each on Welcome, Write and Sent: 100 for speed, 100 for accessibility and 100 for best practices, every time. |

Changed tests: two PHP tests know the new heading and its font. A new browser test makes sure that the word is red in both themes, that its font really loads, and that the other pages don't load it.

Not checked, because it needs a real phone: how the word looks on a real iPhone.
