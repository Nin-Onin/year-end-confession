<?php

namespace Tests\Feature;

use App\Confessions\Confessions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\FakeConfessions;
use Tests\TestCase;

/**
 * Check 18, the server's part: every page arrives in the visitor's own choice of light
 * or dark. The browser tests check the colors.
 */
class ThemeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->instance(Confessions::class, new FakeConfessions);
    }

    public function test_a_first_visit_follows_the_phone(): void
    {
        $this->get('/')
            ->assertSee('<meta name="color-scheme" content="light dark">', false)
            ->assertDontSee(' data-theme="', false)
            ->assertCookieMissing('theme');
    }

    #[DataProvider('pages')]
    public function test_every_page_arrives_in_the_chosen_theme(string $path): void
    {
        foreach (['light', 'dark'] as $theme) {
            $this->withUnencryptedCookie('theme', $theme)->get($path)
                ->assertSee(' data-theme="'.$theme.'"', false)
                ->assertSee('<meta name="color-scheme" content="'.$theme.'">', false);
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function pages(): array
    {
        return [
            'the login page' => ['/'],
            'My confessions' => ['/mine'],
            'What Onin can see' => ['/privacy'],
            "Onin's own login page" => ['/admin/login'],
            'a page that is not found' => ['/no-such-page'],
        ];
    }

    /**
     * Safari forgets a cookie from a script after seven days, so every page sets it again.
     */
    public function test_the_choice_is_remembered_for_a_year(): void
    {
        $this->freezeSecond();

        foreach (['http' => false, 'https' => true] as $scheme => $isSecure) {
            $cookie = $this->withUnencryptedCookie('theme', 'dark')->get("{$scheme}://localhost/")->getCookie('theme', decrypt: false);

            $this->assertSame('dark', $cookie->getValue());
            $this->assertSame(now()->addDays(365)->getTimestamp(), $cookie->getExpiresTime());
            $this->assertSame('lax', $cookie->getSameSite());
            $this->assertSame($isSecure, $cookie->isSecure());
            // The page's script reads it and changes it.
            $this->assertFalse($cookie->isHttpOnly());
        }
    }

    public function test_only_pages_set_the_cookie(): void
    {
        // A picture or an answer to the script can arrive late, after a newer choice.
        $this->withUnencryptedCookie('theme', 'dark')->getJson('/no-such-page')
            ->assertNotFound()
            ->assertCookieMissing('theme')
            ->assertHeaderMissing('Vary');
    }

    /**
     * Otherwise Back could show the browser's own copy of a page, in the theme from before.
     */
    public function test_browsers_ask_for_a_page_again_after_a_change(): void
    {
        foreach (['/', '/privacy', '/no-such-page'] as $path) {
            $this->get($path)->assertHeader('Vary', 'Cookie');
        }
    }

    public function test_anything_else_in_the_cookie_is_ignored(): void
    {
        foreach (['', 'blue', 'DARK', '"><script>alert(1)</script>'] as $value) {
            $this->withUnencryptedCookie('theme', $value)->get('/')
                ->assertOk()
                ->assertDontSee(' data-theme="', false)
                ->assertDontSee('alert(1)', false)
                ->assertCookieMissing('theme');
        }
    }
}
