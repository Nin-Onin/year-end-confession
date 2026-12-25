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
- [x] Tests for checks 27 to 30, except that Onin can't see pictures until Phase 3

`PICTURES_MAX=0` in `.env` turns pictures off. Restart `composer run dev` after changing `.env`.

## Phase 3: Admin

- [ ] Login, and `php artisan admin:create`
- [ ] Remove the starter test user from DatabaseSeeder, because its password is public
- [ ] Table of confessions, with their pictures
- [ ] "Accept new confessions" switch
- [ ] CSV download
- [ ] Ask Onin how he wants to back up pictures, because a CSV can't hold them
- [ ] The admin half of checks 8 and 27

## Phase 4: Design

- [ ] Calendar look on every screen
- [ ] Light and dark mode
- [ ] Tear effect
- [ ] Link preview image
- [ ] Style the error pages (page not found, server error) to match the design

## Phase 5: How-to animation

- [ ] The animation in section 9

## Phase 6: Final checks

- [ ] Checks 1 to 21 and 27 to 30 in section 15, on a built version (if `public/hot` is left over from `composer run dev`, delete it first, or pages will look for the dev server)
- [ ] Review against the spec in each of the four roles from section 1, and fix what it finds
- [ ] README
- [ ] Onin checks the hotline numbers on ncmh.gov.ph, which refuses automated readers
