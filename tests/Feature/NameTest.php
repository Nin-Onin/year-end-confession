<?php

namespace Tests\Feature;

use App\Confessions\Confessions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\FakeConfessions;
use Tests\TestCase;
use Tests\Visitor;

/**
 * SPEC.md, section 4: the name that a sender makes up, and the text on Write. WelcomePageTest
 * covers the rest of the page that the box is on.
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

    public function test_write_shows_the_text_from_the_spec_in_order(): void
    {
        $this->visitor->writeAs('Secret Admirer')->get('/write')
            ->assertSee('<title>Write | Say It to Onin</title>', false)
            ->assertSeeTextInOrder([
                'Secret Admirer who?',
                "Don't answer that. Tell me the thing you've been holding in.",
                'Stuck? Tap one for a first line.',
                'Thank you', 'Sorry', 'Question', 'Secret', 'Crush', 'That hurt',
                'Say it here',
                'Secret Admirer', 'Change name',
                'Slip it under the door',
                "Once it's under, you can't pull it back. No edits, no take-backs.",
                'Not yet',
                'Let it go',
                "Psst. Everyone here gets the same handwriting, so yours can't give you away. Only your stories can.",
                // What happens right after sending. The page's script opens it.
                'Tok. Tok. Tok.',
                'Tap to go on',
                'What can Onin see?',
            ])
            ->assertSee(' placeholder="Take your time. I can\'t interrupt from behind a door."', false)
            ->assertSee(' data-answer hidden>', false);
    }

    #[DataProvider('emptyNames')]
    public function test_an_empty_name_is_refused(mixed $name): void
    {
        $this->visitor->post('/name', ['preferred_name' => $name])
            ->assertUnprocessable()
            ->assertSeeTextInOrder(["Who's there?", 'Even a mystery needs a name. Type anything.', "That's me. Sort of."]);

        $this->visitor->get('/write')->assertRedirect('/');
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

        $this->assertIsOnWrite($name);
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
            ->assertSeeText("That's over 40 characters. Try a shorter one.")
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

        $this->assertIsOnWrite('Secret Admirer');
    }

    public function test_a_page_that_has_expired_opens_again(): void
    {
        // Laravel skips the page's token while testing, unless the site runs as "local".
        $this->app->detectEnvironment(fn (): string => 'local');

        $this->visitor->post('/name', ['preferred_name' => 'Seatmate'], ['Referer' => url('/name')])->assertRedirect('/name');
        $this->visitor->post('/name', ['preferred_name' => 'Seatmate'])->assertRedirect('/');
    }

    /**
     * On a shared phone, the link must not show the last visitor's name to the next one.
     */
    public function test_only_change_name_fills_in_the_name(): void
    {
        $this->visitor->get('/name')->assertOk()->assertSee('value=""', false);

        $this->visitor->writeAs('Seatmate')->writeAs('Secret Admirer');

        $this->visitor->get('/name')->assertSee('value="Secret Admirer"', false)->assertDontSee('Seatmate"', false);
        $this->visitor->get('/')->assertSee('value=""', false)->assertDontSee('Secret Admirer');
    }

    /**
     * In the heading, under the text and in the form. Not even a space may come with the name.
     */
    private function assertIsOnWrite(string $name): void
    {
        $this->visitor->get('/write')->assertSeeInOrder([
            '<input type="hidden" name="preferred_name" value="'.e($name).'" autocomplete="off">',
            '<h1 class="who"><bdi>'.e($name).'</bdi> who?</h1>',
            '<p class="signature"><bdi>'.e($name).'</bdi> <a href="/name" class="tap">Change name</a></p>',
        ], false);
    }
}
