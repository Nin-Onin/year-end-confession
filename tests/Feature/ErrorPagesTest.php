<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\TestCase;

/**
 * SPEC.md, section 4: the error pages.
 */
class ErrorPagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.debug' => false,
            // An error page must not need the database. That could be what's wrong.
            'database.default' => 'none',
        ]);
    }

    public function test_page_not_found(): void
    {
        // The last one takes only forms, so opening it by hand is refused.
        foreach (['/no-such-page' => 404, '/pictures/1' => 404, '/mine/hide' => 405] as $path => $status) {
            $this->assertShows(
                $this->get($path)->assertStatus($status),
                'Wrong door.',
                'Nobody lives at this address. Check the link, or come and knock on mine.',
                "Take me to Onin's door",
            );
        }
    }

    public function test_something_went_wrong(): void
    {
        Route::get('/_test/error', fn () => throw new RuntimeException('Salamat, Onin.'));

        $response = $this->get('/_test/error')->assertStatus(500);

        $this->assertShowsThatTheDoorIsStuck($response);
        $response->assertDontSee(['Salamat, Onin.', 'RuntimeException']);
    }

    public function test_the_same_page_shows_when_the_database_is_down(): void
    {
        $this->assertShowsThatTheDoorIsStuck($this->get('/')->assertStatus(500));
    }

    /**
     * Visitors shouldn't get here, because the site opens an expired page again by itself.
     */
    public function test_this_page_has_expired(): void
    {
        Route::get('/_test/expired', fn () => response()->view('errors.419', status: 419));

        $this->assertShows(
            $this->get('/_test/expired')->assertStatus(419),
            'You stood here too long.',
            'This page fell asleep while you were thinking. Go back to my door and start again.',
            'Knock again',
        );
    }

    private function assertShowsThatTheDoorIsStuck(TestResponse $response): void
    {
        $this->assertShows(
            $response,
            'The door is stuck.',
            "It's not you, it's the hinges. Give it a few minutes, then try again.",
            'Try the door again',
        );
    }

    private function assertShows(TestResponse $response, string $title, string $text, string $button): void
    {
        $response
            ->assertSee("<title>{$title} | Say It to Onin</title>", false)
            ->assertSee("<h1>{$title}</h1>", false)
            ->assertSeeTextInOrder([$title, $text, $button])
            ->assertSee('<a href="/" class="button button-main mt-7">'.e($button).'</a>', false);
    }
}
