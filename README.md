# Say It to Onin

A small website where anyone with the link can send Onin an honest message. People log in with their Google account first, so Onin knows who wrote. It runs on Laravel, with the database on Supabase.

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

You need PHP 8.5 or newer, Composer, and Node.js 22.12 or newer. On Windows, [Laravel Herd](https://herd.laravel.com) installs the first two. Type `php -m` to check: the list must have `gd` and `pdo_pgsql` in it.

**With the database you already have**

1. Copy the whole project folder from the old computer, with the file `.env`. Leave out the folders `vendor` and `node_modules`. The code is on GitHub too, but `.env` isn't.
2. Type `composer run setup`. It installs everything and builds the pages.
3. Type `composer run dev`.

Two warnings about `.env`:

- It has your database password and your Google secret in it. Move it on a USB stick, not in a chat or an email.
- Keep the old `APP_KEY`. A new one logs everybody out. So don't run `php artisan key:generate` here.

**With a new, empty database**

1. On [supabase.com](https://supabase.com/dashboard), create a project in the Singapore region.
2. Open its **SQL Editor** and run `create schema app; create schema app_test;`
3. Copy `.env.example`, name the copy `.env`, and fill it in with the table below. Leave `APP_KEY` empty.
4. Set up the login with Google. The steps are below.
5. Type these one by one:

```powershell
composer run setup
php artisan key:generate
php artisan migrate
php artisan admin:create
composer run dev
```

## Set up the login with Google

You do this once, with your own Google account. It's free, and it needs no card.

1. Open <https://console.cloud.google.com/projectcreate>. Type a name for the project, such as `Say It to Onin`, and click **Create**.
2. Open <https://console.developers.google.com/auth/branding>. Check at the top of the page that your new project is chosen, and click **Get Started**. Then:
   - App name: `Say It to Onin`. User support email: your own. Click **Next**.
   - Audience: **External**. Click **Next**.
   - Contact information: your own email. Click **Next**.
   - Tick the box to agree, click **Continue**, and then **Create**.
3. Open <https://console.developers.google.com/auth/clients> and click **Create Client**. Then:
   - Application type: **Web application**.
   - Under **Authorized redirect URIs**, click **Add URI** and paste this: `http://localhost:8000/login/google/callback`
   - Click **Create**.
4. Google now shows a **Client ID** and a **Client secret**. It shows the secret only once, so copy both into `.env` right away:

```text
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
```

5. Stop the site and start it again.

While the site is only on your computer, you don't need to publish the app on Google's side. Its status stays "Testing", and you can log in anyway, because the site asks only for a name and an email.

If Google says `redirect_uri_mismatch`, the address in step 3 isn't exactly the one above. A change there works after 5 minutes, or sometimes after a few hours.

If the site says "Google didn't log you in" every time, the last lines of `storage/logs/laravel.log` say why. `invalid_client` means that one of the two values in `.env` isn't right.

## What goes in .env

Put quotes around a value with spaces in it. Never share this file, and never put it in git.

| Name | Value |
|---|---|
| `APP_NAME` | `"Say It to Onin"`, with the quotes. Only a cookie uses it. The pages get the name from `config/app.php`. |
| `APP_ENV` | `local` |
| `APP_KEY` | `php artisan key:generate` fills this in, once. After that, never change it. |
| `APP_DEBUG` | `true` shows the details when something breaks. On the live site it must be `false`. |
| `APP_URL` | `http://localhost:8000`. The login with Google works only at this address. |
| `DB_CONNECTION` | `pgsql` |
| `DB_HOST` | In Supabase, open the project, click **Connect** and choose **Session pooler**. Copy the host from there. |
| `DB_PORT` | `5432` |
| `DB_DATABASE` | `postgres` |
| `DB_USERNAME` | From the same place. It looks like `postgres.abcdefgh`. |
| `DB_PASSWORD` | The database password of the Supabase project |
| `DB_SSLMODE` | `require` |
| `DB_SCHEMA` | `app` |
| `GOOGLE_CLIENT_ID` | From Google. The steps are above. |
| `GOOGLE_CLIENT_SECRET` | From the same place. It's a password. |
| `NAME_MAX` | `40`, the longest name |
| `CONFESSION_MAX` | `5000`, the longest confession |
| `SESSION_DRIVER` | `cookie`. Another value can save visitors' IP addresses. |
| `SESSION_LIFETIME` | `1440` |
| `CACHE_STORE` | `file` |
| `QUEUE_CONNECTION` | `sync` |

The database checks the two limits too. To allow longer names or confessions, that check must change as well (SPEC.md, section 10).

## Create your own login, or change its password

Your page doesn't use Google. It has its own email and password.

```powershell
php artisan admin:create
```

It asks for an email and, twice, for a password of at least 12 characters. Nothing shows while you type the password. The new login replaces the old one and logs out every browser.

## See who sent a confession

On your page, click the eye beside the name. It shows the sender's Google name and email. Click the email to write to them, and click the eye again to hide it.

The confessions from before the Google login have no eye. Nobody had to log in then, so the site doesn't know who sent them.

## Turn confessions off and on

On your page, click **Turn off** or **Turn on**. It works from the next click of any visitor. People can still open what they sent.

## Download the CSV

On your page, click **Download CSV**. The file has every confession, with the sender's Google name and email, but not the old pictures. So don't share it. Supabase's free plan makes no backups, so download it now and then.

- An apostrophe before a text that starts with `=`, `+`, `-` or `@` is there on purpose. It stops the text from running as a formula.
- Excel changes a text that is only a number or a date. `007` shows as 7. Your page shows what people really wrote.

## Delete a confession

On your page, click the trash can beside the date, and then **Yes, delete it**.

This is forever, and nobody can bring it back. The sender can't see it anymore either. A CSV that you downloaded before still has it.

## When the database is paused

Supabase pauses a free project after a week with little use. The site then says "Something went wrong", or shows an error with "SQLSTATE" in it, and nothing can be sent.

1. Open the [Supabase dashboard](https://supabase.com/dashboard) and click the project.
2. Click **Resume project** and confirm.
3. Wait a few minutes and open the site again. Everything is still there.

You can do this for [up to one year after the pause](https://supabase.com/docs/guides/platform/free-project-pausing). Don't wait longer than that.

## Try it on your phone

**Over Wi-Fi, to see how it looks**

Google doesn't allow its login at an address like `http://192.168.1.23:8000`. So this way you can look at the login page and open your own page, but not go further. The phone and the computer must be on the same Wi-Fi.

1. Stop `composer run dev`, because it only answers this computer.
2. Type these:

```powershell
npm run build
php artisan serve --host=0.0.0.0 --port=8000
```

3. If Windows asks whether PHP may use the network, allow it.
4. In a second PowerShell window, type `ipconfig`. Look for "IPv4 Address" under your Wi-Fi, such as `192.168.1.23`.
5. On the phone, open `http://192.168.1.23:8000` with your own number. Type the `http://` too.
6. To see what people get in a chat, send yourself that address in Messenger and tap it there. "Continue with Google" has to open Chrome, or Safari on an iPhone. It then says that Google's login works only at `localhost`, because over Wi-Fi you can't go further.

The phone shows the last build. After a change in the design or a script, type `npm run build` again and reload the page.

If the phone can't open it, Windows may see your Wi-Fi as a public network. In Settings, go to Network & internet, Wi-Fi, and the properties of your network, and choose **Private network**.

Everyone on that Wi-Fi can open the site while it runs. Press Ctrl+C when you're done.

**With a USB cable, to log in and send too (Android only)**

1. Stop `composer run dev`, and type these:

```powershell
npm run build
php artisan serve --port=8000
```

2. On the phone, turn on **USB debugging** in the [developer options](https://developer.android.com/studio/debug/dev-options), and connect the cable.
3. In Chrome on the computer, open `chrome://inspect/#devices` and tick **Discover USB devices**. The phone asks if it may be debugged. Allow it.
4. Click **Port forwarding**. Type `8000` as the port and `localhost:8000` as the address, tick **Enable port forwarding**, and click **Done**.
5. In Chrome on the phone, open `http://localhost:8000`.

An iPhone can log in only once the site is online.

## Run the tests

```powershell
php artisan test
npm run test:browser
```

Run them one after the other, never at the same time. They use the schema `app_test`, so they never touch real confessions, and they never talk to Google. On a new computer, the second one first needs `npx playwright install chromium webkit`.

## Put the site online

[GO-LIVE.md](GO-LIVE.md) has every step, from the new database to the last check before you share the link. It also says what to do if something doesn't work, and how to keep the site open.
