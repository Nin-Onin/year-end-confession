<?php

namespace Tests;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/**
 * One visitor's browser. It keeps its own cookies from page to page, so a test can
 * have two people on the site.
 */
final class Visitor
{
    public const BROWSER = 'TestBrowser/1.0 (SomePhone 15)';

    /** @var array<string, string> */
    public array $cookies = [];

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

        $server = ['REMOTE_ADDR' => $this->ip, 'HTTP_USER_AGENT' => self::BROWSER];

        foreach ($headers as $header => $value) {
            $server['HTTP_'.strtoupper(str_replace('-', '_', $header))] = $value;
        }

        $response = $this->test->call($method, $path, $fields, $this->cookies, $files, $server);

        foreach ($response->headers->getCookies() as $cookie) {
            if ($cookie->isCleared()) {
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

    public function writeAs(string $name): self
    {
        $this->name = $name;
        $this->post('/name', ['anonymous_name' => $name])->assertRedirect('/write');

        return $this;
    }

    /**
     * Sends the way the page's script does.
     *
     * @param  array<string, mixed>  $fields
     * @param  list<UploadedFile>  $pictures
     */
    public function send(string $confession, array $fields = [], array $pictures = []): TestResponse
    {
        return $this->request(
            'POST',
            '/write',
            $this->writeForm($confession, $fields),
            ['Accept' => 'application/json'],
            ['pictures' => $pictures],
        );
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    public function writeForm(string $confession, array $fields = []): array
    {
        return $fields + [
            'anonymous_name' => $this->name,
            'confession' => $confession,
            'submit_key' => (string) Str::uuid(),
            'step' => 'send',
        ];
    }

    /**
     * The code on the Sent page.
     */
    public function code(): string
    {
        preg_match('/[A-Z0-9]{5}-[A-Z0-9]{5}/', $this->get('/sent')->assertOk()->getContent(), $found);

        return $found[0];
    }
}
