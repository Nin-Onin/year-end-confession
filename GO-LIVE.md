# Put the site online

The code is ready for [Railway](https://railway.com). These steps need your accounts and your passwords, so only you can do them. Go from top to bottom.

**Your addresses, once it's online:**

| Page | Address | Who can open it |
|---|---|---|
| The website | `https://sayitonin.up.railway.app` | Everyone. This is the link you share. |
| Your admin page | `https://sayitonin.up.railway.app/admin` | Only you, with the email and password from step 3.8 |

**Cost:** nothing, and no card. Railway is free for the first 30 days. After that, you switch to its Free plan (see "Keep the site open"). Supabase and Google are free too.

**First:** the newest code must be on GitHub, on the branch `master`.

The buttons were checked in the official guides on 27 December 2026. If one has another name by now, look for the closest one.

## 1. Make a new, empty database

The one on your computer is full of test messages, so the live site gets its own. Keep the old one for testing. Supabase's free plan allows two.

1. Open the [Supabase dashboard](https://supabase.com/dashboard) and create a new project.
   - Region: **Singapore**. You can't change it later.
   - Let Supabase make the password, and save it somewhere safe. You need it in step 3.
2. Open the **SQL Editor**, paste all of this, and click **Run**:

   ```sql
   create schema app;

   create extension if not exists pg_cron with schema pg_catalog;
   grant usage on schema cron to postgres;
   grant all privileges on all tables in schema cron to postgres;
   create extension if not exists pg_net with schema extensions;

   select cron.schedule(
     'Keep the database awake',
     '7,9 */6 * * *',
     $$ select net.http_get('https://sayitonin.up.railway.app/', timeout_milliseconds := 30000) $$
   );
   ```

   The first line makes a place for the messages. The rest opens your website every six hours. Without that, Supabase pauses a free database after a quiet week.
3. Click **Connect** at the top and choose **Session pooler**. Keep this page open.

## 2. Make a new Google secret

The live site gets a fresh one.

1. Open [Google's Clients page](https://console.developers.google.com/auth/clients), choose your project, and click your client.
2. Click **Add Secret**. Copy the new secret right away, because Google shows it only once. If there are two already, disable and delete the older one first.
3. On your computer, put it in `.env` after `GOOGLE_CLIENT_SECRET=`. Stop the site, start it again, and log in once to see that it works.
4. Back at Google, click **Disable** beside every older secret, and then delete it.

## 3. Put the site on Railway

1. Open [railway.com](https://railway.com) and log in with GitHub, with the account that has the repository. If it asks, accept its terms. It may say "Limited Trial". That's fine.
2. Click **New** on the left, and then **GitHub** below the text box. (In Railway's older design, it's **New Project** and then **GitHub Repository**.) The first time, Railway sends you to GitHub. There, choose **Only select repositories**, pick `year-end-confession`, and click **Install**. Back on Railway, choose `year-end-confession`.

   You now see a box with that name. (If not, open **Architecture** on the left.) If Railway starts to build right away, let it. This first try can't work yet, because the settings are missing. Never mind the places where you can type a question. That's Railway's AI, and you don't need it.
3. Click the box and open **Variables**. If Railway suggests some by itself, don't add them. Click **RAW Editor** and paste this. Fill in the six empty lines with the table below, and save.

   ```text
   APP_NAME="Say It to Onin"
   APP_ENV=production
   APP_KEY=
   APP_DEBUG=false
   APP_URL=https://sayitonin.up.railway.app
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
   LOG_CHANNEL=stderr
   COMPOSER_NO_DEV=1
   PORT=8080
   ```

   | Name | Where it comes from |
   |---|---|
   | `APP_KEY` | On your computer, type `php artisan key:generate --show`. Copy the whole line, with `base64:` in front. This only shows a new key and changes nothing. |
   | `DB_HOST` and `DB_USERNAME` | The Supabase page from step 1. The name looks like `postgres.abcdefgh`. |
   | `DB_PASSWORD` | The password from step 1 |
   | `GOOGLE_CLIENT_ID` | The same as in `.env` on your computer |
   | `GOOGLE_CLIENT_SECRET` | The new one from step 2 |

4. In the same box, open **Settings** (not the one on the left) and find **Networking**. Click **Generate Domain**. If it asks for a port, type `8080`. Then click the pencil beside the new address and change its first part to `sayitonin`, so it says `sayitonin.up.railway.app`.
5. Still in **Settings**, find **Region** and choose **Southeast Asia (Singapore)**. That's close to your visitors and to the database.
6. Still in **Settings**, find **Deploy**. Add a **Pre-deploy Command** there (a small link, such as "Add pre-deploy step") and type `php artisan migrate --force`. It makes the tables. Leave **Custom Start Command** empty.
7. Click **Deploy** at the top and wait a few minutes, until the box shows a green check mark. Then open `https://sayitonin.up.railway.app`. You should see "Log in to message Onin". The Google button works after step 4.
8. Make your admin account. In the same box, open **Console**. Type `cd /app` and press Enter. Then type `php artisan admin:create`, press Enter, and choose your email and password. The password needs at least 12 characters, and nothing shows while you type it.

Now you can log in at `https://sayitonin.up.railway.app/admin`, on any computer or phone.

## 4. Tell Google the new address

1. On [Google's Clients page](https://console.developers.google.com/auth/clients), click your client. Under **Authorized redirect URIs**, add this line and save. Keep the one with `localhost`, so your computer still works.

   ```text
   https://sayitonin.up.railway.app/login/google/callback
   ```

2. On the [Branding page](https://console.developers.google.com/auth/branding), fill in these three and save.

   | Field | What to type |
   |---|---|
   | Application home page | `https://sayitonin.up.railway.app/` |
   | Privacy policy | `https://sayitonin.up.railway.app/privacy` |
   | Authorized domain | `sayitonin.up.railway.app` |

3. On the [Audience page](https://console.developers.google.com/auth/audience), click **Publish app**. Without this, school and work accounts may not get in. Google doesn't have to check the app, because it asks only for a name and an email.

The new address works after 5 minutes, or sometimes after a few hours.

## 5. Check it before you share the link

| Do this | This should happen |
|---|---|
| Type the address with `http://` in front | It changes to `https://`. |
| Do everything once on an iPhone in Safari, and once on an Android phone in Chrome: log in, write, send, read it in My confessions, log out | Everything works, and `/admin` shows the message. |
| Send yourself the link in Messenger | It shows a title, a line of text and a picture. |
| Tap that link in Messenger, then "Continue with Google" | The login opens in Chrome or Safari. |
| Send a message with `<script>`, quotes, ñ and emoji in it, and a very long one | Both are sent, and look exactly as you typed them. |
| On your phone, turn off Wi-Fi. Open `/admin/login` and type a wrong password 6 times. Then log in on your computer. | The phone has to wait, and the computer gets in. If the computer has to wait too, tell Claude before you share the link. |
| The next day, run this in Supabase's **SQL Editor**: `select created, status_code from net._http_response order by created desc;` | The newest line says `200`. The visits that keep the database awake work. |

Then delete your test messages on `/admin`.

One check can't be done online, because it needs 100 Google accounts: 100 people who send at the same moment. It passed on a copy of the live site, on your computer.

## If something doesn't work

Look at the logs first: click the box, open **Deployments**, and click the newest one. The site never writes names, emails or messages there, so you can copy those lines to Claude.

| What you see | What to do |
|---|---|
| The deployment stops with "no schema has been selected to create in" | Do step 1.2, and deploy again. |
| `08006` in the logs | The database didn't answer. Check `DB_HOST`, `DB_USERNAME` and `DB_PASSWORD`, and that the project isn't paused. |
| `42P01` in the logs | The tables are missing. Do step 3.6, and deploy again. |
| "No application encryption key has been specified" | `APP_KEY` is empty. |
| "The train has not arrived at the station" | That's Railway's own page. The address isn't connected yet, so look at step 3.4. If the site was online before, the 30 days or the free $5 are used up (see "Keep the site open"). |
| "Google login works only at …" | `APP_URL` isn't the address that you opened. Change it and deploy again. |
| Google says `redirect_uri_mismatch` | The line in step 4.1 isn't exactly right, or Google needs a few hours. |
| "Google didn't log you in" every time, and `invalid_client` in the logs | `GOOGLE_CLIENT_SECRET` isn't the new one. |
| "This command is prohibited from running in this environment" | Nothing is broken. The live site refuses commands that would delete the whole database, such as `php artisan migrate:fresh`. |

After every change in **Variables** or **Settings**, click **Deploy** at the top.

## Keep the site open

- **After 30 days, choose the Free plan.** Railway's trial ends then, and the site stops. Open [Plans](https://railway.com/workspace/plans) and choose **Free**. Then open **Deployments**, click the three dots beside the newest one, and choose **Redeploy**. No message is lost, because they are all in Supabase.
- **On the Free plan, the site sleeps** when nobody has opened it for about 10 minutes. The next visitor waits a few seconds. If they see an error page instead, opening the link again helps.
- **Railway also chooses the region then.** If that's far from your database in Singapore, each page takes about 3 seconds. Everything still works.
- **The Free plan includes $5 of use a month.** If that's ever used up, the site stops until the next month. The [Usage page](https://railway.com/workspace/usage) shows how much is left.
- **Every push goes online.** From now on, new code on `master` at GitHub is put online by itself.
- **Download the CSV once a week.** Supabase's free plan makes no backups, so the CSV is your only copy.
- **If the site says "Something went wrong" on every page,** the database may be paused. README.md says how to wake it up.
- **Never change `APP_KEY`.** A new one logs everybody out.
- **If someone floods the site,** click **Turn off** on `/admin`.
- **Railway's Hobby plan costs $5 a month,** and you don't need it. With it, the site never sleeps, stays in Singapore, and can have an address of its own, such as `sayitonin.com`.
