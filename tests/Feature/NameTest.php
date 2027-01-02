<?php

namespace Tests\Feature;

use App\Confessions\Confessions;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\FakeConfessions;
use Tests\TestCase;
use Tests\Visitor;

/**
 * SPEC.md, section 4: Name, and the text on Write.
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
        $this->travelTo(Carbon::parse('2027-01-02 21:14', 'Asia/Manila'));

        $this->visitor->get('/name')
            ->assertSee('<title>What should Onin call you? | Say It to Onin</title>', false)
            ->assertSeeTextInOrder([
                'What should I call you?',
                'Make up any anonymous name. If we have a callsign, use it to leave me a clue. Or pick something strange and keep me wondering.',
                'Your anonymous name',
                'To', 'Onin',
                'Date', '2 Jan 2027',
                'Continue to write your confession',
                'What Onin can see',
            ])
            // With a box for the confession here, people would try to write in it.
            ->assertDontSeeText('Write your confession here')
            ->assertDontSee('"Back"', false);

        $this->visitor->writeAs('Secret Admirer')->get('/write')
            ->assertSee('<title>Write | Say It to Onin</title>', false)
            ->assertSeeTextInOrder([
                'What do you need me to know?',
                "Be honest, even if it's hard for me to hear. I can't reply here, so nobody will cut you off. Take your time and let it all out.",
                'Thought', 'Question', 'Opinion', 'Admiration', 'Displeasure', 'Criticism',
                'Your anonymous name', 'Secret Admirer', 'Change name',
                'To', 'Onin',
                'Date', '2 Jan 2027',
                'Write your confession here',
                'Send to ONIN',
                "Send this? You can't edit or delete it after.",
                'Keep writing',
                'Yes, send it',
                // What happens right after sending. The page's script opens it.
                'Thank you', 'Secret Admirer', 'for finally hitting send on what your heart kept saving as a draft, because it landed safely, it was truly felt, and it matters more than you know.',
                "The voice that shook while telling the truth is the same one that can someday say, 'I made it.' Start scared, stay true, and don't stop until your dream knows your name.",
                'See your copy',
                // And what's printed on the paper that turns into a plane.
                'Your anonymous name', 'Secret Admirer', 'To', 'Onin', 'Date', '2 Jan 2027', 'Write your confession here',
            ])
            ->assertSeeInOrder(['data-hint="I\'ve been thinking about…">Thought<', 'data-hint="I think you could be better at…">Criticism<'], false)
            ->assertSee(' data-answer hidden>', false);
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

        $this->assertIsInTheBoxForTheName($name);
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

        $this->assertIsInTheBoxForTheName('Secret Admirer');
    }

    public function test_a_page_that_has_expired_opens_again(): void
    {
        // Laravel skips the page's token while testing, unless the site runs as "local".
        $this->app->detectEnvironment(fn (): string => 'local');

        $this->visitor->post('/name', ['preferred_name' => 'Seatmate'], ['Referer' => url('/name')])->assertRedirect('/name');
        $this->visitor->post('/name', ['preferred_name' => 'Seatmate'])->assertRedirect('/');
    }

    /**
     * MyConfessionsTest covers someone who has hidden everything in the meantime.
     */
    public function test_the_last_name_is_filled_in_next_time(): void
    {
        $this->visitor->get('/name')->assertOk()->assertSee('value=""', false);

        $this->visitor->writeAs('Seatmate')->writeAs('Secret Admirer');

        $this->visitor->get('/name')->assertSee('value="Secret Admirer"', false)->assertDontSee('Seatmate');
    }

    /**
     * On Write. This has to be all that's in it, so not even a space may come with the name.
     */
    private function assertIsInTheBoxForTheName(string $name): void
    {
        $this->visitor->get('/write')->assertSeeInOrder([
            '<input type="hidden" name="preferred_name" value="'.e($name).'" autocomplete="off">',
            '<p class="slip-label">Your anonymous name</p>',
            '<p class="slip-text" dir="auto">'.e($name).'</p>',
            'Change name',
            '<p class="slip-label">To</p>',
        ], false);
    }
}
