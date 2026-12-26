# Progress

The phases come from SPEC.md, Part 2, section 14. Do one phase, then stop and wait for Onin.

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

- A code opened with "Have a code?" is for reading only. Writing under the same name in that browser gets a new code.
- A name over 40 characters: "That's over 40 characters. Shorten it a little and try again."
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

`resources/link-preview.html` makes the link preview image. The command is at the top of that file.

## Phase 5: How-to animation

- [x] The animation in section 9, with its Pause/Play button and its three still pictures for reduced motion
- [x] Tests for check 19 (`tests/Browser/how-to.spec.js`)
- [x] Looked at 2, 6 and 10 seconds, in light and dark, at 360 and 1440 px, in Chromium and WebKit
- [x] A mistake from Phase 4 fixed: from 900 to at least 1024 px wide, the date on Welcome broke in two, with "2" above "8". The layout check now notices this on every screen.

Onin approved these, and they're in SPEC.md now: it plays only while at least half of it is on screen, its buttons are outlined, and it stays on Welcome while new confessions are turned off.

The times are at the top of `resources/js/how-to.js`. What moves is at the end of `resources/css/app.css`.

## Phase 6: Final checks

- [x] Checks 1 to 21, 27 and 28 in section 15, on a built version. The results are below.
- [x] Review against the spec in each of the four roles from section 1. What it found is fixed.
- [x] Text at twice its size: no word breaks and nothing sticks out, from 320 px wide. The layout check now looks at this on every screen.
- [x] README

### Results of the checks, 26 December 2026

Run again after the changes at the end of this file. All 178 PHP tests pass, and all 149 browser tests in Chromium and WebKit. Check 10 runs only in Chromium: any limit would be on the server, so one browser is enough.

"B" is a browser test (`tests/Browser`) and "P" a PHP test (`tests/Feature`).

| Check | Result | Evidence |
|---|---|---|
| 1. Four taps to send | Passed | B `sending`: on a 360 × 640 screen, with no account |
| 2. Same name, two browsers | Passed | B `my-confessions`, P `MyConfessionsTest` |
| 3. Codes, right and wrong | Passed | B `my-confessions`, P `WrongCodesTest`: after 10 wrong codes even a right one waits 10 minutes |
| 4. Nothing of other senders | Passed | B `my-confessions` searches every address, header and page that the second browser gets |
| 5. No edit or delete for senders | Passed | P `ConfessionRoutesTest`, `ConfessionsTableTest`, `PicturesTableTest`. B `layout` looks for such a button on every screen. The triggers are on in the real tables too. |
| 6. No network, then again | Passed | B `nothing-is-lost`: the text stays, and one row is saved |
| 7. Back, and send again | Passed | B `sending`, `back-button`: both are saved |
| 8. Shown exactly as typed | Passed | B `sending`, `admin`, P `SendingTest`, `AdminPageTest` |
| 9. 5,000 characters | Passed | B `sending`, P `SendingTest`, `ConfessionsTableTest`: 5,001 are refused and stay in the box |
| 10. 100 in a row | Passed | B `a-hundred-in-a-row`, only in Chromium: 100 rows, no warning, no wait |
| 11. 2 January 2027 | Passed | B `sending`, P `WelcomePageTest` |
| 12. Switched off | Passed | B `nothing-is-lost`, `admin`, P `SendingTest` |
| 13. Hide from this device | Passed | B `my-confessions`, `back-button`, P `MyConfessionsTest` |
| 14. Login needed, no register | Passed | B `admin`, `back-button`, P `LoginTest`, `ConfessionRoutesTest` |
| 15. 1,000 confessions | Passed | P `AdminPageTest`: 25 on a page, newest first, Manila time, three columns |
| 16. CSV in Excel | Passed | P `AdminPageTest`. Opened in Excel 16 on 25 December: a heading and 11 confessions, and no formula ran. The file is made the same way since then. |
| 17. Nothing sideways | Passed | B `screens`, `how-to`: every screen at 11 widths from 320 to 1440 px |
| 18. Light and dark | Passed | B `theme`, P `ThemeTest`, and `screens` in both |
| 19. The animation | Passed | B `how-to` |
| 20. Size and speed | Passed | Lighthouse for phones: 99 to 100 on Welcome and Write, and accessibility 100 on both. About one run in four gave 72 to 78, because Chrome itself stood still for a moment on this computer: the trace shows no work of the page in that time. The first load is 144 and 145 KB, and 250 is allowed. |
| 21. No traces | Passed | P `NoTracesTest`. All tables and files were also searched after the browser tests: 264 confessions, 16 pictures and the logs of every test server, with no IP address, browser name or copied confession in them. In the real database, only the structure and counts were read, never a confession. |
| 27. No new pictures, and old ones stay private | Passed | B `pictures`, `admin`, P `PicturesTest` |
| 28. Delete asks first, and removes only that one | Passed | B `admin`, P `AdminPageTest`, `ConfessionsTableTest`, `LoginTest` |

Checks 22 to 26 wait for the live site: the link in Messenger, 100 people in one minute, the scheduled read of the database, https with secure cookies, and a real iPhone and Android phone.

### What the review found

Fixed. All but the last two have a test, and those two were tried by hand:

- After a name change, the Sent page showed the new name with a code that opens nothing.
- Under the name "send", pictures were left out without a word, and went along with the next confession.
- A file made to do harm could open as a much bigger picture than allowed.
- With `SESSION_LIFETIME` or `DB_SSLMODE` left empty in `.env`, nobody would have seen their code, and confessions could have traveled without encryption.
- With confessions turned off, Sent still offered "Write another", and Name showed "Continue" again after an error.
- Wide pictures were squeezed on Write.
- Laravel's own page at `/up` loaded things from other sites. It's gone.
- When the database didn't answer at all, visitors could wait 30 seconds and get no page. Now "Something went wrong" shows within 15.
- `composer run setup` made a new `APP_KEY`. On a copied project that would have broken every code. Now it leaves `.env` alone.

Onin then opened the site on his Android phone, inside Messenger, and the pages had no design. When `composer run dev` was stopped with Ctrl+C, its file `public/hot` had stayed behind, and it sent the phone to a dev server that was gone. Other devices now always get the built version, and that has a test too.

Left as it is: someone who sends many guesses at exactly the same moment gets a few more than 10. A code is 10 characters long, out of 31 different ones, so a few more guesses don't help.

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

`php resources/logo.php` makes the small logos again after a change of `assets/logo/logo_2300by832.png`.

"Download CSV" used to fail on Windows once the file was bigger than 2 MB. That's fixed too, with a test (`DevServerTest`).

- [ ] Onin changes one line in `.env` to `APP_NAME="Say It to Onin"`, and can delete the two lines that start with `PICTURES_`.
