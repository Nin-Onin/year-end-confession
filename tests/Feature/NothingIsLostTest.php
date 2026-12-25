<?php

namespace Tests\Feature;

use App\Confessions\Confessions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\FakeConfessions;
use Tests\TestCase;
use Tests\Visitor;

/**
 * SPEC.md, section 4: "Never lose what someone wrote." When the page's script
 * doesn't load, the server has to give the text back every time it isn't saved.
 * The browser tests cover the same thing with the script.
 */
class NothingIsLostTest extends TestCase
{
    private const TEXT = "\n<b>Salamat</b>, Onin. 😀\n\nYou helped me \"more\" than you know.\n";

    private const NOT_SENT = 'Not sent. Your message is still here. Check your connection and try again.';

    private Visitor $visitor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->instance(Confessions::class, new FakeConfessions);
        $this->visitor = (new Visitor($this))->writeAs('Secret Admirer');
    }

    public function test_send_to_onin_asks_first_and_keep_writing_goes_back(): void
    {
        $confirm = $this->visitor->post('/write', $this->form(['step' => 'review']))->assertOk();
        $this->assertTextIsInTheBox($confirm->getContent());
        $this->assertShows('confirm', $confirm->getContent());
        $confirm->assertSeeTextInOrder(["Send this? You can't edit or delete it after.", 'Keep writing', 'Yes, send it']);

        $writing = $this->visitor->post('/write', $this->form(['step' => 'edit']))->assertOk();
        $this->assertTextIsInTheBox($writing->getContent());
        $this->assertShows('write', $writing->getContent());
    }

    #[DataProvider('refusals')]
    public function test_the_text_comes_back_when_it_is_refused(string $confession, string $message): void
    {
        $page = $this->visitor->post('/write', $this->form(['confession' => $confession]))
            ->assertUnprocessable()
            ->assertSeeText($message);

        $this->assertTextIsInTheBox($page->getContent(), $confession);
        $this->assertShows('write', $page->getContent());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function refusals(): array
    {
        return [
            'blank' => ["  \n ", 'Write something first.'],
            'too long' => [str_repeat("line\n", 1000).'x', "That's over 5,000 characters. Shorten it a little and send again."],
        ];
    }

    public function test_the_text_comes_back_when_the_database_is_down(): void
    {
        $this->breakTheDatabase();

        $page = $this->visitor->post('/write', $this->form())->assertServerError()->assertSeeText(self::NOT_SENT);
        $this->assertTextIsInTheBox($page->getContent());
        // One tap tries again.
        $this->assertShows('confirm', $page->getContent());

        $this->visitor->send(self::TEXT)->assertServerError()->assertJsonMissing(['saved' => true])->assertJson(['again' => false]);
    }

    /**
     * Nobody can recover a code, so nothing may keep the sender from seeing it.
     */
    public function test_the_code_still_shows_when_the_database_goes_down_after_sending(): void
    {
        // A bot's confession isn't saved, so this gets to the Sent page without a database.
        $this->visitor->send(self::TEXT, ['subject' => 'x'])->assertExactJson(['saved' => true]);
        $this->breakTheDatabase();

        $this->visitor->get('/sent')->assertSeeText(['Your code:', $this->visitor->code(), 'Write another']);
    }

    /**
     * After a day the page's token has run out. Laravel's own answer is a page that
     * only says "Page expired".
     */
    public function test_the_text_comes_back_when_the_page_has_expired(): void
    {
        // Laravel skips the token while testing, unless the site runs as "local".
        $this->app->detectEnvironment(fn (): string => 'local');

        $page = $this->visitor->post('/write', $this->form(['step' => 'review']))->assertStatus(419)->assertSeeText(self::NOT_SENT);
        $this->assertTextIsInTheBox($page->getContent());

        // Both answers bring a new token, and that one works.
        preg_match('/name="_token" value="([^"]+)"/', $page->getContent(), $token);
        $this->visitor->post('/write', $this->form(['step' => 'review', '_token' => $token[1]]))->assertOk();

        $answer = $this->visitor->send(self::TEXT)->assertStatus(419)->assertJson(['again' => true]);
        $this->visitor->send(self::TEXT, ['_token' => $answer->json('token'), 'step' => 'review'])->assertOk();
    }

    public function test_the_text_comes_back_with_a_new_code_when_the_cookie_is_gone(): void
    {
        $this->visitor->cookies = [];

        $page = $this->visitor->post('/write', $this->form())->assertOk();

        $this->assertTextIsInTheBox($page->getContent());
        $this->assertShows('confirm', $page->getContent());
        $this->visitor->get('/write')->assertSeeText('Writing as Secret Admirer');
    }

    private function breakTheDatabase(): void
    {
        $this->app->forgetInstance(Confessions::class);
        config(['database.connections.pgsql.sslmode' => 'broken, so connecting fails at once']);
        DB::purge();
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    private function form(array $fields = []): array
    {
        return $this->visitor->writeForm(self::TEXT, $fields);
    }

    /**
     * Browsers drop the first line break inside a <textarea>, so the page needs one
     * more than the text has.
     */
    private function assertTextIsInTheBox(string $page, string $text = self::TEXT): void
    {
        $this->assertStringContainsString(">\n".e($text).'</textarea>', $page);
    }

    private function assertShows(string $step, string $page): void
    {
        foreach (['write', 'confirm'] as $each) {
            $this->assertSame(1, preg_match('/<div data-step="'.$each.'"([^>]*)>/', $page, $attributes));
            $this->assertSame($each !== $step, str_contains($attributes[1], 'hidden'), "The \"{$each}\" buttons");
        }
    }
}
