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
| Knowing who wrote it, to talk about it               | People expect a link like this one to be anonymous, and could write something they'd never sign.      | They read that you see their Google name and email before they log in, on Welcome and while they pick a name. A page lists everything you can see.                                                 |
| People can ask questions                             | The site has no replies.                                                                              | You see the sender's email address, so you can answer there. The login page and Welcome say that you may do that.                                                                             |
| Confess as many times as they want                   | One prankster could send thousands.                                                                   | No limit at all. If someone floods the site, a switch on the admin page stops new confessions at once.                                                                                        |
| All Android and all iOS phones                       | No website runs on every version ever made.                                                           | iOS 15 and Android 8 or newer. Google doesn't allow its login in the browsers inside Messenger, Facebook and Instagram, so there the login opens in Chrome or Safari.                         |
| Open anytime, with a "before 2026 ends" question     | The question is out of date on 1 January, and a free database goes to sleep when few people visit.    | The site has no closing date. From 1 January 2027 the question becomes "What do you want to say to ONIN?" by itself. Once the site is live, a small automatic check keeps the database awake. |
| 100 users                                            | It could be a limit or a target.                                                                      | At least 100 people at the same time, with no limit on the total.                                                                                                                             |
| Button on the left, animation on the right           | They don't fit side by side on a phone.                                                               | Side by side on wide screens. On phones the button comes first, with the animation under it.                                                                                                  |
| Dark and light mode                                  | It's listed only under the admin side.                                                                | Both the public pages and the admin page have it.                                                                                                                                             |

Your question "What you want to say ONIN before 2026 end" keeps its meaning on the writing page, with the grammar fixed for visitors. Welcome has your newer line, "Before 2026 ends, say what you never said."

## Design concepts

| Concept | Good | Bad |
| --- | --- | --- |
| **A message slip in two copies (chosen).** A printed slip like the ones at a mail counter, with boxes for a name, To, Date and Confession. The white copy goes to Onin in a red envelope, and the pink one stays with the sender. | It's how the site really works: a sent message can't be changed, and the sender keeps a copy. Every page shows the same slip. It's lines and text, so it's fast on old phones. | The lines and sizes have to be exact, or it doesn't look printed. |
| The last page of 2026. A wall calendar with big date numbers. People write on today's page, and sending tears it off. | It's about the year ending. | This was the first look. It looked like it came from an AI, so you replaced it on 26 December 2026. It doesn't come back. |
| Sealed letter. An envelope with a wax seal. | Everyone understands it. | It looks like a love letter, which doesn't suit displeasure or criticism. |
| New Year sky. Each confession rises as a lantern. | Pretty and festive. | Heavy for old phones, and it only works in dark mode. |

## Features

**From your idea, all included:** Welcome page with your question, any name people like, unlimited confessions, reading your own confessions, no edit or delete, admin table (Preferred Name, Confession, Date Confessed), light and dark mode, how-to animation beside the button, phone and computer layouts, open by link.

**Added, because the idea needs them:**

- A "Send this?" step, because nothing can be changed afterwards.
- A switch on the admin page that stops new confessions. With no sending limit, this is how you stop someone who floods the site.
- "Log out", for people who borrow a phone to write.
- A page that says what Onin can see, with a crisis hotline number.
- A link preview, so the link looks trustworthy in Messenger.
- A CSV download, so you always have your own copy.

**Added later, because you asked for it:** the name "Say It to Onin" with its logo, a Delete button for you in the admin table, the login with Google, a login page that comes before everything else, an eye button that shows you the Google account behind a name, and a Happy New Year pop-up with fireworks after sending. Pictures with a confession were in for a day, and then you took them out.

**Taken out with the Google login:** the private codes, "Have a code?" and "Hide from this device". The Google account does all of that now.

**Left out on purpose:** public wall, replies on the site, reactions, passwords for senders, voice messages, email alerts. None of them is needed for the first version.

## Tech stack

|                                | Laravel + JavaScript + Supabase (chosen)                                                   | Next.js + Supabase (the other good option)                                                   |
| ------------------------------ | ------------------------------------------------------------------------------------------ | -------------------------------------------------------------------------------------------- |
| Your request                   | Uses all three                                                                             | Uses JavaScript and Supabase, not Laravel                                                    |
| Oldest iPhone software         | iOS 15, so an iPhone 7 still works                                                         | [iOS 16.4](https://nextjs.org/docs/architecture/supported-browsers)                          |
| Hosting cost, once you go live | [Railway](https://docs.railway.com/pricing/free-plan): free, with $5 of use every month     | [Vercel Hobby](https://vercel.com/docs/plans/hobby): free for personal, non-commercial sites |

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
| Phase 8 | New look: the message slip on every page               | localhost                |
| Phase 9 | Ready for hosting: the code and the steps              | localhost                |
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

Use this copy as written. Every public screen has a header with the logo (it links to `/`), a "My confessions" link and the light/dark button. On phones the header keeps only the logo and the light/dark button, and the "My confessions" link sits under the main button on Welcome. My confessions has a back arrow at the right end of the heading's line. It leads to `/`.

**Login page** (`/`, for someone who isn't logged in)

- The link opens this page first. Someone who isn't logged in also gets it instead of Name, Write and Sent.
- Heading: "Log in to message Onin"
- Text: "Here you can tell Onin something honest: a thank-you, a question, a secret, even something that hurt."
- Under it: "When you send a message, Onin sees your Google name and email, and may contact you about it."
- Main button: "Continue with Google", in Google's own look (section 8). It leads through Google's login to Welcome.
- Beside this, or under it on a phone: the slip, still empty, with "Onin" and today's date in it. At its bottom, on the pink strip: "Your copy" and "My confessions".
- After "Log out", people come back to this page.
- Footer link: "What Onin can see"

**Welcome** (`/`, for someone who is logged in)

- Heading: "Before 2026 ends, say what you never said."
- Text: "A thank-you, a question, a secret, even something that hurt. You pick the name Onin calls you. Onin also sees your Google name and email, and may contact you about your message."
- Main button: "Message to Onin". It leads to Name.
- The how-to animation (section 9). In the line under it, "How to use" on the left and "Log out" on the right.
- Footer link: "What Onin can see"

**The Google button**, wherever it is

- Google doesn't allow its login in a browser inside another app. In Messenger, Facebook and Instagram, the page looks the same as everywhere, and "Continue with Google" opens the login in the phone's own browser: Chrome on Android, and Safari on an iPhone. Only if no browser has opened after 2.5 seconds, this appears under the button: "To log in, open this page in Chrome or Safari. Google doesn't let people log in inside this app. Use the app's menu to open the page there, or copy the link." with a "Copy link" button, which copies the link to the site.
- In any other app, that text takes the place of the button from the start, because such a link can end on an error page there.
- If Google sends someone back without a login: "Google didn't log you in. Try again, or use another Google account."
- If the site is open at another address than `APP_URL`, such as on a phone over Wi-Fi: "Google login works only at http://localhost:8000."

**Name** (`/name`)

- Label: "What should Onin call you?" Help: "Your preferred name. Anything works. Onin also sees your Google name and email." Button: "Continue to write your confession"
- People type the name into the first box of the slip, "Your preferred name". "To" and "Date" are filled in. There's no box "Confession" yet, so nobody tries to write in it. The button is the last row of the slip.
- If empty: "Type a name first. Anything works."
- Too long: "That's over 40 characters. Shorten it a little and try again."
- If this account has used a name before, fill it in.

**Write** (`/write`)

- Heading: "What do you want to say to ONIN before 2026 ends?" Help: "Make it an honest confession. Onin can't reply here."
- Six starters: Thought, Question, Opinion, Admiration, Displeasure, Criticism. Tapping one only changes the hint inside the empty box, for example "I've always wanted to ask you…" for Question. Write the other five in the same voice. The choice isn't saved.
- On the slip, the box "Your preferred name" has the name, with a "Change name" link. On phones there's no "To" here, and the date is a single line, so the text box starts on the first screen.
- On this page, the box for the text is called "Write your confession here". It grows as people type. Show "480 characters left" only for the last 500.
- Button, the last row of the slip: "Send to ONIN". Tapping it replaces that row with "Send this? You can't edit or delete it after." and two buttons, "Keep writing" and "Yes, send it".
- As soon as the confession is saved, a pop-up with fireworks says "Happy New Year!" and "Thank you for being part of my 2026." (section 9). Then Sent opens by itself.
- If empty: "Write something first."

**Sent** (`/sent`)

- Heading: "Sent to ONIN." Text: "As Secret Admirer, 28 Dec 2026, 9:14 PM."
- "To read it later, log in with the same Google account and open My confessions."
- A red envelope for Onin, and under it the sender's pink copy with the name, the date and the text. Right after sending, the white copy slides into the envelope, once. At the end of the pink copy: "Your copy" and "My confessions", which opens that page.
- Buttons: "Write another", which is the main button, and "My confessions". On phones they come after the copy.

**My confessions** (`/mine`)

- Under the heading: everything sent with this Google account, newest first, on pink copies as wide as the page. A copy has the name once, and under it each full text with its date, year and time. Where the name changes, the next copy starts. No edit, delete or share controls.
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

The site stays open. From 1 January 2027, Manila time, the headings on Welcome and Write both become "What do you want to say to ONIN?" Everything else stays the same.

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

1. Everyone logs in with their Google account to send or to read. The site isn't anonymous, and it says so in plain words before the login, on Welcome and on Name. Never add anything that lets someone believe that Onin doesn't know who they are.
2. Ask Google only for `openid`, `email` and `profile`. Keep the account's ID number (`sub`), its name and its email address, and nothing else that comes with them, such as the picture. The email must be one that Google has confirmed. Some accounts have no name, and that's fine.
3. The login is one encrypted `HttpOnly`, `SameSite=Lax` cookie in the visitor's browser, and the server stops accepting it after 30 days. It holds the ID number, the name, the email and the preferred name. Turn `Secure` on only when the page is served over https, or the cookie won't work on localhost. Until someone sends a confession, nothing about them is saved anywhere else.
4. A preferred name is only a label. Two people can use the same one, and neither can see the other's confessions.
5. Every confession is saved with the ID number, the name and the email of the account that sent it. Look up someone's own confessions by the ID number only. A name can be the same as someone else's, and an email address can change or move to another person.
6. Write tells the server which account it was opened with. If the browser is logged out by now, or logged in with another account, the server saves nothing. On a shared phone, one person's words must never go out under another person's name.
7. Never save an IP address, browser details, location or referrer in any table, session or log the app controls. The only exception is the scrambled, short-lived key that counts failed logins (section 11). Never write names, Google accounts, confessions or anything Google sends back to logs or error reports. Some hosts collect errors by themselves, with the visitor's IP address and browser, such as Laravel Cloud. So every error goes to the site's own log and nowhere else. A web server can log every visit in the same way, so on Railway it runs with the site's own settings (section 17).
8. No analytics, ad pixels, outside fonts or embeds.

## 6. Admin page

- `/admin/login` accepts one account. There's no registration and no public password reset. Onin creates the account, or changes its password, with `php artisan admin:create`, which asks for the email and password in the terminal and hides the password. It asks for the password twice, because nobody can see a typing mistake, and wants at least 12 characters. The new login replaces the old one and logs out every browser. Never put them in a prompt, the code or a log.
- The login page has the heading "Log in", the boxes "Email" and "Password", and the button "Log in". For a wrong login: "That email or password isn't right. Try again." After too many (section 11): "Too many failed logins. Wait 15 minutes and try again."
- "Log out" is in the red bar, where the other pages have "My confessions". It ends the login in every browser, not only in this one. The login is kept in the browser's cookies (section 13), so a copy of them would still work otherwise.
- `/admin` shows a table with exactly three columns: **Preferred Name**, **Confession** and **Date Confessed**. Newest first, 25 per page, with the total at the top. Times are in Manila time.
- Beside each name is an eye button. Tapping it shows the Google name and email address of the sender under the name, and tapping it again hides them. The email address is a link that starts a new email. The eye works without the script. A confession from before the Google login has no account, so it has no eye.
- Long confessions show three lines and a "Read all" link that opens the rest in place.
- Below 700 px, each row becomes a slip of its own.
- Each row has a button with a trash can beside the date. Tapping it asks "Delete this? You can't get it back." with "Yes, delete it", and the trash can becomes an "x" that cancels, so a double tap deletes nothing. Screen readers call the two "Delete" and "Cancel". Opening another one closes it. A deleted confession is gone for good, from the CSV and from the sender's My confessions too, and Onin stays at the same place in the table. There's no edit or hide, and no way to delete more than one at a time.
- Above the table: "Senders pick their own names. Tap the eye to see the Google account."
- An "Accept new confessions" switch that works on the next request, without a redeploy. It shows "Accept new confessions: ON" with a "Turn off" button, or "OFF" with "Turn on".
- "Download CSV" with every confession, newest first, in the columns Preferred Name, Google Name, Google Email, Confession and Date Confessed. Write dates like `2026-12-28, 21:14`. They sort correctly, and without the comma Excel shows "########" until the column is made wider. Save the file as UTF-8 with a BOM, so ñ and emoji open correctly in Excel. Put an apostrophe before any cell that starts with `=`, `+`, `-`, `@` or a tab, so a message can't run as a formula.
- When empty: "No confessions yet. Share your link to get the first one." with a "Copy link" button.
- Light and dark mode, with the same button as the public pages.

## 7. Wireframes

These show the layout and the order of things, as the site looks on 28 December 2026. Section 8 has the colors and sizes.

- The top row is the red bar. "Say It [Onin]" stands for the logo, "G" for Google's sign, "->" for the arrow, "<-" for the back arrow, and "[Moon]", "[Eye]", "[Bin]" and "||" for icons.
- A double line is the box to fill in now. "(gray)" is a box that waits, and "(pink)" is the sender's copy.
- Words between dashes are crossed out. "..." shortens a text from section 4. The captions of the animation are shortened too, and section 9 has the real ones. The pop-up after sending is in section 9 too.

### Phone: Login page and Welcome

```text
┌────────────────────────────────────────┐  ┌────────────────────────────────────────┐
│ Say It [Onin]                   [Moon] │  │ Say It [Onin]                   [Moon] │
├────────────────────────────────────────┤  ├────────────────────────────────────────┤
│ Log in to                              │  │ Before 2026                            │
│ message Onin                           │  │ ends, say what                         │
│                                        │  │ you never said.                        │
│ Here you can tell Onin something       │  │                                        │
│ honest: a thank-you, a question...     │  │ A thank-you, a question, a secret,     │
│                                        │  │ even something that hurt. You pick...  │
│ When you send a message, Onin sees     │  │                                        │
│ your Google name and email, and...     │  │ [ Message to Onin                 -> ] │
│                                        │  │ My confessions                         │
│ [       G  Continue with Google      ] │  │                                        │
│                                        │  │ ┌────────────────────────────────────┐ │
│ ┌────────────────────────────────────┐ │  │ │ Your preferred name                │ │
│ │ Your preferred name         (gray) │ │  │ │ Friend                             │ │
│ │                                    │ │  │ ├─────────────────┬──────────────────┤ │
│ ├─────────────────┬──────────────────┤ │  │ │ To              │ Date             │ │
│ │ To              │ Date             │ │  │ │ Onin            │ 28 Dec 2026      │ │
│ │ Onin            │ 28 Dec 2026      │ │  │ ╔═════════════════╧══════════════════╗ │
│ ├─────────────────┴──────────────────┤ │  │ ║ Write your confession here         ║ │
│ │ Confession                  (gray) │ │  │ ║ Salamat, Onin. You helped          ║ │
│ │                                    │ │  │ ║ me more than you know.             ║ │
│ │                                    │ │  │ ╚═════════╤══════════╤══════════╤════╝ │
│ ├────────────────────────────────────┤ │  │ │ 1 Name  │ 2 Write  │ 3 Read   │ || │ │
│ │ Your copy           My confessions │ │  │ ├─────────┴──────────┴──────────┴────┤ │
│ └────────────────────────────────────┘ │  │ │ Your copy           My confessions │ │
│                                        │  │ └────────────────────────────────────┘ │
├────────────────────────────────────────┤  │ How to use                     Log out │
│ What Onin can see       Say It to Onin │  │                                        │
└────────────────────────────────────────┘  ├────────────────────────────────────────┤
                                            │ What Onin can see       Say It to Onin │
                                            └────────────────────────────────────────┘
```

### Phone: The Google button inside another app

```text
Messenger, Facebook or Instagram,           Any other app
only if no browser has opened
┌────────────────────────────────────────┐  ┌────────────────────────────────────────┐
│ [       G  Continue with Google      ] │  │ To log in, open this page in Chrome or │
│                                        │  │ Safari.                                │
│ To log in, open this page in Chrome or │  │ Google doesn't let people log in       │
│ Safari.                                │  │ inside this app. Use the app's...      │
│ Google doesn't let people log in       │  │                                        │
│ inside this app. Use the app's...      │  │ [             Copy link              ] │
│                                        │  └────────────────────────────────────────┘
│ [             Copy link              ] │
└────────────────────────────────────────┘
```

### Phone: Name and Write

```text
┌────────────────────────────────────────┐  ┌────────────────────────────────────────┐
│ Say It [Onin]                   [Moon] │  │ Say It [Onin]                   [Moon] │
├────────────────────────────────────────┤  ├────────────────────────────────────────┤
│ What should                            │  │ What do you want to say to             │
│ Onin call you?                         │  │ ONIN before 2026 ends?                 │
│                                        │  │                                        │
│ Your preferred name. Anything works.   │  │ Make it an honest confession. Onin     │
│ Onin also sees your Google name and... │  │ can't reply here.                      │
│                                        │  │                                        │
│ ╔════════════════════════════════════╗ │  │ ┌────────────┬────────────┬──────────┐ │
│ ║ Your preferred name                ║ │  │ │  Thought   │  Question  │ Opinion  │ │
│ ║ Secret Admirer                     ║ │  │ ├────────────┼────────────┼──────────┤ │
│ ╚═════════════════╤══════════════════╝ │  │ │ Admiration │Displeasure │Criticism │ │
│ │ To              │ Date             │ │  │ └────────────┴────────────┴──────────┘ │
│ │ Onin            │ 28 Dec 2026      │ │  │                                        │
│ ├─────────────────┴──────────────────┤ │  │ ┌────────────────────────────────────┐ │
│ │ Continue to write your          -> │ │  │ │ Your preferred name    Change name │ │
│ │ confession                         │ │  │ │ Secret Admirer                     │ │
│ └────────────────────────────────────┘ │  │ ├────────────────────────────────────┤ │
│                                        │  │ │ Date                   28 Dec 2026 │ │
├────────────────────────────────────────┤  │ ╔════════════════════════════════════╗ │
│ What Onin can see       Say It to Onin │  │ ║ Write your confession here         ║ │
└────────────────────────────────────────┘  │ ║                                    ║ │
                                            │ ║                                    ║ │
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
│ As Secret Admirer, 28 Dec 2026,        │  │ ┌────────────────────────────────────┐ │
│ 9:14 PM.                               │  │ │ Your preferred name         (pink) │ │
│                                        │  │ │ Secret Admirer                     │ │
│ To read it later, log in with the      │  │ ├────────────────────────────────────┤ │
│ same Google account and open...        │  │ │ 28 Dec 2026, 9:14 PM               │ │
│                                        │  │ │ Salamat, Onin. You helped          │ │
│ ┌────────────────────────────────────┐ │  │ │ me more than you know.             │ │
│ │\                                  /│ │  │ ├────────────────────────────────────┤ │
│ │    \                          /    │ │  │ │ 26 Dec 2026, 11:02 PM              │ │
│ │        \                  /        │ │  │ │ Do you still remember the          │ │
│ │            \          /            │ │  │ │ jeepney we missed after            │ │
│ │                \  /                │ │  │ │ finals?                            │ │
│ │                Onin                │ │  │ └────────────────────────────────────┘ │
│ └────────────────────────────────────┘ │  │                                        │
│                                        │  │ ┌────────────────────────────────────┐ │
│ ┌────────────────────────────────────┐ │  │ │ Your preferred name         (pink) │ │
│ │ Your preferred name         (pink) │ │  │ │ Seatmate                           │ │
│ │ Secret Admirer                     │ │  │ ├────────────────────────────────────┤ │
│ ├─────────────────┬──────────────────┤ │  │ │ 25 Dec 2026, 8:52 PM               │ │
│ │ To              │ Date             │ │  │ │ It bothered me when you            │ │
│ │ Onin            │ 28 Dec 2026      │ │  │ │ stopped replying.                  │ │
│ ├─────────────────┴──────────────────┤ │  │ └────────────────────────────────────┘ │
│ │ Confession                         │ │  └────────────────────────────────────────┘
│ │ Salamat, Onin. You helped          │ │
│ │ me more than you know.             │ │
│ ├────────────────────────────────────┤ │
│ │ Your copy           My confessions │ │
│ └────────────────────────────────────┘ │
│                                        │
│ [ Write another                   -> ] │
│ [ My confessions                     ] │
└────────────────────────────────────────┘
```

### Phone: Admin and What Onin can see

```text
┌────────────────────────────────────────┐  ┌────────────────────────────────────────┐
│ Say It [Onin]          Log out  [Moon] │  │ Say It [Onin]                   [Moon] │
├────────────────────────────────────────┤  ├────────────────────────────────────────┤
│ Confessions: 128                       │  │ What Onin can see                      │
│                                        │  │                                        │
│ Senders pick their own names. Tap the  │  │ ┌──────────────────┬─────────────────┐ │
│ eye to see the Google account.         │  │ │ What Onin sees   │ Never asked for │ │
│                                        │  │ ├──────────────────┼─────────────────┤ │
│ Accept new confessions: ON [Turn off]  │  │ │ Preferred Name   │ -Phone number-  │ │
│                                        │  │ ├──────────────────┼─────────────────┤ │
│ [ Download CSV                       ] │  │ │ Google account   │ -Location-      │ │
│                                        │  │ ├──────────────────┼─────────────────┤ │
│ ┌────────────────────────────────────┐ │  │ │ Confession       │ -Contacts-      │ │
│ │ Secret Admirer               [Eye] │ │  │ ├──────────────────┼─────────────────┤ │
│ │ Maria Santos                       │ │  │ │ Date Confessed   │ -Files-         │ │
│ │ maria@gmail.com                    │ │  │ └──────────────────┴─────────────────┘ │
│ ├────────────────────────────────────┤ │  │                                        │
│ │ Salamat, Onin. You helped          │ │  │ Onin can see your Google name and      │
│ │ me more than you know.             │ │  │ email address, the name you picked...  │
│ │                                    │ │  │                                        │
│ │ 28 Dec 2026, 9:14 PM         [Bin] │ │  │ The site never gets your Google        │
│ └────────────────────────────────────┘ │  │ password, and it can't read...         │
│                                        │  │                                        │
│ ┌────────────────────────────────────┐ │  │ After you send a confession, you       │
│ │ Seatmate                     [Eye] │ │  │ can't edit or delete it...             │
│ ├────────────────────────────────────┤ │  │                                        │
│ │ It bothered me when you            │ │  │ If you're in crisis or thinking about  │
│ │ stopped replying. I thought        │ │  │ hurting yourself, please call the...   │
│ │ I did something wrong ...          │ │  │ 1553 (toll-free from landlines),       │
│ │ Read all                           │ │  │ 0919-057-1553 (Smart/TNT) or           │
│ │                                    │ │  │ 0917-899-8727 (Globe/TM).              │
│ │ 25 Dec 2026, 8:52 PM         [Bin] │ │  │ In an emergency, call 911.             │
│ └────────────────────────────────────┘ │  └────────────────────────────────────────┘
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
│  Before 2026                         ┌─────────────────────┬──────┬─────────────┐  │
│  ends, say                           │ Your preferred name │ To   │ Date        │  │
│  what you                            │ Friend              │ Onin │ 28 Dec 2026 │  │
│  never said.                         ╔═════════════════════╧══════╧═════════════╗  │
│                                      ║ Write your confession here               ║  │
│  A thank-you, a question, a secret,  ║ Salamat, Onin. You helped me more        ║  │
│  even something that hurt. You pick  ║ than you know.                           ║  │
│  the name Onin calls you. Onin also  ╚═══════════╤════════════╤════════════╤════╝  │
│  sees your Google name and email,    │ 1 Name    │ 2 Write    │ 3 Read     │ || │  │
│  and may contact you about your      ├───────────┴────────────┴────────────┴────┤  │
│  message.                            │ Your copy                 My confessions │  │
│                                      └──────────────────────────────────────────┘  │
│  [ Message to Onin -> ]              How to use                           Log out  │
│                                                                                    │
├────────────────────────────────────────────────────────────────────────────────────┤
│  What Onin can see                                                 Say It to Onin  │
└────────────────────────────────────────────────────────────────────────────────────┘
```

### Computer: Write

The login page, Name, What Onin can see, the error pages and Onin's login have the same two sides: the heading on the left, and the slip or the table on the right. On Write, "Your preferred name", "To" and "Date" share one row from about 1,190 px.

```text
┌────────────────────────────────────────────────────────────────────────────────────┐
│  Say It [Onin]                                            My confessions   [Moon]  │
├────────────────────────────────────────────────────────────────────────────────────┤
│                                                                                    │
│  What do you want                       ┌───────────────────────────────────────┐  │
│  to say to ONIN                         │ Your preferred name       Change name │  │
│  before 2026 ends?                      │ Secret Admirer                        │  │
│                                         ├───────────────────┬───────────────────┤  │
│  Make it an honest confession. Onin     │ To                │ Date              │  │
│  can't reply here.                      │ Onin              │ 28 Dec 2026       │  │
│                                         ╔═══════════════════╧═══════════════════╗  │
│                                         ║ Write your confession here            ║  │
│  ┌──────────┬────────────┬──────────┐   ║                                       ║  │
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
│  As Secret Admirer, 28 Dec 2026,     │     \                              /     │  │
│  9:14 PM.                            │          \                    /          │  │
│                                      │               \          /               │  │
│  To read it later, log in with the   │                    \/                    │  │
│  same Google account and open        │                   Onin                   │  │
│  My confessions.                     └──────────────────────────────────────────┘  │
│                                                                                    │
│  [Write another ->] [My confessions] ┌─────────────────────┬──────┬─────────────┐  │
│                                      │ Your preferred name │ To   │ Date        │  │
│                                      │ Secret Admirer      │ Onin │ 28 Dec 2026 │  │
│                                      ├─────────────────────┴──────┴─────────────┤  │
│                                      │ Confession                        (pink) │  │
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
│  │ Your preferred name     Secret Admirer                                (pink) │  │
│  ├──────────────────────────────────────────────────────────────────────────────┤  │
│  │ 28 Dec 2026, 9:14 PM    Salamat, Onin. You helped me more than you know.     │  │
│  ├──────────────────────────────────────────────────────────────────────────────┤  │
│  │ 26 Dec 2026, 11:02 PM   Do you still remember the jeepney we missed after    │  │
│  │                         finals?                                              │  │
│  └──────────────────────────────────────────────────────────────────────────────┘  │
│                                                                                    │
│  ┌──────────────────────────────────────────────────────────────────────────────┐  │
│  │ Your preferred name     Seatmate                                      (pink) │  │
│  ├──────────────────────────────────────────────────────────────────────────────┤  │
│  │ 25 Dec 2026, 8:52 PM    It bothered me when you stopped replying.            │  │
│  └──────────────────────────────────────────────────────────────────────────────┘  │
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
│  Preferred Name       │ Confession                         │ Date Confessed        │
│  ─────────────────────┼────────────────────────────────────┼─────────────────────  │
│  Secret Admirer [Eye] │ Salamat, Onin. You helped me more  │ 28 Dec 2026    [Bin]  │
│  Maria Santos         │ than you know.                     │ 9:14 PM               │
│  maria@gmail.com      │                                    │                       │
│  ─────────────────────┼────────────────────────────────────┼─────────────────────  │
│  Seatmate       [Eye] │ It bothered me when you stopped    │ 25 Dec 2026    [Bin]  │
│                       │ replying. I thought I did          │ 8:52 PM               │
│                       │ something wrong. I still ...       │                       │
│                       │ Read all                           │                       │
│  ─────────────────────┴────────────────────────────────────┴─────────────────────  │
│  Page 1 of 6                                                        Newer   Older  │
└────────────────────────────────────────────────────────────────────────────────────┘
```

## 8. Visual design

**Concept: one message slip, two copies.** The site is a printed message slip, like the ones people fill in at a mail counter. It has black-lined boxes for "Your preferred name", "To", "Date" and "Confession", under a solid red bar. The white copy goes to Onin in a red envelope. The pink copy stays with the sender. The site works the same way: nobody can change a sent message, and senders can read their copy later. Every page shows the same slip at another moment:

| Page                 | The slip                                                                       |
| -------------------- | ------------------------------------------------------------------------------ |
| Login page           | It waits. "To" and "Date" are filled in.                                       |
| Welcome              | It fills itself in (section 9).                                                |
| Name                 | The box for the name is open. There's no "Confession" yet.                     |
| Write                | The name is filled in, and "Confession" is open.                               |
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
| copy        | `#FDE4E7` | `#3A1C21` | The sender's pink copy, and nothing else            |
| ink         | `#141414` | `#F4F4F2` | Text, the open box, small buttons                   |
| soft        | `#4D4D4D` | `#BDBDBA` | Labels of the boxes, less important text            |
| rule        | `#141414` | `#8C8C89` | Lines around boxes, inputs and buttons              |
| thin        | `#B4B8B6` | `#4B4B49` | Lines between the rows of a table                   |
| red         | `#CF1020` | `#CF1020` | Red bar, main button, envelope                      |
| red-touched | `#B00C1A` | `#B00C1A` | The main button when touched, or while it sends     |
| on-red      | `#FFFFFF` | `#FFFFFF` | Text on red                                         |
| error       | `#B50D1B` | `#FF8F8F` | Text of an error, always with its icon              |
| sky         | `#131313` | `#131313` | Behind the fireworks, in the pop-up after sending   |

- Red means "send" or "next". The only other red is the line through the words under "Never asked for", and the pop-up after sending. So "Turn off", "Yes, delete it" and "Copy link" are black.
- Dark mode is plain black, not blue. The red bar is the same in both.
- Every text color passes WCAG AA (4.5:1) on page, fill and copy, and white on red has 5.6:1. Lines around inputs have at least 3:1. Check again if you change one.
- `theme-color` is the red, so the top of the phone's browser matches the bar.

**Type**

- **Archivo** is for everything the site says. It's self-hosted from `@fontsource-variable/archivo`, the Latin file with the width axis. Headings: weight 800, `font-stretch: 94%`, letter spacing `-0.022em`, line height 1. On the login page and Welcome `clamp(2.6rem, 5.5vw, 4.6rem)`, on the other pages `clamp(2.1rem, 4.4vw, 3.7rem)`. The long question on Write is smaller on phones, so it has two lines from 360 px. "Happy New Year!" in the pop-up looks like a heading too, up to 78 px, on red.
- **Courier Prime** is for everything people type or receive: names, confessions, dates and Google accounts. It's self-hosted from `@fontsource/courier-prime`, weight 400, the Latin file. In the boxes it's 21 px, and the name on Name and My confessions is 26 px.
- Text is 18 px with 1.55 line height, and 17 px on phones. The labels of the boxes are 15 px, weight 600, in the soft color. Nothing is smaller than 15 px, and no input is smaller than 16 px, so iPhones don't zoom in.

**Boxes and layout**

- Square corners. A 2 px line around a slip, 1 px lines inside it, and a line of 2 px above its last row.
- The open box has a 4 px ink line inside it. It gets thicker while someone types. A box that waits has the fill color.
- The page is 1,160 px wide. From 900 px up: the heading on the left (5 parts), a gap of 72 px and the slip on the right (6 parts), both starting at the same height. Below that: the heading and then the slip, with 16 px at both sides. On My confessions, the copies are under the heading on every screen. From about 660 px, the name and the dates on them are beside their texts, like in a table.
- On a phone of 360 × 640 px, people see these without scrolling: "Continue with Google" (inside another app also at 560 px, because the app has bars of its own), "Message to Onin", "Continue to write your confession" on Name, and the start of the text box on Write. That's why Write hides "To" there and keeps the date on a single line.

**Buttons**

- **Main button:** red and 60 px high, with the words on the left and an arrow on the right. One per page. On Name, Write and Onin's login it's the last row of the slip, from edge to edge.
- **Second button:** a 2 px outline. "Copy link" is one when it's under "Continue with Google". **Small buttons,** such as "Copy link" and "Turn off": ink. The trash can and the back arrow are squares of 44 px with an outline, like the light/dark button. Everything else is a link with a line under it.
- Buttons that belong together share their lines, like the boxes of a slip.
- A mouse makes the red darker. The focus is an ink line of 3 px, 3 px away from the button, and white on red. While it sends, the button says "Sending…", keeps its place and can't be pressed twice.
- **"Continue with Google":** the main button where someone still has to log in. It follows [Google's own rules](https://developers.google.com/identity/branding-guidelines), which have a dark and a light version. Each page gets the one that stands out on it: `#131314` with a `#8E918F` border and `#E3E3E3` text on light pages, white with `#747775` and `#1F1F1F` on dark ones, and Google's colored G in front of the text. The G in `public/google-g.webp` comes from Google's own files. Never recolor or redraw it.

**The rest**

- **Theme:** follow the phone's light or dark setting on the first visit, then remember the visitor's choice. Store the choice in a cookie, so the server sends the right theme and nothing flashes.
- **Logo:** `public/logo/logo.svg`, "Say It" and an envelope with "Onin" on it. An arrow goes from the "t" into the envelope. It has white letters and sits only on the red bar, 36 px high, and 30 px on phones. The icons and the link preview are in the same folder. The originals, still with their first arrow, are in `design/logo/`. Never redraw any of them, unless Onin asks.
- **Arrow:** one line with round ends and an open head, like in the picture that Onin sent on 27 December 2026. Every main button has it, and the back arrow is the same one, turned around. The logo, the icons and the link preview have it too. In the browser tab the line is thicker, so it stays sharp at 16 px.
- **Icons:** besides the arrow, only a sun and a moon for light and dark, the signs for Pause and Play on the animation, an eye and a crossed-out eye for showing and hiding a Google account on Onin's page, a trash can and an "x" for deleting there, and a square with a "!" for an error. There's a single light/dark button. It shows a moon on a light page and a sun on a dark one, and tapping it switches to the other. Draw the icons as SVG, all with lines of 2.4 px and square ends, and give each button its name for screen readers: "Light", "Dark", "Pause", "Play", "Google account", "Delete" or "Cancel". The back arrow is called "Back".
- **Motion:** only the three moments in section 9.
- **High contrast mode in Windows:** the bar and the envelope keep their colors, or the white logo would be gone.

**Never bring back**

Onin replaced the first look on 26 December 2026, because it looked like it came from an AI. So none of this belongs on the site:

- the calendar sheet, with its binding strip, dashed tear line, big date number and tear-off effect;
- a navy or gray-green background, and a coral button;
- narrow, heavy headings, and small capital labels above a heading;
- centered buttons under text that starts on the left;
- shadows, gradients, glows, blur, glass effects, rounded corners and confetti. Fireworks belong only in the pop-up after sending, which Onin asked for on 27 December 2026, and there they're flat lines (section 9);
- emoji as icons, stock illustrations, and small boxes floating on an empty page;
- decoration that only plays "old post office", such as stamps, barcodes, form numbers or torn paper. Every line and word on the slip has a job.

`design/BRIEF.md` is the brief for this look, and `design/target/` has its pictures. Some of their words are from before the Google login. Where they differ from this file, this file decides. `DESIGN.md` is a short version of sections 7 to 9 for design tools. Whoever changes the look here changes it there too.

## 9. Animations

Three moments move, and nothing else does. All of them use only `transform` and `opacity`, and show their end right away when reduced motion is on. Every page can be read before any script runs.

### How-to animation on Welcome

It sits to the right of the heading on wide screens, and under the main button on phones. It shows a new visitor what comes next, in 13 seconds, and then loops. This is how it looks on a phone:

```text
1 Pick a name                   2 Write it                      3 Read it later
╔════════════════════════════╗  ┌────────────────────────────┐  ┌────────────────────────────┐
║ Your preferred name        ║  │ Your preferred name        │  │ Your preferred name        │
║ Frie                       ║  │ Friend                     │  │ Friend              (pink) │
╚═════════╤══════════════════╝  ├─────────┬──────────────────┤  ├─────────┬──────────────────┤
│ To      │ Date             │  │ To      │ Date             │  │ To      │ Date             │
│ Onin    │ 28 Dec 2026      │  │ Onin    │ 28 Dec 2026      │  │ Onin    │ 28 Dec 2026      │
├─────────┴──────────────────┤  ╔═════════╧══════════════════╗  ├─────────┴──────────────────┤
│ Write your confession here │  ║ Write your confession here ║  │ Write your confession here │
│                     (gray) │  ║ Salamat, Onin. You helped  ║  │ Salamat, Onin. You helped  │
│                            │  ║ me mo                      ║  │ me more than you know.     │
└────────────────────────────┘  ╚════════════════════════════╝  └────────────────────────────┘
```

| Time          | Caption         | What happens                                                                                                                                                                             |
| ------------- | --------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 0 to 3.5 s    | 1 Pick a name   | The box "Your preferred name" is open, and "Friend" types itself into it.                                                                                                                |
| 3.5 to 8.5 s  | 2 Write it      | The box "Write your confession here" is open, and "Salamat, Onin. You helped me more than you know." types itself. After 7 s a red envelope comes up, and the white copy slides into it. |
| 8.5 to 13 s   | 3 Read it later | The envelope leaves to the right, to Onin. The pink copy that was under it stays, and the box "Your copy … My confessions" is open. Then it starts again.                                |

- The three captions are a row under the slip, and the current one is black. At the end of that row is the Pause/Play button. Under it is the pink strip with "Your copy" and "My confessions". It's there all the time, and in this picture it isn't a link. Below the slip, in small text: "How to use", with "Log out" at the other end of the line.
- Build it from the site's own slip, HTML and CSS, so it follows the theme and loads fast. No video, GIF or Lottie file, and no blinking cursor.
- Show today's Manila date on the slip.
- The box for the text is called "Write your confession here" in all three steps, like the one on Write. Onin wanted it so on 27 December 2026.
- Nothing around it moves while it plays. Every picture is as tall as the tallest one, and letters that are still to come keep their place.
- Play it only while at least half of it is on screen. When it's taller than the screen, as with very large text on a phone, play it while it fills at least half of the screen.
- When reduced motion is on, show the three steps as still pictures under each other, each with its caption.
- Hide the pictures from screen readers and give them the three steps as a short text list, named "How it works".
- The main button works from the first moment and never waits for the animation.
- It stays on Welcome while new confessions are turned off.

### Happy New Year, right after "Yes, send it"

As soon as the server has saved the confession, a pop-up fills the screen. After it, Sent opens by itself. It's the same in light and dark mode. On wide screens, "Happy New Year!" is on one line.

```text
┌────────────────────────────────────────┐
│      \ | /                    \|/      │
│     -- + --                  --+--     │
│      / | \                    /|\      │
│                                        │
│ ┌────────────────────────────────────┐ │
│ │ Happy                        (red) │ │
│ │ New Year!                          │ │
│ ├────────────────────────────────────┤ │
│ │ Thank you for being part           │ │
│ │ of my 2026.                        │ │
│ └────────────────────────────────────┘ │
│                                        │
│      \|/                     \ | /     │
│     --+--                   -- + --    │
│      /|\                     / | \     │
└────────────────────────────────────────┘
```

| Time         | What happens                                                                                                             |
| ------------ | ------------------------------------------------------------------------------------------------------------------------ |
| 0 s          | Night comes over the page, and the red box "Happy New Year!" pops up.                                                    |
| 0.6 to 2.6 s | Rockets rise, and four fireworks open, one after another. After 1.5 s the note comes out from under the red box.         |
| 2.6 to 4.8 s | The finale: five more fireworks open, and the first three once more. Then everything stands still until Sent is there.   |

- The note is black on white, in Courier Prime, like a note that Onin typed: "Thank you for being part of my 2026."
- The fireworks are flat lines in red and white, drawn as SVG with the code of the page. They have no glow, no picture and no sound. Each one fills only a small part of the screen and goes out at most once, so nothing flashes.
- A tap, or Escape, Enter or Space, ends it and opens Sent. That doesn't work in the first 0.4 seconds, or a double tap on "Yes, send it" would skip it.
- It opens only when the confession is saved, so nothing can be lost by closing it. After "Not sent" or any other message, it doesn't open.
- It's a dialog for screen readers, which read out both texts. The keyboard stays in it.
- The Back button never shows it again. Without the script, Sent opens right away.
- With reduced motion on, all of it is there at once and stands still for the same time.

### On Sent

When Sent opens for the first time, the white copy slides down into the red envelope while the front of the envelope comes up over it. It takes 600 ms, starts a moment after the page is there, and plays once. The pink copy under the envelope is there from the start and doesn't move. When someone opens Sent again, the envelope is closed already.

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

The trigger can't stop a command that deletes the tables themselves. So the live site refuses `php artisan migrate:fresh` and `php artisan db:wipe`, which delete every confession, and `migrate:refresh`, `migrate:reset` and `migrate:rollback`, which undo migrations. They run only where `APP_ENV` is `local` or `testing`. `php artisan migrate` deletes nothing and works everywhere, because every deployment needs it.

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
- On the live site, send everyone who comes over http to the same page over https, but only when the host's proxy says that they came over http. Otherwise a page could go round in circles.
- Keep the headers of every answer under 4 KB, also after the login of someone with a long name. Many servers answer with an error above that. So the session keeps no address with a query string, and there's no `XSRF-TOKEN` cookie.
- Send `X-Robots-Tag: noindex` on every page, so people reach the site only by link. Don't block crawlers in `robots.txt`, or Messenger can't load the link preview.
- Keep secrets only in `.env` on localhost, and in the host's settings once the site is live. Commit an `.env.example` with names and no values.

## 12. Devices, speed and accessibility

- Support iOS 15 and newer (Safari), Android 8 and newer (Chrome 100 or later, Samsung Internet), and current desktop Chrome, Edge, Firefox and Safari. Every page also opens in the browsers inside Messenger, Facebook and Instagram, but Google [refuses its login there](https://support.google.com/accounts/answer/16668185?hl=en), so there the login opens in the phone's own browser (section 4). On Android that's a link in [the form for Chrome](https://developer.chrome.com/docs/android/intents). Apple has nothing official, so for iPhones it's a link that [others have tested](https://github.com/shalanah/inapp-debugger). It can stop working one day, and that's why the text for that case has to stay.
- Work from 320 px to 1440 px wide. The side-by-side Welcome layout starts at 900 px.
- On phones, keep Send to ONIN reachable while the keyboard is open, respect the notch with `env(safe-area-inset-*)`, make tap targets at least 44 px, and give every `dvh` or `svh` height a `vh` fallback.
- Onin tests from his phone over plain http on his Wi-Fi, so don't depend on browser features that need https. The "Copy link" buttons need a fallback for this. Google's login doesn't work there: Google accepts plain http only for `localhost`, and [no IP addresses](https://support.google.com/cloud/answer/15549257?hl=en).
- Handle at least 100 people at the same time once the site is live. There's no cap on people or confessions.
- Keep the first load under 250 KB, font included, with a Lighthouse mobile performance score of 90 or more.
- Meet WCAG 2.2 AA: real labels, visible focus, errors announced to screen readers, everything usable by keyboard.
- Add a link preview: Open Graph title, description and a 1200 × 630 image, `public/logo/link-preview.png`. The title is the site name, and the description is the heading from Welcome.

## 13. Tech stack

Check the current docs before installing or configuring anything.

- Laravel 13 on PHP 8.5 or newer, Blade pages, and plain JavaScript modules built with Vite. The site runs locally with `composer run dev`.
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
4. **Design.** Light and dark mode on every screen, the link preview image, and the first look, which phase 8 replaced.
5. **How-to animation.** Section 9.
6. **Final checks.** Checks 1 to 21, 27 and 28 on a built version, a review against this spec in each of the four roles from section 1, fixes, and the README.
7. **Google login.** Sections 5, 6 and 11: everyone logs in with Google, every confession says which account it came from, and Onin sees it with the eye button. Nothing anonymous stays, in the design, the texts or the code. Then all checks again, with 29 and 30. The login page came after this phase, with check 31.
8. **New look.** The printed message slip from sections 7 to 9 on every page, in the three stages of `design/BRIEF.md`. The site works as before. Check 32 came with it. After it, Onin asked for shorter pages, a back arrow and the Happy New Year pop-up, with check 33.
9. **Ready for hosting.** Everything in section 17 that only needs code, a rehearsal on a copy that runs the way Laravel Cloud runs it, and `GO-LIVE.md` with Onin's steps.
10. **Railway.** Onin chose it as the host, because it's free. What section 17 says about its proxy, its web server and the timer in the database, a second rehearsal with Railway's own steps, and `GO-LIVE.md` for Railway.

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
10. One browser sends 100 confessions in a row. Every one is saved, with no warning. The only wait is the pop-up after each one, and a tap ends it.
11. With the clock set to 2 January 2027, the headings no longer mention 2026, and sending still works.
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
28. The trash can on `/admin` asks first. "Yes, delete it" removes only that confession, with its pictures, from the table, the CSV and the sender's list. Signed out, the same request does nothing.
29. Nobody gets to Welcome, Name, Write or Sent without Google's login. A login that is cancelled, forged, or without a confirmed email logs nobody in. In Messenger, Facebook and Instagram, "Continue with Google" leads to the login in the phone's own browser. If none opens, and in any other app, the site says how to open it in Chrome or Safari. Someone who was logged out while writing, or whose browser now has another account, keeps their text, and nothing is saved until they log in again.
30. The eye on `/admin` shows the Google name and email of that confession and hides them again, also without the script. A confession from before the Google login has no eye.
31. The link opens the login page, which says that Onin sees the Google name and email. After Google's login, Welcome opens with "Message to Onin". Someone who is still logged in gets Welcome right away. With the switch off, people can still log in to read what they sent.
32. On a 360 × 640 phone screen, people find the main button of the login page, Welcome and Name without scrolling, and the start of the text box on Write. Right after sending, the white copy slides into the envelope once, and the pink copy stays. With reduced motion on, the envelope is closed right away. Nothing from the list "Never bring back" in section 8 is on any page.
33. Once a confession is saved, "Happy New Year!" comes up with fireworks and the thank-you, and then Sent opens by itself. A tap or a key ends it sooner, but not the second tap of a double tap on "Yes, send it". It doesn't come up when nothing was saved, and the Back button never shows it again. With reduced motion on, it stands still. The back arrow on My confessions leads to Welcome, and "Log out" is on Welcome.

**After going live** (these can't be checked on localhost)

22. The link pasted into a Messenger chat shows the title, a line of text and the image.
23. 100 people send within the same minute, all from one network: every confession is saved once.
24. The timer in the database has opened the site at least twice, and each visit read `site_settings`.
25. The site opens only over https, its cookies are `Secure`, and HSTS is on. Failed logins are counted by each visitor's real IP address, not the host's.
26. On a real iPhone and a real Android phone, the whole flow works in Safari and in Chrome, with Google's real login. Opened from a chat in Messenger, Facebook or Instagram, "Continue with Google" opens the login in Chrome or Safari.

## 16. When the phases are done

- The whole site runs on localhost with `composer run dev`.
- A README covers setting up on a new computer, environment variable names, setting up Google's login, creating Onin's login or changing its password, turning confessions off and on, deleting a confession, downloading the CSV, resuming a paused Supabase project and testing on a phone over Wi-Fi. `GO-LIVE.md` covers putting the site online.
- A table marks checks 1 to 21 and 27 to 33 as passed, failed or not tested, with the evidence for each. Checks 22 to 26 are listed as waiting for the live site.

## 17. Going live later

Onin starts this stage himself. Do none of it before he asks, and leave the steps that need his accounts, card or passwords to him. `GO-LIVE.md` has them in order.

- Create a new, empty Supabase project in Singapore for the live site, so no test confessions go with it. The [free plan allows two active projects](https://supabase.com/pricing). Create the schema `app` before the first deployment.
- Host on [Railway](https://docs.railway.com/pricing/free-plan) at `https://sayitonin.up.railway.app`, in Singapore. Onin chose both on 27 December 2026. The first 30 days are a trial. After it, Onin switches to the Free plan: $5 of use every month, 512 MB and no card. The site then sleeps after about 10 minutes without visitors, and Railway chooses the region. If that's far from the database in Singapore, a page takes about 3 seconds instead of 0.1, because it waits for 13 to 17 answers from the database, one after the other. That was measured on the same day, and everything still worked.
- Railway puts every push to `master` online by itself. It builds the site with [Railpack](https://github.com/railwayapp/railpack) and serves it with [FrankenPHP](https://frankenphp.dev). `COMPOSER_NO_DEV=1` leaves out the packages that only the tests need, and the pre-deploy command `php artisan migrate --force` changes the tables. Don't add a `railway.json` or `railway.toml`. Railway [stops reading them on 1 January 2027](https://docs.railway.com/config-as-code).
- Two files in the project are only for Railway, and both replace one of its own. `Caddyfile` has the settings of the web server. Railway's own would write every visitor's IP address and browser, and Google's code, to the log. The same file allows at most 10 pages to be made at the same time, because each one needs a connection to the database, and Supabase starts with 15. `start-container.sh` starts the site. Railway's own does much more each time the site wakes up, so the first visitor would wait longer.
- The app has to trust the host's proxy, so it sees https and each visitor's real IP address. Without this, everyone shares one count of failed logins, so a stranger could keep Onin out. `TrustRailway` does this, and only on Railway. It takes https from `X-Forwarded-Proto` and the address from `X-Real-IP`, as [Railway says](https://docs.railway.com/networking/public-networking/specs-and-limits). The last address in `X-Forwarded-For` is the proxy's own. It believes nothing else, because the proxy passes on a port or a path that a visitor made up. Check 25 shows if it works. On Laravel Cloud, Laravel does all of this by itself.
- Put the live address in `APP_URL`, and add `https://` + that address + `/login/google/callback` to the redirect addresses of the Google client. Then publish the app on Google's side. With the status "Testing", [an app that asks only for name, email and profile](https://support.google.com/cloud/answer/15549945?hl=en) needs no list of test users, but [accounts of schools and companies may need one](https://developers.google.com/identity/protocols/oauth2/production-readiness/overview). A published app needs a home page, `/`, and a privacy policy, `/privacy`, and Google doesn't have to check it. Google's page then names the web address and not "Say It to Onin". To change that, Onin [has the name checked by Google](https://support.google.com/cloud/answer/15549049?hl=en). Google [accepts no home page that is only a login page](https://support.google.com/cloud/answer/13464321?hl=en), so the texts on it must stay. If they aren't enough for Google, ask Onin before adding more.
- Once the site is live, keep its `APP_KEY`. A new one logs everybody out.
- Keep the database awake, because the site has no closing date. Railway's Free plan has no timer, so [Supabase's own](https://supabase.com/docs/guides/cron) opens the first page every six hours, and that page reads `site_settings`. It comes twice, two minutes apart, because the first visit can find the site asleep. On a host with a scheduler for Laravel, the app does this by itself (`routes/console.php`). Supabase says [a few requests a day is usually enough](https://supabase.com/kb/faqs/platform/free-project-pausing), with no guarantee.
- Run checks 22 to 26. Online, check 23 would need 100 Google accounts, so it counts from the rehearsal in phase 9.
- The end of `GO-LIVE.md` is a short note for Onin on keeping the site open: what to do when Railway's trial ends, how to tell if the database has paused, and a reminder to download the CSV. Daily backups come only with Supabase's paid plan, so on the free plan the CSV is his backup.
