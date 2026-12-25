<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Console\OutputStyle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\Console\Question\Question;
use Tests\TestCase;
use Tests\Visitor;

/**
 * "php artisan admin:create" (SPEC.md, section 6), with made-up answers.
 */
class CreateAdminTest extends TestCase
{
    use RefreshDatabase;

    private const EMAIL = 'Email';

    private const PASSWORD = 'Password, at least 12 characters. Nothing shows while you type';

    private const AGAIN = 'The same password again';

    public function test_it_creates_the_account_and_keeps_only_a_scrambled_password(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion(self::EMAIL, 'Onin@Example.com')
            ->expectsQuestion(self::PASSWORD, 'a made-up password')
            ->expectsQuestion(self::AGAIN, 'a made-up password')
            ->expectsOutputToContain('Saved. Log in at '.url('/admin/login'))
            ->assertSuccessful();

        $account = User::query()->sole();
        $this->assertSame('onin@example.com', $account->email);
        $this->assertTrue(Hash::check('a made-up password', $account->password));
        $this->assertStringNotContainsString('a made-up password', json_encode($account->getAttributes()));

        (new Visitor($this))->post('/admin/login', ['email' => 'onin@example.com', 'password' => 'a made-up password'])
            ->assertRedirect('/admin');
    }

    public function test_running_it_again_changes_the_one_account_and_logs_out_every_browser(): void
    {
        $browser = (new Visitor($this))->logIn(User::factory()->create(['email' => 'old@example.com', 'password' => 'the old password']), 'the old password');
        $browser->get('/admin')->assertOk();

        $this->artisan('admin:create')
            ->expectsQuestion(self::EMAIL, 'new@example.com')
            ->expectsQuestion(self::PASSWORD, 'the new password')
            ->expectsQuestion(self::AGAIN, 'the new password')
            ->assertSuccessful();

        $this->assertSame('new@example.com', User::query()->sole()->email);
        $browser->get('/admin')->assertRedirect('/admin/login');

        $visitor = new Visitor($this);
        $visitor->post('/admin/login', ['email' => 'old@example.com', 'password' => 'the old password'])->assertUnprocessable();
        $visitor->post('/admin/login', ['email' => 'new@example.com', 'password' => 'the old password'])->assertUnprocessable();
        $visitor->post('/admin/login', ['email' => 'new@example.com', 'password' => 'the new password'])->assertRedirect('/admin');
    }

    public function test_it_asks_again_after_a_mistake(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion(self::EMAIL, null)
            ->expectsQuestion(self::EMAIL, 'onin@example')
            ->expectsOutputToContain("That doesn't look like an email address. Try again.")
            ->expectsQuestion(self::EMAIL, 'onin@example.com')
            ->expectsQuestion(self::PASSWORD, null)
            // 11 characters, and more than 12 bytes.
            ->expectsQuestion(self::PASSWORD, 'ñññññññññññ')
            ->expectsOutputToContain('Too short. Use at least 12 characters.')
            ->expectsQuestion(self::PASSWORD, 'a made-up password')
            ->expectsQuestion(self::AGAIN, 'a made-up passwrod')
            ->expectsOutputToContain("Those two don't match. Try again.")
            ->expectsQuestion(self::PASSWORD, 'ññññññññññññ')
            ->expectsQuestion(self::AGAIN, 'ññññññññññññ')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('ññññññññññññ', User::query()->sole()->password));
    }

    /**
     * If the terminal can't hide the password, it has to stop. Showing it instead is
     * what Laravel does unless it's told not to.
     */
    public function test_the_password_is_hidden_while_typing_and_never_printed(): void
    {
        $asked = $this->answer(['onin@example.com', 'a made-up password', 'a made-up password']);

        $this->assertSame(0, Artisan::call('admin:create'));

        $this->assertSame(
            [self::EMAIL => false, self::PASSWORD => true, self::AGAIN => true],
            array_map(fn (Question $question): bool => $question->isHidden(), $asked->getArrayCopy()),
        );
        $this->assertFalse($asked[self::PASSWORD]->isHiddenFallback());
        $this->assertFalse($asked[self::AGAIN]->isHiddenFallback());
        $this->assertStringNotContainsString('made-up', Artisan::output());
    }

    public function test_without_a_terminal_it_stops_and_changes_nothing(): void
    {
        $account = User::factory()->create();

        $this->artisan('admin:create', ['--no-interaction' => true])
            ->expectsOutputToContain('Run this in a terminal, so it can ask for your email and password.')
            ->assertFailed();

        $this->assertSame($account->email, User::query()->sole()->email);
    }

    public function test_if_saving_fails_the_old_account_stays_and_nothing_private_is_printed(): void
    {
        $account = User::factory()->create();
        DB::statement("alter table users add constraint only_example_com check (email like '%@example.com' or email like '%@example.net' or email like '%@example.org')");
        $this->answer(['onin@example.info', 'a made-up password', 'a made-up password']);

        $this->assertSame(1, Artisan::call('admin:create'));

        $printed = Artisan::output();
        $this->assertStringContainsString('Not saved.', $printed);
        $this->assertStringNotContainsString('onin@example.info', $printed);
        $this->assertStringNotContainsString('$2y$', $printed);
        $this->assertSame($account->email, User::query()->sole()->email);
    }

    /**
     * Gives these answers in order, and keeps every question that was asked.
     *
     * @param  list<string>  $answers
     * @return \ArrayObject<string, Question>
     */
    private function answer(array $answers): \ArrayObject
    {
        $asked = new \ArrayObject;

        $this->app->bind(OutputStyle::class, fn ($app, array $with): OutputStyle => new class($with['input'], $with['output'], $answers, $asked) extends OutputStyle
        {
            public function __construct($input, $output, private array $answers, private readonly \ArrayObject $asked)
            {
                parent::__construct($input, $output);
            }

            public function askQuestion(Question $question): mixed
            {
                $this->asked[$question->getQuestion()] = $question;

                return array_shift($this->answers);
            }
        });

        return $asked;
    }
}
