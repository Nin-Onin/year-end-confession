<?php

namespace Tests\Feature;

use App\Confessions\Confessions;
use App\Confessions\MyNames;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Cookie;
use Tests\FakeConfessions;
use Tests\TestCase;
use Tests\Visitor;

/**
 * SPEC.md, sections 4 and 5: names, codes and the cookie that holds them.
 */
class NameTest extends TestCase
{
    private Visitor $visitor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->instance(Confessions::class, new FakeConfessions);
        $this->visitor = new Visitor($this);
    }

    public function test_the_name_and_write_pages_show_the_text_from_the_spec_in_order(): void
    {
        $this->travelTo(Carbon::parse('2026-12-28 21:14', 'Asia/Manila'));

        $this->visitor->get('/name')->assertSeeTextInOrder([
            'Your anonymous name',
            'Make one up. Anything works.',
            'Continue',
            'What Onin can see',
        ]);

        $this->visitor->writeAs('Secret Admirer')->get('/write')->assertSeeTextInOrder([
            'Writing as Secret Admirer',
            'Change name',
            'What do you want to say to ONIN before 2026 ends?',
            "Make it an honest confession. Onin can't reply here.",
            'Thought', 'Question', 'Opinion', 'Admiration', 'Displeasure', 'Criticism',
            'Add pictures',
            'Send to ONIN',
            "Send this? You can't edit or delete it after.",
            'Keep writing',
            'Yes, send it',
        ]);
    }

    #[DataProvider('emptyNames')]
    public function test_an_empty_name_is_refused(mixed $name): void
    {
        $this->visitor->post('/name', ['anonymous_name' => $name])
            ->assertUnprocessable()
            ->assertSeeText('Type a name first. Anything works.');

        $this->visitor->get('/write')->assertRedirect('/name');
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function emptyNames(): array
    {
        return [
            'nothing' => [''],
            'spaces' => ['   '],
            'a character nobody can see' => ["\u{200B}\u{3164}"],
            'not text at all' => [['a', 'b']],
        ];
    }

    #[DataProvider('goodNames')]
    public function test_any_other_name_works(string $name): void
    {
        $this->visitor->writeAs($name);

        $this->visitor->get('/write')->assertSeeText("Writing as {$name}");
    }

    /**
     * @return array<string, array{string}>
     */
    public static function goodNames(): array
    {
        return [
            'an ordinary one' => ['Secret Admirer'],
            'a zero, which PHP counts as empty' => ['0'],
            'code' => ['<script>alert(1)</script>'],
            '40 letters' => [str_repeat('W', 40)],
            '40 emoji, which are 160 bytes' => [str_repeat('😀', 40)],
        ];
    }

    #[DataProvider('longNames')]
    public function test_a_name_over_40_characters_is_refused_and_stays_in_the_box(string $name): void
    {
        $this->visitor->post('/name', ['anonymous_name' => $name])
            ->assertUnprocessable()
            ->assertSeeText("That's over 40 characters. Shorten it a little and try again.")
            ->assertSee('value="'.$name.'"', false);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function longNames(): array
    {
        return [
            '41 letters' => [str_repeat('W', 41)],
            '41 emoji' => [str_repeat('😀', 41)],
        ];
    }

    public function test_spaces_around_a_name_and_a_line_break_inside_it_are_removed(): void
    {
        $this->visitor->post('/name', ['anonymous_name' => "  Secret\r\nAdmirer  "]);

        $this->visitor->get('/write')->assertSee('<bdi>Secret Admirer</bdi>', false);
    }

    public function test_a_page_that_has_expired_opens_again(): void
    {
        // Laravel skips the page's token while testing, unless the site runs as "local".
        $this->app->detectEnvironment(fn (): string => 'local');

        foreach (['/name' => '/name', '/mine' => '/mine', '/mine/hide' => '/mine'] as $path => $page) {
            $this->visitor->post($path, [], ['Referer' => url($page)])->assertRedirect($page);
        }
    }

    public function test_the_last_name_is_filled_in_next_time(): void
    {
        $this->visitor->get('/name')->assertSee('value=""', false);

        $this->visitor->writeAs('Seatmate')->writeAs('Secret Admirer');

        $this->visitor->get('/name')->assertSee('value="Secret Admirer"', false);
    }

    public function test_a_name_keeps_its_code_and_a_new_name_gets_a_new_one(): void
    {
        $first = $this->codes($this->visitor->writeAs('Secret Admirer'));
        $this->assertSame($first, $this->codes($this->visitor->writeAs('Secret Admirer')));

        $both = $this->codes($this->visitor->writeAs('Seatmate'));
        $this->assertCount(2, $both);
        $this->assertSame($first['Secret Admirer'], $both['Secret Admirer']);
        $this->assertNotSame($both['Secret Admirer'], $both['Seatmate']);

        $someoneElse = $this->codes((new Visitor($this))->writeAs('Secret Admirer'));
        $this->assertNotSame($first['Secret Admirer'], $someoneElse['Secret Admirer']);
    }

    public function test_codes_have_ten_characters_without_look_alikes(): void
    {
        $characters = '';

        for ($i = 0; $i < 200; $i++) {
            [$code] = array_values($this->codes((new Visitor($this))->writeAs('Secret Admirer')));
            $this->assertMatchesRegularExpression('/^[A-HJKMNP-Z2-9]{10}$/', $code);
            $characters .= $code;
        }

        // 2,000 random characters use all 31, unless one can never come up.
        $this->assertCount(31, count_chars($characters, 1));
    }

    public function test_the_cookie_is_private_and_lasts_180_days(): void
    {
        $cookie = $this->cookieFrom($this->visitor->post('/name', ['anonymous_name' => 'Secret Admirer']));

        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->assertEqualsWithDelta(180 * 24 * 60 * 60, $cookie->getMaxAge(), 5);
        // Encrypted, so nobody who sees the cookie can read the name in it.
        $this->assertStringNotContainsString('Secret', base64_decode(urldecode($cookie->getValue())));
    }

    public function test_the_cookie_is_secure_only_over_https(): void
    {
        $this->assertFalse($this->cookieFrom($this->visitor->post('http://localhost/name', ['anonymous_name' => 'A']))->isSecure());
        $this->assertTrue($this->cookieFrom($this->visitor->post('https://localhost/name', ['anonymous_name' => 'A']))->isSecure());
    }

    /**
     * Browsers drop a cookie over 4 KB without saying so, and every code with it.
     */
    public function test_ten_of_the_longest_names_fit_in_the_cookie_and_an_eleventh_replaces_the_oldest(): void
    {
        $names = array_map(fn (int $i): string => str_repeat(mb_chr(0x1F600 + $i), 40), range(0, 10));

        foreach ($names as $name) {
            $cookie = $this->cookieFrom($this->visitor->post('/name', ['anonymous_name' => $name]));
            $this->assertLessThan(4096, strlen((string) $cookie));
        }

        $this->assertSame(array_reverse(array_slice($names, 1)), array_keys($this->codes($this->visitor)));
    }

    private function cookieFrom(TestResponse $response): Cookie
    {
        return collect($response->headers->getCookies())
            ->sole(fn (Cookie $cookie): bool => $cookie->getName() === MyNames::COOKIE);
    }

    /**
     * What the visitor's cookie says, as name => code.
     *
     * @return array<string, string>
     */
    private function codes(Visitor $visitor): array
    {
        $decrypted = decrypt($visitor->cookies[MyNames::COOKIE], false);
        $json = substr($decrypted, strpos($decrypted, '|') + 1);

        return array_column(json_decode($json, true), 1, 0);
    }
}
