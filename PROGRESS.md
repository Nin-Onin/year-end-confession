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

Onin asked for these on 25 December 2026. SPEC.md has the details, with checks 27 to 30 for the pictures.

- [x] Short, simple text that says what the code is for, on Sent and My confessions
- [x] Up to 4 pictures with a confession, shown to the sender on My confessions
- [x] Tests for checks 27 to 30

`PICTURES_MAX=0` in `.env` turns pictures off. Restart `composer run dev` after changing `.env`.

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

Onin decided to leave a download for pictures until the site goes live (SPEC.md, section 17). Until then, the only copy of the pictures is in the database.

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

- [ ] Checks 1 to 21 and 27 to 30 in section 15, on a built version (if `public/hot` is left over from `composer run dev`, delete it first, or pages will look for the dev server)
- [ ] Review against the spec in each of the four roles from section 1, and fix what it finds
- [ ] Text at twice its size on a small phone: long words still break, such as "Contin-ue" on a button and "Confessio-n" in the header
- [ ] README
- [ ] Onin checks the hotline numbers on ncmh.gov.ph, which refuses automated readers
