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

- [ ] Name, Write, Sent, My confessions and What Onin can see, with plain styling
- [ ] Codes, with the limit on wrong guesses
- [ ] The New Year wording, from 1 January 2027 Manila time
- [ ] Every message in section 4

## Phase 3: Admin

- [ ] Login, and `php artisan admin:create`
- [ ] Remove the starter test user from DatabaseSeeder, because its password is public
- [ ] Table of confessions
- [ ] "Accept new confessions" switch
- [ ] CSV download

## Phase 4: Design

- [ ] Calendar look on every screen
- [ ] Light and dark mode
- [ ] Tear effect
- [ ] Link preview image
- [ ] Style the error pages (page not found, page expired, server error) to match the design

## Phase 5: How-to animation

- [ ] The animation in section 9

## Phase 6: Final checks

- [ ] Checks 1 to 21 in section 15, on a built version (if `public/hot` is left over from `composer run dev`, delete it first, or pages will look for the dev server)
- [ ] Review against the spec in each of the four roles from section 1, and fix what it finds
- [ ] README
