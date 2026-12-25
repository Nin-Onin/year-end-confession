<?php

namespace Tests\Feature;

use App\Confessions\Confessions;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\FakeConfessions;
use Tests\TestCase;

/**
 * SPEC.md, section 11.
 */
class SecurityHeadersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->instance(Confessions::class, new FakeConfessions);
    }

    #[DataProvider('pages')]
    public function test_every_page_sends_the_security_headers(string $path, int $status): void
    {
        config(['app.debug' => false]);
        Route::get('/_test/error', fn () => throw new RuntimeException('Something went wrong.'));

        $response = $this->get($path)
            ->assertStatus($status)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'same-origin')
            ->assertHeader('X-Robots-Tag', 'noindex');

        $this->assertSame("'none'", $this->policy($response)['frame-ancestors']);
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function pages(): array
    {
        return [
            'the welcome page' => ['/', 200],
            'My confessions' => ['/mine', 200],
            'the login page' => ['/admin/login', 200],
            'a page that needs a login' => ['/admin', 302],
            'a page that is not found' => ['/no-such-page', 404],
            'a server error' => ['/_test/error', 500],
        ];
    }

    public function test_an_inline_script_or_style_needs_a_nonce_that_changes_on_every_page(): void
    {
        $first = $this->policy($this->get('/'));
        $second = $this->policy($this->get('/'));

        foreach (['script-src', 'style-src'] as $directive) {
            // Nothing else in the list, so no 'unsafe-inline' and no other site.
            $this->assertMatchesRegularExpression("/^'self' 'nonce-[A-Za-z0-9]{40}'$/", $first[$directive]);
            $this->assertNotSame($first[$directive], $second[$directive]);
        }
    }

    public function test_the_policy_loosens_only_for_the_vite_dev_server_on_localhost(): void
    {
        $hotFile = tempnam(sys_get_temp_dir(), 'hot');
        file_put_contents($hotFile, 'http://localhost:5173');
        $this->beforeApplicationDestroyed(fn () => unlink($hotFile));

        $this->withVite();
        Vite::useHotFile($hotFile);

        $this->app->detectEnvironment(fn () => 'production');
        $this->assertStringNotContainsString('5173', $this->get('/')->headers->get('Content-Security-Policy'));

        $this->app->detectEnvironment(fn () => 'local');
        $page = $this->get('/');
        $policy = $this->policy($page);
        $this->assertStringEndsWith(' http://localhost:5173', $policy['script-src']);
        $this->assertStringEndsWith(' http://localhost:5173', $policy['style-src']);
        $this->assertStringEndsWith(' http://localhost:5173 ws://localhost:5173', $policy['connect-src']);
        $this->assertSame("'none'", $policy['frame-ancestors']);

        // Vite's own tags carry the nonce that the policy asks for.
        $page->assertSee('nonce="'.Vite::cspNonce().'"', false);
        $this->assertStringContainsString("'nonce-".Vite::cspNonce()."'", $policy['script-src']);
    }

    public function test_hsts_is_sent_only_over_https(): void
    {
        $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    /**
     * People reach the site only by link, because of "noindex" above. But Messenger has
     * to be let in, or a chat can't show the link preview.
     */
    public function test_robots_txt_keeps_nobody_out(): void
    {
        $this->assertSame(['User-agent: *', 'Disallow:'], file(public_path('robots.txt'), FILE_IGNORE_NEW_LINES));
    }

    /**
     * @return array<string, string>
     */
    private function policy(TestResponse $response): array
    {
        return collect(explode('; ', $response->headers->get('Content-Security-Policy')))
            ->mapWithKeys(function (string $directive): array {
                [$name, $sources] = explode(' ', $directive, 2);

                return [$name => $sources];
            })
            ->all();
    }
}
