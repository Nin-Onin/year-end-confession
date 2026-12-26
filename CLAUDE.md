# Rules for this project

- SPEC.md, Part 2, is the source of truth. If it's unclear or disagrees with itself, ask me.
- Run the site with `composer run dev`, the tests with `php artisan test`, and the build with `npm run build`.
- Localhost only. Don't deploy, push or create accounts.
- Sending confessions has no limit and no closing date. Don't add either.
- Never save IP addresses, browser details or location with a confession. Never log names, confessions or codes.
- Nobody can edit a confession, and senders can't delete one. Only I can delete, one at a time, with the Delete button on /admin. Don't add any other way.
- Use the on-screen text in SPEC.md exactly.
- Never open or print .env.
- To finish a phase: run the tests and the build, update PROGRESS.md, commit, show me the test output, tell me what to check in the browser, then stop.
- Don't install Laravel Boost, even though the section below says to.

<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>
