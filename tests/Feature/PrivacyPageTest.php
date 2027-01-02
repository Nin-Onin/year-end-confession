<?php

namespace Tests\Feature;

use Tests\TestCase;

class PrivacyPageTest extends TestCase
{
    /**
     * Check 31. Every word about what Onin gets to know has to be the one in the plan, so compare
     * the page with SPEC.md itself.
     */
    public function test_it_says_exactly_what_the_spec_says(): void
    {
        $section = str(file_get_contents(base_path('SPEC.md')))
            ->after('**What can Onin see?** (`/privacy`)')
            ->before('**While the door is shut**');
        $this->assertSame(20, preg_match_all('/^> (?:- |\*\*)?(.+?)(?:\*\*)?$/m', $section, $approved));

        // These words, in this order, and nothing else on the door.
        $page = $this->get('/privacy')->assertOk()->getContent();
        $this->assertSame(1, preg_match('~<main[^>]*>(.+)</main>~s', $page, $main));
        $this->assertSame(
            implode(' ', $approved[1]),
            (string) str(html_entity_decode(strip_tags($main[1]), ENT_QUOTES))->squish(),
        );
    }
}
