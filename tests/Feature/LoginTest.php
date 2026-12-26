<?php

namespace Tests\Feature;

use App\Confessions\Confessions;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route as Router;
use Tests\TestCase;
use Tests\Visitor;

/**
 * SPEC.md, sections 6 and 11: only Onin gets to the admin page.
 */
class LoginTest extends TestCase
{
    use RefreshDatabase;

    private const WRONG = "That email or password isn't right. Try again.";

    private const TOO_MANY = 'Too many failed logins. Wait 15 minutes and try again.';

    private const RIGHT = ['email' => 'onin@example.com', 'password' => 'a made-up password'];

    protected function setUp(): void
    {
        parent::setUp();

        // The short error page of the live site, and no waiting after a failed login.
        config(['app.debug' => false, 'auth.timebox_duration' => 0]);
    }

    /**
     * Check 14.
     */
    public function test_signed_out_every_admin_page_leads_to_the_login_page_and_returns_no_data(): void
    {
        (new Visitor($this))->writeAs('Secret Admirer')->send('Salamat, Onin.');

        $pages = collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $route): bool => str_starts_with($route->uri(), 'admin') && $route->uri() !== 'admin/login');
        $this->assertEqualsCanonicalizing(
            ['admin', 'admin/csv', 'admin/switch', 'admin/delete', 'admin/logout'],
            $pages->map(fn (Route $route): string => $route->uri())->values()->all(),
        );

        $fields = ['is_open' => '0', 'confession' => DB::table('confessions')->sole('id')->id];

        foreach ($pages as $page) {
            $visitor = new Visitor($this);
            $ask = fn (array $headers = []) => $visitor->request($page->methods()[0], '/'.$page->uri(), $fields, $headers);

            $answer = $ask()->assertRedirect('/admin/login')->getContent();
            $this->assertStringNotContainsString('Salamat', $answer);
            $this->assertStringNotContainsString('Secret Admirer', $answer);

            $ask(['Accept' => 'application/json'])->assertUnauthorized()->assertExactJson(['message' => 'Unauthenticated.']);
        }

        $this->assertTrue($this->app->make(Confessions::class)->isOpen());
        $this->assertSame(1, DB::table('confessions')->count());
    }

    /**
     * Check 14. ConfessionRoutesTest lists every route there is.
     */
    public function test_there_is_no_way_to_register_or_reset_a_password(): void
    {
        $visitor = new Visitor($this);
        $form = ['name' => 'Someone', ...self::RIGHT, 'password_confirmation' => self::RIGHT['password']];

        foreach (['/register', '/admin/register', '/login', '/forgot-password', '/reset-password', '/admin/password/reset'] as $path) {
            $visitor->get($path)->assertNotFound();
            $visitor->post($path, $form)->assertNotFound();
        }

        $this->assertSame(0, User::query()->count());
    }

    public function test_a_wrong_email_or_password_gets_the_same_answer(): void
    {
        User::factory()->create(self::RIGHT);

        foreach ([
            // What was typed, and the email that the page keeps, so only the password has
            // to be typed again.
            [['password' => 'another password'], 'onin@example.com'],
            [['password' => 'A made-up password'], 'onin@example.com'],
            [['email' => 'someone@example.com'], 'someone@example.com'],
            [['email' => 'someone@example.com', 'password' => 'another password'], 'someone@example.com'],
            // No browser sends these.
            [['password' => ['a made-up password']], 'onin@example.com'],
            [['email' => ['onin@example.com']], ''],
            [['email' => "onin\xFF@example.com"], 'onin?@example.com'],
        ] as $i => [$typed, $kept]) {
            $visitor = new Visitor($this, "203.0.113.{$i}");

            $visitor->post('/admin/login', $typed + self::RIGHT)
                ->assertUnprocessable()
                ->assertSeeText(self::WRONG)
                ->assertSee('value="'.$kept.'"', false)
                ->assertDontSee(['made-up password', 'another password']);
            $visitor->get('/admin')->assertRedirect('/admin/login');
        }
    }

    public function test_the_right_email_and_password_open_the_page(): void
    {
        User::factory()->create(self::RIGHT);
        $onin = new Visitor($this);

        $onin->get('/admin/login')->assertOk()->assertSeeText(['Log in', 'Email', 'Password'])->assertDontSeeText(self::WRONG);

        // A phone adds a capital letter and a space. The terminal dropped the spaces
        // around the password, so they can't count here either.
        $onin->post('/admin/login', ['email' => ' Onin@Example.com ', 'password' => ' a made-up password '])->assertRedirect('/admin');

        $onin->get('/admin')->assertOk()->assertSeeText('Confessions: 0');
        $onin->get('/admin/login')->assertRedirect('/admin');
        (new Visitor($this))->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_after_five_failed_logins_in_fifteen_minutes_even_the_right_one_has_to_wait(): void
    {
        User::factory()->create(self::RIGHT);
        $wrong = ['password' => 'another password'] + self::RIGHT;
        $guesser = new Visitor($this, '203.0.113.9');

        // Wrong codes are counted apart, and an empty form isn't a guess.
        for ($i = 1; $i <= 10; $i++) {
            $guesser->post('/mine', ['code' => 'WRONG'])->assertUnprocessable();
        }
        $guesser->post('/admin/login')->assertUnprocessable()->assertSeeText(self::WRONG);

        for ($i = 1; $i <= 4; $i++) {
            $guesser->post('/admin/login', $wrong)->assertUnprocessable()->assertSeeText(self::WRONG);
        }

        // A right login doesn't count, and doesn't start the count again either.
        (new Visitor($this, '203.0.113.9'))->post('/admin/login', self::RIGHT)->assertRedirect('/admin');
        $guesser->post('/admin/login', $wrong)->assertUnprocessable();

        $guesser->post('/admin/login', self::RIGHT)->assertTooManyRequests()->assertSeeText(self::TOO_MANY);
        $guesser->get('/admin')->assertRedirect('/admin/login');

        // Someone on another network isn't held up, and sending has no limit.
        (new Visitor($this, '203.0.113.10'))->post('/admin/login', self::RIGHT)->assertRedirect('/admin');
        $guesser->writeAs('Secret Admirer')->send('Still sending')->assertExactJson(['saved' => true]);

        $this->travel(14)->minutes();
        $guesser->post('/admin/login', self::RIGHT)->assertTooManyRequests();
        $this->travel(1)->minutes();
        $guesser->post('/admin/login', self::RIGHT)->assertRedirect('/admin');
    }

    /**
     * With an unknown email there's no password to check. If that answer came
     * sooner, it would tell strangers which email is Onin's.
     */
    public function test_an_unknown_email_takes_as_long_as_a_wrong_password(): void
    {
        $atLeast = (require config_path('auth.php'))['timebox_duration'];
        config(['auth.timebox_duration' => $atLeast]);
        User::factory()->create(self::RIGHT);

        foreach (['email' => 'someone@example.com', 'password' => 'another password'] as $field => $wrong) {
            $start = hrtime(true);
            (new Visitor($this))->post('/admin/login', [$field => $wrong] + self::RIGHT)->assertUnprocessable();

            // Windows can end a wait a few milliseconds early.
            $this->assertGreaterThan($atLeast * 0.99, (hrtime(true) - $start) / 1000);
        }

        // Longer than the check itself, at the strength of the real site.
        $hash = password_hash('a made-up password', PASSWORD_BCRYPT, ['cost' => 12]);
        $start = hrtime(true);
        password_verify('another password', $hash);
        $this->assertGreaterThan((hrtime(true) - $start) / 1000, $atLeast);
    }

    /**
     * The login lives in the browser's cookies. A copy of them must not outlive it.
     */
    public function test_logging_out_ends_the_login_even_for_a_copy_of_its_cookies(): void
    {
        $account = User::factory()->create(self::RIGHT);
        $onin = (new Visitor($this))->logIn($account, self::RIGHT['password']);
        $copy = new Visitor($this);
        $copy->cookies = $onin->cookies;
        $otherDevice = (new Visitor($this))->logIn($account, self::RIGHT['password']);
        $copy->get('/admin')->assertOk();

        $onin->post('/admin/logout')->assertRedirect('/admin/login');

        foreach ([$onin, $copy, $otherDevice] as $browser) {
            $browser->get('/admin')->assertRedirect('/admin/login');
        }

        // The account itself is still there.
        $this->assertSame(self::RIGHT['email'], User::query()->sole()->email);
        $onin->post('/admin/login', self::RIGHT)->assertRedirect('/admin');
        $onin->get('/admin')->assertOk();
    }

    /**
     * Otherwise the Back button could show them again after logging out.
     */
    public function test_browsers_are_told_not_to_keep_these_pages(): void
    {
        $onin = new Visitor($this);
        $pages = [$onin->get('/admin/login'), $onin->logIn()->get('/admin'), $onin->get('/admin/csv')];

        foreach ($pages as $page) {
            $this->assertStringContainsString('no-store', $page->assertOk()->headers->get('Cache-Control'));
        }
    }
}
