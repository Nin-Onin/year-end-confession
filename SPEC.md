# Say It to Onin: plan and build prompt

Part 1 is the plan, for Onin to read. Part 2 is the build prompt that Claude Code works from.

Don't type passwords or API keys into any prompt. They go in the project's `.env` file, which you fill in yourself.

---

# Part 1. The plan

## The idea

A website with one job: anyone with the link can tell Onin something honest, without saying who they are. They open the link, make up a name, write and send. There's no account and no login. They can come back in the same browser to read what they sent, but they can't change it. Onin reads everything on a private page and doesn't know who wrote it.

It's open all year, with no closing date.

**How it got here**

| When             | What the site was                                                                                                                                                                                                       |
| ---------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 25 December 2026 | Anonymous, for the end of the year, with private codes to read a confession later.                                                                                                                                      |
| 26 December 2026 | Not anonymous. People logged in with Google, because Onin wanted to know who writes and talk with them before the year ended. On the same day it got its look: a printed message slip.                                  |
| 27 December 2026 | Online, at `https://sayitonin.up.railway.app`.                                                                                                                                                                          |
| 2 January 2027   | The year is over, so that reason is gone. Onin made it anonymous again: no login, and nothing about 2026. The look and the words of the slip stayed as they were. New is what happens right after sending (section 9). |

For a few hours on 2 January 2027 the whole site was a red door with new words. Onin wanted the slip back, completely. So don't change the look or the words of a page unless Onin asks for it.

## Gaps in the idea, and how the site settles them

| Your idea                         | The problem                                                                            | What the site does                                                                                                                                                                                      |
| --------------------------------- | -------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Open and anonymous                | Many sites say so, and it isn't true.                                                  | It asks for nothing that says who someone is, and saves nothing like that either. The database itself refuses a Google account. One page lists what you see and what the site never asks for.           |
| No login                          | Without an account, the site can't know which confessions are whose.                   | Every made-up name gets a secret key, and only the sender's own browser has it. It opens what was sent under that name.                                                                                 |
| A made-up name                    | Two people can pick the same one.                                                      | The name is only a label. The key decides who can open what.                                                                                                                                            |
| "Open message free to all"        | It could mean anyone can send, or anyone can read.                                     | Anyone can send. Only the sender and you can read. A public wall would publish claims about real people that nobody has checked.                                                                        |
| People share phones               | The next person could open "My confessions".                                           | "Hide from this device" throws the keys away in that browser. You still have the confessions.                                                                                                           |
| No edit or delete button          | Hiding the buttons doesn't stop someone from sending the request directly.             | The database itself refuses edits, and deletes from anyone but you. The sender gets a last "Send this?" step.                                                                                           |
| Confess as many times as they want | One prankster could send thousands.                                                   | No limit at all. If someone floods the site, a switch on your page stops new confessions at once.                                                                                                       |
| People can ask questions          | You can't answer, because you don't know who asked.                                    | Write says so before they begin. After sending, everyone gets the same thank-you, with the name they made up.                                                                                           |
| All Android and all iOS phones    | No website runs on every version ever made.                                            | iOS 15 and Android 8 or newer, also inside Messenger, Facebook and Instagram.                                                                                                                           |
| Open all year                     | A free database goes to sleep when few people visit.                                   | A small timer opens the site every six hours and keeps the database awake.                                                                                                                              |
| 100 users                         | It could be a limit or a target.                                                       | At least 100 people at the same time, with no limit on the total.                                                                                                                                       |
| Button left, animation right      | They don't fit side by side on a phone.                                                | Side by side on wide screens. On phones the button comes first, with the animation under it.                                                                                                            |

## Design concepts

| Concept | Good | Bad |
| --- | --- | --- |
| **A message slip in two copies (chosen).** A printed slip like the ones at a mail counter, with boxes for a name, To, Date and the confession. The white copy goes to Onin in a red envelope, and the pink one stays with the sender. | It's how the site really works: a sent message can't be changed, and the sender keeps a copy. Every page shows the same slip. It's lines and text, so it's fast on old phones. | The lines and sizes have to be exact, or it doesn't look printed. |
| A closed red door with paper taped to it. | Nobody can see through a door, and people smile about "Knock, knock". | It was the look for a few hours on 2 January 2027. You wanted the slip back. |
| The last page of 2026. A wall calendar with big date numbers. | It was about the year ending. | This was the first look. It looked like it came from an AI, so you replaced it on 26 December 2026. It doesn't come back. |
| Sealed letter. An envelope with a wax seal. | Everyone understands it. | It looks like a love letter, which doesn't suit displeasure or criticism. |

## Features

- Any name people like, as many confessions as they like, and reading their own again in the same browser
- No edit and no delete for senders, and a "Send this?" step, because nothing can be changed afterwards
- An animation that shows how it works, beside the button
- After sending: the slip folds itself into a paper plane, and lands on a thank-you
- "Hide from this device", for people who share a phone
- A page that says what Onin can see
- Your page: every confession in a table, a switch that stops new ones, a CSV file, and a Delete button for one at a time
- Light and dark mode, and layouts for phones and computers
- A link preview, so the link looks trustworthy in Messenger

**Taken out on the way:** the private codes, the login with Google, the eye that showed the Google account behind a name, pictures with a confession, and the "Happy New Year!" pop-up with fireworks.

**Left out on purpose:** a public wall, replies on the site, reactions, accounts for senders, voice messages, email alerts.

## Tech stack

|                                | Laravel + JavaScript + Supabase (chosen)                                                | Next.js + Supabase (the other good option)                                                   |
| ------------------------------ | --------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------- |
| Your request                   | Uses all three                                                                          | Uses JavaScript and Supabase, not Laravel                                                    |
| Oldest iPhone software         | iOS 15, so an iPhone 7 still works                                                      | [iOS 16.4](https://nextjs.org/docs/architecture/supported-browsers)                          |
| Hosting cost                   | [Railway](https://docs.railway.com/pricing/free-plan): free, with $5 of use every month  | [Vercel Hobby](https://vercel.com/docs/plans/hobby): free for personal, non-commercial sites |

**Laravel fits better** because you want the site to work on as many phones as possible, and it reaches older ones.

One catch: Supabase [pauses free projects](https://supabase.com/docs/guides/platform/paused-projects) after about a week with little activity. The timer above [usually prevents it, but that isn't guaranteed](https://supabase.com/kb/faqs/platform/free-project-pausing). The sure fix is Supabase's paid plan, $25 a month.

---

# Part 2. Build prompt

_Claude Code builds from this part._

## 1. Role and goal

Act as a senior product team in one: lead full-stack engineer, UI/UX designer, security reviewer and QA tester. Design, build and test **Say It to Onin**, a small website where anyone with the link can tell Onin something honest without saying who they are.

Onin posts the link in group chats. Most people open it on a phone, inside the browser of Messenger, Facebook or Instagram, on mobile data. They decide in seconds whether it's easy to use and whether they can trust it.

The build succeeds when:

- a first-time visitor can send a confession in four button taps plus typing;
- nobody has to say who they are, and nothing that the site saves can tell Onin;
- only the sender, in the browser they used, and Onin can read a confession;
- every statement on the site is true, also the ones about what Onin can see;
- Onin can read all confessions in one table, on a phone or a computer.

Work to a senior standard: finished code with no placeholders, the simplest design that meets this spec, and every check in section 15 actually run. Don't deploy, push to a remote repository or create accounts, unless Onin asks for it. Every push to `master` goes online by itself (section 17).

## 2. Settings

Keep the values the site uses in environment variables or one config file, so Onin can change them without touching page code. If a character limit changes, change the matching database check in section 10 too.

| Setting          | Value                                                                               |
| ---------------- | ----------------------------------------------------------------------------------- |
| `APP_NAME`       | `"Say It to Onin"`                                                                  |
| `APP_URL`        | `http://localhost:8000`, and `https://sayitonin.up.railway.app` on the live site    |
| `DB_SCHEMA`      | `app` (automated tests use `app_test`)                                              |
| `NAME_MAX`       | 40 characters                                                                       |
| `CONFESSION_MAX` | 5,000 characters                                                                    |

The pages take the site name from `config/app.php`, where it's fixed, because it's also drawn in the logo and in the link preview. `APP_NAME` only names the site's cookies.

Onin fills in `.env` himself. Never open or print it. If a value is missing, tell him its name.

## 3. Scope

Build the public screens in section 4, the admin page in section 6 and the animations in section 9.

Do not build accounts or a login for senders, a public wall, replies, reactions, edit or delete controls for senders, pictures, voice messages, email alerts, analytics or a native app. Onin wants no sending limit and no closing date, so don't add either. If you think of something useful, list it in your final report instead of adding it.

## 4. Screens and copy

Use this copy as written. Onin changed much of it himself between 27 and 29 December 2026. Never write the year 2026 on a page, and never mention Google. Only a confession from that year shows its real date.

Every public screen has a header with the logo (it links to `/`), a "My confessions" link and the light/dark button. On phones the header keeps only the logo and the light/dark button, and the "My confessions" link sits under the main button on Welcome. My confessions has a back arrow at the right end of the heading's line. It leads to `/`.

**Welcome** (`/`)

- The link opens this page. Nobody logs in.
- Heading: "Say what you never could." The word "never" is red and in a font of its own (section 8).
- Text: "Maybe it's a thank-you that's long overdue. A question you were too shy to ask. A secret you've carried alone. Or a hurt you hid behind a smile. All I can see is the name you make up, your words and when you sent them."
- Main button: "Say it Anonymously". It leads to Name.
- The how-to animation (section 9), with "How to use" under it.
- Footer link: "What Onin can see"

**Name** (`/name`)

- Heading: "What should I call you?" Help: "Make up any anonymous name. If we have a callsign, use it to leave me a clue. Or pick something strange and keep me wondering." Button: "Continue to write your confession"
- People type the name into the first box of the slip, "Your anonymous name". "To" and "Date" are filled in. There's no box for the confession yet, so nobody tries to write in it. The button is the last row of the slip.
- If empty: "Type a name first. Anything works."
- Too long: "That's over 40 characters. Shorten it a little and try again."
- If this browser has used a name before, fill it in.

**Write** (`/write`)

- Heading: "What do you need me to know?" Help: "Be honest, even if it's hard for me to hear. I can't reply here, so nobody will cut you off. Take your time and let it all out."
- Without a name, this page leads to Name.
- Six starters. Tapping one only changes the hint inside the empty box. The choice isn't saved.

  | Starter     | Hint                             |
  | ----------- | -------------------------------- |
  | Thought     | I've been thinking about…        |
  | Question    | I've always wanted to ask you…   |
  | Opinion     | If you ask me, I think…          |
  | Admiration  | I've always admired how you…     |
  | Displeasure | It bothered me when you…         |
  | Criticism   | I think you could be better at…  |

- On the slip, the box "Your anonymous name" has the name, with a "Change name" link. On phones there's no "To" here, and the date is a single line, so the text box starts on the first screen.
- The box for the text is called "Write your confession here", on this slip and on every other one. It grows as people type. Show "480 characters left" only for the last 500.
- Button, the last row of the slip: "Send to ONIN". Tapping it replaces that row with "Send this? You can't edit or delete it after." and two buttons, "Keep writing" and "Yes, send it".
- As soon as the confession is saved, the slip folds itself into a paper plane and lands on Onin's thank-you (section 9). "See your copy" on it leads to Sent.
- If empty: "Write something first."

**Sent** (`/sent`)

- Heading: "Sent to ONIN." Text: "As Secret Admirer, 2 Jan 2027, 9:14 PM."
- "That might not have been easy to write. Whether your words make me smile or make me think, I'm grateful you chose to share them. To read it later, just open My confessions in this browser."
- A red envelope for Onin, and under it the sender's pink copy with the name, the date and the text. Right after sending, the white copy slides into the envelope, once. At the end of the pink copy: "Your copy" and "My confessions", which opens that page.
- Buttons: "Write another", which is the main button, and "My confessions". On phones they come after the copy.

**My confessions** (`/mine`)

- Under the heading: everything that was sent from this browser, newest first, on pink copies as wide as the page. A copy has the name once, and under it each full text with its date, year and time. Where the name changes, the next copy starts. No edit, delete or share controls.
- At the end, for people who share a phone: "Hide from this device". Tapping it opens "They'll be gone from this browser for good. I'll still have them." with the button "Yes, hide them".
- If there's nothing to show: "Nothing sent from this browser yet." with the "Message to Onin" button.

**What Onin can see** (`/privacy`)

First a table with two lists. Everything in the second one is crossed out.

- "What I see": Anonymous Name, Confession, Date Confessed
- "Never asked for": Identity, Location, Files

Then these paragraphs.

> Only three things: the anonymous or secret name you made up, the words you've been keeping inside, and when you finally sent them.
>
> Your real name stays with you. Here, it's just you and what's in your heart. I can't reply here, so say it all without bracing for my reaction. Once it's sent, there's no editing or deleting it. So take a breath and mean every word.
>
> What do you wish I knew? I might still guess who you are from what you write, so share only what you're comfortable with. Nobody watches this page around the clock.

**Switched off by Onin**

When Onin turns off "Accept new confessions" (section 6), replace the main button with "Onin isn't taking new confessions right now." The server refuses new confessions, whatever the page shows, and My confessions keeps working. Someone caught in the middle of writing sees the same message with their text still in the box, so they can copy it.

**Error pages**

Each one shows its heading and text, with the button "Go to the first page", which leads to `/`, and beside them an empty slip.

- Page not found: "There is nothing at this address. Check the link and try again."
- This page has expired: "It was open for too long. Go to the first page and start again." Visitors shouldn't get this one, because the site opens an expired page again by itself.
- Something went wrong: "It isn't your fault. Wait a few minutes and try again."

**Never lose what someone wrote.** Send in the background and keep the text in the box until the server confirms it was saved. If a script fails to load, the forms must still work as ordinary form posts.

- No connection, or a server error: "Not sent. Your message is still here. Check your connection and try again."
- Too long: "That's over 5,000 characters. Shorten it a little and send again."

## 5. Anonymity and names

1. Nobody logs in to send or to read. Never ask for anything that says who someone is, and never add anything that could tell Onin, or let people believe something about it that isn't true.
2. A made-up name is only a label. Two people can use the same one, and neither can see the other's confessions.
3. The first time a browser uses a name, that name gets a key: 22 random characters. The key says nothing about the person, the phone or their other names. The same name keeps its key.
4. The names and their keys are in one encrypted `HttpOnly`, `SameSite=Lax` cookie in the sender's browser, and nowhere else. It lasts 180 days after the last confession. It has room for about 25 usual names or 5 of the longest, and the oldest ones make room for new ones, because browsers drop a cookie over 4 KB without a word. Turn `Secure` on only when the page is served over https, or the cookie won't work on localhost.
5. With a confession, the database gets only an HMAC of the key, which can't be turned back. Look up someone's own confessions by that, and never by a name.
6. Nothing in the database connects two names of the same browser. Don't change that, not even to make My confessions simpler.
7. The name that Write shows is the one that's saved, also when another tab has changed it since.
8. "Yes, hide them" throws away all keys in that browser. Nobody can bring them back.
9. Never save an IP address, browser details, location or referrer in any table, session or log the app controls. The only exception is the scrambled, short-lived key that counts failed logins (section 11). Never write names, keys or confessions to logs or error reports. Some hosts collect errors by themselves, with the visitor's IP address and browser. So every error goes to the site's own log and nowhere else. A web server can log every visit in the same way, so on Railway it runs with the site's own settings (section 17).
10. Railway itself keeps a list of visits with [IP addresses and browsers](https://docs.railway.com/observability/log-filter-syntax), never with a name or a confession, and the site can't turn that off. `/privacy` doesn't say so, because Onin wanted that page as it was before. Only Onin decides whether a sentence about it comes in.
11. No analytics, ad pixels, outside fonts or embeds.
12. Confessions from the days of the Google login still have the sender's Google account beside them in the database. No page, no CSV file and no log reads or shows it. Only Onin can decide to erase it. Until February 2027, `ForgetGoogle` also throws away the old login cookie that people can still have, without reading it.

## 6. Admin page

- `/admin/login` accepts one account. There's no registration and no public password reset. Onin creates the account, or changes its password, with `php artisan admin:create`, which asks for the email and password in the terminal and hides the password. It asks for the password twice, because nobody can see a typing mistake, and wants at least 12 characters. The new login replaces the old one and logs out every browser. Never put them in a prompt, the code or a log.
- The login page has the heading "Log in", the boxes "Email" and "Password", and the button "Log in". For a wrong login: "That email or password isn't right. Try again." After too many (section 11): "Too many failed logins. Wait 15 minutes and try again."
- "Log out" is in the red bar, where the other pages have "My confessions". It ends the login in every browser, not only in this one. The login is kept in the browser's cookies (section 13), so a copy of them would still work otherwise.
- `/admin` shows a table with exactly three columns: **Anonymous Name**, **Confession** and **Date Confessed**. Newest first, 25 per page, with the total at the top: "Confessions: 128". Times are in Manila time. There's nothing on this page that says who someone is, because the site doesn't know.
- Above the table: "Senders pick their own names."
- Long confessions show three lines and a "Read all" link that opens the rest in place.
- Below 700 px, each row becomes a slip of its own.
- Each row has a button with a trash can beside the date. Tapping it asks "Delete this? You can't get it back." with "Yes, delete it", and the trash can becomes an "x" that cancels, so a double tap deletes nothing. Screen readers call the two "Delete" and "Cancel". Opening another one closes it. A deleted confession is gone for good, from the CSV and from the sender's My confessions too, and Onin stays at the same place in the table. There's no edit or hide, and no way to delete more than one at a time.
- An "Accept new confessions" switch that works on the next request, without a redeploy. It shows "Accept new confessions: ON" with a "Turn off" button, or "OFF" with "Turn on".
- "Download CSV" with every confession, newest first, in the same three columns. Write dates like `2027-01-02, 21:14`. They sort correctly, and without the comma Excel shows "########" until the column is made wider. Save the file as UTF-8 with a BOM, so ñ and emoji open correctly in Excel. Put an apostrophe before any cell that starts with `=`, `+`, `-`, `@` or a tab, so a message can't run as a formula.
- When empty: "No confessions yet. Share your link to get the first one." with a "Copy link" button. It says "Copied" for two seconds.
- Light and dark mode, with the same button as the public pages.

## 7. Wireframes

These show the layout and the order of things. Section 8 has the colors and sizes.

- The top row is the red bar. "Say It [Onin]" stands for the logo, "->" for the arrow, "<-" for the back arrow, and "[Moon]", "[Bin]" and "||" for icons.
- A double line is the box to fill in now, and "(pink)" is the sender's copy.
- Words between dashes are crossed out. "..." shortens a text from section 4. The captions of the animation are shortened too, and section 9 has the real ones, with a picture of what happens after sending.

### Phone: Welcome and Name

```text
┌────────────────────────────────────────┐  ┌────────────────────────────────────────┐
│ Say It [Onin]                   [Moon] │  │ Say It [Onin]                   [Moon] │
├────────────────────────────────────────┤  ├────────────────────────────────────────┤
│ Say what you                           │  │ What should                            │
│ never could.                           │  │ I call you?                            │
│                                        │  │                                        │
│ Maybe it's a thank-you that's long     │  │ Make up any anonymous name. If we      │
│ overdue. A question you were too...    │  │ have a callsign, use it to leave...    │
│                                        │  │                                        │
│ [ Say it Anonymously              -> ] │  │ ╔════════════════════════════════════╗ │
│ My confessions                         │  │ ║ Your anonymous name                ║ │
│                                        │  │ ║ Secret Admirer                     ║ │
│ ┌────────────────────────────────────┐ │  │ ╚═════════════════╤══════════════════╝ │
│ │ Your anonymous name                │ │  │ │ To              │ Date             │ │
│ │ Friend                             │ │  │ │ Onin            │ 2 Jan 2027       │ │
│ ├─────────────────┬──────────────────┤ │  │ ├─────────────────┴──────────────────┤ │
│ │ To              │ Date             │ │  │ │ Continue to write your          -> │ │
│ │ Onin            │ 2 Jan 2027       │ │  │ │ confession                         │ │
│ ╔═════════════════╧══════════════════╗ │  │ └────────────────────────────────────┘ │
│ ║ Write your confession here         ║ │  │                                        │
│ ║ Salamat, Onin. You helped          ║ │  ├────────────────────────────────────────┤
│ ║ me more than you know.             ║ │  │ What Onin can see       Say It to Onin │
│ ╚═════════╤══════════╤══════════╤════╝ │  └────────────────────────────────────────┘
│ │ 1 Name  │ 2 Write  │ 3 Read   │ || │ │
│ ├─────────┴──────────┴──────────┴────┤ │
│ │ Your copy           My confessions │ │
│ └────────────────────────────────────┘ │
│ How to use                             │
│                                        │
├────────────────────────────────────────┤
│ What Onin can see       Say It to Onin │
└────────────────────────────────────────┘
```

### Phone: Write and What Onin can see

```text
┌────────────────────────────────────────┐  ┌────────────────────────────────────────┐
│ Say It [Onin]                   [Moon] │  │ Say It [Onin]                   [Moon] │
├────────────────────────────────────────┤  ├────────────────────────────────────────┤
│ What do you need                       │  │ What Onin can see                      │
│ me to know?                            │  │                                        │
│                                        │  │ ┌──────────────────┬─────────────────┐ │
│ Be honest, even if it's hard for me    │  │ │ What I see       │ Never asked for │ │
│ to hear. I can't reply here, so...     │  │ ├──────────────────┼─────────────────┤ │
│                                        │  │ │ Anonymous Name   │ -Identity-      │ │
│ ┌────────────┬────────────┬──────────┐ │  │ ├──────────────────┼─────────────────┤ │
│ │  Thought   │  Question  │ Opinion  │ │  │ │ Confession       │ -Location-      │ │
│ ├────────────┼────────────┼──────────┤ │  │ ├──────────────────┼─────────────────┤ │
│ │ Admiration │Displeasure │Criticism │ │  │ │ Date Confessed   │ -Files-         │ │
│ └────────────┴────────────┴──────────┘ │  │ └──────────────────┴─────────────────┘ │
│                                        │  │                                        │
│ ┌────────────────────────────────────┐ │  │ Only three things: the anonymous or    │
│ │ Your anonymous name    Change name │ │  │ secret name you made up, the words...  │
│ │ Secret Admirer                     │ │  │                                        │
│ ├────────────────────────────────────┤ │  │ Your real name stays with you. Here,   │
│ │ Date                    2 Jan 2027 │ │  │ it's just you and what's in your...    │
│ ╔════════════════════════════════════╗ │  │                                        │
│ ║ Write your confession here         ║ │  │ What do you wish I knew? I might       │
│ ║                                    ║ │  │ still guess who you are from what...   │
│ ║                                    ║ │  └────────────────────────────────────────┘
│ ║                                    ║ │
│ ║                                    ║ │
│ ╚════════════════════════════════════╝ │
│ │ Send to ONIN                    -> │ │
│ └────────────────────────────────────┘ │
└────────────────────────────────────────┘
```

### Phone: Sent and My confessions

```text
┌────────────────────────────────────────┐  ┌────────────────────────────────────────┐
│ Say It [Onin]                   [Moon] │  │ Say It [Onin]                   [Moon] │
├────────────────────────────────────────┤  ├────────────────────────────────────────┤
│ Sent to ONIN.                          │  │ My confessions                  [ <- ] │
│                                        │  │                                        │
│ As Secret Admirer, 2 Jan 2027,         │  │ ┌────────────────────────────────────┐ │
│ 9:14 PM.                               │  │ │ Your anonymous name         (pink) │ │
│                                        │  │ │ Secret Admirer                     │ │
│ That might not have been easy to       │  │ ├────────────────────────────────────┤ │
│ write. Whether your words make me...   │  │ │ 2 Jan 2027, 9:14 PM                │ │
│                                        │  │ │ Salamat, Onin. You helped          │ │
│ ┌────────────────────────────────────┐ │  │ │ me more than you know.             │ │
│ │\                                  /│ │  │ ├────────────────────────────────────┤ │
│ │    \                          /    │ │  │ │ 1 Jan 2027, 11:02 PM               │ │
│ │        \                  /        │ │  │ │ Do you still remember the          │ │
│ │            \          /            │ │  │ │ jeepney we missed after            │ │
│ │                \  /                │ │  │ │ finals?                            │ │
│ │                Onin                │ │  │ └────────────────────────────────────┘ │
│ └────────────────────────────────────┘ │  │                                        │
│                                        │  │ ┌────────────────────────────────────┐ │
│ ┌────────────────────────────────────┐ │  │ │ Your anonymous name         (pink) │ │
│ │ Your anonymous name         (pink) │ │  │ │ Seatmate                           │ │
│ │ Secret Admirer                     │ │  │ ├────────────────────────────────────┤ │
│ ├─────────────────┬──────────────────┤ │  │ │ 1 Jan 2027, 8:52 PM                │ │
│ │ To              │ Date             │ │  │ │ It bothered me when you            │ │
│ │ Onin            │ 2 Jan 2027       │ │  │ │ stopped replying.                  │ │
│ ├─────────────────┴──────────────────┤ │  │ └────────────────────────────────────┘ │
│ │ Write your confession here         │ │  │                                        │
│ │ Salamat, Onin. You helped          │ │  │ Hide from this device                  │
│ │ me more than you know.             │ │  └────────────────────────────────────────┘
│ ├────────────────────────────────────┤ │
│ │ Your copy           My confessions │ │
│ └────────────────────────────────────┘ │
│                                        │
│ [ Write another                   -> ] │
│ [ My confessions                     ] │
└────────────────────────────────────────┘
```

### Phone: Admin

```text
┌────────────────────────────────────────┐
│ Say It [Onin]          Log out  [Moon] │
├────────────────────────────────────────┤
│ Confessions: 128                       │
│                                        │
│ Senders pick their own names.          │
│                                        │
│ Accept new confessions: ON [Turn off]  │
│                                        │
│ [ Download CSV                       ] │
│                                        │
│ ┌────────────────────────────────────┐ │
│ │ Secret Admirer                     │ │
│ ├────────────────────────────────────┤ │
│ │ Salamat, Onin. You helped          │ │
│ │ me more than you know.             │ │
│ │                                    │ │
│ │ 2 Jan 2027, 9:14 PM          [Bin] │ │
│ └────────────────────────────────────┘ │
│                                        │
│ ┌────────────────────────────────────┐ │
│ │ Seatmate                           │ │
│ ├────────────────────────────────────┤ │
│ │ It bothered me when you            │ │
│ │ stopped replying. I thought        │ │
│ │ I did something wrong ...          │ │
│ │ Read all                           │ │
│ │                                    │ │
│ │ 1 Jan 2027, 8:52 PM          [Bin] │ │
│ └────────────────────────────────────┘ │
│                                        │
│ Page 1 of 6              Newer   Older │
└────────────────────────────────────────┘
```

### Computer: Welcome

```text
┌────────────────────────────────────────────────────────────────────────────────────┐
│  Say It [Onin]                                            My confessions   [Moon]  │
├────────────────────────────────────────────────────────────────────────────────────┤
│                                                                                    │
│  Say what you                        ┌─────────────────────┬──────┬─────────────┐  │
│  never could.                        │ Your anonymous name │ To   │ Date        │  │
│                                      │ Friend              │ Onin │ 2 Jan 2027  │  │
│  Maybe it's a thank-you that's       ╔═════════════════════╧══════╧═════════════╗  │
│  long overdue. A question you were   ║ Write your confession here               ║  │
│  too shy to ask. A secret you've     ║ Salamat, Onin. You helped me more        ║  │
│  carried alone. Or a hurt you hid    ║ than you know.                           ║  │
│  behind a smile. All I can see...    ╚═══════════╤════════════╤════════════╤════╝  │
│                                      │ 1 Name    │ 2 Write    │ 3 Read     │ || │  │
│  [ Say it Anonymously -> ]           ├───────────┴────────────┴────────────┴────┤  │
│                                      │ Your copy                 My confessions │  │
│                                      └──────────────────────────────────────────┘  │
│                                      How to use                                    │
│                                                                                    │
├────────────────────────────────────────────────────────────────────────────────────┤
│  What Onin can see                                                 Say It to Onin  │
└────────────────────────────────────────────────────────────────────────────────────┘
```

### Computer: Write

Name, What Onin can see, the error pages and Onin's login have the same two sides: the heading on the left, and the slip or the table on the right. On Write, "Your anonymous name", "To" and "Date" share one row from about 1,190 px.

```text
┌────────────────────────────────────────────────────────────────────────────────────┐
│  Say It [Onin]                                            My confessions   [Moon]  │
├────────────────────────────────────────────────────────────────────────────────────┤
│                                                                                    │
│  What do you need                       ┌───────────────────────────────────────┐  │
│  me to know?                            │ Your anonymous name       Change name │  │
│                                         │ Secret Admirer                        │  │
│  Be honest, even if it's hard for me    ├───────────────────┬───────────────────┤  │
│  to hear. I can't reply here, so...     │ To                │ Date              │  │
│                                         │ Onin              │ 2 Jan 2027        │  │
│                                         ╔═══════════════════╧═══════════════════╗  │
│  ┌──────────┬────────────┬──────────┐   ║ Write your confession here            ║  │
│  │ Thought  │  Question  │ Opinion  │   ║                                       ║  │
│  ├──────────┼────────────┼──────────┤   ║                                       ║  │
│  │Admiration│Displeasure │Criticism │   ║                                       ║  │
│  └──────────┴────────────┴──────────┘   ╚═══════════════════════════════════════╝  │
│                                         │ Send to ONIN                       -> │  │
│                                         └───────────────────────────────────────┘  │
│                                                                                    │
└────────────────────────────────────────────────────────────────────────────────────┘
```

### Computer: Sent

```text
┌────────────────────────────────────────────────────────────────────────────────────┐
│  Say It [Onin]                                            My confessions   [Moon]  │
├────────────────────────────────────────────────────────────────────────────────────┤
│                                                                                    │
│  Sent to ONIN.                       ┌──────────────────────────────────────────┐  │
│                                      │\                                        /│  │
│  As Secret Admirer, 2 Jan 2027,      │     \                              /     │  │
│  9:14 PM.                            │          \                    /          │  │
│                                      │               \          /               │  │
│  That might not have been easy to    │                    \/                    │  │
│  write. Whether your words make me   │                   Onin                   │  │
│  smile or make me think, I'm...      └──────────────────────────────────────────┘  │
│                                                                                    │
│  [Write another ->]                  ┌─────────────────────┬──────┬─────────────┐  │
│  [My confessions]                    │ Your anonymous name │ To   │ Date        │  │
│                                      │ Secret Admirer      │ Onin │ 2 Jan 2027  │  │
│                                      ├─────────────────────┴──────┴─────────────┤  │
│                                      │ Write your confession here        (pink) │  │
│                                      │ Salamat, Onin. You helped me more        │  │
│                                      │ than you know.                           │  │
│                                      ├──────────────────────────────────────────┤  │
│                                      │ Your copy                 My confessions │  │
│                                      └──────────────────────────────────────────┘  │
│                                                                                    │
└────────────────────────────────────────────────────────────────────────────────────┘
```

### Computer: My confessions

Before the first message, the text with its button and the slip that waits are beside each other, under the heading.

```text
┌────────────────────────────────────────────────────────────────────────────────────┐
│  Say It [Onin]                                            My confessions   [Moon]  │
├────────────────────────────────────────────────────────────────────────────────────┤
│                                                                                    │
│  My confessions                                                            [ <- ]  │
│                                                                                    │
│  ┌──────────────────────────────────────────────────────────────────────────────┐  │
│  │ Your anonymous name    Secret Admirer                                 (pink) │  │
│  ├──────────────────────────────────────────────────────────────────────────────┤  │
│  │ 2 Jan 2027, 9:14 PM    Salamat, Onin. You helped me more than you know.      │  │
│  ├──────────────────────────────────────────────────────────────────────────────┤  │
│  │ 1 Jan 2027, 11:02 PM   Do you still remember the jeepney we missed after     │  │
│  │                        finals?                                               │  │
│  └──────────────────────────────────────────────────────────────────────────────┘  │
│                                                                                    │
│  ┌──────────────────────────────────────────────────────────────────────────────┐  │
│  │ Your anonymous name    Seatmate                                       (pink) │  │
│  ├──────────────────────────────────────────────────────────────────────────────┤  │
│  │ 1 Jan 2027, 8:52 PM    It bothered me when you stopped replying.             │  │
│  └──────────────────────────────────────────────────────────────────────────────┘  │
│                                                                                    │
│  Hide from this device                                                             │
│                                                                                    │
└────────────────────────────────────────────────────────────────────────────────────┘
```

### Computer: Admin

```text
┌────────────────────────────────────────────────────────────────────────────────────┐
│  Say It [Onin]                                                   Log out   [Moon]  │
├────────────────────────────────────────────────────────────────────────────────────┤
│                                                                                    │
│  Confessions: 128                                                                  │
│  Senders pick their own...   Accept new confessions: ON [Turn off] [Download CSV]  │
│                                                                                    │
│  ─────────────────────┬────────────────────────────────────┬─────────────────────  │
│  Anonymous Name       │ Confession                         │ Date Confessed        │
│  ─────────────────────┼────────────────────────────────────┼─────────────────────  │
│  Secret Admirer       │ Salamat, Onin. You helped me more  │ 2 Jan 2027     [Bin]  │
│                       │ than you know.                     │ 9:14 PM               │
│  ─────────────────────┼────────────────────────────────────┼─────────────────────  │
│  Seatmate             │ It bothered me when you stopped    │ 1 Jan 2027     [Bin]  │
│                       │ replying. I thought I did          │ 8:52 PM               │
│                       │ something wrong. I still ...       │                       │
│                       │ Read all                           │                       │
│  ─────────────────────┴────────────────────────────────────┴─────────────────────  │
│  Page 1 of 6                                                        Newer   Older  │
└────────────────────────────────────────────────────────────────────────────────────┘
```

## 8. Visual design

**Concept: one message slip, two copies.** The site is a printed message slip, like the ones people fill in at a mail counter. It has black-lined boxes for "Your anonymous name", "To", "Date" and "Write your confession here", under a solid red bar. The white copy goes to Onin in a red envelope. The pink copy stays with the sender. The site works the same way: nobody can change a sent message, and senders can read their copy later. Every page shows the same slip at another moment:

| Page                 | The slip                                                                       |
| -------------------- | ------------------------------------------------------------------------------ |
| Welcome              | It fills itself in (section 9).                                                |
| Name                 | The box for the name is open. There's no box for the confession yet.           |
| Write                | The name is filled in, and the box for the confession is open.                 |
| After sending        | The white copy becomes a paper plane, and lands on a thank-you (section 9).    |
| Sent                 | The white copy is in the envelope, and the pink one stays.                     |
| My confessions       | The sender's pink copies. Before the first message, the slip that waits.       |
| Error pages          | An empty slip.                                                                 |
| Admin                | The copies that Onin got, as a table. On a phone, each row is a slip.          |

It's one shared part of the code (`x-slip`) with all of these states. Never draw another slip for one page.

**Colors**

| Color       | Light     | Dark      | Use                                                 |
| ----------- | --------- | --------- | --------------------------------------------------- |
| page        | `#FFFFFF` | `#131313` | Background, white copy                              |
| fill        | `#EEF0EF` | `#1F1F1E` | Boxes that wait, table headings                     |
| copy        | `#FDE4E7` | `#3A1C21` | The sender's pink copy, and the sky after sending   |
| ink         | `#141414` | `#F4F4F2` | Text, the open box, small buttons                   |
| soft        | `#4D4D4D` | `#BDBDBA` | Labels of the boxes, less important text            |
| rule        | `#141414` | `#8C8C89` | Lines around boxes, inputs and buttons              |
| thin        | `#B4B8B6` | `#4B4B49` | Lines between the rows of a table                   |
| red         | `#CF1020` | `#CF1020` | Red bar, main button, envelope                      |
| red-touched | `#B00C1A` | `#B00C1A` | The main button when touched, or while it sends     |
| red-ink     | `#CF1020` | `#FF4450` | The word "never" in the heading of Welcome          |
| on-red      | `#FFFFFF` | `#FFFFFF` | Text on red                                         |
| error       | `#B50D1B` | `#FF8F8F` | Text of an error, always with its icon              |
| trail       | `#CF1020` | `#FF8F8F` | The dashed line behind the paper plane              |
| ribbon      | `#CF1020` | `#FF8F8F` | The name and "I made it." after sending             |

- Red means "send" or "next". The only other red is the word "never" on Welcome, the line through the words under "Never asked for", and what the plane brings after sending. So "Turn off", "Yes, delete it" and "Copy link" are black.
- Dark mode is plain black, not blue. The red bar is the same in both.
- The paper plane looks the same in both: white paper, black ink and a red back.
- Every text color passes WCAG AA (4.5:1) on page, fill and copy, and white on red has 5.6:1. Lines around inputs have at least 3:1. Check again if you change one.
- `theme-color` is the red, so the top of the phone's browser matches the bar.

**Type**

- **Archivo** is for everything the site says. It's self-hosted from `@fontsource-variable/archivo`, the Latin file with the width axis. Headings: weight 800, `font-stretch: 94%`, letter spacing `-0.022em`, line height 1. On Welcome `clamp(2.6rem, 5.5vw, 4.6rem)`, on the other pages `clamp(2.1rem, 4.4vw, 3.7rem)`. The question on Write is smaller on phones, so the text box starts on the first screen. "Thank you" after sending looks like a heading too, up to 42 px.
- **Courier Prime** is for everything people type or receive: names, confessions, dates and the quote after sending. It's self-hosted from `@fontsource/courier-prime`, weight 400, the Latin file. In the boxes it's 21 px, and the name on Name and My confessions is 26 px.
- **Instrument Serif**, in italics, is only for the word "never" in the heading of Welcome. Onin picked it on 2 January 2027 with a picture. It's self-hosted from `@fontsource/instrument-serif`, weight 400, the Latin file, and only Welcome loads it. Its letters are thin, so they're 1.2 times as big as the ones around them, with a letter spacing of `-0.01em`. The line stays as high as it was.
- Text is 18 px with 1.55 line height, and 17 px on phones. The labels of the boxes are 15 px, weight 600, in the soft color. Nothing is smaller than 15 px, and no input is smaller than 16 px, so iPhones don't zoom in.

**Boxes and layout**

- Square corners. A 2 px line around a slip, 1 px lines inside it, and a line of 2 px above its last row.
- The open box has a 4 px ink line inside it. It gets thicker while someone types. A box that waits has the fill color.
- The page is 1,160 px wide. From 900 px up: the heading on the left (5 parts), a gap of 72 px and the slip on the right (6 parts), both starting at the same height. Below that: the heading and then the slip, with 16 px at both sides. On My confessions, the copies are under the heading on every screen. From about 660 px, the name and the dates on them are beside their texts, like in a table.
- On a phone of 360 × 640 px, people see these without scrolling: "Say it Anonymously", "Continue to write your confession" on Name, and the start of the text box on Write. Inside another app there are only about 560 px, because the app has bars of its own. That's why Write hides "To" there and keeps the date on a single line.

**Buttons**

- **Main button:** red and 60 px high, with the words on the left and an arrow on the right. One per page. On Name, Write and Onin's login it's the last row of the slip, from edge to edge.
- **Second button:** a 2 px outline. **Small buttons,** such as "Copy link", "Turn off" and "Yes, hide them": ink. The trash can and the back arrow are squares of 44 px with an outline, like the light/dark button. Everything else is a link with a line under it.
- Buttons that belong together share their lines, like the boxes of a slip.
- A mouse makes the red darker. The focus is an ink line of 3 px, 3 px away from the button, and white on red. While it sends, the button says "Sending…", keeps its place and can't be pressed twice.

**The rest**

- **Theme:** follow the phone's light or dark setting on the first visit, then remember the visitor's choice. Store the choice in a cookie, so the server sends the right theme and nothing flashes.
- **Logo:** `public/logo/logo.svg`, "Say It" and an envelope with "Onin" on it. An arrow goes from the "t" into the envelope. It has white letters and sits only on the red bar, 36 px high, and 30 px on phones. The icons and the link preview are in the same folder. The originals, still with their first arrow, are in `design/logo/`. Never redraw any of them, unless Onin asks.
- **Arrow:** one line with round ends and an open head, like in the picture that Onin sent on 27 December 2026. Every main button has it, and the back arrow is the same one, turned around. The logo, the icons and the link preview have it too. In the browser tab the line is thicker, so it stays sharp at 16 px.
- **Icons:** besides the arrow, only a sun and a moon for light and dark, the signs for Pause and Play on the animation, a trash can and an "x" for deleting on Onin's page, and a square with a "!" for an error. There's a single light/dark button. It shows a moon on a light page and a sun on a dark one, and tapping it switches to the other. Draw the icons as SVG, all with lines of 2.4 px and square ends, and give each button its name for screen readers: "Light", "Dark", "Pause", "Play", "Delete" or "Cancel". The back arrow is called "Back".
- **Motion:** only the three moments in section 9.
- **High contrast mode in Windows:** the bar, the envelope and everything after sending keep their colors, or what's white on them would be gone.

**Never bring back**

Onin replaced the first look on 26 December 2026, because it looked like it came from an AI. So none of this belongs on the site:

- the calendar sheet, with its binding strip, dashed tear line, big date number and tear-off effect;
- a navy or gray-green background, and a coral button;
- narrow, heavy headings, and small capital labels above a heading;
- centered buttons under text that starts on the left;
- shadows, gradients, glows, blur, glass effects, rounded corners, confetti and fireworks;
- emoji as icons, stock illustrations, and small boxes floating on an empty page;
- decoration that only plays "old post office", such as stamps, barcodes, form numbers or torn paper. Every line and word on the slip has a job;
- the red door as the look of the whole site, with its tape, handwriting and light switch. Onin took it out on 2 January 2027, a few hours after it went online, and the door after sending on the same day.

`design/BRIEF.md` is the brief for this look, and `design/target/` has its pictures. Some of their words and pages have changed since. Where they differ from this file, this file decides. `DESIGN.md` is a short version of sections 7 to 9 for design tools. Whoever changes the look here changes it there too.

## 9. Animations

Three moments move, and nothing else does. All of them show their end right away when reduced motion is on. The ones on Welcome and Sent use only `transform` and `opacity`. Every page can be read before any script runs.

### How-to animation on Welcome

It sits to the right of the heading on wide screens, and under the main button on phones. It shows a new visitor what comes next, in 13 seconds, and then loops. This is how it looks on a phone:

```text
1 Pick a name                   2 Write it                      3 Read it later
╔════════════════════════════╗  ┌────────────────────────────┐  ┌────────────────────────────┐
║ Your anonymous name        ║  │ Your anonymous name        │  │ Your anonymous name        │
║ Frie                       ║  │ Friend                     │  │ Friend              (pink) │
╚═════════╤══════════════════╝  ├─────────┬──────────────────┤  ├─────────┬──────────────────┤
│ To      │ Date             │  │ To      │ Date             │  │ To      │ Date             │
│ Onin    │ 2 Jan 2027       │  │ Onin    │ 2 Jan 2027       │  │ Onin    │ 2 Jan 2027       │
├─────────┴──────────────────┤  ╔═════════╧══════════════════╗  ├─────────┴──────────────────┤
│ Write your confession here │  ║ Write your confession here ║  │ Write your confession here │
│                     (gray) │  ║ Salamat, Onin. You helped  ║  │ Salamat, Onin. You helped  │
│                            │  ║ me mo                      ║  │ me more than you know.     │
└────────────────────────────┘  ╚════════════════════════════╝  └────────────────────────────┘
```

| Time          | Caption         | What happens                                                                                                                                                                             |
| ------------- | --------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 0 to 3.5 s    | 1 Pick a name   | The box "Your anonymous name" is open, and "Friend" types itself into it.                                                                                                                |
| 3.5 to 8.5 s  | 2 Write it      | The box "Write your confession here" is open, and "Salamat, Onin. You helped me more than you know." types itself. After 7 s a red envelope comes up, and the white copy slides into it. |
| 8.5 to 13 s   | 3 Read it later | The envelope leaves to the right, to Onin. The pink copy that was under it stays, and the box "Your copy … My confessions" is open. Then it starts again.                                |

- The three captions are a row under the slip, and the current one is black. At the end of that row is the Pause/Play button. Under it is the pink strip with "Your copy" and "My confessions". It's there all the time, and in this picture it isn't a link. Below the slip, in small text: "How to use".
- Build it from the site's own slip, HTML and CSS, so it follows the theme and loads fast. No video, GIF or Lottie file, and no blinking cursor.
- Show today's Manila date on the slip.
- The box for the text is called "Write your confession here" in all three steps, like the one on Write. Onin wanted it so on 27 December 2026.
- Nothing around it moves while it plays. Every picture is as tall as the tallest one, and letters that are still to come keep their place.
- Play it only while at least half of it is on screen. When it's taller than the screen, as with very large text on a phone, play it while it fills at least half of the screen.
- When reduced motion is on, show the three steps as still pictures under each other, each with its caption.
- Hide the pictures from screen readers and give them the three steps as a short text list, named "How it works".
- The main button works from the first moment and never waits for the animation.
- It stays on Welcome while new confessions are turned off.

### After sending, right after "Yes, send it"

As soon as the server has saved the confession, this fills the screen. It shows people that their words really left, that they arrived, and that Onin is grateful for them. Onin asked for the paper plane and wrote both texts on 2 January 2027.

```text
┌──────────────────────┐  ┌──────────────────────┐  ┌──────────────────────┐  ┌──────────────────────┐
│                      │  │                      │  │                __--/ │  │        _ _           │
│ ┌──────────────────┐ │  │          /\          │  │            __--  //  │  │      /     \         │
│ │Your anonymous na.│ │  │         /||\         │  │            \ --_//   │  │      \     /    _    │
│ │Secret Admirer    │ │  │        / || \        │  │             \  \/    │  │ - - - - \/ - - /_--_ │
│ ├────────┬─────────┤ │  │       /  ||  \       │  │              \_/     │  │ ┌──────────────────┐ │
│ │Onin    │2 Jan 20.│ │  │      /   ||   \      │  │             /        │  │ │Thank you         │ │
│ ├────────┴─────────┤ │  │     /    ||    \     │  │                      │  │ │Secret Admirer    │ │
│ │Write your confes.│ │  │    / (red)(red) \    │  │           /          │  │ │for finally hitt..│ │
│ │Salamat, Onin.    │ │  │   /    / || \    \   │  │                      │  │ ├──────────────────┤ │
│ │You helped me     │ │  │  /   /   ||   \   \  │  │          /           │  │ │The voice that    │ │
│ │more than you     │ │  │  \ /   (white)  \ /  │  │                      │  │ │shook while tell..│ │
│ │know.             │ │  │   ‾‾‾‾‾‾‾||‾‾‾‾‾‾‾   │  │          |           │  │ ├──────────────────┤ │
│ └──────────────────┘ │  │          \/          │  │                      │  │ │See your copy    →│ │
│                      │  │                      │  │          |           │  │ └──────────────────┘ │
└──────────────────────┘  └──────────────────────┘  └──────────────────────┘  └──────────────────────┘
```

| Time          | What happens                                                                                                                                        |
| ------------- | --------------------------------------------------------------------------------------------------------------------------------------------------- |
| 0 to 0.6 s    | The page turns into a pink sky. The sender's own white slip lifts off from where it was, with the name, the date and the first lines they wrote.    |
| 0.7 to 2.2 s  | It folds itself like a real paper plane: both corners, then both sides, then the wings. The right half goes a moment before the left one.           |
| 2.2 to 3 s    | The plane flies up and out of the screen, and leaves a dashed line behind.                                                                          |
| 2.8 to 3.5 s  | Another slip comes up from below.                                                                                                                   |
| 3 to 5.2 s    | The plane comes back from the left, flies once around and lands on the edge of that slip, which gives way a little.                                 |
| 3.4 to 6.6 s  | The thank-you appears, word by word. "landed safely" comes just as the plane lands.                                                                 |
| 7 to 15.3 s   | The box under it opens, and the quote types itself. The word "shook" shakes until "I made it." is there, which comes slowly and firmly, and in red. |
| After that    | Everything stands still, for as long as the sender wants.                                                                                           |

**The words**

- "Thank you Secret Admirer for finally hitting send on what your heart kept saving as a draft, because it landed safely, it was truly felt, and it matters more than you know." It has the sender's made-up name.
- "The voice that shook while telling the truth is the same one that can someday say, 'I made it.' Start scared, stay true, and don't stop until your dream knows your name."
- Button: "See your copy". It leads to Sent.

**How it works**

- It's made of the site's own parts: the slip with its boxes, the black lines, Courier Prime for what's typed, the pink of the sender's copy and the one red. The plane is flat, like everything else. Only its sides get a little darker when they turn away from the light.
- The print on the paper folds with it. The words on the wings are the sender's own. They never leave the browser for this.
- It stays until the sender goes on, because people read at different speeds. That's one tap more than before, and by then the confession is already saved.
- A tap next to the button shows all of it at once. That doesn't work in the first 0.4 seconds, or a double tap on "Yes, send it" would skip it. Escape goes on to Sent at any time. Enter and Space show all of it, and then they go on.
- When the screen is too small for all of it, as with very large text, it scrolls to the quote before that one is typed.
- It opens only when the confession is saved, so nothing can be lost by closing it. After "Not sent" or any other message, it doesn't open.
- It's a dialog for screen readers. They get both texts in one piece, from the start. The keyboard stays in it.
- The Back button never shows it again. Without the script, or in a browser that's too old for it, Sent opens right away.
- With reduced motion on, all of it is there from the start: the plane has landed, and both texts are complete.
- `answer.js` has the times, `paper-plane.js` folds the paper, and `flight.js` plans the way for each screen. During the flight, a frame costs the script about 1 ms, so it runs smoothly on old phones too. Measure it again after a change.

### On Sent

When Sent opens for the first time, the white copy slides down into the red envelope while the front of the envelope comes up over it. It takes 600 ms, starts a moment after the page is there, and plays once. The pink copy under the envelope is there from the start and doesn't move. When someone opens Sent again, the envelope is closed already.

## 10. Data

Use Postgres on Supabase. One table holds the confessions, and a one-row table holds the switch for new ones. A third one holds the pictures that were sent on 25 and 26 December 2026, while senders could still add them. They are in a schema named `app`. The migrations together make this:

```sql
create table confessions (
  id             bigint generated always as identity primary key,
  preferred_name text        not null check (char_length(preferred_name) <= 40 and preferred_name ~ '\S'),
  confession     text        not null check (char_length(confession) <= 5000 and confession ~ '\S'),
  confessed_at   timestamptz not null default now(),
  code_hash      text        check (code_hash ~ '^[0-9a-f]{64}$'), -- the HMAC of the key that opens it
  submit_key     uuid        not null unique,
  google_id      text, -- these three only from the days of the Google login
  google_name    text,
  google_email   text
);

create index confessions_newest  on confessions (confessed_at desc, id desc);
create index confessions_by_code on confessions (code_hash, confessed_at desc);

-- The database itself refuses to save who a new confession is from. "Not valid" lets the
-- ones from the days of the Google login stay as they are.
alter table confessions add constraint confessions_are_anonymous
  check (google_id is null and google_name is null and google_email is null) not valid;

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

- `preferred_name` holds the made-up name. It has its name from the first version, and a new one wouldn't change anything for anyone.
- Row level security is on with no policies, so Supabase's public API can never read these tables. Only the server can.
- `submit_key` stops double sends. Make a new UUID whenever the text changes or a confession is saved, and reuse it only to retry the same text. Build it with `crypto.getRandomValues`, because `crypto.randomUUID` is missing on early iOS 15 and on pages without https. Insert with `on conflict (submit_key) do nothing` and treat a repeat of the same text as success. If a repeat arrives with different text, save it as a new confession.
- Confessions from the days of the Google login have no `code_hash`, so only Onin can still read them.
- Senders can't add pictures. The ones in the table still show on `/admin`, small and under their confession, and tapping one opens it in full.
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

The trigger can't stop a command that deletes the tables themselves. So the live site refuses `php artisan migrate:fresh` and `php artisan db:wipe`, which delete every confession, and `migrate:refresh`, `migrate:reset` and `migrate:rollback`, which undo migrations. They run only where `APP_ENV` is `local` or `testing`. `php artisan migrate` deletes nothing and works everywhere, because every deployment needs it.

## 11. Security and abuse

- Treat every name and confession as hostile input. Show it as plain text with its line breaks (`white-space: pre-wrap`). Never render it as HTML, and never turn web addresses in it into links.
- Protect every POST against CSRF, and validate on the server even when the browser already did.
- Send a picture only to Onin, logged in. To anyone else, answer as if it doesn't exist.
- Tell browsers not to keep a copy of any page that shows a made-up name, a confession or a picture (`no-store`).
- Sending confessions has no limit. If someone floods the site, Onin turns off "Accept new confessions".
- Limit guessing only, on Onin's own login page: 5 failed logins in 15 minutes for each network. Right ones don't count.
- To count those, use an HMAC of the IP address with a key that changes daily. Keep it only in the rate limiter's store and delete it within a day.
- Answer every failed login after the same time. With an unknown email there's no password to check, and a quicker answer would tell strangers which email is Onin's.
- Send a Content Security Policy that blocks inline scripts without a nonce, `frame-ancestors 'none'`, `X-Content-Type-Options: nosniff` and `Referrer-Policy: same-origin`. Loosen the policy only for Vite's dev server on localhost, and for a picture that is opened by itself, because the browser's own picture viewer needs inline styles. Send HSTS only over https.
- On the live site, send everyone who comes over http to the same page over https, but only when the host's proxy says that they came over http. Otherwise a page could go round in circles.
- Keep the headers of every answer under 4 KB, also for someone with many long names. Many servers answer with an error above that. So the session keeps no address with a query string, and there's no `XSRF-TOKEN` cookie.
- Send `X-Robots-Tag: noindex` on every page, so people reach the site only by link. Don't block crawlers in `robots.txt`, or Messenger can't load the link preview.
- Keep secrets only in `.env` on localhost, and in the host's settings on the live site. Commit an `.env.example` with names and no values.

## 12. Devices, speed and accessibility

- Support iOS 15 and newer (Safari), Android 8 and newer (Chrome 100 or later, Samsung Internet), and current desktop Chrome, Edge, Firefox and Safari. Everything also works inside Messenger, Facebook and Instagram. Their browsers keep cookies of their own, so a confession that was sent there opens only there.
- Work from 320 px to 1440 px wide. The side-by-side Welcome layout starts at 900 px.
- On phones, keep "Send to ONIN" in sight while the keyboard is open, respect the notch with `env(safe-area-inset-*)`, make tap targets at least 44 px, and give every `dvh` or `svh` height a `vh` fallback.
- Onin tests from his phone over plain http on his Wi-Fi, so don't depend on browser features that need https. "Copy link" needs a fallback for this.
- Handle at least 100 people at the same time. There's no cap on people or confessions.
- Keep the first load under 250 KB, fonts included, with a Lighthouse mobile performance score of 90 or more.
- Meet WCAG 2.2 AA: real labels, visible focus, errors announced to screen readers, everything usable by keyboard.
- Add a link preview: Open Graph title, description and a 1200 × 630 image, `public/logo/link-preview.png`. The title is the site name, and the description is the heading from Welcome.

## 13. Tech stack

Check the current docs before installing or configuring anything.

- Laravel 13 on PHP 8.5 or newer, Blade pages, and plain JavaScript modules built with Vite. The site runs locally with `composer run dev`.
- Tailwind CSS 3.4 through PostCSS, with Vite's `build.target` set to `['chrome100', 'safari15', 'ios15']`. New Laravel projects install Tailwind 4 and a Vite whose defaults [need Safari 16.4](https://tailwindcss.com/docs/compatibility), which breaks the iOS 15 support in section 12. For the same reason, don't rely on `<dialog>`, `:has()`, container queries or CSS nesting.
- Supabase Postgres in the Singapore region, through the [Session pooler](https://supabase.com/docs/guides/getting-started/quickstarts/laravel) on port 5432 with `DB_SSLMODE=require`. In `config/database.php`, change the fixed `'search_path' => 'public'` to read `DB_SCHEMA`, because Supabase can expose `public` through its API. Create the `app` and `app_test` schemas before the first migration.
- The pooler accepts only as many clients as the project's pool size, so keep the number of PHP workers below it and leave persistent connections off.
- `SESSION_DRIVER=cookie`, `SESSION_LIFETIME=1440`, `CACHE_STORE=file` and `QUEUE_CONNECTION=sync`. There's no `sessions` table, because it saves every visitor's IP address and browser details. There are no password reset, cache and jobs tables either, and `composer run dev` has no queue worker (`DevCommands::except('queue')`).
- A confession is too big for a cookie session, so never flash the text back through the session. Return errors as JSON, or render the page again with the text in it.
- Admin login with Laravel's session auth and one user, created by `php artisan admin:create`.
- Test the server rules with PHPUnit, on Postgres in `app_test`, because SQLite can't run the migrations in section 10. Test the screens with Playwright in Chromium and WebKit, on a separate test server that also uses `app_test`. The tests need PHP's `gd` extension. The site doesn't.

## 14. Build order

1. **Phases 1 to 10** (25 to 28 December 2026): the foundation, sending, Onin's page, two looks, the Google login, and everything for Railway. `PROGRESS.md` has what was done and what was checked. Phase 7 is gone again.
2. **Phase 11** (2 January 2027): anonymous again. Everything from the Google login goes out: its pages, its code, its package and its settings. It came with another look, a red door on every page.
3. **Phase 12** (2 January 2027): the look and the words from before phase 11 come back on every page, exactly as they were. What stays from phase 11: no login, nothing about 2026, and the animation after sending, drawn in the look of the slip. Then all checks in section 15.
4. **Phase 13** (2 January 2027): another animation after sending. The door, the knocks and the twelve quotes go. A paper plane, Onin's thank-you and one quote come. No page changes.

After every change, run the tests and the build, and report what passed, what failed and what you couldn't test.

## 15. Acceptance checks

Run every check. Never mark one as passed if you didn't run it. They keep their numbers from before, so older results still make sense.

**Sender**

1. On a 360 × 640 phone screen, a first-time visitor sends a confession in four button taps, without a login. A fifth one, "See your copy", opens "Sent to ONIN".
2. Two people use the same name. Each sees only their own confessions.
3. Another browser sees none of them, even with the same name. In the browser that sent them, My confessions shows everything that was sent under any of its names.
4. Page source, URLs and network responses never contain another sender's confession. Nobody gets a key or its HMAC in a page either, not even their own.
5. No sender's screen has an edit or delete control. PUT, PATCH and DELETE requests to confession routes are refused, and so are UPDATE and DELETE run as the app's database user without the step in section 10.
6. Turn the network off and send: the text stays, with the "Not sent" message. Turn it on and send again: exactly one row is saved.
7. After sending, press Back, change the text and send again: both confessions are saved.
8. `<script>alert(1)</script>`, emoji, ñ and ten line breaks show exactly as typed, for the sender and for Onin.
9. A 5,000-character confession with line breaks is accepted. One with 5,001 is refused with a clear message, and the text stays in the box.
10. One browser sends 100 confessions in a row. Every one is saved, with no warning. The only wait is the animation after each one, and nobody has to watch it.
11. No page says 2026 or Google. Only a confession from that year shows its real date.
12. With the switch off, a direct POST saves nothing and My confessions still works.
13. After "Yes, hide them", no page shows the confessions or the names anymore, not even with the Back button. Onin still has them.

**Onin**

14. Signed out, `/admin` redirects to the login page and returns no data. There's no way to register.
15. With 1,000 test confessions, the table shows 25 per page, newest first, in Manila time, with exactly the three columns from section 6.
16. A confession that starts with `=1+1` opens as plain text when the CSV is opened in Excel.

**Look and devices**

17. Nothing scrolls sideways at 320, 360, 390, 430, 768, 1024 and 1440 px. From 900 px up, the button is on the left and the animation on the right. Below that, the button comes first.
18. Light and dark mode work on every screen, including admin, with one button that shows only the other choice. The choice is remembered, and the wrong theme never flashes.
19. The how-to animation loops through its three steps, pauses with its button, follows the theme and becomes three still pictures with reduced motion on.
20. On a built version, the load size and Lighthouse targets in section 12 are met on Welcome, Write and Sent.

**Privacy**

21. Search every table and log the app controls. There are no IP addresses or browser details, and no names or confessions outside the `confessions` table.

**Changed later** (so the numbers go on after 26)

27. Senders can't add a picture, and one that is sent anyway isn't saved. The pictures from before still show to Onin, and anyone else who has a picture's address gets "page not found".
28. The trash can on `/admin` asks first. "Yes, delete it" removes only that confession, with its pictures, from the table, the CSV and the sender's list. Signed out, the same request does nothing.
29. A new confession is saved with a made-up name, the words, the time and two scrambled keys, and with nothing that says who sent it. The database refuses one with a Google account. Two names of the same browser have nothing in common there.
30. The Google accounts of older confessions don't show on any page or in the CSV. The cookie of the old login is thrown away unread.
31. `/privacy` has exactly the words in section 4.
32. On a 360 × 640 phone screen, people find the main button of Welcome and Name without scrolling, and the start of the text box on Write. Right after sending, the white copy slides into the envelope once, and the pink copy stays. With reduced motion on, the envelope is closed right away. Nothing from the list "Never bring back" in section 8 is on any page.
33. Once a confession is saved, the sender's own slip folds itself into a paper plane, flies off and lands on the thank-you with their made-up name. Under that, the quote types itself. All of it stays until the sender goes on with "See your copy". A tap next to the button shows all of it at once, but not the second tap of a double tap on "Yes, send it". It doesn't come up when nothing was saved, and the Back button never shows it again. With reduced motion on, all of it is there from the start.
34. Apart from the changed words, every page looks exactly as it did before phase 11. Pictures of both versions, with the same words in them, have to be identical.

**On the live site** (these can't be checked on localhost)

22. The link pasted into a Messenger chat shows the title, a line of text and the image.
23. 100 people send within the same minute, all from one network: every confession is saved once. This is done on a copy, never on the live site.
24. The timer in the database has opened the site at least twice, and each visit read `site_settings`.
25. The site opens only over https, its cookies are `Secure`, and HSTS is on. Failed logins are counted by each visitor's real IP address, not the host's.
26. On a real iPhone and a real Android phone, the whole flow works in Safari, in Chrome and inside Messenger.

## 16. What belongs to the project

- The whole site runs on localhost with `composer run dev`.
- `README.md` covers setting up on a new computer, environment variable names, creating Onin's login or changing its password, turning confessions off and on, deleting a confession, downloading the CSV, resuming a paused Supabase project and testing on a phone over Wi-Fi. `GO-LIVE.md` covers putting the site online and keeping it there.
- `PROGRESS.md` has what was done in every phase, and the result of each check.

## 17. The live site

The site has been online since 27 December 2026. Real people have sent real confessions there. Never run a test, a script or a migration against its database by hand.

- **Every push to `master` goes online by itself.** So run all tests first, and push only when Onin asks for it. Railway builds the site with [Railpack](https://github.com/railwayapp/railpack), runs the pre-deploy command `php artisan migrate --force`, and then starts the new version with [FrankenPHP](https://frankenphp.dev). `COMPOSER_NO_DEV=1` leaves out the packages that only the tests need. Don't add a `railway.json` or `railway.toml`. Railway [stopped reading them on 1 January 2027](https://docs.railway.com/config-as-code).
- The live site has a Supabase project of its own, in Singapore.
- It's on [Railway](https://docs.railway.com/pricing/free-plan), in Singapore. The first 30 days are a trial, until about 26 January 2027. After it, Onin switches to the Free plan: $5 of use every month, 512 MB and no card. The site then sleeps after about 10 minutes without visitors, and Railway chooses the region. If that's far from the database in Singapore, a page takes about 3 seconds instead of 0.1.
- Two files in the project are only for Railway, and both replace one of its own. `Caddyfile` has the settings of the web server. Railway's own would write every visitor's IP address and browser to the log. The same file allows at most 10 pages to be made at the same time, because each one needs a connection to the database, and Supabase starts with 15. `start-container.sh` starts the site. Railway's own does much more each time the site wakes up, so the first visitor would wait longer.
- The app has to trust the host's proxy, so it sees https and each visitor's real IP address. Without this, everyone shares one count of failed logins, so a stranger could keep Onin out. `TrustRailway` does this, and only on Railway. It takes https from `X-Forwarded-Proto` and the address from `X-Real-IP`, as [Railway says](https://docs.railway.com/networking/public-networking/specs-and-limits). The last address in `X-Forwarded-For` is the proxy's own. It believes nothing else, because the proxy passes on a port or a path that a visitor made up. Check 25 shows if it works.
- Keep its `APP_KEY`. With a new one, nobody can open what they sent anymore, and Onin is logged out.
- Railway's Free plan has no timer, so [Supabase's own](https://supabase.com/docs/guides/cron) opens the first page every six hours, and that page reads `site_settings`. It comes twice, two minutes apart, because the first visit can find the site asleep. On a host with a scheduler for Laravel, the app does this by itself (`routes/console.php`). Supabase says [a few requests a day is usually enough](https://supabase.com/kb/faqs/platform/free-project-pausing), with no guarantee.
- Daily backups come only with Supabase's paid plan, so on the free plan the CSV is Onin's backup.
