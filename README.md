# Year End Confession to ONIN

A small website where anyone with the link can send Onin an anonymous message. It runs on Laravel, with the database on Supabase.

What the site must do is in [SPEC.md](SPEC.md), Part 2. What is done is in [PROGRESS.md](PROGRESS.md).

Type every command here in PowerShell, in the folder of this project.

## Start the site

```powershell
composer run dev
```

Then open <http://localhost:8000>. Your own page is <http://localhost:8000/admin>. Press Ctrl+C to stop.

Stop it and start it again after changing `.env` or the colors in `tailwind.config.js`.

If the pages have lost their design, stop the site, delete the file `public/hot` if it's there, and start again. Ctrl+C can leave that file behind.

## Set up a new computer

You need PHP 8.3 or newer, Composer, and Node.js 22.12 or newer. On Windows, [Laravel Herd](https://herd.laravel.com) installs the first two. Type `php -m` to check: the list must have `gd` and `pdo_pgsql` in it.

**With the database you already have**

1. Copy the whole project folder from the old computer, with the file `.env`. Leave out the folders `vendor` and `node_modules`. The code isn't stored online, so that folder is the only copy.
2. Type `composer run setup`. It installs everything and builds the pages.
3. Type `composer run dev`.

Two warnings about `.env`:

- It has your database password in it. Move it on a USB stick, not in a chat or an email.
- Keep the old `APP_KEY`. With a new one, no code that people have saved works anymore. So don't run `php artisan key:generate` here.

**With a new, empty database**

1. On [supabase.com](https://supabase.com/dashboard), create a project in the Singapore region.
2. Open its **SQL Editor** and run `create schema app; create schema app_test;`
3. Copy `.env.example`, name the copy `.env`, and fill it in with the table below. Leave `APP_KEY` empty.
4. Type these one by one:

```powershell
composer run setup
php artisan key:generate
php artisan migrate
php artisan admin:create
composer run dev
```

## What goes in .env

Put quotes around a value with spaces in it. Never share this file, and never put it in git.

| Name | Value |
|---|---|
| `APP_NAME` | A short name, such as `confession`. No page shows it. |
| `APP_ENV` | `local` |
| `APP_KEY` | `php artisan key:generate` fills this in, once. After that, never change it. |
| `APP_DEBUG` | `true` shows the details when something breaks. On the live site it must be `false`. |
| `APP_URL` | `http://localhost:8000` |
| `DB_CONNECTION` | `pgsql` |
| `DB_HOST` | In Supabase, open the project, click **Connect** and choose **Session pooler**. Copy the host from there. |
| `DB_PORT` | `5432` |
| `DB_DATABASE` | `postgres` |
| `DB_USERNAME` | From the same place. It looks like `postgres.abcdefgh`. |
| `DB_PASSWORD` | The database password of the Supabase project |
| `DB_SSLMODE` | `require` |
| `DB_SCHEMA` | `app` |
| `NAME_MAX` | `40`, the longest name |
| `CONFESSION_MAX` | `5000`, the longest confession |
| `PICTURES_MAX` | `4` pictures in one confession, from 0 to 10. `0` turns pictures off. |
| `PICTURES_ROOM_MB` | `350` MB for all pictures together. Supabase's free plan stops saving at 500 MB. |
| `SESSION_DRIVER` | `cookie`. Another value can save visitors' IP addresses. |
| `SESSION_LIFETIME` | `1440` |
| `CACHE_STORE` | `file` |
| `QUEUE_CONNECTION` | `sync` |

The database has its own check on the first two limits. To allow longer names or confessions, that check must change too (SPEC.md, section 10).

## Create your login, or change its password

```powershell
php artisan admin:create
```

It asks for an email and, twice, for a password of at least 12 characters. Nothing shows while you type the password. The new login replaces the old one and logs out every browser.

## Turn confessions off and on

On your page, click **Turn off** or **Turn on**. It works from the next click of any visitor. People can still open what they sent.

To turn off only pictures, set `PICTURES_MAX=0` in `.env` and start the site again.

## Download the CSV

On your page, click **Download CSV**. The file has every confession, but no pictures. Supabase's free plan makes no backups, so download it now and then.

- An apostrophe before a text that starts with `=`, `+`, `-` or `@` is there on purpose. It stops the text from running as a formula.
- Excel changes a text that is only a number or a date. `007` shows as 7. Your page shows what people really wrote.

## Remove a confession by hand

The site can't delete anything, not even for you. If something has to go, such as someone's home address, do it in the **SQL Editor** of your Supabase project. This is forever.

First find its number. Put a few words from the confession between the `%` signs:

```sql
select id, anonymous_name, confessed_at, confession
from app.confessions
where confession ilike '%a few words%';
```

Then run all of this at once, with that number in place of 123:

```sql
alter table app.confessions disable trigger confessions_are_final;
alter table app.pictures disable trigger pictures_are_final;
delete from app.confessions where id = 123; -- its pictures go with it
alter table app.confessions enable trigger confessions_are_final;
alter table app.pictures enable trigger pictures_are_final;
```

A CSV that you downloaded before still has it.

## When the database is paused

Supabase pauses a free project after a week with little use. The site then says "Something went wrong", or shows an error with "SQLSTATE" in it, and nothing can be sent.

1. Open the [Supabase dashboard](https://supabase.com/dashboard) and click the project.
2. Click **Resume project** and confirm.
3. Wait a few minutes and open the site again. Everything is still there.

You can do this for [up to one year after the pause](https://supabase.com/docs/guides/platform/free-project-pausing). Don't wait longer than that.

## Try it on your phone

The phone and the computer must be on the same Wi-Fi.

1. Stop `composer run dev`, because it only answers this computer.
2. Type these:

```powershell
npm run build
php artisan serve --host=0.0.0.0 --port=8000
```

3. If Windows asks whether PHP may use the network, allow it.
4. In a second PowerShell window, type `ipconfig`. Look for "IPv4 Address" under your Wi-Fi, such as `192.168.1.23`.
5. On the phone, open `http://192.168.1.23:8000` with your own number. Type the `http://` too.

The phone shows the last build. After a change in the design or a script, type `npm run build` again and reload the page.

If the phone can't open it, Windows may see your Wi-Fi as a public network. In Settings, go to Network & internet, Wi-Fi, and the properties of your network, and choose **Private network**.

Everyone on that Wi-Fi can open the site while it runs. Press Ctrl+C when you're done.

## Run the tests

```powershell
php artisan test
npm run test:browser
```

Run them one after the other, never at the same time. They use the schema `app_test`, so they never touch real confessions. On a new computer, the second one first needs `npx playwright install chromium webkit`.

## Put the site online

SPEC.md, section 17, has the steps and the checks that can only be done then.
