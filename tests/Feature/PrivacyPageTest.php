<?php

namespace Tests\Feature;

use Tests\TestCase;

class PrivacyPageTest extends TestCase
{
    /**
     * Check 31. Every word about what Onin gets to know has to be the one Onin approved, so
     * compare the page with SPEC.md itself.
     */
    public function test_it_says_exactly_what_the_spec_says(): void
    {
        $spec = file_get_contents(base_path('SPEC.md'));
        $section = str($spec)->after('**What Onin can see** (`/privacy`)')->before('**Switched off by Onin**');
        $this->assertSame(2, preg_match_all('/^- "([^"]+)": (.+)$/m', $section, $lists, PREG_SET_ORDER));
        $this->assertSame(3, preg_match_all('/^> (\S.*)$/m', $section, $paragraphs));

        $approved = ['What Onin can see'];

        foreach ($lists as [, $heading, $words]) {
            array_push($approved, $heading, ...explode(', ', $words));
        }

        array_push($approved, ...$paragraphs[1]);

        // These words, in this order, and nothing else under the red bar.
        $page = $this->get('/privacy')->assertOk()->getContent();
        $this->assertSame(1, preg_match('~<main[^>]*>(.+)</main>~s', $page, $main));
        $this->assertSame(
            (string) str(implode(' ', $approved))->squish(),
            (string) str(html_entity_decode(strip_tags($main[1]), ENT_QUOTES))->squish(),
        );
    }
}
