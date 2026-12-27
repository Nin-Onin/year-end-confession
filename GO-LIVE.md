# Put the site online

The code is ready. These steps need your accounts, your card and your passwords, so only you can do them. Go from top to bottom.

**Cost:** Laravel Cloud is free for the first month, then $5 to $7 a month. It asks for a card at the start. Supabase and Google are free.

**First:** the newest code must be on GitHub, on the branch `master`.

The buttons were checked in the official guides on 27 December 2026. If one has another name by now, look for the closest one.

## 1. Make a new, empty database

The one on your computer is full of test messages, so the live site gets its own. Keep the old one for testing. Supabase's free plan allows two.

1. Open the [Supabase dashboard](https://supabase.com/dashboard) and create a new project.
   - Region: **Singapore**. You can't change it later.
   - Let Supabase make the password, and save it somewhere safe. You need it in step 3.
2. Open the **SQL Editor** and run this: `create schema app;`
3. Open the [Database Settings](https://supabase.com/dashboard/project/_/database/settings). Under **Connection pooling**, set **Pool Size** to `20` and save.
4. Click **Connect** at the top and choose **Session pooler**. Keep this page open.

## 2. Make a new Google secret

The live site gets a fresh one.

1. Open [Google's Clients page](https://console.developers.google.com/auth/clients), choose your project, and click your client.
2. Click **Add Secret**. Copy the new secret right away, because Google shows it only once. If there are two already, disable and delete the older one first.
3. On your computer, put it in `.env` after `GOOGLE_CLIENT_SECRET=`. Stop the site, start it again, and log in once to see that it works.
4. Back at Google, click **Disable** beside every older secret, and then delete it.

## 3. Put the site on Laravel Cloud

1. Make an account at [cloud.laravel.com](https://cloud.laravel.com) and choose the **Starter** plan.
2. Set a spending limit: **Organization**, **Settings**, **Billing**, **Spending limit**. `$10` is enough, and it sends you a warning before you get there. If you also switch on **Stop all compute**, the site goes offline at the limit.
3. Click **+ New application**, then **Continue with GitHub**. Choose the repository `year-end-confession`, name it `say-it-to-onin`, and pick the region **Singapore** (`ap-southeast-1`). The name becomes a part of the address.
4. Open the settings of the environment. Under **Deployments**, type the build commands:

   ```text
   composer install --no-dev
   npm ci --include=dev
   npm run build
   php artisan optimize
   ```

   And the deploy command:

   ```text
   php artisan migrate --force
   ```

   Leave the PHP version as it is. Both 8.5 and 8.6 were tested.

5. In the same settings, find the environment variables and paste this. Then fill in the empty lines with the table below.

   ```text
   APP_NAME="Say It to Onin"
   APP_ENV=production
   APP_KEY=
   APP_DEBUG=false
   APP_URL=http://localhost
   DB_CONNECTION=pgsql
   DB_HOST=
   DB_PORT=5432
   DB_DATABASE=postgres
   DB_USERNAME=
   DB_PASSWORD=
   DB_SSLMODE=require
   DB_SCHEMA=app
   GOOGLE_CLIENT_ID=
   GOOGLE_CLIENT_SECRET=
   NAME_MAX=40
   CONFESSION_MAX=5000
   SESSION_DRIVER=cookie
   SESSION_LIFETIME=1440
   CACHE_STORE=file
   QUEUE_CONNECTION=sync
   ```

   | Name | Where it comes from |
   |---|---|
   | `APP_KEY` | On your computer, type `php artisan key:generate --show`. Copy the whole line, with `base64:` in front. This only shows a new key and changes nothing. |
   | `DB_HOST` and `DB_USERNAME` | The Supabase page from step 1. The name looks like `postgres.abcdefgh`. |
   | `DB_PASSWORD` | The password from step 1 |
   | `GOOGLE_CLIENT_ID` | The same as in `.env` on your computer |
   | `GOOGLE_CLIENT_SECRET` | The new one from step 2 |

   If a deployment started by itself before this, it fails. That's fine.

6. Click the **App** cluster. 512 MiB and one replica are enough. Turn on **Scheduler**, which keeps the database awake, and save.
7. Click **Deploy** and wait until it's done. Laravel Cloud now shows the address of your site. It ends in `.laravel.cloud`.
8. Go back to the environment variables. Put that address in `APP_URL`, with `https://` in front, and deploy again.
9. Open the **Commands** tab and click **Open console**. Type `php artisan admin:create` and choose your email and password.

## 4. Tell Google the new address

Put your own address in place of `ADDRESS`.

1. On [Google's Clients page](https://console.developers.google.com/auth/clients), click your client. Under **Authorized redirect URIs**, add `https://ADDRESS/login/google/callback` and save. Keep the one with `localhost`, so your computer still works.
2. On the [Branding page](https://console.developers.google.com/auth/branding), fill in the home page `https://ADDRESS/` and the privacy policy `https://ADDRESS/privacy`. Under **Authorized domains**, add `ADDRESS`. Save.
3. On the [Audience page](https://console.developers.google.com/auth/audience), click **Publish app**. Without this, school and work accounts may not get in. Google doesn't have to check the app, because it asks only for a name and an email.

The new address works after 5 minutes, or sometimes after a few hours.

## 5. Check it before you share the link

| Do this | This should happen |
|---|---|
| Type the address with `http://` in front | It changes to `https://`. |
| Do everything once on an iPhone in Safari, and once on an Android phone in Chrome: log in, write, send, read it in My confessions, log out | Everything works, and `/admin` shows the message. |
| Send yourself the link in Messenger | It shows a title, a line of text and a picture. |
| Tap that link in Messenger, then "Continue with Google" | The login opens in Chrome or Safari. |
| Send a message with `<script>`, quotes, ñ and emoji in it, and a very long one | Both are sent. Laravel Cloud has a firewall in front of every site, and it must not stop them. |
| On your phone, turn off Wi-Fi. Open `/admin/login` and type a wrong password 6 times. Then log in on your computer. | The phone has to wait, and the computer gets in. If the computer has to wait too, tell Claude before you share the link. |
| After 12 hours, open **Logs** and look for "The database is awake" | It's there at least twice. |

Then delete your test messages on `/admin`.

One check can't be done online, because it needs 100 Google accounts: 100 people who send at the same moment. It passed on a copy of the live site, on your computer.

## If something doesn't work

Look in **Logs** first. The site never writes names, emails or messages there, so you can copy those lines to Claude.

| What you see | What to do |
|---|---|
| The deployment stops with "no schema has been selected to create in" | Do step 1.2, and deploy again. |
| "SQLSTATE[08006]" in the logs | The database didn't answer. Check `DB_HOST`, `DB_USERNAME` and `DB_PASSWORD`, and that the project isn't paused. |
| "No application encryption key has been specified" | `APP_KEY` is empty. |
| "Google login works only at …" | `APP_URL` isn't the address that you opened. Change it and deploy again. |
| Google says `redirect_uri_mismatch` | The address in step 4.1 isn't exactly right, or Google needs a few hours. |
| "Google didn't log you in" every time, and `invalid_client` in the logs | `GOOGLE_CLIENT_SECRET` isn't the new one. |
| "This command is prohibited from running in this environment" | Nothing is broken. The live site refuses commands that would delete the whole database, such as `php artisan migrate:fresh`. |

After every change of a variable, deploy again.

## Keep the site open

- **Every push goes online.** From now on, new code on `master` at GitHub is put online by itself.
- **Download the CSV once a week.** Supabase's free plan makes no backups, so the CSV is your only copy.
- **If the site says "Something went wrong" on every page,** the database may be paused. README.md says how to wake it up.
- **Never change `APP_KEY`.** A new one logs everybody out.
- **If someone floods the site,** click **Turn off** on `/admin`.
- **To use your own domain,** open **Network settings** in Laravel Cloud and click **Add domain**. Then change `APP_URL`, deploy again, and repeat step 4 with the new address.
