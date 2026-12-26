<?php

namespace Tests;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Socialite\Facades\Socialite;

/**
 * One visitor's browser. It keeps its own cookies from page to page, so a test can
 * have two people on the site.
 */
final class Visitor
{
    public const BROWSER = 'TestBrowser/1.0 (SomePhone 15)';

    /** @var array<string, string> */
    public array $cookies = [];

    /** The Google account that is logged in. */
    public string $email = '';

    public string $name = '';

    public function __construct(
        private readonly TestCase $test,
        private readonly string $ip = '203.0.113.1',
    ) {}

    /**
     * @param  array<string, string>  $headers
     */
    public function get(string $path, array $headers = []): TestResponse
    {
        return $this->request('GET', $path, [], $headers);
    }

    /**
     * An ordinary form post, as if the page's script didn't load.
     *
     * @param  array<string, mixed>  $fields
     * @param  array<string, string>  $headers
     */
    public function post(string $path, array $fields = [], array $headers = []): TestResponse
    {
        return $this->request('POST', $path, $fields, $headers);
    }

    /**
     * @param  array<string, string>  $headers
     * @param  array<string, mixed>  $files
     */
    public function request(string $method, string $path, array $fields = [], array $headers = [], array $files = []): TestResponse
    {
        // A test uses one app for every request. On the real site each request starts
        // fresh, so clear what the last visitor left behind.
        app('session')->driver()->flush();
        app('cookie')->flushQueuedCookies();
        app('auth')->forgetGuards();
        Socialite::forgetDrivers();
        foreach (Route::getRoutes()->getRoutes() as $route) {
            $route->flushController();
        }

        $server = ['REMOTE_ADDR' => $this->ip, 'HTTP_USER_AGENT' => self::BROWSER];

        foreach ($headers as $header => $value) {
            $server['HTTP_'.strtoupper(str_replace('-', '_', $header))] = $value;
        }

        $response = $this->test->call($method, $path, $fields, $this->cookies, $files, $server);

        foreach ($response->headers->getCookies() as $cookie) {
            // By the clock of the test. Symfony's isCleared() goes by the real one.
            if ($cookie->getExpiresTime() !== 0 && $cookie->getExpiresTime() <= now()->getTimestamp()) {
                unset($this->cookies[$cookie->getName()]);
            } else {
                $this->cookies[$cookie->getName()] = $cookie->getValue();
            }
        }

        return $response;
    }

    /**
     * Logs in as Onin, with an account that was made up for the test.
     */
    public function logIn(?User $account = null, string $password = 'password'): self
    {
        $account ??= User::factory()->create();
        $this->post('/admin/login', ['email' => $account->email, 'password' => $password])->assertRedirect('/admin');

        return $this;
    }

    /**
     * Logs in with Google, the whole way. FakeGoogle plays Google's part.
     */
    public function logInWithGoogle(string $email): self
    {
        FakeGoogle::takeOver();
        $this->email = $email;

        $loginPage = $this->get('/login/google')->assertRedirectContains(FakeGoogle::LOGIN_PAGE)->headers->get('Location');
        parse_str(parse_url($loginPage, PHP_URL_QUERY), $asked);
        $back = http_build_query(['code' => $email, 'state' => $asked['state']]);
        $this->get("/login/google/callback?{$back}")->assertRedirect('/name');

        return $this;
    }

    /**
     * Someone who isn't logged in yet does that first, with a Google account of their own.
     */
    public function writeAs(string $name): self
    {
        if ($this->email === '') {
            $this->logInWithGoogle(Str::lower(Str::random(16)).'@gmail.com');
        }

        $this->name = $name;
        $this->post('/name', ['preferred_name' => $name])->assertRedirect('/write');

        return $this;
    }

    /**
     * Sends the way the page's script does.
     *
     * @param  array<string, mixed>  $fields
     */
    public function send(string $confession, array $fields = []): TestResponse
    {
        return $this->post('/write', $this->writeForm($confession, $fields), ['Accept' => 'application/json']);
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    public function writeForm(string $confession, array $fields = []): array
    {
        return $fields + [
            'account' => $this->email,
            'preferred_name' => $this->name,
            'confession' => $confession,
            'submit_key' => (string) Str::uuid(),
            'step' => 'send',
        ];
    }
}
