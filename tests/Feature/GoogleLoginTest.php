<?php

namespace Tests\Feature;

use App\Confessions\Confessions;
use App\Confessions\Sender;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Symfony\Component\HttpFoundation\Cookie;
use Tests\FakeConfessions;
use Tests\TestCase;
use Tests\Visitor;
use Throwable;

/**
 * SPEC.md, sections 4, 5 and 11, and check 29: logging in with Google. This is the real
 * login, and only Google's answers are made up.
 */
class GoogleLoginTest extends TestCase
{
    private const MARIA = [
        'sub' => '110169484474386276334',
        'name' => 'Maria Santos',
        'given_name' => 'Maria',
        'family_name' => 'Santos',
        'picture' => 'https://lh3.googleusercontent.com/a/maria',
        'email' => 'maria@gmail.com',
        'email_verified' => true,
    ];

    /** Google's codes look like this, and are about this long. */
    private const CODE = '4/0A-made-up-code-with-as-many-letters-as-the-ones-that-google-sends-back';

    private const FAILED = "Google didn't log you in. Try again, or use another Google account.";

    /** What the site says where Google's login can't open. */
    private const HOW_TO_GO_ON = [
        'To log in, open this page in Chrome or Safari.',
        "Google doesn't let people log in inside this app. Use the app's menu to open the page there, or copy the link.",
    ];

    /** What the browsers inside apps say about themselves. Some apps add their name. */
    private const ANDROID = 'Mozilla/5.0 (Linux; Android 14; SM-A546E Build/UP1A.231005.007; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/131.0.6778.135 Mobile Safari/537.36';

    private const IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/22B83';

    private Visitor $visitor;

    /** @var array<string, string> What the site last sent along to Google's login page. */
    private array $sentAlong = [];

    /** @var list<array{request: Request}> What the site asked Google by itself after that. */
    private array $asked = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.debug' => false]);
        $this->instance(Confessions::class, new FakeConfessions);
        $this->visitor = new Visitor($this);
    }

    public function test_the_button_leads_to_google_and_asks_only_for_what_the_site_needs(): void
    {
        $this->visitor->get('/')->assertSee('href="/login/google?to=welcome"', false);
        $this->visitor->get('/mine')->assertSee('href="/login/google?to=mine"', false);

        $first = $this->start();
        $second = $this->start();

        // New every time, so nobody can finish a login that someone else started.
        foreach (['state', 'code_challenge'] as $random) {
            $this->assertGreaterThanOrEqual(40, strlen($first[$random]));
            $this->assertNotSame($first[$random], $second[$random]);
        }

        $this->assertSame([
            'client_id' => 'the-id-of-the-tests',
            'redirect_uri' => 'http://localhost:8000/login/google/callback',
            'scope' => 'openid profile email',
            'response_type' => 'code',
            'code_challenge_method' => 'S256',
            'prompt' => 'select_account',
        ], Arr::except($first, ['state', 'code_challenge']));
    }

    public function test_after_googles_page_someone_is_logged_in(): void
    {
        $this->logIn(self::MARIA)->assertRedirect('/');

        // Google gets its code back, with the secret and the answer to the challenge.
        [$token, $account] = array_column($this->asked, 'request');
        parse_str((string) $token->getBody(), $sent);
        $this->assertSame(
            [self::CODE, 'the-secret-of-the-tests', 'http://localhost:8000/login/google/callback'],
            [$sent['code'], $sent['client_secret'], $sent['redirect_uri']],
        );
        $this->assertSame(
            $this->sentAlong['code_challenge'],
            rtrim(strtr(base64_encode(hash('sha256', $sent['code_verifier'], true)), '+/', '-_'), '='),
        );
        $this->assertSame('Bearer a-token', $account->getHeaderLine('Authorization'));

        foreach (['/' => 'Log out', '/name' => 'What should Onin call you?', '/mine' => 'Nothing sent with this account yet.'] as $page => $text) {
            $this->visitor->get($page)->assertOk()->assertSeeText($text)->assertDontSeeText('Continue with Google');
        }

        // The site keeps the ID number, the name and the email. The rest is dropped.
        $sender = $this->inTheCookie();
        $this->assertSame(['110169484474386276334', 'Maria Santos', 'maria@gmail.com', null], array_slice($sender, 0, 4));
        $this->assertCount(5, $sender);
        $this->assertStringNotContainsString('a-token', json_encode(app('session')->driver()->all()));
    }

    /**
     * An account without a name, one with a very long name, and one that isn't from Gmail.
     */
    #[TestWith([[], null])]
    #[TestWith([['name' => ' '], null])]
    #[TestWith([['name' => "Maria\nSantos "], 'Maria Santos'])]
    #[TestWith([['email' => "o'brien+onin@example.com", 'name' => 'A'], 'A'])]
    #[TestWith([['email_verified' => 'true', 'name' => 'A'], 'A'])]
    public function test_any_confirmed_account_works(array $account, ?string $name): void
    {
        $account += Arr::except(self::MARIA, 'name');

        $this->logIn($account)->assertRedirect('/');

        $this->assertSame($name, $this->inTheCookie()[1]);
        $this->assertWritesAs($account['email']);
    }

    public function test_the_login_goes_on_where_it_started_and_never_to_another_site(): void
    {
        foreach ([
            'welcome' => '/',
            'write' => '/write',
            'mine' => '/mine',
            'admin' => '/',
            '/admin' => '/',
            'https://example.com' => '/',
            '//example.com' => '/',
            '' => '/',
        ] as $to => $page) {
            $this->logIn(self::MARIA, $to)->assertRedirect(url($page));
        }

        $this->visitor->get('/login/google?to[]=mine')->assertRedirectContains('https://accounts.google.com/');
    }

    /**
     * @param  array<string, mixed>  $changes  How Google's answer is different from Maria's.
     */
    #[TestWith([['email_verified' => false]])]
    #[TestWith([['email_verified' => null]])]
    #[TestWith([['email_verified' => 'false']])]
    #[TestWith([['email' => null]])]
    #[TestWith([['email' => '']])]
    #[TestWith([['sub' => null]])]
    public function test_an_account_without_a_confirmed_email_is_not_logged_in(array $changes): void
    {
        $this->assertNotLoggedIn($this->logIn([...self::MARIA, ...$changes]));
    }

    public function test_a_login_that_was_cancelled_or_forged_logs_nobody_in(): void
    {
        $state = $this->start()['state'];

        foreach ([
            // "Cancel" on Google's page.
            ['error' => 'access_denied', 'state' => $state],
            ['code' => [self::CODE], 'state' => $state],
            [],
            // Someone else's login, put in a link. The right "state" is only in the browser
            // that started, and only once.
            ['code' => self::CODE, 'state' => 'another-state'],
            ['code' => self::CODE, 'state' => $state],
            ['code' => self::CODE],
        ] as $query) {
            $this->assertNotLoggedIn($this->visitor->get('/login/google/callback?'.http_build_query($query)));
        }

        $this->assertSame([], $this->asked);
    }

    public function test_someone_who_started_on_my_confessions_is_back_there_when_it_fails(): void
    {
        $this->start('mine');

        $this->visitor->get('/login/google/callback?error=access_denied')->assertRedirect('/mine');

        $this->visitor->get('/mine')->assertSeeTextInOrder(['Log in to read what you sent.', self::FAILED, 'Continue with Google']);
        // It shows once.
        $this->visitor->get('/mine')->assertDontSeeText(self::FAILED);
    }

    #[DataProvider('failures')]
    public function test_when_google_fails_the_log_gets_only_a_short_reason(Response|Throwable $answer, string $reason): void
    {
        $log = Log::spy();

        $this->assertNotLoggedIn($this->finish([$answer]));

        $log->shouldHaveReceived('warning')->once()->with("Google login failed: {$reason}");
        $log->shouldNotHaveReceived('error');
    }

    /**
     * @return array<string, array{Response|Throwable, string}>
     */
    public static function failures(): array
    {
        $answer = fn (int $status, mixed $body): Response => new Response($status, [], json_encode($body));

        return [
            'the secret in .env is wrong' => [$answer(401, ['error' => 'invalid_client', 'error_description' => 'No']), 'invalid_client'],
            'the code was used before' => [$answer(400, ['error' => 'invalid_grant', 'error_description' => 'maria@gmail.com']), 'invalid_grant'],
            'an answer in another form' => [$answer(400, ['error' => ['message' => 'maria@gmail.com']]), 'ClientException'],
            'something private as the reason' => [$answer(400, ['error' => 'maria@gmail.com']), 'ClientException'],
            'a page instead of data' => [new Response(502, [], '<h1>maria@gmail.com</h1>'), 'ServerException'],
            'no answer' => [new ConnectException('maria@gmail.com', new Request('POST', 'https://www.googleapis.com/')), 'ConnectException'],
        ];
    }

    /**
     * Google sends everyone back to APP_URL, and accepts no plain IP address there.
     */
    public function test_at_another_address_the_page_says_where_the_login_works(): void
    {
        foreach (['http://192.168.1.23:8000', 'http://127.0.0.1:8000', 'http://localhost:8001'] as $address) {
            $this->visitor->get("{$address}/login/google?to=mine")->assertRedirect("{$address}/mine");
            $this->visitor->get("{$address}/mine")->assertSeeText('Google login works only at http://localhost:8000.');
        }

        // Once the site is live. Onin may type the address with capital letters.
        foreach (['https://example.com', 'https://Example.com/'] as $address) {
            config(['app.url' => $address]);
            $this->visitor->get('https://example.com/login/google')->assertRedirectContains('https://accounts.google.com/');
        }
    }

    #[TestWith(['client_id', 'GOOGLE_CLIENT_ID'])]
    #[TestWith(['client_secret', 'GOOGLE_CLIENT_SECRET'])]
    public function test_the_log_says_which_key_is_missing(string $setting, string $name): void
    {
        config(["services.google.{$setting}" => '']);
        $this->withoutExceptionHandling();
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("{$name} is missing in .env.");

        $this->visitor->get('/login/google');
    }

    public function test_the_login_is_one_private_cookie_for_30_days(): void
    {
        $this->freezeSecond();
        $cookie = $this->cookieFrom($this->logIn(self::MARIA));

        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->assertSame(now()->addDays(30)->getTimestamp(), $cookie->getExpiresTime());
        // Encrypted, so nobody who sees the cookie can read who it is.
        $this->assertStringNotContainsStringIgnoringCase('maria', base64_decode(urldecode($cookie->getValue())));

        // A name doesn't make it last longer.
        $this->travel(10)->days();
        $cookie = $this->cookieFrom($this->visitor->post('/name', ['preferred_name' => 'Secret Admirer']));
        $this->assertSame(now()->addDays(20)->getTimestamp(), $cookie->getExpiresTime());

        // The browser drops it after 30 days. A copy of it stops working too.
        $this->travel(20)->days();
        $this->visitor->get('/write')->assertRedirect('/');
        $this->visitor->get('/mine')->assertSeeText('Continue with Google')->assertDontSee('maria@gmail.com');
    }

    public function test_the_cookie_is_secure_only_over_https(): void
    {
        $this->assertFalse($this->cookieFrom($this->logIn(self::MARIA))->isSecure());

        foreach (['http' => false, 'https' => true] as $scheme => $isSecure) {
            $answer = $this->visitor->post("{$scheme}://localhost/name", ['preferred_name' => 'Seatmate']);
            $this->assertSame($isSecure, $this->cookieFrom($answer)->isSecure());
        }
    }

    /**
     * A cookie lasts 30 days, and the site can change in that time.
     */
    #[TestWith([[]])]
    #[TestWith([['1', 'Maria Santos', 'maria@gmail.com']])]
    #[TestWith([['1', 'Maria Santos', 'maria@gmail.com', null, 'next month']])]
    #[TestWith([['id' => '1', 'mail' => 'maria@gmail.com']])]
    #[TestWith(['maria@gmail.com'])]
    public function test_a_cookie_from_another_version_of_the_site_counts_as_logged_out(array|string $saved): void
    {
        $prefix = CookieValuePrefix::create(Sender::COOKIE, app('encrypter')->getKey());
        $this->visitor->cookies[Sender::COOKIE] = Crypt::encryptString($prefix.json_encode($saved));

        $this->visitor->get('/')->assertOk()->assertSeeText('Continue with Google');
        $this->visitor->get('/mine')->assertOk()->assertSeeText('Continue with Google');
        $this->assertNobodyIsLoggedIn();

        // A new login takes its place.
        $this->logIn(self::MARIA)->assertRedirect('/');
        $this->assertWritesAs('maria@gmail.com');
    }

    /**
     * Browsers drop a cookie over 4 KB without saying so, and nobody could log in.
     */
    public function test_the_longest_names_and_email_fit_in_the_cookie(): void
    {
        $this->logIn([
            ...self::MARIA,
            'name' => str_repeat('😀', 500),
            'email' => str_repeat('m', 64).'@'.str_repeat('m', 185).'.com',
        ]);
        $cookie = $this->cookieFrom($this->visitor->post('/name', ['preferred_name' => str_repeat('😀', 40)]));

        $this->assertLessThan(4096, strlen((string) $cookie));
        $this->assertSame(str_repeat('😀', 100), $this->inTheCookie()[1]);
        $this->visitor->get('/write')->assertOk();
    }

    /**
     * Laravel keeps the last address in the session, and here Google's code is in it.
     */
    public function test_the_session_doesnt_keep_what_google_sent_back(): void
    {
        $this->logIn(self::MARIA)->assertRedirect('/');

        foreach ($this->visitor->cookies as $cookie) {
            $this->assertStringNotContainsString('as-many-letters-as-the-ones-that-google-sends', decrypt($cookie, false));
        }
    }

    /**
     * Many servers answer with an error when the headers are over 4 KB, and add a few themselves.
     */
    public function test_a_long_name_and_email_dont_make_the_headers_too_big(): void
    {
        $login = $this->logIn([
            ...self::MARIA,
            'name' => str_repeat('ñ', 121),
            'email' => str_repeat('m', 64).'@student.a-university-with-a-long-name.edu.ph',
        ]);
        $name = $this->visitor->post('/name', ['preferred_name' => str_repeat('😀', 40)])->assertRedirect('/write');

        $this->assertLessThan(3800, strlen((string) $login->headers));
        $this->assertLessThan(3800, strlen((string) $name->headers));
    }

    /**
     * Check 13.
     */
    public function test_logging_out_forgets_the_account_and_what_was_sent(): void
    {
        $this->logIn(self::MARIA);
        $this->visitor->email = 'maria@gmail.com';
        $this->visitor->writeAs('Secret Admirer')->send('Salamat, Onin.')->assertExactJson(['saved' => true]);
        $this->visitor->get('/sent')->assertOk();

        $this->visitor->post('/logout')->assertRedirect('/')->assertCookieExpired(Sender::COOKIE);

        foreach (['/', '/mine'] as $page) {
            $this->visitor->get($page)
                ->assertSeeText('Continue with Google')
                ->assertDontSee(['maria', 'Maria', 'Secret Admirer', 'Log out', "You're logged out."]);
        }
        $this->assertNobodyIsLoggedIn();

        // Nor does the next person on this phone see it.
        $this->logIn([...self::MARIA, 'sub' => '2', 'email' => 'ana@gmail.com']);
        $this->visitor->get('/sent')->assertRedirect('/');
        $this->visitor->get('/name')->assertDontSee('Secret Admirer');
    }

    /**
     * Two people share a browser, and the second one logs in without logging the first one out.
     */
    public function test_a_new_login_forgets_the_one_before(): void
    {
        $this->logIn(self::MARIA);
        $this->visitor->email = 'maria@gmail.com';
        $this->visitor->writeAs('Secret Admirer')->send('Salamat, Onin.');

        $this->logIn([...self::MARIA, 'sub' => '2', 'email' => 'ana@gmail.com']);

        $this->visitor->get('/sent')->assertRedirect('/');
        $this->visitor->get('/write')->assertRedirect('/name');
        $this->visitor->get('/name')->assertOk()->assertDontSee(['maria@gmail.com', 'Secret Admirer']);
        $this->assertWritesAs('ana@gmail.com');
    }

    /**
     * Google refuses its login in these, so the login opens in the phone's own browser. Only a
     * phone can follow these links.
     */
    #[DataProvider('appsWithALinkOut')]
    public function test_messenger_facebook_and_instagram_open_the_login_in_the_phones_browser(string $browser, string $link): void
    {
        foreach ([
            'http://localhost:8000/' => ['http', 'localhost:8000/login/google?to=welcome'],
            'http://localhost:8000/mine' => ['http', 'localhost:8000/login/google?to=mine'],
            // Facebook adds this to every link. The login doesn't need it.
            'https://say-it.example/?fbclid=abc' => ['https', 'say-it.example/login/google?to=welcome'],
        ] as $page => [$scheme, $login]) {
            $href = strtr($link, ['{scheme}' => $scheme, '{login}' => $login, '{encoded}' => rawurlencode("{$scheme}://{$login}")]);

            $this->visitor->get($page, ['User-Agent' => $browser])
                ->assertSeeText('Continue with Google')
                ->assertSee('<a href="'.$href.'" class="button button-google', false)
                // The way it was before is there for when no other browser opens.
                ->assertSeeInOrder(['<div role="status">', 'hidden', ...self::HOW_TO_GO_ON, 'Copy link'], false);
        }
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function appsWithALinkOut(): array
    {
        $chrome = 'intent://{login}#Intent;scheme={scheme};package=com.android.chrome;end';
        $safari = 'x-safari-{scheme}://{login}';

        return [
            'Messenger on Android' => [self::ANDROID.' [FB_IAB/Orca-Android;FBAV/487.0.0.42.109;]', $chrome],
            'Facebook on Android' => [self::ANDROID.' [FB_IAB/FB4A;FBAV/492.0.0.64.71;]', $chrome],
            'Instagram on Android' => [self::ANDROID.' Instagram 361.0.0.46.88 Android (34/14; 450dpi; samsung; SM-A546E)', $chrome],
            'Messenger on an iPhone' => [self::IPHONE.' [FBAN/MessengerForiOS;FBAV/485.0.0.36.108;FBDV/iPhone15,2]', $safari],
            'Facebook on an iPhone' => [self::IPHONE.' [FBAN/FBIOS;FBAV/485.0.0.36.108;FBDV/iPhone15,2]', $safari],
            'Instagram on an iPhone' => [self::IPHONE.' Instagram 345.0.0.24.91 (iPhone14,5; iOS 18_1; en_US)', 'instagram://extbrowser/?url={encoded}'],
        ];
    }

    /**
     * Google refuses its login here too, but a link out can end on an error page.
     */
    #[DataProvider('otherApps')]
    public function test_inside_any_other_app_the_site_says_how_to_go_on(string $browser): void
    {
        foreach (['/', '/mine'] as $page) {
            $this->visitor->get($page, ['User-Agent' => $browser])
                ->assertSeeTextInOrder([...self::HOW_TO_GO_ON, 'Copy link'])
                ->assertSee('data-copy="http://localhost:8000"', false)
                ->assertDontSeeText('Continue with Google')
                ->assertDontSee('/login/google', false);
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function otherApps(): array
    {
        return [
            'an iPhone' => [self::IPHONE],
            'Android' => [self::ANDROID],
        ];
    }

    #[DataProvider('realBrowsers')]
    public function test_a_real_browser_gets_the_button(string $browser): void
    {
        $this->visitor->get('/', ['User-Agent' => $browser])
            ->assertSeeText('Continue with Google')
            ->assertSee('<a href="/login/google?to=welcome" class="button button-google', false)
            ->assertDontSeeText('open this page in Chrome or Safari');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function realBrowsers(): array
    {
        $iphone = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko)';
        $android = 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko)';
        $windows = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)';

        return [
            'Safari on an iPhone' => ["{$iphone} Version/18.1 Mobile/15E148 Safari/604.1"],
            'Chrome on an iPhone' => ["{$iphone} CriOS/131.0.6778.73 Mobile/15E148 Safari/604.1"],
            'Firefox on an iPhone' => ["{$iphone} FxiOS/133.0 Mobile/15E148 Safari/605.1.15"],
            'Chrome on Android' => ["{$android} Chrome/131.0.0.0 Mobile Safari/537.36"],
            'Samsung Internet' => ["{$android} SamsungBrowser/27.0 Chrome/125.0.0.0 Mobile Safari/537.36"],
            'Firefox on Android' => ['Mozilla/5.0 (Android 14; Mobile; rv:133.0) Gecko/133.0 Firefox/133.0'],
            'Edge' => ["{$windows} AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Edg/131.0.0.0"],
            'Firefox' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:133.0) Gecko/20100101 Firefox/133.0'],
            'no browser at all, such as a link preview' => [''],
        ];
    }

    /**
     * Goes as far as Google's login page, and returns what the site sent along.
     *
     * @return array<string, string>
     */
    private function start(string $to = 'welcome'): array
    {
        $loginPage = $this->visitor->get('/login/google?'.http_build_query(['to' => $to]))->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/', $loginPage);
        parse_str(parse_url($loginPage, PHP_URL_QUERY), $sentAlong);

        return $this->sentAlong = $sentAlong;
    }

    /**
     * Starts, and comes back from Google. When the site then asks Google who this is, it
     * gets these answers.
     *
     * @param  list<Response|Throwable>  $answers
     */
    private function finish(array $answers, string $to = 'welcome'): TestResponse
    {
        $this->asked = [];
        $google = HandlerStack::create(new MockHandler($answers));
        $google->push(Middleware::history($this->asked));
        config(['services.google.guzzle.handler' => $google]);

        $state = $this->start($to)['state'];

        // Everything that Google adds to the address.
        return $this->visitor->get('/login/google/callback?'.http_build_query([
            'state' => $state,
            'iss' => 'https://accounts.google.com',
            'code' => self::CODE,
            'scope' => 'email profile openid https://www.googleapis.com/auth/userinfo.email https://www.googleapis.com/auth/userinfo.profile',
            'authuser' => '0',
            'hd' => 'student.a-university-with-a-long-name.edu.ph',
            'prompt' => 'select_account',
        ]));
    }

    /**
     * @param  array<string, mixed>  $account
     */
    private function logIn(array $account, string $to = 'welcome'): TestResponse
    {
        return $this->finish([
            new Response(200, [], json_encode(['access_token' => 'a-token', 'expires_in' => 3599, 'token_type' => 'Bearer'])),
            new Response(200, [], json_encode($account)),
        ], $to);
    }

    /**
     * Write tells the server which account it was opened with.
     */
    private function assertWritesAs(string $email): void
    {
        $this->visitor->post('/name', ['preferred_name' => 'Seatmate'])->assertRedirect('/write');
        $this->visitor->get('/write')->assertSee('name="account" value="'.e($email).'"', false);
    }

    private function assertNotLoggedIn(TestResponse $answer): void
    {
        $answer->assertRedirect('/')->assertCookieMissing(Sender::COOKIE);

        $this->visitor->get('/')->assertOk()->assertSeeTextInOrder([self::FAILED, 'Continue with Google']);
        $this->assertNobodyIsLoggedIn();
    }

    private function assertNobodyIsLoggedIn(): void
    {
        $this->visitor->post('/name', ['preferred_name' => 'Secret Admirer'])->assertRedirect('/');

        foreach (['/name', '/write', '/sent'] as $page) {
            $this->visitor->get($page)->assertRedirect('/');
        }
    }

    private function cookieFrom(TestResponse $response): Cookie
    {
        return collect($response->headers->getCookies())
            ->sole(fn (Cookie $cookie): bool => $cookie->getName() === Sender::COOKIE);
    }

    /**
     * @return array{string, ?string, string, ?string, int}
     */
    private function inTheCookie(): array
    {
        $decrypted = decrypt($this->visitor->cookies[Sender::COOKIE], false);

        return json_decode(substr($decrypted, strpos($decrypted, '|') + 1), true);
    }
}
