<?php

namespace Tests\Feature;

use Tests\TestCase;

class WelcomePageTest extends TestCase
{
    public function test_it_shows_the_question_and_the_button(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSeeTextInOrder([
                'Before 2026 ends, what do you want to say to ONIN?',
                'Message as Anonymous',
            ]);
    }
}
