<?php

namespace Tests;

use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;

/**
 * Plays Google's part, so no test talks to Google. Its login page asks for an email and sends
 * that back as the code. GoogleLoginTest covers what the site really asks Google.
 */
final class FakeGoogle extends GoogleProvider
{
    public const LOGIN_PAGE = '/_test/google';

    public static function takeOver(): void
    {
        // Not "self", because Laravel runs this function as a part of its own class.
        Socialite::extend('google', fn () => Socialite::buildProvider(FakeGoogle::class, config('services.google')));
    }

    /**
     * What Google says about the account with this email. The same email is always the same
     * account, and "maria.santos@gmail.com" is Maria Santos.
     *
     * @return array<string, mixed>
     */
    public static function account(string $email): array
    {
        return [
            'sub' => sprintf('1%010d%010d', crc32($email), crc32(strrev($email))),
            'name' => Str::title(str_replace('.', ' ', Str::before($email, '@'))),
            'picture' => 'https://lh3.googleusercontent.com/a/a-picture',
            'email' => $email,
            'email_verified' => true,
        ];
    }

    public function getAccessTokenResponse($code)
    {
        return ['access_token' => $code];
    }

    protected function getAuthUrl($state)
    {
        return $this->buildAuthUrlFromBase(url(self::LOGIN_PAGE), $state);
    }

    protected function getUserByToken($token)
    {
        return self::account($token);
    }
}
