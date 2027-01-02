# Say It to Onin: plan and build prompt

Part 1 is the plan, for Onin to read. Part 2 is the build prompt that Claude Code works from.

On 2 January 2027 Onin changed the purpose and the whole look of the site. This file describes the new site. The plans from before, with a Google login and a message slip, are in the history of this file in git.

Don't type passwords or API keys into any prompt. They go in the project's `.env` file, which you fill in yourself.

---

# Part 1. The plan

## The idea

A website with one job: anyone with the link can tell Onin something honest, without saying who they are. They open the link, make up a name, write and send. There's no account and no login. Onin reads everything on a private page and has no idea who wrote it.

It's open all year, with no closing date. The words make people smile first and then make it a little easier to say the thing. After sending, a note comes back with a small push for 2027.

**How it got here**

| When             | What the site was                                                                                                                |
| ---------------- | -------------------------------------------------------------------------------------------------------------------------------- |
| 25 December 2026 | Anonymous, for the end of the year, with private codes to read a confession later.                                               |
| 26 December 2026 | Not anonymous. People logged in with Google, because Onin wanted to know who writes and talk with them before the year ended.    |
| 27 December 2026 | Online, at `https://sayitonin.up.railway.app`.                                                                                   |
| 2 January 2027   | The year is over, so that reason is gone. Onin made it fully anonymous, with a new look, new words and nothing about 2026.       |

## Gaps in the idea, and how the site settles them

| Your idea                           | The problem                                                                                         | What the site does                                                                                                                                                                                        |
| ----------------------------------- | --------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Fully anonymous                     | Many sites say so, and it isn't true. People have good reasons not to believe it.                   | It asks for nothing that says who someone is, and saves nothing like that either. The database itself refuses a Google account. One page says what you get, what you never get, and what can still give someone away: their own stories. |
| No login                            | Without an account, the site can't know which confessions are whose.                                | Every made-up name gets a secret key, and only the sender's own browser has it. It opens what was sent under that name.                                                                                  |
| A made-up name                      | Two people can make up the same one.                                                                | The name is only a label. The key decides who can open what.                                                                                                                                             |
| People share phones                 | The next person could open "My confessions".                                                        | "Sharing this phone? Hide these." throws the keys away in that browser. You still have the confessions.                                                                                                 |
| No edit or delete                   | Hiding the buttons doesn't stop someone from sending the request directly.                          | The database itself refuses edits, and deletes from anyone but you. The sender gets a last question before sending.                                                                                     |
| As many confessions as they want    | One prankster could send thousands.                                                                 | No limit at all. If someone floods the site, "Shut the door" on your page stops new confessions at once.                                                                                                |
| People can ask questions            | You can't answer, because you don't know who asked.                                                 | The page after sending says so, with a smile. A note slides back instead, and it's the same kind of note for everyone.                                                                                  |
| Witty words                         | A joke can hurt someone who just wrote something hard.                                              | The jokes are about the door, about you and about the made-up names, and never about what people write.                                                                                                 |
| Open all year                       | A free database goes to sleep when few people visit.                                                | A small timer opens the site every six hours and keeps the database awake.                                                                                                                              |

## Design concepts

| Concept | Good | Bad |
| --- | --- | --- |
| **Your closed door (chosen).** A red door with paper taped to it. People write a note and slip it under. The light below shows that someone is there, but nobody can see through a door. | It's how the site really works: you get the words and never see the person. Everybody knows the joke that begins with "Knock, knock. Who's there?", and here it asks for the made-up name. It's your red, so the logo fits. | The door has to look built, with real moldings, or it's only a red page. |
| A message slip in two copies, white and pink. | Clear and fast. | It was the look from 26 December 2026 until now. It's a form with your name on it, and it was made for people who say who they are. |
| The last page of a wall calendar. | It was about the year ending. | It looked like it came from an AI, and the year is over. |

## Features

- A made-up name, any number of confessions, and a note that slides back after each one
- "My confessions", in the browser that sent them, with a way to hide them
- A page that says what you can see and what you can't
- Six starters, for people who don't know how to begin
- Your page: every confession, with a switch for new ones, a CSV file, and a Delete button for one at a time
- Lights on and lights off, for day and night
- Every phone since iOS 15 and Android 8, also inside Messenger, Facebook and Instagram, where the link is usually opened
- A link preview for chats

**Left out on purpose:** a public wall, replies on the site, reactions, accounts for senders, voice messages, email alerts.

## Tech stack

Laravel, plain JavaScript and Supabase, on Railway. All of it is free for a site this size. Laravel reaches older phones than the other good option, Next.js, which needs [iOS 16.4](https://nextjs.org/docs/architecture/supported-browsers).

One catch: Supabase [pauses free projects](https://supabase.com/docs/guides/platform/paused-projects) after about a week with little activity. The timer above [usually prevents it, but that isn't guaranteed](https://supabase.com/kb/faqs/platform/free-project-pausing). The sure fix is Supabase's paid plan, $25 a month.

---

# Part 2. Build prompt

_Claude Code builds from this part._

## 1. Role and goal

Act as a senior product team in one: lead full-stack engineer, UI/UX designer, writer, security reviewer and QA tester. Design, build and test **Say It to Onin**, a small website where anyone with the link can tell Onin something honest without saying who they are.

Onin posts the link in group chats. Most people open it on a phone, inside the browser of Messenger, Facebook or Instagram, on mobile data. They decide in seconds whether it's easy and whether they believe that it's anonymous.

The build succeeds when:

- a first-time visitor can send a confession in three button taps plus typing;
- nobody has to say who they are, and nothing that the site saves can tell Onin;
- only the sender, in the browser they used, and Onin can read a confession;
- every statement on the site is true, also the ones about privacy;
- the words make people smile, and then make it easier to say the thing;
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

Do not build accounts for senders, a login for senders, a public wall, replies, reactions, edit or delete controls for senders, pictures, voice messages, email alerts, analytics or a native app. Onin wants no sending limit and no closing date, so don't add either. If you think of something useful, list it in your final report instead of adding it.

## 4. Screens and copy

Use this copy as written.

**The voice.** Onin talks, from behind the door, in short and simple sentences. First a wink, then something warm. A joke is about the door, about Onin or about the made-up names. It's never about what someone wrote, because that could be the hardest thing they ever said. Never write the year 2026, and never mention Google. 2027 is fine. A confession from 2026 keeps its real date.

**On every public screen**

- At the top: the logo (it links to `/`), "My confessions" and the light switch. It says "Lights off", or "Lights on" when they're off. On phones, "My confessions" isn't at the top but under the main button on Welcome.
- At the bottom, on the floor: "What can Onin see?" (it links to `/privacy`) and "Mind your step, not your words."

**Welcome** (`/`)

- Heading: "Knock, knock." The "o" of the first "Knock" is a peephole with tape over it.
- Text: "That message you keep typing and deleting? Slip it under my door. I taped over the peephole. I'll read every word and have no idea it's you."
- On a white note: "Who's there?" It's the label of the box for the name. Under it: "Make one up. Your real name can wait outside." The gray hint in the box: "Definitely Not Me"
- Main button: "That's me. Sort of." It leads to Write.
- If empty: "Even a mystery needs a name. Type anything."
- Too long: "That's over 40 characters. Try a shorter one."
- The box starts empty, also for someone who was here before, because on a shared phone the last name could be someone else's.
- Second heading: "One fake name. One true thing." Three steps:
  1. "Make up a name." "Silly is good. Mysterious is better. Want me to guess? Use our callsign."
  2. "Say the thing." "The thank you, the sorry, the crush, the "that hurt"."
  3. "Slip it under." "I read it, probably twice. A little note for your 2027 slides back."
- Third heading: "It can be this small." On a white note: "It was me. I ate your baon in third year. I'm sorry. It was really good." from "Definitely Not Your Seatmate". Under it: "I made that one up. Yours stays between us."
- On the floor, a yellow note: "Your turn." It leads back up to the box for the name (section 9).

`/name` is the same page with the last name filled in. "Change name" on Write leads there.

**Write** (`/write`)

- Heading: "Definitely Not Me who?", with the name that someone made up. Without a name, this page leads to Welcome.
- Text: "Don't answer that. Tell me the thing you've been holding in."
- "Stuck? Tap one for a first line." Six starters. Tapping one only changes the hint in the empty box. The choice isn't saved.

  | Starter   | Hint                                       |
  | --------- | ------------------------------------------ |
  | Thank you | You probably forgot this, but I never did… |
  | Sorry     | I should have said this a long time ago…   |
  | Question  | I've always wanted to ask you…             |
  | Secret    | Nobody knows this, but…                    |
  | Crush     | Okay. Don't laugh. I like…                 |
  | That hurt | You may not know it, but it hurt when you… |

- On a white note: "Say it here", the label of the box. The hint in the empty box: "Take your time. I can't interrupt from behind a door." The box grows as people type. Show "480 characters left" only for the last 500. Under the text is the name, as a signature, with the link "Change name".
- Main button: "Slip it under the door". Tapping it shows a last question in its place: "Once it's under, you can't pull it back. No edits, no take-backs." with "Not yet" and "Let it go". While it sends, the button says "Sliding it under…".
- Below: "Psst. Everyone here gets the same handwriting, so yours can't give you away. Only your stories can."
- If empty: "The page is still blank. Even 'hi' counts."
- Too long: "That's over 5,000 characters, too thick to fit under a door. Split it into two."
- As soon as it's saved, the animation in section 9 plays. Then Sent opens by itself.

**Never lose what someone wrote.** Send in the background and keep the text in the box until the server confirms it was saved. If a script fails to load, the forms must still work as ordinary form posts. With no connection, or after a server error: "It didn't make it under the door. Your words are still here. Check your connection and try again."

**Sent** (`/sent`)

- Heading: "You said it."
- Text: "That might not have been easy. It's under my door now, and a little less heavy on your side."
- On the yellow note: "This slid back for you:" and the quote from section 9. Under it: "Screenshot it for the days you doubt it."
- Buttons: "Knock again", which is the main button and leads to Write, and "My confessions".
- Second heading: "What happens next". Three steps: "I find it on my floor." "I read it. Probably twice." "I wonder who you are. Forever." Under them: "I can't write back, because I won't know where to send it."
- Third heading: "What you said". The confession on a white note, with the name, the date and the time.

**My confessions** (`/mine`)

- The heading has a back arrow at its right. It leads to `/`.
- Text: "Everything you slipped under my door from this browser. There's no account, so nobody can open them anywhere else."
- Every confession on a white note, newest first, with its name, date and time. No edit, delete or share controls.
- At the end: "Sharing this phone? Hide these." Tapping it opens "They'll be gone from this browser for good. I'll still have them." with the button "Yes, hide them".
- If there's nothing to show: "Nothing here yet. Your secrets are still yours." and "Sent one before? It only opens in the browser you used." with the button "Knock on my door".

**What can Onin see?** (`/privacy`)

These are all the words on the page, in this order. The first two lists are on white notes beside each other, and everything under "What I never get" is crossed out.

> **I can't see you.**
>
> You're being honest with me, so here's me being honest with you.
>
> **What I get**
>
> - The name you made up
> - The words you wrote
> - The day and time
>
> **What I never get**
>
> - Your real name
> - Your email or number
> - Your location
>
> **What can still give you away**
>
> Your stories. If only the two of us were there, I'll know. Share what you're okay with me guessing.
>
> **Once it's under the door**
>
> You can't edit it or take it back, and I can't change a word of it. I can only read it, or delete it.
>
> **Your own copies**
>
> They open only in the browser you sent them from, for 180 days. If you clear it, they're gone for you. I'll still have mine.
>
> **The boring but true part**
>
> This site doesn't save your IP address, your phone or your browser with your confession. Like most websites, it runs on a company's servers, and that company keeps a list of visits for a while. The list can have an IP address in it, but never your words.
>
> **One last thing**
>
> I don't sit by the door all day. If you need help right now, please knock on someone closer.

**While the door is shut**

When Onin shuts the door (section 6), the strip of light under it is dark. "The door is shut for now. I'm not taking new confessions." takes the place of the note and the button on Welcome, of the button on Write, of "Knock again" on Sent, and of "Knock on my door" on My confessions. The server refuses new confessions, whatever the page shows, and My confessions keeps working. Someone caught in the middle of writing sees the same message with their text still in the box, so they can copy it.

**Error pages**

Each one leads to `/` with its button. The light under the door is off.

| When | Heading | Text | Button |
| --- | --- | --- | --- |
| Page not found | Wrong door. | Nobody lives at this address. Check the link, or come and knock on mine. | Take me to Onin's door |
| This page has expired | You stood here too long. | This page fell asleep while you were thinking. Go back to my door and start again. | Knock again |
| Something broke | The door is stuck. | It's not you, it's the hinges. Give it a few minutes, then try again. | Try the door again |

Visitors shouldn't get the second one, because the site opens an expired page again by itself.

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
10. Railway keeps a log of visits with [IP addresses and browsers](https://docs.railway.com/observability/log-filter-syntax), and the site can't turn that off. That's why `/privacy` says so. If the site moves to another host, check that text again.
11. No analytics, ad pixels, outside fonts or embeds.
12. Confessions from the days of the Google login still have the sender's Google account beside them in the database. No page, no CSV file and no log reads or shows it. Only Onin can decide to erase it. Until February 2027, `ForgetGoogle` also throws away the old login cookie that people can still have, without reading it.

## 6. Admin page

The other side of the door.

- `/admin/login` accepts one account. There's no registration and no public password reset. Onin creates the account, or changes its password, with `php artisan admin:create`, which asks for the email and password in the terminal and hides the password. It asks for the password twice, because nobody can see a typing mistake, and wants at least 12 characters. The new login replaces the old one and logs out every browser. Never put them in a prompt, the code or a log.
- The login page: "Only Onin has the key." and "Looking for the other side? Knock here and say it to me.", where "Knock here" leads to `/`. The boxes "Email" and "Password", and the button "Unlock". For a wrong login: "Wrong key. Check the email and the password, then try again." After too many (section 11): "Too many wrong keys. Wait 15 minutes and try again."
- "Log out" is at the top, where the other pages have "My confessions". It ends the login in every browser, not only in this one. The login is kept in the browser's cookies (section 13), so a copy of them would still work otherwise.
- Heading: "Under the door: 128", with the number of all confessions. Under it: "Fake names, real feelings. Read them slowly."
- The switch: "The door is open. New confessions can come in." with the button "Shut the door", or "The door is shut. Nothing new can come in." with "Open the door". It works on the next request, without a redeploy.
- A table with exactly three columns: **Anonymous Name**, **Confession** and **Date Confessed**. Newest first, 25 per page. Times are in Manila time. There's nothing on this page that says who someone is, because the site doesn't know.
- Long confessions show three lines and a "Read all" link that opens the rest in place.
- Below 700 px, every row stands by itself: the name, the words, and then the date.
- Each row has a button with a trash can beside the date. Tapping it asks "Delete this for good? You can't get it back." with "Yes, delete it", and the trash can becomes an "x" that cancels, so a double tap deletes nothing. Screen readers call the two "Delete" and "Cancel". Opening another one closes it. A deleted confession is gone for good, from the CSV and from the sender's My confessions too, and Onin stays at the same place in the table. There's no edit or hide, and no way to delete more than one at a time.
- "Download CSV" with every confession, newest first, in the same three columns. Write dates like `2027-01-02, 21:14`. They sort correctly, and without the comma Excel shows "########" until the column is made wider. Save the file as UTF-8 with a BOM, so ñ and emoji open correctly in Excel. Put an apostrophe before any cell that starts with `=`, `+`, `-`, `@` or a tab, so a message can't run as a formula.
- When empty: "Nothing under the door yet. Share your link. Someone out there is still finding the words." with a "Copy link" button. It says "Copied" for two seconds.
- Lights on and off, with the same switch as the public pages.

## 7. Wireframes

These show the layout and the order of things. Section 8 has the colors and sizes.

- `(white)` is paper from the sender, and `(yellow)` is from Onin. Everything else is on the red door.
- `=====` is the strip of light under the door, and the floor is below it. `##` are someone's feet.
- "..." shortens a text from section 4.

### Phone: Welcome and Write

```text
┌────────────────────────────────────────┐  ┌────────────────────────────────────────┐
│ [Say It Onin]            [/] Lights off │  │ [Say It Onin]            [/] Lights off │
├────────────────────────────────────────┤  ├────────────────────────────────────────┤
│ ┌────────────────────────────────────┐ │  │ ┌────────────────────────────────────┐ │
│ │ Knock,                             │ │  │ │ Definitely Not Me who?             │ │
│ │ knock.                             │ │  │ │ Don't answer that. Tell me...      │ │
│ │ That message you keep typing...    │ │  │ │ Stuck? Tap one for a first line.   │ │
│ │ ┌────────────── tape ────────────┐ │ │  │ │ ┌─────────┬───────────┬──────────┐ │ │
│ │ │ Who's there?           (white) │ │ │  │ │ │Thank you│   Sorry   │ Question │ │ │
│ │ │ Make one up. Your real name... │ │ │  │ │ ├─────────┼───────────┼──────────┤ │ │
│ │ │ Definitely Not Me              │ │ │  │ │ │ Secret  │   Crush   │That hurt │ │ │
│ │ │ ______________________________ │ │ │  │ │ └─────────┴───────────┴──────────┘ │ │
│ │ └────────────────────────────────┘ │ │  │ └────────────────────────────────────┘ │
│ │ [      That's me. Sort of.       ] │ │  │ ┌────────────────────────────────────┐ │
│ │ My confessions                     │ │  │ │ ┌────────────── tape ────────────┐ │ │
│ └────────────────────────────────────┘ │  │ │ │ Say it here            (white) │ │ │
│ ┌────────────────────────────────────┐ │  │ │ │ Take your time. I can't...     │ │ │
│ │ One fake name. One true thing.     │ │  │ │ │ ------------------------------ │ │ │
│ │ 1  Make up a name...               │ │  │ │ │ ------------------------------ │ │ │
│ │ 2  Say the thing...                │ │  │ │ │ - Definitely Not Me            │ │ │
│ │ 3  Slip it under...                │ │  │ │ │                    Change name │ │ │
│ └────────────────────────────────────┘ │  │ │ └────────────────────────────────┘ │ │
│ ┌────────────────────────────────────┐ │  │ │ [     Slip it under the door     ] │ │
│ │ It can be this small.              │ │  │ │ Psst. Everyone here gets...        │ │
│ │ ┌────────────── tape ────────────┐ │ │  │ └────────────────────────────────────┘ │
│ │ │ It was me. I ate...    (white) │ │ │  ├========================================┤
│ │ └────────────────────────────────┘ │ │  │ What can Onin see?                     │
│ │ I made that one up...              │ │  │ Mind your step, not your words.        │
│ └────────────────────────────────────┘ │  └────────────────────────────────────────┘
├==================##==##================┤
│            / Your turn. \ (yellow)     │
│ What can Onin see?                     │
│ Mind your step, not your words.        │
└────────────────────────────────────────┘
```

### Phone: Sent and Admin

```text
┌────────────────────────────────────────┐  ┌────────────────────────────────────────┐
│ [Say It Onin]            [/] Lights off │  │ [Say It Onin]  Log out   [/] Lights off │
├────────────────────────────────────────┤  ├────────────────────────────────────────┤
│ ┌────────────────────────────────────┐ │  │ Under the door: 128                    │
│ │ You said it.                       │ │  │ Fake names, real feelings...           │
│ │ That might not have been easy...   │ │  │                                        │
│ │ ┌────────────── tape ────────────┐ │ │  │ The door is open. New confessions...   │
│ │ │ This slid back for you:        │ │ │  │ [           Shut the door            ] │
│ │ │ You just did the scary part.   │ │ │  │ [            Download CSV            ] │
│ │ │ 2027 should be nervous.        │ │ │  │                                        │
│ │ │                       (yellow) │ │ │  │ ────────────────────────────────────── │
│ │ └────────────────────────────────┘ │ │  │ Definitely Not Me                      │
│ │ Screenshot it for the days...      │ │  │ Thank you for staying on the call      │
│ │ [          Knock again           ] │ │  │ that night. You said nothing, and ...  │
│ │ [ My confessions ]                 │ │  │ Read all                               │
│ └────────────────────────────────────┘ │  │ 2 Jan 2027, 9:14 PM              [Bin] │
│ ┌────────────────────────────────────┐ │  │ ────────────────────────────────────── │
│ │ What happens next                  │ │  │ Mango Float                            │
│ │ 1  I find it on my floor...        │ │  │ It hurt when you stopped replying.     │
│ └────────────────────────────────────┘ │  │ 2 Jan 2027, 8:52 PM              [Bin] │
│ ┌────────────────────────────────────┐ │  │ ────────────────────────────────────── │
│ │ What you said, on a note   (white) │ │  │ Page 1 of 6               Newer  Older │
│ └────────────────────────────────────┘ │  └────────────────────────────────────────┘
├==================##==##================┤
│ What can Onin see?                     │
└────────────────────────────────────────┘
```

### Computer: Welcome

From 900 px on, the door has two leaves with a gap between them. Every page uses both: on Write the question is on the left and the note on the right. Where there's nothing for the right one, it's a plain leaf.

```text
┌──────────────────────────────────────────────────────────────────────────────────────┐
│ [Say It Onin]                                        My confessions   [/] Lights off │
├───────────────────────────────────────────┬──────────────────────────────────────────┤
│ ┌───────────────────────────────────────┐ │ ┌──────────────────────────────────────┐ │
│ │ Knock,                                │ │ │ One fake name. One true thing.       │ │
│ │ knock.                                │ │ │ 1  Make up a name...                 │ │
│ │                                       │ │ │ 2  Say the thing...                  │ │
│ │ That message you keep typing and...   │ │ │ 3  Slip it under...                  │ │
│ │ ┌─────────────── tape ──────────────┐ │ │ └──────────────────────────────────────┘ │
│ │ │ Who's there?              (white) │ │ │ ┌──────────────────────────────────────┐ │
│ │ │ Make one up. Your real name...    │ │ │ │ It can be this small.                │ │
│ │ │ Definitely Not Me                 │ │ │ │ ┌────────────── tape ──────────────┐ │ │
│ │ │ _________________________________ │ │ │ │ │ It was me. I ate your... (white) │ │ │
│ │ └───────────────────────────────────┘ │ │ │ └──────────────────────────────────┘ │ │
│ │ [ That's me. Sort of. ]               │ │ │ I made that one up...                │ │
│ └───────────────────────────────────────┘ │ └──────────────────────────────────────┘ │
├===========================================##==##=====================================┤
│                                    / Your turn. \ (yellow)                           │
│ What can Onin see?                                   Mind your step, not your words. │
└──────────────────────────────────────────────────────────────────────────────────────┘
```

### Computer: Admin

```text
┌──────────────────────────────────────────────────────────────────────────────────────┐
│ [Say It Onin]                                                Log out  [/] Lights off │
├──────────────────────────────────────────────────────────────────────────────────────┤
│ Under the door: 128                 The door is open. New...                         │
│ Fake names, real feelings...        [ Shut the door ]               [ Download CSV ] │
│                                                                                      │
│ ──────────────────────────────────────────────────────────────────────────────────── │
│ Anonymous Name         Confession                                 Date Confessed     │
│ ──────────────────────────────────────────────────────────────────────────────────── │
│ Definitely Not Me      Thank you for staying on the call that     2 Jan 2027   [Bin] │
│                        night. You said nothing, and it was ...    9:14 PM            │
│                        Read all                                                      │
│ ──────────────────────────────────────────────────────────────────────────────────── │
│ Mango Float            It hurt when you stopped replying.         2 Jan 2027   [Bin] │
│                                                                   8:52 PM            │
│ ──────────────────────────────────────────────────────────────────────────────────── │
│ Page 1 of 6                                                            Newer   Older │
└──────────────────────────────────────────────────────────────────────────────────────┘
```

## 8. Visual design

**Concept: Onin's closed door.** The whole page is a red door, painted in one color, with real moldings around its panels. Everything has one meaning, and it's the same on every page:

| Part                     | What it means                                                                                                         |
| ------------------------ | --------------------------------------------------------------------------------------------------------------------- |
| The door                 | Onin is behind it. What's painted on it is what Onin says.                                                            |
| White paper              | The sender's. All of it is in the same handwriting, because Onin must not recognize anybody by theirs.                |
| Yellow paper             | From Onin, and nothing else is yellow but the light.                                                                  |
| The light under the door | On: the door is open. Off: it's shut, or something is wrong. Two feet in it: someone is standing behind it.           |
| The floor                | What lies under the door, and the two last lines of the page.                                                         |
| The room                 | Onin's own page. It's the other side of the door, so it's bright, with black text and only a red rail at the top.     |

**Colors**

| Color                | Lights on                                    | Lights off                                   | Use                                                           |
| -------------------- | -------------------------------------------- | -------------------------------------------- | ------------------------------------------------------------- |
| door                 | `#CF1020`                                    | `#4A0A11`                                    | The door, and the top of the phone's browser                  |
| door-1 to door-4     | `#970915` `#B30C1A` `#DF2C3B` `#EA4B59`      | `#2C0509` `#3A070D` `#5F111A` `#78202A`      | The moldings, from the deepest shade to the lightest edge     |
| on-door              | `#FFFFFF`                                    | `#FFF4EA`                                    | Text on the door                                              |
| logo                 | `#CF1020`                                    | `#CF1020`                                    | The name plate behind the logo                                |
| paper                | `#FFFFFF`                                    | `#EBDFD1`                                    | The sender's notes                                            |
| line                 | `#C7D9EE`                                    | `#C5BDBB`                                    | The ruled lines on them                                       |
| ink                  | `#1D0E10`                                    | `#1D0E10`                                    | Text on paper                                                 |
| soft, hint           | `#5F4C4E` `#786668`                          | `#564244` `#6B5759`                          | Dates, and the hint in an empty box                           |
| error                | `#B50D1B`                                    | `#A30A17`                                    | Text of an error, and the line through "What I never get"     |
| tape                 | `#F1DDB0`                                    | `#C4AE83`                                    | Masking tape on the notes and over the peephole               |
| light                | `#FFE589`                                    | `#FFD968`                                    | The light under the door, and Onin's notes                    |
| button, on-button    | `#1D0E10` `#FFFFFF`                          | `#FFF4EA` `#1D0E10`                          | The main button and its text                                  |
| floor, on-floor      | `#2A1214` `#FFFFFF`                          | `#120405` `#FFF4EA`                          | The floor and its text                                        |
| room, on-room        | `#FFFFFF` `#1D0E10`                          | `#1A1011` `#FBF1E8`                          | Onin's page and its text                                      |
| room-soft, room-line | `#5F4C4E` `#D9CCCC`                          | `#C9B8B4` `#4B3A3B`                          | Less important text there, and the lines between the rows     |
| delete, on-delete    | `#CF1020` `#FFFFFF`                          | `#CF1020` `#FFFFFF`                          | "Yes, delete it", and nothing else                            |

- "Lights off" is the same door at night, with the same paper on it. It isn't black, gray or blue.
- Every text color passes WCAG AA (4.5:1) on what it lies on. Check again if you change one.
- Every color is a variable from `tailwind.config.js`. Never write one in another file, except for the browser's `theme-color` in the layout.

**Type**

- **Archivo** is for everything Onin says. It has the letters of the logo. It's self-hosted from `@fontsource-variable/archivo`, the Latin file with the width axis. Headings are as wide and heavy as it goes: weight 900, `font-stretch: 125%`, letter spacing `-0.03em`. "Knock, knock." fills its half of the door: up to 116 px, and `18.4vw` on a phone.
- **Shantell Sans**, weight 500, is for everything that's written on a note: names and confessions. It's self-hosted from `@fontsource/shantell-sans`, the Latin file. It's easy to read, also for long texts and on Onin's page, and has ñ.
- Text is 17 px with 1.5 line height, and 18 px from 700 px on. Confessions are 21 px on ruled lines, 32 px apart. Nothing is smaller than 15 px, and no input is smaller than 16 px, so iPhones don't zoom in.

**The door and the paper**

- Square corners. A panel lies deeper than the door around it: its border is 8 px wide, or 12 px from 700 px on. The upper and left edges are in the shade and the lower and right ones catch the light. The two sides of a border meet at an angle, the way a carpenter cuts them.
- Up to 900 px the door has one leaf. From there on it has two, with a dark and a light line for the gap between them. The door is up to 1,280 px wide inside.
- A note has a piece of tape at its top, a little crooked. Only the made-up example on Welcome is crooked itself. Confessions are on ruled paper, and every line of text stands on its line.
- On a phone of 360 × 640 px, people see the box for the name without scrolling on Welcome, and the start of the text box on Write.

**Buttons**

- **Main button:** one per page. Dark with the lights on, and light with them off, 60 px high, and from edge to edge on a phone. Red on a red door would be invisible.
- **Other buttons:** a 2 px outline in the color of the text. The six starters, and the two buttons under the last question, share their lines. A starter that was tapped is yellow, like a light that's on.
- "Shut the door" is an outlined button, because it isn't the thing to do next. "Open the door" is the main button while it's shut. "Yes, delete it" is the only red one.
- Everything else is a link with a line under it. The focus is a line of 3 px, 3 px away.

**The rest**

- **Theme:** follow the phone's light or dark setting on the first visit, then remember the visitor's choice. Store the choice in a cookie, so the server sends the right theme and nothing flashes. The light switch says what a tap does, and its lever is up or down.
- **Logo:** `public/logo/logo.svg`, "Say It" and an envelope with "Onin" on it. An arrow goes from the "t" into the envelope. It has white letters and a dark arrow, so it sits only on its own red. With the lights off, that red is a name plate on the door. It's 36 px high, and 30 px on phones. The icons are in the same folder, and the originals are in `design/logo/`. Never redraw any of them, unless Onin asks.
- **Icons:** only the light switch, the back arrow, a trash can and an "x". Draw them as SVG with lines of 2 px and square ends, and give each button its name for screen readers.
- **Link preview:** `public/logo/link-preview.png`, 1200 × 630 px. The door with "Knock, knock.", the logo, and a yellow note: "I won't know it's you."
- **Motion:** only the moments in section 9.
- **High contrast mode in Windows:** notes and panels get a line around them, and the door and the light keep their colors.

**Never bring back**

Onin replaced two looks because they looked like they came from an AI, or didn't fit anymore. So none of this belongs on the site:

- the calendar sheet, with its tear-off effect, and the message slip, with its boxes, its pink copy and its envelope;
- fireworks, "Happy New Year!" and every other goodbye to 2026;
- a navy or gray-green background, and a coral button;
- narrow, heavy headings, and small capital labels above a heading;
- centered buttons under text that starts on the left;
- shadows, gradients, glows, blur, glass effects, rounded corners and confetti. The moldings are flat lines in four reds;
- emoji as icons, stock illustrations, and small boxes floating on an empty page;
- decoration without a job, such as a door knob that does nothing, a doormat or a wood texture.

`DESIGN.md` is a short version of sections 7 to 9 for design tools. Whoever changes the look here changes it there too.

## 9. Animations

Everything moves only with `transform` and `opacity`, and every page can be read before any script runs. With reduced motion on, everything shows its end right away and stands still.

### Two knocks on Welcome

When Welcome opens, "Knock," and then "knock." are hit once, as if someone knocks. Each takes 0.45 seconds.

### The floor at the end of Welcome

It shows what the third step looks like, once, when people scroll down to it: a white note slides under the door, someone walks up to it (only the feet show in the light), and a yellow note slides back: "Your turn." It takes 3.6 seconds. The yellow note is a link to the box for the name. Without the script, the yellow note and the feet are there from the start. While the door is shut, the floor is empty.

### After sending

As soon as the server has saved the confession, the door fills the screen, and this happens in front of it. It shows people that it really went under, that someone is there, and that they get something back.

```text
┌──────────────────────┐  ┌──────────────────────┐  ┌──────────────────────┐  ┌──────────────────────┐
│                      │  │                      │  │     Tok. Tok. Tok.   │  │                      │
│  ┌────────────────┐  │  │                      │  │                      │  │  ┌────────────────┐  │
│  │ Thank you for  │  │  │                      │  │                      │  │  │ You just did   │  │
│  │ staying on the │  │  │                      │  │                      │  │  │ the scary      │  │
│  │ call that      │  │  │                      │  │                      │  │  │ part. 2027     │  │
│  │ night. (white) │  │  │                      │  │                      │  │  │ should be      │  │
│  └────────────────┘  │  │        ____          │  │                      │  │  │ nervous.       │  │
├======================┤  ├=======/    \=========┤  ├=======##==##=========┤  │  └──(yellow)──────┘  │
│                      │  │      /______\        │  │                      │  ├=======##==##=========┤
│                      │  │                      │  │                      │  │     Tap to go on     │
└──────────────────────┘  └──────────────────────┘  └──────────────────────┘  └──────────────────────┘
```

| Time         | What happens                                                                                        |
| ------------ | --------------------------------------------------------------------------------------------------- |
| 0 to 1.1 s   | The sender's own note, with the first lines they wrote, lies down on the floor.                     |
| 1.1 to 1.6 s | It slides under the door, through the light.                                                        |
| 1.5 to 2.4 s | "Tok. Tok. Tok." Someone knocks back from the other side.                                           |
| 2.2 to 3.3 s | Two feet walk into the light and stop.                                                              |
| 3.4 to 4.6 s | A yellow note slides out, stands up, and the quote is on it.                                        |
| 4.6 to 9 s   | "Tap to go on". Everything stands still, so there's time to read. Then Sent opens by itself.        |

- A tap, or Escape, Enter or Space, goes on to Sent at any time. That doesn't work in the first 0.4 seconds, or a double tap on "Let it go" would skip it.
- It opens only when the confession is saved. After "It didn't make it under the door" or any other message, it doesn't open.
- It's a dialog for screen readers, which read out the quote. The keyboard stays in it.
- The Back button never shows it again. Without the script, Sent opens right away, with the same yellow note on it.
- With reduced motion on, the yellow note is there from the start, and nothing moves.

**The quotes.** There are twelve. The next confession gets the next one, and each confession always gets the same, so the page after it can show it again. Nobody picks one for a sender. So each of them has to be kind to anyone, whatever that person has just written, and no quote may joke about a confession.

1. You just did the scary part. 2027 should be nervous.
2. If you could say that, you can ask for the raise, the date and the dream.
3. Every mango tree was once a seed somebody threw away. Grow anyway.
4. Hard to grab 2027 with your hands full. You just freed one.
5. You were braver than your excuses today. Do that again tomorrow.
6. If you were waiting for a sign, this one came under the door.
7. 2027 saved you a seat. It would be weird without you.
8. Start before you're ready. Ready is always late.
9. 2027 didn't come with instructions. Neither did you, and look how far you got.
10. Doors open for people who knock. Keep knocking this year.
11. Start this week. December you already wants to brag about it.
12. New year, same you, one secret lighter. That's the upgrade.

They're in `app/Confessions/Quotes.php`. Six of them are about 2027 or the new year, so they need new words by 2028.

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
- Sending confessions has no limit. If someone floods the site, Onin shuts the door.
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
- Work from 320 px to 1440 px wide. The door has two leaves from 900 px on.
- On phones, keep "Slip it under the door" in sight while the keyboard is open, respect the notch with `env(safe-area-inset-*)`, make tap targets at least 44 px, and give every `dvh` or `svh` height a `vh` fallback.
- Onin tests from his phone over plain http on his Wi-Fi, so don't depend on browser features that need https. "Copy link" needs a fallback for this.
- Handle at least 100 people at the same time. There's no cap on people or confessions.
- Keep the first load under 250 KB, fonts included, with a Lighthouse mobile performance score of 90 or more.
- Meet WCAG 2.2 AA: real labels, visible focus, errors announced to screen readers, everything usable by keyboard.
- Add a link preview: Open Graph title, description and image. The title is the site name, and the description is "Make up a name and tell me anything. I'll read every word and have no idea it's you."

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

1. **Phases 1 to 10** (25 to 28 December 2026): the foundation, sending, Onin's page, two looks, the Google login, and everything for Railway. `PROGRESS.md` has what was done and what was checked. Phases 7 and 8 are gone again.
2. **Phase 11** (2 January 2027): anonymous again, with a new look, new words, a new animation and a matching page for Onin. Everything from the Google login goes out: its pages, its code, its package and its settings. Then all checks in section 15.

After every change, run the tests and the build, and report what passed, what failed and what you couldn't test.

## 15. Acceptance checks

Run every check. Never mark one as passed if you didn't run it. They keep their numbers from before, so older results still make sense.

**Sender**

1. On a 360 × 640 phone screen, a first-time visitor gets from the link to "You said it." in three button taps, without a login.
2. Two people use the same name. Each sees only their own confessions.
3. Another browser sees none of them, even with the same name. In the browser that sent them, My confessions shows everything that was sent under any of its names.
4. Page source, URLs and network responses never contain another sender's confession. Nobody gets a key or its HMAC in a page either, not even their own.
5. No sender's screen has an edit or delete control. PUT, PATCH and DELETE requests to confession routes are refused, and so are UPDATE and DELETE run as the app's database user without the step in section 10.
6. Turn the network off and send: the text stays, with the message that it didn't make it. Turn it on and send again: exactly one row is saved.
7. After sending, press Back, change the text and send again: both confessions are saved.
8. `<script>alert(1)</script>`, emoji, ñ and ten line breaks show exactly as typed, for the sender and for Onin.
9. A 5,000-character confession with line breaks is accepted. One with 5,001 is refused with a clear message, and the text stays in the box.
10. One browser sends 100 confessions in a row. Every one is saved, with no warning. The only wait is the animation after each one, and a tap ends it.
11. No page says 2026 or Google. Only a confession from that year shows its real date.
12. With the door shut, a direct POST saves nothing and My confessions still works.
13. After "Yes, hide them", no page shows the confessions or the names anymore, not even with the Back button. Onin still has them.

**Onin**

14. Signed out, `/admin` redirects to the login page and returns no data. There's no way to register.
15. With 1,000 test confessions, the table shows 25 per page, newest first, in Manila time, with exactly the three columns from section 6.
16. A confession that starts with `=1+1` opens as plain text when the CSV is opened in Excel.

**Look and devices**

17. Nothing scrolls sideways at 320, 360, 390, 430, 768, 1024 and 1440 px. From 900 px on, the door has two leaves beside each other. Below that, the first thing to do comes first.
18. Lights on and lights off work on every screen, including admin, with one switch. The choice is remembered, and the wrong theme never flashes.
19. On the floor of Welcome, the two notes move once, when someone scrolls there, and "Your turn." leads to the box for the name. With reduced motion on, everything is there from the start.
20. On a built version, the load size and Lighthouse targets in section 12 are met on Welcome, Write and Sent.

**Privacy**

21. Search every table and log the app controls. There are no IP addresses or browser details, and no names or confessions outside the `confessions` table.

**Changed later** (so the numbers go on after 26)

27. Senders can't add a picture, and one that is sent anyway isn't saved. The pictures from before still show to Onin, and anyone else who has a picture's address gets "page not found".
28. The trash can on `/admin` asks first. "Yes, delete it" removes only that confession, with its pictures, from the table, the CSV and the sender's list. Signed out, the same request does nothing.
29. A new confession is saved with a made-up name, the words, the time and two scrambled keys, and with nothing that says who sent it. The database refuses one with a Google account. Two names of the same browser have nothing in common there.
30. The Google accounts of older confessions don't show on any page or in the CSV. The cookie of the old login is thrown away unread.
31. `/privacy` has exactly the words in section 4, and each of them is true.
32. On a 360 × 640 phone screen, people find the box for the name on Welcome and the start of the text box on Write without scrolling. Nothing from the list "Never bring back" in section 8 is on any page.
33. Once a confession is saved, the note goes under the door, someone comes, and the quote slides back. Then Sent opens by itself, with the same quote. A tap or a key ends it sooner, but not the second tap of a double tap on "Let it go". It doesn't come up when nothing was saved, and the Back button never shows it again. With reduced motion on, it stands still.

**On the live site** (these can't be checked on localhost)

22. The link pasted into a Messenger chat shows the title, a line of text and the image.
23. 100 people send within the same minute, all from one network: every confession is saved once. This is done on a copy, never on the live site.
24. The timer in the database has opened the site at least twice, and each visit read `site_settings`.
25. The site opens only over https, its cookies are `Secure`, and HSTS is on. Failed logins are counted by each visitor's real IP address, not the host's.
26. On a real iPhone and a real Android phone, the whole flow works in Safari, in Chrome and inside Messenger.

## 16. What belongs to the project

- The whole site runs on localhost with `composer run dev`.
- `README.md` covers setting up on a new computer, environment variable names, creating Onin's login or changing its password, shutting and opening the door, deleting a confession, downloading the CSV, resuming a paused Supabase project and testing on a phone over Wi-Fi. `GO-LIVE.md` covers putting the site online and keeping it there.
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
