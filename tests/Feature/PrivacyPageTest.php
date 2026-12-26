<?php

namespace Tests\Feature;

use Tests\TestCase;

class PrivacyPageTest extends TestCase
{
    /**
     * Every word about what Onin gets to know has to be the one Onin approved, so compare the
     * page with SPEC.md itself.
     */
    public function test_it_says_exactly_what_the_spec_says(): void
    {
        $spec = file_get_contents(base_path('SPEC.md'));
        $section = str($spec)->after('**What Onin can see** (`/privacy`)')->before('**After New Year**');
        $this->assertSame(3, preg_match_all('/^> (\S.*)$/m', $section, $approved));

        // The heading, these paragraphs, and nothing else on the sheet.
        $page = $this->get('/privacy')->assertOk()->getContent();
        $this->assertSame(1, preg_match('~<h1>What Onin can see</h1>((?:\s*<p[^>]*>[^<]*</p>)+)\s*</div>~', $page, $sheet));
        preg_match_all('~<p[^>]*>([^<]*)</p>~', $sheet[1], $shown);

        $this->assertSame(
            array_map(trim(...), $approved[1]),
            array_map(fn (string $text): string => html_entity_decode($text, ENT_QUOTES), $shown[1]),
        );
    }
}
