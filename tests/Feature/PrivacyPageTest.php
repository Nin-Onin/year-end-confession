<?php

namespace Tests\Feature;

use Tests\TestCase;

class PrivacyPageTest extends TestCase
{
    /**
     * Every statement about anonymity has to be the one Onin approved, so compare
     * the page with SPEC.md itself.
     */
    public function test_it_says_exactly_what_the_spec_says(): void
    {
        $spec = file_get_contents(base_path('SPEC.md'));
        $section = str($spec)->after('**What Onin can see** (`/privacy`)')->before('**After New Year**');
        $this->assertSame(1, preg_match_all('/^> (.+)$/m', $section, $approved));

        // The heading, this paragraph, and nothing else on the sheet.
        $page = $this->get('/privacy')->assertOk()->getContent();
        $this->assertSame(1, preg_match('~<h1>What Onin can see</h1>\s*<p[^>]*>(.*?)</p>\s*</div>~s', $page, $shown));

        $this->assertSame(trim($approved[1][0]), html_entity_decode($shown[1], ENT_QUOTES));
    }
}
