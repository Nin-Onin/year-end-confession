<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PDOException;

/**
 * Creates Onin's login or changes it (SPEC.md, section 6). It asks for everything,
 * because a password typed after the command would stay in the terminal's history.
 */
#[Signature('admin:create')]
#[Description("Create Onin's login, or change its email and password")]
class CreateAdmin extends Command
{
    private const MIN_LENGTH = 12;

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Run this in a terminal, so it can ask for your email and password.');

            return self::FAILURE;
        }

        $email = $this->askForEmail();
        $password = $this->askForPassword();

        try {
            DB::transaction(function () use ($email, $password): void {
                // There's only one account, so the new one takes its place. That also
                // logs out every browser, because the account they knew is gone.
                User::query()->delete();
                User::query()->create(['name' => 'Onin', 'email' => $email, 'password' => $password]);
            });
        } catch (PDOException $e) {
            report($e);
            $this->error("Not saved. Check your connection and that the database isn't paused, then run this again.");

            return self::FAILURE;
        }

        $this->info('Saved. Log in at '.url('/admin/login'));

        return self::SUCCESS;
    }

    private function askForEmail(): string
    {
        while (true) {
            $email = Str::lower((string) $this->ask('Email'));

            if (filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
                return $email;
            }

            $this->error("That doesn't look like an email address. Try again.");
        }
    }

    /**
     * Asks twice, because nobody can see a typing mistake. If the terminal can't hide
     * what is typed, "false" makes this stop instead of showing it.
     */
    private function askForPassword(): string
    {
        while (true) {
            $password = (string) $this->secret('Password, at least '.self::MIN_LENGTH.' characters. Nothing shows while you type', false);

            if (Str::length($password) < self::MIN_LENGTH) {
                $this->error('Too short. Use at least '.self::MIN_LENGTH.' characters.');

                continue;
            }

            if ($password === $this->secret('The same password again', false)) {
                return $password;
            }

            $this->error("Those two don't match. Try again.");
        }
    }
}
