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
        $section = str($spec)->after('**What Onin can see** (`/privacy`)')->before('Check the hotline numbers');
        $paragraphs = $section->explode("\n")
            ->filter(fn (string $line): bool => str_starts_with($line, '> ') && trim($line) !== '>')
            ->map(fn (string $line): string => trim(substr($line, 2)))
            ->values();

        $this->assertCount(5, $paragraphs);

        $page = $this->get('/privacy')->assertOk()->getContent();
        preg_match_all('~<p>(.*?)</p>~s', $page, $found);

        $this->assertSame(
            $paragraphs->all(),
            array_map(fn (string $text): string => html_entity_decode(strip_tags($text), ENT_QUOTES), $found[1]),
        );
    }
}
