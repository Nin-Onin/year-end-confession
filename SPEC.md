# Say It to Onin: plan and build prompt

Part 1 is the plan, for Onin to read and approve. Part 2 is the build prompt that Claude Code works from.

**How to use this file**

1. Read Part 1 and change anything you disagree with.
2. Save a copy in your project folder as `SPEC.md`.
3. Follow `year-end-confession-build-guide.md`. It has the setup steps and one Claude Code prompt for each phase.

Don't type passwords or API keys into any prompt. They go in the project's `.env` file, which you fill in yourself.

Versions, prices and limits in this file were checked on 25 December 2026, and Google's rules for its login a day later.

---

# Part 1. Planning and brainstorming

## The idea

A website with one job: anyone with the link can tell Onin something honest. It launches for the end of 2026 and stays open after that. People log in with their Google account, pick the name Onin will call them, write and send. They can come back to read what they sent, but they can't change it. Onin reads everything on a private page, and can see there which Google account each confession came from.

**The site isn't anonymous.** The first version was. On 26 December 2026, Onin decided to know who writes, to be able to talk with them before the year ends. So everything anonymous went out, and people are told on the first page, before they log in, that Onin sees who they are.

Onin builds and tests the site on his own computer first and puts it online when he's ready. Until then, only he can open it. If it goes live after 31 December, visitors see the New Year wording from the start.

## Gaps in the idea, and how the prompt settles them

| Your idea                                            | The problem                                                                                           | What the prompt does                                                                                                                                                                          |
| ---------------------------------------------------- | ----------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| People view their confession by their name           | Two people can pick the same name. Anyone could also type someone else's name and read their message. | The name is only a label. What someone can open depends on their Google account, on every phone.                                                                                              |
| "Open message free to all"                           | It could mean anyone can send, or anyone can read.                                                    | Anyone can send. Only the sender and you can read. A public wall would publish claims about real people that nobody has checked.                                                              |
| No edit or delete button                             | Hiding the buttons doesn't stop someone from sending the request directly.                            | The database itself refuses edits, and deletes from anyone but you. The sender gets a last "Send this?" step.                                                                                 |
| Knowing who wrote it, to talk about it               | People expect a link like this one to be anonymous, and could write something they'd never sign.      | They read that you see their Google name and email before they log in, while they pick a name, and once more before they send. A page lists everything you can see.                            |
| People can ask questions                             | The site has no replies.                                                                              | You see the sender's email address, so you can answer there. The writing page tells senders which address that is.                                                                            |
| Confess as many times as they want                   | One prankster could send thousands.                                                                   | No limit at all. If someone floods the site, a switch on the admin page stops new confessions at once.                                                                                        |
| All Android and all iOS phones                       | No website runs on every version ever made.                                                           | iOS 15 and Android 8 or newer. Google doesn't allow its login in the browsers inside Messenger, Facebook and Instagram, so there the site asks people to open it in Chrome or Safari.         |
| Open anytime, with a "before 2026 ends" question     | The question is out of date on 1 January, and a free database goes to sleep when few people visit.    | The site has no closing date. From 1 January 2027 the question becomes "What do you want to say to ONIN?" by itself. Once the site is live, a small automatic check keeps the database awake. |
| 100 users                                            | It could be a limit or a target.                                                                      | At least 100 people at the same time, with no limit on the total.                                                                                                                             |
| Button on the left, animation on the right           | They don't fit side by side on a phone.                                                               | Side by side on wide screens. On phones the button comes first, with the animation under it.                                                                                                  |
| Dark and light mode                                  | It's listed only under the admin side.                                                                | Both the public pages and the admin page have it.                                                                                                                                             |

Your question "What you want to say ONIN before 2026 end" keeps its meaning on the writing page, with the grammar fixed for visitors. Welcome has your newer line, "Before 2026 ends, say what you never said."

## Design concepts

| Concept                                                                                                                            | Good                                                                                                                                                                                   | Bad                                                                       |
| ---------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------- |
| **The last page of 2026 (chosen).** A wall calendar with big date numbers. People write on today's page, and sending tears it off. | It's about the year ending. It suits criticism as well as admiration. A torn page explains why there's no edit or delete. It's mostly text and flat color, so it's fast on old phones. | The tear effect needs care to look right.                                 |
| Sealed letter. An envelope with a wax seal.                                                                                        | Everyone understands it.                                                                                                                                                               | It looks like a love letter, which doesn't suit displeasure or criticism. |
| New Year sky. Each confession rises as a lantern.                                                                                  | Pretty and festive.                                                                                                                                                                    | Heavy for old phones, and it only works in dark mode.                     |

## Features

**From your idea, all included:** Welcome page with your question, any name people like, unlimited confessions, reading your own confessions, no edit or delete, admin table (Preferred Name, Confession, Date Confessed), light and dark mode, how-to animation beside the button, phone and computer layouts, open by link.

**Added, because the idea needs them:**

- A "Send this?" step, because nothing can be changed afterwards.
- A switch on the admin page that stops new confessions. With no sending limit, this is how you stop someone who floods the site.
- "Log out", for people who borrow a phone to write.
- A page that says what Onin can see, with a crisis hotline number.
- A link preview, so the link looks trustworthy in Messenger.
- A CSV download, so you always have your own copy.

**Added later, because you asked for it:** the name "Say It to Onin" with its logo, a Delete button for you in the admin table, the login with Google, a login page that comes before everything else, and an eye button that shows you the Google account behind a name. Pictures with a confession were in for a day, and then you took them out.

**Taken out with the Google login:** the private codes, "Have a code?" and "Hide from this device". The Google account does all of that now.

**Left out on purpose:** public wall, replies on the site, reactions, passwords for senders, voice messages, email alerts. None of them is needed for the first version.

## Tech stack

|                                | Laravel + JavaScript + Supabase (chosen)                                                   | Next.js + Supabase (the other good option)                                                   |
| ------------------------------ | ------------------------------------------------------------------------------------------ | -------------------------------------------------------------------------------------------- |
| Your request                   | Uses all three                                                                             | Uses JavaScript and Supabase, not Laravel                                                    |
| Oldest iPhone software         | iOS 15, so an iPhone 7 still works                                                         | [iOS 16.4](https://nextjs.org/docs/architecture/supported-browsers)                          |
| Hosting cost, once you go live | [Laravel Cloud](https://laravel.com/cloud/pricing): first month free, then from $5 a month | [Vercel Hobby](https://vercel.com/docs/plans/hobby): free for personal, non-commercial sites |

**Laravel fits better** because you want the site to work on as many phones as possible, and it reaches older ones. On localhost both cost nothing, so hosting only matters when you go live. Part 2 covers Laravel only, so Claude Code has one path to follow.

**You do need a database.** Confessions must be saved so that you and the sender can read them later. Supabase's [free plan](https://supabase.com/pricing) has enough space, and your computer can use it from localhost. One catch: Supabase [pauses free projects](https://supabase.com/docs/guides/platform/paused-projects) after about a week with little activity. While you're building, you can resume it in the dashboard. Once the site is live, a small automatic check every six hours keeps it awake. This [usually works but isn't guaranteed](https://supabase.com/kb/faqs/platform/free-project-pausing). The sure fix is Supabase's paid plan, $25 a month.

## Order of work

| Stage   | What gets done                                         | Where                    |
| ------- | ------------------------------------------------------ | ------------------------ |
| Setup   | Install the tools, create the database and the project | Your computer            |
| Phase 1 | Foundation: database connection, tables, settings      | localhost                |
| Phase 2 | Sending: Name, Write, Sent, My confessions             | localhost                |
| Phase 3 | Admin page                                             | localhost                |
| Phase 4 | Design, light and dark mode                            | localhost                |
| Phase 5 | How-to animation                                       | localhost                |
| Phase 6 | All checks, and a test on your phone                   | localhost and your Wi-Fi |
| Phase 7 | Login with Google, and nothing anonymous anymore       | localhost                |
| Go live | Hosting, a clean live database, last checks            | Online, when you decide  |

---

# Part 2. Build prompt

_Claude Code builds from this part, one phase at a time._

## 1. Role and goal

Act as a senior product team in one: lead full-stack engineer, UI/UX designer, security reviewer and QA tester. Design, build and test **Say It to Onin**, a small website where anyone with the link can log in with Google and send Onin an honest message. It's made for the end of 2026 and stays open after that, with no closing date.

Build it on localhost. Onin will put it online himself later and post the link in group chats. Most people will open it on a phone, inside the Messenger, Facebook or Instagram browser, on mobile data. They will decide in seconds whether it's easy to use and whether they can trust it.

The build succeeds when:

- a first-time visitor can send a confession in five button taps plus typing, besides what Google's own page asks;
- only the sender and Onin can read a confession;
- everyone knows before they log in, and again before they send, that Onin sees their Google name and email, and every other statement on the site is true too;
- Onin can read all confessions in one table, on a phone or a computer, and see the Google account behind each one;
- everything works on localhost, and going live later needs no rebuild.

Work to a senior standard: finished code with no placeholders, the simplest design that meets this spec, and every check in section 15 actually run.

Work one phase at a time (section 14). Start each phase with a short plan, including anything in this spec you would do differently and why. At the end of the phase, stop and wait for Onin. Don't deploy, push to a remote repository or create accounts. Onin does those himself.

## 2. Settings

Keep the values the site uses in environment variables or one config file, so Onin can change them without touching page code. If a character limit changes, change the matching database check in section 10 too.

| Setting                | Value                                                 |
| ---------------------- | ----------------------------------------------------- |
| `APP_NAME`             | `"Say It to Onin"`                                    |
| `APP_URL`              | `http://localhost:8000` until the site goes live      |
| `DB_SCHEMA`            | `app` (automated tests use `app_test`)                |
| `GOOGLE_CLIENT_ID`     | From Onin's Google project. The README has the steps. |
| `GOOGLE_CLIENT_SECRET` | From the same place. It's a password.                 |
| `NAME_MAX`             | 40 characters                                         |
| `CONFESSION_MAX`       | 5,000 characters                                      |

Google sends people back to `APP_URL` after the login, so the login works only at that address.

The pages take the site name from `config/app.php`, where it's fixed, because it's also drawn in the logo and in the link preview. `APP_NAME` only names the site's cookies.

Onin fills in `.env` himself. Never open or print it. If a value is missing, tell him its name.

## 3. Scope

Build the public screens in section 4, the admin page in section 6 and the how-to animation in section 9.

Do not build accounts or passwords of the site's own for senders, a public wall, replies, reactions, edit or delete controls for senders, pictures, voice messages, email alerts, analytics or a native app. Onin wants no sending limit and no closing date, so don't add either. If you think of something useful, list it in your final report instead of adding it.

## 4. Screens and copy

Use this copy as written. Every public screen has a header with the logo (it links to `/`), a "My confessions" link and the light/dark button. On phones the header keeps only the logo and the light/dark button, and the "My confessions" link sits under the main button on Welcome.

**Login page** (`/`, for someone who isn't logged in)

- The link opens this page first. Someone who isn't logged in also gets it instead of Name, Write and Sent.
- Heading: "Log in to message Onin"
- Text: "Here you can tell Onin something honest: a thank-you, a question, a secret, even something that hurt."
- Under it: "When you send a message, Onin sees your Google name and email, and may contact you about it."
- Main button: "Continue with Google", in Google's own look (section 8). It leads through Google's login to Welcome.
- Beside this, or under it on a phone: the slip, still empty, with "Onin" and today's date in it. At its bottom, on the pink strip: "Your copy" and "My confessions".
- After "Log out", at the top: "You're logged out. If this isn't your phone, log out of Google too."
- Footer link: "What Onin can see"

**Welcome** (`/`, for someone who is logged in)

- Heading: "Before 2026 ends, say what you never said."
- Text: "A thank-you, a question, a secret, even something that hurt. You pick the name Onin calls you. Onin also sees your Google name and email, and may contact you about your message."
- Main button: "Message to Onin". It leads to Name.
- Countdown, by Manila date, until 31 December: "3 days left in 2026", then "1 day left in 2026" on 30 December and "Last day of 2026" on 31 December.
- Under it: "Logged in as maria@gmail.com", with a "Log out" link.
- The how-to animation (section 9).
- Under all of this, one row with three parts:
  - "What you can send": Thought, Question, Opinion, Admiration, Displeasure, Criticism
  - "What Onin sees", a small table with what Onin's own page shows: Preferred Name ("Friend"), Google account (the visitor's own Google name and email), Confession ("Your message") and Date Confessed (this moment, like "28 Dec 2026, 9:14 PM")
  - "Never asked for", each one crossed out: Phone number, Location, Contacts, Files
- Footer link: "What Onin can see"

**The Google button**, wherever it is

- Google doesn't allow its login in a browser inside another app, such as Messenger, Facebook or Instagram. There, this takes the place of the button: "To log in, open this page in Chrome or Safari. Google doesn't let people log in inside this app. Use the app's menu to open the page there, or copy the link." with a "Copy link" button, which copies the link to the site.
- If Google sends someone back without a login: "Google didn't log you in. Try again, or use another Google account."
- If the site is open at another address than `APP_URL`, such as on a phone over Wi-Fi: "Google login works only at http://localhost:8000."

**Name** (`/name`)

- Label: "What should Onin call you?" Help: "Your preferred name. Anything works. Onin also sees your Google name and email." Button: "Continue"
- Under the help: "Logged in as maria@gmail.com", with a "Log out" link.
- People type the name into the box "From" of the slip. "To" and "Date" are filled in, and "Confession" waits. "Continue" is the last row of the slip.
- If empty: "Type a name first. Anything works."
- Too long: "That's over 40 characters. Shorten it a little and try again."
- If this account has used a name before, fill it in.

**Write** (`/write`)

- Heading: "What do you want to say to ONIN before 2026 ends?" Help: "Make it an honest confession. Onin can't reply here, but may contact you at maria@gmail.com."
- Six starters: Thought, Question, Opinion, Admiration, Displeasure, Criticism. Tapping one only changes the hint inside the empty box, for example "I've always wanted to ask you…" for Question. Write the other five in the same voice. The choice isn't saved.
- On the slip, the box "From" has the name, with a "Change name" link. On phones there's no "To" here, so the text box starts on the first screen.
- The box "Confession" is a text box that grows as people type. Show "480 characters left" only for the last 500.
- Button, the last row of the slip: "Send to ONIN". Tapping it replaces that row with "Send this? Onin will see your Google name and email. You can't edit or delete it after." and two buttons, "Keep writing" and "Yes, send it".
- If empty: "Write something first."

**Sent** (`/sent`)

- Heading: "Sent to ONIN." Text: "As Secret Admirer, 28 Dec 2026, 9:14 PM."
- "Onin may contact you at maria@gmail.com."
- "To read it later, log in with the same Google account and open My confessions."
- A red envelope for Onin, and under it the sender's pink copy with the name, the date and the text. Right after sending, the white copy slides into the envelope, once.
- Buttons: "Write another", which is the main button, and "My confessions". On phones they come after the copy.

**My confessions** (`/mine`)

- "Logged in as maria@gmail.com", with a "Log out" link.
- Everything sent with this Google account, newest first, on pink copies. A copy has the name once, and under it each full text with its date, year and time. Where the name changes, the next copy starts. No edit, delete or share controls.
- If there's nothing to show: "Nothing sent with this account yet." with the "Message to Onin" button.
- For someone who isn't logged in: "Log in to read what you sent." with the Google button, which leads back here.

**What Onin can see** (`/privacy`)

First a table with two lists:

- "What Onin sees": Preferred Name, Google account, Confession, Date Confessed
- "Never asked for", each one crossed out: Phone number, Location, Contacts, Files

Then these paragraphs. The last one is in strong text, with each number on a line of its own. Tapping a number calls it.

> Onin can see your Google name and email address, the name you picked, your message and when you sent it. The site shows them to nobody else. If you log in but don't send anything, Onin sees nothing.
>
> The site never gets your Google password, and it can't read your emails, contacts or files. It saves the ID number of your Google account, so it can show you your own confessions later.
>
> After you send a confession, you can't edit or delete it. Onin can't reply here, but may contact you about it. Nobody watches this page around the clock.
>
> If you're in crisis or thinking about hurting yourself, please call the NCMH Crisis Hotline, open 24 hours a day: 1553 (toll-free from landlines), 0919-057-1553 (Smart/TNT) or 0917-899-8727 (Globe/TM). In an emergency, call 911.

Check the hotline numbers against the National Center for Mental Health's own page before launch.

**After New Year**

The site stays open. From 1 January 2027, Manila time, the headings on Welcome and Write both become "What do you want to say to ONIN?" and the countdown disappears. Everything else stays the same.

**Switched off by Onin**

When Onin turns off "Accept new confessions" (section 6), replace the main button with "Onin isn't taking new confessions right now." The server refuses new confessions, whatever the page shows, and My confessions keeps working. Someone caught in the middle of writing sees the same message with their text still in the box, so they can copy it.

The login page keeps its button, because people can still log in to read. Its heading becomes "Log in to read what you sent", and the message takes the place of its two texts.

**Error pages**

Each one shows its heading and text, with the button "Go to the first page", which leads to `/`, and beside them an empty slip.

- Page not found: "There is nothing at this address. Check the link and try again."
- This page has expired: "It was open for too long. Go to the first page and start again." Visitors shouldn't get this one, because the site opens an expired page again by itself.
- Something went wrong: "It isn't your fault. Wait a few minutes and try again."

**Never lose what someone wrote.** Send in the background and keep the text in the box until the server confirms it was saved. If a script fails to load, the forms must still work as ordinary form posts.

- No connection, or a server error: "Not sent. Your message is still here. Check your connection and try again."
- Too long: "That's over 5,000 characters. Shorten it a little and send again."
- Logged out in the meantime, or logged in with another account: "You're logged out. Your message is still here. Log in again, then send it." with the Google button, which leads back to the text, and an outlined "Send to ONIN" under it, for someone who logged in again in another tab. Nothing is saved.

## 5. Google accounts and names

1. Everyone logs in with their Google account to send or to read. The site isn't anonymous, and it says so in plain words before the login, on Name, on Write and in the last step before sending. Never add anything that lets someone believe that Onin doesn't know who they are.
2. Ask Google only for `openid`, `email` and `profile`. Keep the account's ID number (`sub`), its name and its email address, and nothing else that comes with them, such as the picture. The email must be one that Google has confirmed. Some accounts have no name, and that's fine.
3. The login is one encrypted `HttpOnly`, `SameSite=Lax` cookie in the visitor's browser, and the server stops accepting it after 30 days. It holds the ID number, the name, the email and the preferred name. Turn `Secure` on only when the page is served over https, or the cookie won't work on localhost. Until someone sends a confession, nothing about them is saved anywhere else.
4. A preferred name is only a label. Two people can use the same one, and neither can see the other's confessions.
5. Every confession is saved with the ID number, the name and the email of the account that sent it. Look up someone's own confessions by the ID number only. A name can be the same as someone else's, and an email address can change or move to another person.
6. The page tells the server which account it shows. If the browser is logged out by now, or logged in with another account, the server saves nothing. On a shared phone, one person's words must never go out under another person's name.
7. Never save an IP address, browser details, location or referrer in any table, session or log the app controls. The only exception is the scrambled, short-lived key that counts failed logins (section 11). Never write names, Google accounts, confessions or anything Google sends back to logs or error reports.
8. No analytics, ad pixels, outside fonts or embeds.

## 6. Admin page

- `/admin/login` accepts one account. There's no registration and no public password reset. Onin creates the account, or changes its password, with `php artisan admin:create`, which asks for the email and password in the terminal and hides the password. It asks for the password twice, because nobody can see a typing mistake, and wants at least 12 characters. The new login replaces the old one and logs out every browser. Never put them in a prompt, the code or a log.
- The login page has the heading "Log in", the boxes "Email" and "Password", and the button "Log in". For a wrong login: "That email or password isn't right. Try again." After too many (section 11): "Too many failed logins. Wait 15 minutes and try again."
- "Log out" is in the red bar, where the other pages have "My confessions". It ends the login in every browser, not only in this one. The login is kept in the browser's cookies (section 13), so a copy of them would still work otherwise.
- `/admin` shows a table with exactly three columns: **Preferred Name**, **Confession** and **Date Confessed**. Newest first, 25 per page, with the total at the top. Times are in Manila time.
- Beside each name is an eye button. Tapping it shows the Google name and email address of the sender under the name, and tapping it again hides them. The email address is a link that starts a new email. The eye works without the script. A confession from before the Google login has no account, so it has no eye.
- Long confessions show three lines and a "Read all" link that opens the rest in place.
- Below 700 px, each row becomes a slip of its own.
- Each row has a "Delete" button beside the date. Tapping it asks "Delete this? You can't get it back." with "Yes, delete it", and the button itself becomes "Cancel", so a double tap deletes nothing. Opening another one closes it. A deleted confession is gone for good, from the CSV and from the sender's My confessions too, and Onin stays at the same place in the table. There's no edit or hide, and no way to delete more than one at a time.
- Above the table: "Senders pick their own names. Tap the eye to see the Google account."
- An "Accept new confessions" switch that works on the next request, without a redeploy. It shows "Accept new confessions: ON" with a "Turn off" button, or "OFF" with "Turn on".
- "Download CSV" with every confession, newest first, in the columns Preferred Name, Google Name, Google Email, Confession and Date Confessed. Write dates like `2026-12-28, 21:14`. They sort correctly, and without the comma Excel shows "########" until the column is made wider. Save the file as UTF-8 with a BOM, so ñ and emoji open correctly in Excel. Put an apostrophe before any cell that starts with `=`, `+`, `-`, `@` or a tab, so a message can't run as a formula.
- When empty: "No confessions yet. Share your link to get the first one." with a "Copy link" button.
- Light and dark mode, with the same button as the public pages.

## 7. Wireframes

> **A new look is replacing sections 7, 8 and 9.** Since 26 December 2026, `design/BRIEF.md` sets the look: a printed message slip in two copies instead of the calendar. Where these three sections say something else, the brief wins. Every page has the new look now. Stage 3 of the brief rewrites these sections.

These set the layout and the order of things, as the site looks on 28 December 2026. Styling follows section 8. On a computer, the login page, Name, Sent and My confessions use the same centered sheet as Write. The captions under the animation are shortened here. Section 9 has the real ones. "Say It [Onin]" stands for the logo, "G" for Google's sign, and "Moon", "Eye" and "||" for icons.

### Phone: Login page

```text
┌────────────────────────────────┐
│ Say It [Onin]             Moon │
│                                │
│ ┌────────────────────────────┐ │
│ │ - - - - - - - - - - - - -  │ │
│ │ DECEMBER 2026           28 │ │
│ │                            │ │
│ │ Log in to                  │ │
│ │ message Onin               │ │
│ │                            │ │
│ │ Here you can tell Onin     │ │
│ │ something honest: a...     │ │
│ │                            │ │
│ │ When you send a message,   │ │
│ │ Onin sees your Google...   │ │
│ │                            │ │
│ │ [ G Continue with Google ] │ │
│ └────────────────────────────┘ │
│                                │
│ What Onin can see              │
└────────────────────────────────┘
```

### Computer: Welcome

```text
┌────────────────────────────────────────────────────────────────────────────┐
│  Say It [Onin]                                    My confessions     Moon  │
│                                                                            │
│  Before 2026 ends,                     ┌──────────────────────────────┐    │
│  say what you                          │ - - - - - - - - - - - - - -  │    │
│  never said.                           │ DECEMBER 2026             28 │    │
│                                        │                              │    │
│  A thank-you, a question, a secret,    │ What should Onin call you?   │    │
│  even something that hurt. You pick    │ [ Friend|                  ] │    │
│  the name Onin calls you. Onin also    │                              │    │
│  sees your Google name and email, and  │                 [ Continue ] │    │
│  may contact you about your message.   │                              │    │
│                                        └──────────────────────────────┘    │
│  [ Message to Onin ]                                                       │
│                                        (1) Pick a name  2 Write  3 Read    │
│  Logged in as maria@gmail.com  Log out                           [ || ]    │
│                                                                            │
│  What Onin can see                                                         │
└────────────────────────────────────────────────────────────────────────────┘
```

### Computer: Write

```text
┌────────────────────────────────────────────────────────────────────────────┐
│  Say It [Onin]                                    My confessions     Moon  │
│                                                                            │
│        Writing as Secret Admirer   Change name                             │
│        ┌──────────────────────────────────────────────────────────┐        │
│        │  - - - - - - - - - - - - - - - - - - - - - - - - - - -   │        │
│        │  DECEMBER 2026                                       28  │        │
│        │  What do you want to say to ONIN before 2026 ends?       │        │
│        │  Make it an honest confession. Onin can't reply here,    │        │
│        │  but may contact you at maria@gmail.com.                 │        │
│        │                                                          │        │
│        │  Thought  Question  Opinion                              │        │
│        │  Admiration  Displeasure  Criticism                      │        │
│        │                                                          │        │
│        │  ______________________________________________________  │        │
│        │                                                          │        │
│        │  ______________________________________________________  │        │
│        │                                                          │        │
│        │  ______________________________________________________  │        │
│        │                                                          │        │
│        │                     [ Send to ONIN ]                     │        │
│        └──────────────────────────────────────────────────────────┘        │
│                                                                            │
└────────────────────────────────────────────────────────────────────────────┘
```

### Computer: Admin

```text
┌────────────────────────────────────────────────────────────────────────────┐
│  Confessions: 128                                          Moon   Log out  │
│  Senders pick their own names. Tap the eye to see the Google account.      │
│                                                                            │
│  Accept new confessions: ON  [ Turn off ]                [ Download CSV ]  │
│                                                                            │
│  Preferred Name       Confession                      Date Confessed       │
│  ────────────────────────────────────────────────────────────────────────  │
│  Secret Admirer [Eye] Salamat, Onin. You helped me    28 Dec 2026 [Delete] │
│  Maria Santos         more than you know.             9:14 PM              │
│  maria@gmail.com                                                           │
│  ────────────────────────────────────────────────────────────────────────  │
│  Seatmate       [Eye] It bothered me when you         28 Dec 2026 [Delete] │
│                       stopped replying. I thought     8:52 PM              │
│                       I did something...  Read all                         │
│  ────────────────────────────────────────────────────────────────────────  │
│  Page 1 of 6                                                Newer   Older  │
└────────────────────────────────────────────────────────────────────────────┘
```

### Phone: Welcome and Name

```text
┌────────────────────────────────┐  ┌────────────────────────────────┐
│ Say It [Onin]             Moon │  │ Say It [Onin]             Moon │
│                                │  │                                │
│ Before 2026 ends,              │  │ Logged in as maria@gmail.com   │
│ say what you                   │  │ Log out                        │
│ never said.                    │  │ ┌────────────────────────────┐ │
│                                │  │ │ - - - - - - - - - - - - -  │ │
│ A thank-you, a question, a     │  │ │ DECEMBER 2026           28 │ │
│ secret, even something that    │  │ │                            │ │
│ hurt. You pick the name Onin   │  │ │ What should Onin call you? │ │
│ calls you. Onin also sees...   │  │ │ [ Secret Admirer        ]  │ │
│                                │  │ │ Your preferred name.       │ │
│ [     Message to Onin      ]   │  │ │ Anything works. Onin also  │ │
│ Logged in as maria@gmail.com   │  │ │ sees your Google name...   │ │
│ Log out                        │  │ │                            │ │
│ My confessions                 │  │ │ [       Continue        ]  │ │
│                                │  │ └────────────────────────────┘ │
│ ┌────────────────────────────┐ │  │                                │
│ │ - - - - - - - - - - - - -  │ │  │ What Onin can see              │
│ │ DECEMBER 2026           28 │ │  │                                │
│ │ What should Onin call you? │ │  │                                │
│ │ [ Friend|               ]  │ │  │                                │
│ │               [ Continue ] │ │  │                                │
│ └────────────────────────────┘ │  │                                │
│ (1) Name  2 Write  3 Read      │  │                                │
│                         [ || ] │  │                                │
│ What Onin can see              │  │                                │
└────────────────────────────────┘  └────────────────────────────────┘
```

### Phone: Write and Sent

```text
┌────────────────────────────────┐  ┌────────────────────────────────┐
│ Say It [Onin]             Moon │  │ Say It [Onin]             Moon │
│                                │  │                                │
│ Writing as Secret Admirer      │  │ Sent to ONIN.                  │
│ Change name                    │  │ As Secret Admirer              │
│ ┌────────────────────────────┐ │  │ 28 Dec 2026, 9:14 PM           │
│ │ - - - - - - - - - - - - -  │ │  │                                │
│ │ DECEMBER 2026           28 │ │  │ Onin may contact you at        │
│ │ What do you want to say to │ │  │ maria@gmail.com.               │
│ │ ONIN before 2026 ends?     │ │  │                                │
│ │ Make it an honest          │ │  │ To read it later, log in with  │
│ │ confession. Onin can't     │ │  │ the same Google account and    │
│ │ reply here, but may        │ │  │ open My confessions.           │
│ │ contact you at...          │ │  │                                │
│ │                            │ │  │ [      Write another       ]   │
│ │ Thought Question Opinion   │ │  │ [      My confessions      ]   │
│ │ Admiration Displeasure     │ │  │                                │
│ │ Criticism                  │ │  │                                │
│ │                            │ │  │                                │
│ │ __________________________ │ │  │                                │
│ │                            │ │  │                                │
│ │ __________________________ │ │  │                                │
│ └────────────────────────────┘ │  │                                │
│                                │  │                                │
│ [       Send to ONIN       ]   │  │                                │
└────────────────────────────────┘  └────────────────────────────────┘
```

### Phone: My confessions and Admin

```text
┌────────────────────────────────┐  ┌────────────────────────────────┐
│ Say It [Onin]             Moon │  │ Confessions: 128          Moon │
│                                │  │ Senders pick their own names.  │
│ My confessions                 │  │ Tap the eye to see the Google  │
│ Logged in as maria@gmail.com   │  │ account.                       │
│ Log out                        │  │ Accept new confessions: ON     │
│                                │  │ [ Turn off ]                   │
│ ┌────────────────────────────┐ │  │ [ Download CSV ]       Log out │
│ │ 28   Secret Admirer        │ │  │ ┌────────────────────────────┐ │
│ │ DEC  Salamat, Onin. You    │ │  │ │ Secret Admirer       [Eye] │ │
│ │ 2026 helped me more than   │ │  │ │ Maria Santos               │ │
│ │      you know.             │ │  │ │ maria@gmail.com            │ │
│ │      9:14 PM               │ │  │ │ Salamat, Onin. You helped  │ │
│ └────────────────────────────┘ │  │ │ me more than you know.     │ │
│ ┌────────────────────────────┐ │  │ │ 28 Dec 2026,    [ Delete ] │ │
│ │ 26   Seatmate              │ │  │ │ 9:14 PM                    │ │
│ │ DEC  It bothered me when   │ │  │ └────────────────────────────┘ │
│ │ 2026 you stopped           │ │  │ ┌────────────────────────────┐ │
│ │      replying.             │ │  │ │ Seatmate             [Eye] │ │
│ │      8:52 PM               │ │  │ │ It bothered me when you    │ │
│ └────────────────────────────┘ │  │ │ stopped replying. I...     │ │
│                                │  │ │ Read all                   │ │
│                                │  │ │ 28 Dec 2026,    [ Delete ] │ │
│                                │  │ │ 8:52 PM                    │ │
│                                │  │ └────────────────────────────┘ │
│                                │  │ Page 1 of 6      Newer   Older │
└────────────────────────────────┘  └────────────────────────────────┘
```

## 8. Visual design

**Concept: the last page of 2026.** The site is a wall calendar with big date numbers, like the ones that hang in Filipino homes. People write on today's page. Sending tears the page off, and a torn page can't go back, which is why senders can't edit or delete. Use this one object everywhere: the login page, the sheet on Welcome, the writing page and the torn pages in My confessions.

- **Sheet:** square corners. A narrow binding strip in the line color runs across the top, with a dashed tear line under it. Below that, the current month sits on the left and today's date on the right, as the largest thing on the sheet. When the page tears off, the strip stays.
- **Date numbers:** red on Sundays, on 25, 30 and 31 December and on 1 January, and the ink color on other days, the way printed calendars mark Sundays and holidays.
- **Background:** one flat color.

| Color  | Light     | Dark      | Use                           |
| ------ | --------- | --------- | ----------------------------- |
| wall   | `#DDE8E4` | `#111926` | Page background               |
| sheet  | `#FFFFFF` | `#1C2737` | Calendar sheet, inputs, table |
| ink    | `#17202E` | `#F1F4F7` | Main text, date numbers       |
| soft   | `#475467` | `#B3BECC` | Help text, times              |
| red    | `#C0141C` | `#FF7D76` | Main button, holiday numbers  |
| on-red | `#FFFFFF` | `#1B0B0B` | Text on the red button        |
| blue   | `#1B4B9B` | `#93B8FF` | Links, focus ring             |
| line   | `#6F7F7B` | `#6B7C94` | Input borders, tear line      |

Every text color above passes WCAG AA contrast on both the wall and the sheet. Recheck if you change one.

- **Type:** one family, Archivo, self-hosted from `@fontsource-variable/archivo` (the Latin file with the width axis is about 90 KB). Date numbers use its narrowest width and heaviest weight. Main heading `clamp(2rem, 6vw, 3.75rem)`, body 17 px with 1.55 line height, inputs at least 16 px so iPhones don't zoom in, nothing under 14 px.
- **Buttons:** one red button per screen, for the main action. Every other action is a link or an outlined button.
- **"Continue with Google":** the main button where someone still has to log in. It follows [Google's own rules](https://developers.google.com/identity/branding-guidelines), which have a dark and a light version. Each page gets the one that stands out on it: `#131314` with a `#8E918F` border and `#E3E3E3` text on light pages, white with `#747775` and `#1F1F1F` on dark ones, and Google's colored G in front of the text. The G in `public/google-g.webp` comes from Google's own files. Never recolor or redraw it.
- **Motion:** two moments only, the how-to animation and the page tearing off after a confession is saved (600 ms). Animate only `transform` and `opacity`. Skip the tear when reduced motion is on.
- **Theme:** follow the phone's light or dark setting on the first visit, then remember the visitor's choice. Store the choice in a cookie, so the server sends the right theme and nothing flashes.
- **Logo:** `public/logo/logo.svg`, "Say It" and an envelope with "Onin" on it. It has white letters and sits only on the red bar, which is the same on light and dark pages. The icons and the link preview are in the same folder.
- **Icons:** only these six, which everyone knows: a sun and a moon for light and dark, the signs for Pause and Play on the animation, and an eye and a crossed-out eye for showing and hiding a Google account on Onin's page. There's a single light/dark button. It shows a moon on a light page and a sun on a dark one, and tapping it switches to the other. Draw the icons as SVG in the colors above, and give each button its name for screen readers: "Light", "Dark", "Pause", "Play" or "Google account".
- **Avoid:** gradients, glass effects, fireworks, confetti, emoji as icons and stock illustrations.

## 9. How-to animation

It sits to the right of the main button on wide screens and under it on phones. It shows a new visitor what comes next, in about 13 seconds, and then loops.

```text
1 Pick a name             2 Write it                3 Read it later
┌──────────────────────┐  ┌──────────────────────┐  ┌──────────────────────┐
│ - - - - - - - - - -  │  │ - - - - - - - - - -  │  │ How to use           │
│ DECEMBER 2026     28 │  │ DECEMBER 2026     28 │  │                      │
│ What should Onin...  │  │ Salamat, Onin. You   │  │ 28   Friend          │
│ [ Friend|         ]  │  │ helped me more than  │  │ DEC  Salamat, Onin.  │
│                      │  │ you know.|           │  │      You helped me   │
│         [ Continue ] │  │   [ Send to ONIN ]   │  │      more than you...│
└──────────────────────┘  └──────────────────────┘  └──────────────────────┘
```

| Time         | Caption         | What happens                                                                                                                                                                                |
| ------------ | --------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 0 to 3.5 s   | 1 Pick a name   | The question is "What should Onin call you?" "Friend" types itself into the box. A tap mark presses Continue.                                                                              |
| 3.5 to 8.5 s | 2 Write it      | The same sheet becomes the writing page. "Salamat, Onin. You helped me more than you know." types itself. The tap mark presses Send to ONIN, and the sheet tears off along the dashed line. |
| 8.5 to 12 s  | 3 Read it later | The torn sheet lands among the sent ones, with the date, name and text. Above it is "How to use", underlined, not bold and at 80% opacity.                                                  |
| 12 to 13 s   |                 | Hold, then start again.                                                                                                                                                                     |

- Build it from the site's own HTML and CSS, so it follows the theme and loads fast. No video, GIF or Lottie file.
- Show today's Manila date on the sheet.
- Give it a Pause/Play button with an icon, and play it only while at least half of it is on screen. When it's taller than the screen, as with very large text on a phone, play it while it fills at least half of the screen.
- The Continue and Send to ONIN buttons in it are outlined, so nobody takes them for the main button of Welcome.
- When reduced motion is on, show the three steps as still pictures with their captions.
- Hide the moving part from screen readers and give them the three steps as a short text list, named "How it works".
- The main button works from the first moment and never waits for the animation.
- It stays on Welcome while new confessions are turned off.

## 10. Data

Use Postgres on Supabase. One table holds the confessions, and a one-row table holds the "Accept new confessions" switch. A third one holds the pictures that were sent on 25 and 26 December 2026, while senders could still add them. Create them in a schema named `app`. The migrations together make this:

```sql
create table confessions (
  id             bigint generated always as identity primary key,
  preferred_name text        not null check (char_length(preferred_name) <= 40 and preferred_name ~ '\S'),
  confession     text        not null check (char_length(confession) <= 5000 and confession ~ '\S'),
  confessed_at   timestamptz not null default now(),
  code_hash      text        check (code_hash ~ '^[0-9a-f]{64}$'), -- only from before the Google login
  submit_key     uuid        not null unique,
  google_id      text,
  google_name    text,
  google_email   text
);

create index confessions_newest    on confessions (confessed_at desc, id desc);
create index confessions_by_sender on confessions (google_id, confessed_at desc);

-- Every new confession says which Google account it came from. "Not valid" lets the ones
-- from before the Google login stay as they are.
alter table confessions add constraint confessions_have_a_sender
  check (google_id is not null and google_email is not null) not valid;

create table site_settings (
  id      boolean primary key default true check (id), -- allows only one row
  is_open boolean not null default true
);
insert into site_settings default values;

alter table confessions   enable row level security;
alter table site_settings enable row level security;

create or replace function block_change() returns trigger language plpgsql as $$
begin
  -- Only the Delete button on /admin says this, for one confession at a time.
  if tg_op = 'DELETE' and current_setting('confession.delete', true) = 'allowed' then
    return null;
  end if;

  raise exception 'Confessions cannot be edited or deleted';
end;
$$;

create trigger confessions_are_final
before update or delete or truncate on confessions
for each statement execute function block_change();

create table pictures (
  id            uuid     primary key default gen_random_uuid(),
  confession_id bigint   not null references confessions (id) on delete cascade,
  position      smallint not null check (position > 0),
  width         smallint not null check (width > 0),
  height        smallint not null check (height > 0),
  jpeg          bytea    not null check (octet_length(jpeg) between 1 and 1000000),
  unique (confession_id, position)
);

alter table pictures alter column jpeg set storage external; -- a JPEG is already compressed
alter table pictures enable row level security;

create trigger pictures_are_final
before update or delete or truncate on pictures
for each statement execute function block_change();
```

- Row level security is on with no policies, so Supabase's public API can never read these tables. Only the server can.
- `submit_key` stops double sends. Make a new UUID whenever the text changes or a confession is saved, and reuse it only to retry the same text. Build it with `crypto.getRandomValues`, because `crypto.randomUUID` is missing on early iOS 15 and on pages without https. Insert with `on conflict (submit_key) do nothing` and treat a repeat of the same text as success. If a repeat arrives with different text or from another Google account, save it as a new confession.
- Confessions from before the Google login keep their name, their text and their old `code_hash`, which nothing uses anymore. They have no Google account, so only Onin can still read them.
- Senders can't add pictures anymore. The ones in the table still show on `/admin`, small and under their confession, and tapping one opens it in full. The live site starts with an empty database (section 17), so it won't have any.
- Count length the same way in the browser and on the server: turn line breaks into `\n` first, then count characters, not bytes.
- Save times in UTC and show them in Asia/Manila.
- Automated tests run in a second schema, `app_test`, so they never touch real confessions. The table refuses deletes, so tests reset by rebuilding `app_test` (`RefreshDatabase`), not by emptying tables. A rebuild drops tables but not functions, which is why the function is `create or replace`.

The trigger stops the app, a leaked key and a slip in the dashboard from changing a confession. Only the Delete button (section 6) gets past it, by saying so first. That counts for a single transaction, so the table is protected again right after it:

```sql
begin;
set local confession.delete = 'allowed';
delete from confessions where id = 123; -- its pictures go with it
commit;
```

## 11. Security and abuse

- Treat every name and confession as hostile input. Show it as plain text with its line breaks (`white-space: pre-wrap`). Never render it as HTML, and never turn web addresses in it into links.
- Protect every POST against CSRF, and validate on the server even when the browser already did.
- Google's login: check the `state` that comes back, use PKCE, and ask every time which account to use (`prompt=select_account`), because phones are shared. Afterwards go only to Welcome, Write or My confessions, never to an address from the request. Drop Google's code and token as soon as the account's ID number, name and email are read.
- Send a picture only to Onin, logged in. To anyone else, answer as if it doesn't exist.
- Tell browsers not to keep a copy of any page that shows an account, a confession or a picture (`no-store`).
- Sending confessions has no limit. If someone floods the site, Onin turns off "Accept new confessions".
- Limit guessing only, on Onin's own login page: 5 failed logins in 15 minutes for each network. Right ones don't count.
- To count those, use an HMAC of the IP address with a key that changes daily. Keep it only in the rate limiter's store and delete it within a day.
- Answer every failed login after the same time. With an unknown email there's no password to check, and a quicker answer would tell strangers which email is Onin's.
- Send a Content Security Policy that blocks inline scripts without a nonce, `frame-ancestors 'none'`, `X-Content-Type-Options: nosniff` and `Referrer-Policy: same-origin`. Loosen the policy only for Vite's dev server on localhost, and for a picture that is opened by itself, because the browser's own picture viewer needs inline styles. Send HSTS only over https.
- Send `X-Robots-Tag: noindex` on every page, so people reach the site only by link. Don't block crawlers in `robots.txt`, or Messenger can't load the link preview.
- Keep secrets only in `.env` on localhost, and in the host's settings once the site is live. Commit an `.env.example` with names and no values.

## 12. Devices, speed and accessibility

- Support iOS 15 and newer (Safari), Android 8 and newer (Chrome 100 or later, Samsung Internet), and current desktop Chrome, Edge, Firefox and Safari. Every page also opens in the browsers inside Messenger, Facebook and Instagram, but Google [refuses its login there](https://support.google.com/accounts/answer/16668185?hl=en), so the site says how to go on (section 4).
- Work from 320 px to 1440 px wide. The side-by-side Welcome layout starts at 900 px.
- On phones, keep Send to ONIN reachable while the keyboard is open, respect the notch with `env(safe-area-inset-*)`, make tap targets at least 44 px, and give every `dvh` or `svh` height a `vh` fallback.
- Onin tests from his phone over plain http on his Wi-Fi, so don't depend on browser features that need https. The "Copy link" buttons need a fallback for this. Google's login doesn't work there: Google accepts plain http only for `localhost`, and [no IP addresses](https://support.google.com/cloud/answer/15549257?hl=en).
- Handle at least 100 people at the same time once the site is live. There's no cap on people or confessions.
- Keep the first load under 250 KB, font included, with a Lighthouse mobile performance score of 90 or more.
- Meet WCAG 2.2 AA: real labels, visible focus, errors announced to screen readers, everything usable by keyboard.
- Add a link preview: Open Graph title, description and a 1200 × 630 image, `public/logo/link-preview.png`. The title is the site name, and the description is the heading from Welcome.

## 13. Tech stack

Check the current docs before installing or configuring anything.

- Laravel 13 on PHP 8.3 or newer, Blade pages, and plain JavaScript modules built with Vite. The site runs locally with `composer run dev`.
- Tailwind CSS 3.4 through PostCSS, with Vite's `build.target` set to `['chrome100', 'safari15', 'ios15']`. New Laravel projects install Tailwind 4 and a Vite whose defaults [need Safari 16.4](https://tailwindcss.com/docs/compatibility), which breaks the iOS 15 support in section 12. Remove `@tailwindcss/vite` and the starter project's default web font. For the same reason, don't rely on `<dialog>`, `:has()`, container queries or CSS nesting.
- Supabase Postgres in the Singapore region, through the [Session pooler](https://supabase.com/docs/guides/getting-started/quickstarts/laravel) on port 5432 with `DB_SSLMODE=require`. In `config/database.php`, change the fixed `'search_path' => 'public'` to read `DB_SCHEMA`, because Supabase can expose `public` through its API. Create the `app` and `app_test` schemas before the first migration.
- The pooler accepts only as many clients as the project's pool size, so keep the number of PHP workers below it and leave persistent connections off.
- `SESSION_DRIVER=cookie`, `SESSION_LIFETIME=1440`, `CACHE_STORE=file` and `QUEUE_CONNECTION=sync`. Remove the `sessions` table from the default migration, because it saves every visitor's IP address and browser details. Remove the password reset, cache and jobs tables too, and leave the queue worker out of `composer run dev` with `DevCommands::except('queue')`.
- A confession is too big for a cookie session, so never flash the text back through the session. Return errors as JSON, or render the page again with the text in it.
- Google's login with [Laravel Socialite](https://laravel.com/docs/13.x/socialite), Laravel's official package for it.
- Admin login with Laravel's session auth and one user, created by `php artisan admin:create`.
- Test the server rules with PHPUnit, which comes with Laravel. Its default test database is SQLite, which can't run the migration in section 10, so point `phpunit.xml` at Postgres and `app_test`. Test the screens with Playwright in Chromium and WebKit, on a separate test server that also uses `app_test`. No test talks to Google: a stand-in plays its part. The tests need PHP's `gd` extension. The site doesn't.

## 14. Build order

Everything runs on localhost. Do one phase, then stop and wait for Onin. At the end of each phase, run the tests and the build, commit, and report what passed, what failed and what you couldn't test.

1. **Foundation.** Database connection, both schemas, the migration in section 10, the test setup, the older-phone build settings, the security headers and a plain Welcome page.
2. **Sending.** Name, Write, Sent, My confessions, What Onin can see, the New Year wording and every message in section 4. Plain styling.
3. **Admin.** Login with its guessing limit, table, switch, CSV.
4. **Design.** Calendar look on every screen, light and dark mode, the tear effect, the link preview image.
5. **How-to animation.** Section 9.
6. **Final checks.** Checks 1 to 21, 27 and 28 on a built version, a review against this spec in each of the four roles from section 1, fixes, and the README.
7. **Google login.** Sections 5, 6 and 11: everyone logs in with Google, every confession says which account it came from, and Onin sees it with the eye button. Nothing anonymous stays, in the design, the texts or the code. Then all checks again, with 29 and 30. The login page came after this phase, with check 31.
8. **New look.** The printed message slip from `design/BRIEF.md` replaces the calendar, in the three stages of its section 12. Nothing works differently.

Going live is a separate stage (section 17), and Onin starts it himself. When you need an account, a key or a password, write him the exact steps and carry on with whatever isn't blocked.

## 15. Acceptance checks

Run every check. Never mark one as passed if you didn't run it.

**Sender**

1. On a 360 × 640 phone screen, a first-time visitor gets from the link to "Sent to ONIN" in five button taps, besides Google's own page.
2. Two people use the same name. Each sees only their own confessions.
3. The same Google account opens the same confessions in a fresh browser. Another account sees none of them, even with the same name.
4. Page source, URLs and network responses never contain another sender's confession, Google name, email or ID number.
5. No sender's screen has an edit or delete control. PUT, PATCH and DELETE requests to confession routes are refused, and so are UPDATE and DELETE run as the app's database user without the step in section 10.
6. Turn the network off and send: the text stays, with the "Not sent" message. Turn it on and send again: exactly one row is saved.
7. After sending, press Back, change the text and send again: both confessions are saved.
8. `<script>alert(1)</script>`, emoji, ñ and ten line breaks show exactly as typed, for the sender and for Onin.
9. A 5,000-character confession with line breaks is accepted. One with 5,001 is refused with a clear message, and the text stays in the box.
10. One browser sends 100 confessions in a row. Every one is saved, with no warning and no wait.
11. With the clock set to 2 January 2027, the headings no longer mention 2026, the countdown is gone, and sending still works.
12. With the switch off, a direct POST saves nothing and My confessions still works.
13. After "Log out", no page shows the confessions, the name or the email anymore, not even with the Back button. Logging in with the same account brings them back.

**Onin**

14. Signed out, `/admin` redirects to the login page and returns no data. There's no way to register.
15. With 1,000 test confessions, the table shows 25 per page, newest first, in Manila time, with exactly the three columns from section 6.
16. A confession that starts with `=1+1` opens as plain text when the CSV is opened in Excel.

**Look and devices**

17. Nothing scrolls sideways at 320, 360, 390, 430, 768, 1024 and 1440 px. From 900 px up, the button is on the left and the animation on the right. Below that, the button comes first.
18. Light and dark mode work on every screen, including admin, with one button that shows only the other choice. The choice is remembered, and the wrong theme never flashes.
19. The animation loops through its three steps, pauses with its button, follows the theme and becomes three still pictures with reduced motion on.
20. On a built version, the load size and Lighthouse targets in section 12 are met on the login page, Welcome and Write.

**Privacy**

21. Search every table and log the app controls. There are no IP addresses or browser details, and no names, Google accounts or confessions outside the `confessions` table.

**Changed later** (so the numbers go on after 26)

27. Senders can't add a picture, and one that is sent anyway isn't saved. The pictures from before still show to Onin, and anyone else who has a picture's address gets "page not found".
28. "Delete" on `/admin` asks first. "Yes, delete it" removes only that confession, with its pictures, from the table, the CSV and the sender's list. Signed out, the same request does nothing.
29. Nobody gets to Welcome, Name, Write or Sent without Google's login. A login that is cancelled, forged, or without a confirmed email logs nobody in. In a browser inside another app, the site says how to open it in Chrome or Safari. Someone who was logged out while writing, or whose browser now has another account, keeps their text, and nothing is saved until they log in again.
30. The eye on `/admin` shows the Google name and email of that confession and hides them again, also without the script. A confession from before the Google login has no eye.
31. The link opens the login page, which says that Onin sees the Google name and email. After Google's login, Welcome opens with "Message to Onin". Someone who is still logged in gets Welcome right away. With the switch off, people can still log in to read what they sent.

**After going live** (these can't be checked on localhost)

22. The link pasted into a Messenger chat shows the title, a line of text and the image.
23. 100 people send within the same minute, all from one network: every confession is saved once.
24. The scheduled read of `site_settings` has run at least twice.
25. The site opens only over https, its cookies are `Secure`, and HSTS is on. Failed logins are counted by each visitor's real IP address, not the host's.
26. On a real iPhone and a real Android phone, the whole flow works in Safari and in Chrome, with Google's real login. Opened from a chat in Messenger, Facebook or Instagram, the site says how to get there.

## 16. When the phases are done

- The whole site runs on localhost with `composer run dev`.
- A README covers setting up on a new computer, environment variable names, setting up Google's login, creating Onin's login or changing its password, turning confessions off and on, deleting a confession, downloading the CSV, resuming a paused Supabase project and testing on a phone over Wi-Fi.
- A table marks checks 1 to 21 and 27 to 31 as passed, failed or not tested, with the evidence for each. Checks 22 to 26 are listed as waiting for the live site.

## 17. Going live later

Onin starts this stage himself. Do none of it before he asks, and leave the steps that need his accounts, card or passwords to him.

- Create a new, empty Supabase project in Singapore for the live site, so no test confessions go with it. The [free plan allows two active projects](https://supabase.com/pricing).
- Host on [Laravel Cloud](https://laravel.com/cloud/pricing), Starter plan, Singapore region. Set a spending limit, but agree the amount with Onin first, because reaching it can take the site offline.
- Make the app trust the host's proxy, so it sees https and each visitor's real IP address. Without this, everyone shares one count of failed logins, so a stranger could keep Onin out.
- Put the live address in `APP_URL`, and add `https://` + that address + `/login/google/callback` to the redirect addresses of the Google client. The status "Testing" is enough, because [an app that asks only for name, email and profile](https://support.google.com/cloud/answer/15549945?hl=en) needs no list of test users and shows no warning. Google's page then names the web address and not "Say It to Onin". To change that, Onin publishes the app and [has the name checked by Google](https://support.google.com/cloud/answer/15549049?hl=en), with `/` as the home page and `/privacy` as the privacy policy. Google [accepts no home page that is only a login page](https://support.google.com/cloud/answer/13464321?hl=en), so the texts on it must stay. If they aren't enough for Google, ask Onin before adding more.
- Once the site is live, keep its `APP_KEY`. A new one logs everybody out.
- Keep the database awake, because the site has no closing date. Turn on Laravel Cloud's scheduler and read `site_settings` every six hours. The scheduler [wakes a sleeping app](https://laravel.com/cloud/docs/scheduled-tasks) to do it. Supabase says [a few requests a day is usually enough](https://supabase.com/kb/faqs/platform/free-project-pausing), with no guarantee.
- Run checks 22 to 26.
- Write Onin a short note on keeping the site open: the monthly hosting cost after the free period, how to tell if the database has paused, and a reminder to download the CSV now and then. Daily backups come only with Supabase's paid plan, so on the free plan the CSV is his backup.
