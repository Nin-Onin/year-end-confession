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
        $this->assertSame(2, preg_match_all('/^- "([^"]+)"[^:]*: (.+)$/m', $section, $lists, PREG_SET_ORDER));
        $this->assertSame(4, preg_match_all('/^> (\S.*)$/m', $section, $paragraphs));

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

    /**
     * Someone who needs help calls the number with one tap.
     */
    public function test_tapping_a_hotline_number_calls_it(): void
    {
        $page = $this->get('/privacy')->getContent();
        preg_match_all('~<a href="tel:([^"]+)">([^<]+)</a>~', $page, $numbers);

        $this->assertSame(['1553', '0919-057-1553', '0917-899-8727', '911'], $numbers[2]);

        foreach ($numbers[1] as $i => $called) {
            // With the country's number, a mobile number works from any phone.
            $this->assertSame(str_replace('-', '', $numbers[2][$i]), str_replace('+63', '0', $called));
        }
    }
}
