<?php

namespace Tests\Feature;

use App\Confessions\Confessions;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\FakeConfessions;
use Tests\TestCase;
use Tests\Visitor;

/**
 * SPEC.md, section 4: Name, and the text on Write. GoogleLoginTest covers the login before it.
 */
class NameTest extends TestCase
{
    private Visitor $visitor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->instance(Confessions::class, new FakeConfessions);
        $this->visitor = (new Visitor($this))->logInWithGoogle('maria@gmail.com');
    }

    public function test_the_name_and_write_pages_show_the_text_from_the_spec_in_order(): void
    {
        $this->travelTo(Carbon::parse('2026-12-28 21:14', 'Asia/Manila'));

        $this->visitor->get('/name')
            ->assertSeeTextInOrder([
                'What should Onin call you?',
                'Your preferred name. Anything works. Onin also sees your Google name and email.',
                'Your preferred name',
                'To', 'Onin',
                'Date', '28 Dec 2026',
                'Continue to write your confession',
                'What Onin can see',
            ])
            // With a box "Confession" here, people would try to write in it.
            ->assertDontSeeText(['From', 'Confession', 'Logged in as', 'maria@gmail.com', 'Log out'])
            ->assertDontSee('"Back"', false);

        $this->visitor->writeAs('Secret Admirer')->get('/write')
            ->assertSeeTextInOrder([
                'What do you want to say to ONIN before 2026 ends?',
                "Make it an honest confession. Onin can't reply here.",
                'Thought', 'Question', 'Opinion', 'Admiration', 'Displeasure', 'Criticism',
                'Your preferred name', 'Secret Admirer', 'Change name',
                'To', 'Onin',
                'Date', '28 Dec 2026',
                'Write your confession here',
                'Send to ONIN',
                "Send this? You can't edit or delete it after.",
                'Keep writing',
                'Yes, send it',
                // The pop-up after sending. The page's script opens it.
                'Happy New Year!',
                'Thank you for being part of my 2026.',
            ])
            ->assertDontSeeText(['Confession', 'contact you', 'maria@gmail.com', 'Log out'])
            ->assertSee(' data-new-year hidden>', false);
    }

    #[DataProvider('emptyNames')]
    public function test_an_empty_name_is_refused(mixed $name): void
    {
        $this->visitor->post('/name', ['preferred_name' => $name])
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

        $this->assertIsInTheBoxFrom($name);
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
        $this->visitor->post('/name', ['preferred_name' => $name])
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
        $this->visitor->post('/name', ['preferred_name' => "  Secret\r\nAdmirer  "]);

        $this->assertIsInTheBoxFrom('Secret Admirer');
    }

    public function test_a_page_that_has_expired_opens_again(): void
    {
        // Laravel skips the page's token while testing, unless the site runs as "local".
        $this->app->detectEnvironment(fn (): string => 'local');

        foreach (['/name' => '/name', '/logout' => '/'] as $path => $page) {
            $this->visitor->post($path, [], ['Referer' => url($page)])->assertRedirect($page);
        }

        // Still logged in.
        $this->visitor->get('/')->assertSeeText('Log out');
    }

    /**
     * MyConfessionsTest covers someone who has logged out in the meantime.
     */
    public function test_the_last_name_is_filled_in_next_time(): void
    {
        $this->visitor->get('/name')->assertSee('value=""', false);

        $this->visitor->writeAs('Seatmate')->writeAs('Secret Admirer');

        $this->visitor->get('/name')->assertSee('value="Secret Admirer"', false);
    }

    /**
     * On Write. This has to be all that's in it, so not even a space may come with the name.
     */
    private function assertIsInTheBoxFrom(string $name): void
    {
        $this->visitor->get('/write')->assertSeeInOrder([
            '<p class="slip-label">Your preferred name</p>',
            '<p class="slip-text" dir="auto">'.e($name).'</p>',
            'Change name',
            '<p class="slip-label">To</p>',
        ], false);
    }
}
