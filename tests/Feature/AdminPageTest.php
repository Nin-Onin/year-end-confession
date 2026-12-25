<?php

namespace Tests\Feature;

use App\Confessions\Confessions;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\TestCase;
use Tests\Visitor;

/**
 * SPEC.md, section 6: what Onin sees. LoginTest covers who gets in.
 */
class AdminPageTest extends TestCase
{
    use RefreshDatabase;

    private Visitor $onin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.debug' => false]);
        $this->onin = (new Visitor($this, '198.51.100.7'))->logIn();
    }

    /**
     * Check 15, and that the file of check 16 has every one of them.
     */
    public function test_a_thousand_confessions_are_shown_25_per_page_newest_first_in_manila_time(): void
    {
        $this->saveAThousand();

        $page = $this->onin->get('/admin')->assertSeeText(['Confessions: 1,000', 'Page 1 of 40']);
        $this->assertSame(['Anonymous Name', 'Confession', 'Date Confessed'], $this->texts($page, '//table//th'));
        $rows = $this->rows($page);
        $this->assertCount(25, $rows);
        $this->assertSame(['Sender 1', 'Confession 1', '28 Dec 2026, 9:14 PM'], $rows[0]);
        // Still 27 December in UTC.
        $this->assertSame(['Sender 21', 'Confession 21', '28 Dec 2026, 1:14 AM'], $rows[20]);
        $this->assertSame(array_map(fn (int $n): string => "Sender {$n}", range(1, 25)), array_column($rows, 0));
        $this->assertSame([['Older', '/admin?page=2']], $this->pageLinks($page));

        $second = $this->onin->get('/admin?page=2')->assertSeeText('Page 2 of 40');
        $this->assertSame('Sender 26', $this->rows($second)[0][0]);
        $this->assertSame([['Newer', '/admin?page=1'], ['Older', '/admin?page=3']], $this->pageLinks($second));

        $last = $this->onin->get('/admin?page=40');
        $this->assertSame(array_map(fn (int $n): string => "Sender {$n}", range(976, 1000)), array_column($this->rows($last), 0));
        $this->assertSame([['Newer', '/admin?page=39']], $this->pageLinks($last));

        // There's no page 41, and it must not say "No confessions yet".
        $this->onin->get('/admin?page=41')->assertRedirect('/admin?page=40');

        $lines = $this->read($this->onin->get('/admin/csv')->streamedContent());
        $this->assertSame(array_map(fn (int $n): string => "Sender {$n}", range(1, 1000)), array_slice(array_column($lines, 0), 1));
    }

    /**
     * Check 8, for Onin.
     */
    public function test_names_and_confessions_show_exactly_as_typed(): void
    {
        $name = '<b>Señor</b> & "Ana" 😀';
        $confession = "\n<script>alert(1)</script> & \"quotes\" 😀 ñ\n\n\n\n\n\n\n\n\n\nafter ten line breaks  \n";
        (new Visitor($this))->writeAs($name)->send(str_replace("\n", "\r\n", $confession));

        $page = $this->onin->get('/admin');

        $this->assertStringContainsString('<bdi>'.e($name).'</bdi>', $page->getContent());
        $this->assertStringContainsString('data-fold>'.e($confession).'</p>', $page->getContent());
        $this->assertStringNotContainsString('<script>alert', $page->getContent());
    }

    /**
     * Check 27, for Onin. PicturesTest covers everyone else.
     */
    public function test_pictures_are_under_the_text_and_only_onin_can_open_all_of_them(): void
    {
        $sender = (new Visitor($this))->writeAs('Secret Admirer');
        $sender->send('Look', pictures: [UploadedFile::fake()->image('a.jpg', 40, 30), UploadedFile::fake()->image('b.jpg', 30, 50)]);

        $page = $this->onin->get('/admin');
        $images = $this->find($page, '//tbody/tr/td[2]/p[2]/a/img');
        $this->assertSame([['40', '30'], ['30', '50']], array_map(
            fn (DOMElement $image): array => [$image->getAttribute('width'), $image->getAttribute('height')],
            $images,
        ));

        foreach ($images as $image) {
            $address = $image->getAttribute('src');
            $this->assertSame($address, $image->parentNode->getAttribute('href'));

            $picture = $this->onin->get($address)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
            $this->assertStringContainsString('no-store', $picture->headers->get('Cache-Control'));
            $this->assertSame((int) $image->getAttribute('width'), getimagesizefromstring($picture->getContent())[0]);
        }

        $this->onin->get('/pictures/00000000-0000-4000-8000-000000000000')->assertNotFound();

        $this->onin->post('/admin/logout');
        $this->onin->get($images[0]->getAttribute('src'))->assertNotFound();
    }

    public function test_the_switch_works_from_the_next_request_on(): void
    {
        $sender = (new Visitor($this))->writeAs('Secret Admirer');

        // Only the button's own two values change anything.
        $this->onin->post('/admin/switch');
        $this->onin->post('/admin/switch', ['is_open' => 'maybe']);
        $this->assertSwitch('ON', 'Turn off', '0');

        $this->onin->post('/admin/switch', ['is_open' => '0'])->assertRedirect('/admin');
        $this->assertSwitch('OFF', 'Turn on', '1');
        $sender->send('While off')->assertForbidden();
        $sender->get('/')->assertSeeText("Onin isn't taking new confessions right now.");

        // A double tap, or a page from before, asks for the same again.
        $this->onin->post('/admin/switch', ['is_open' => '0'])->assertRedirect('/admin');
        $this->assertSwitch('OFF', 'Turn on', '1');

        $this->onin->post('/admin/switch', ['is_open' => '1'])->assertRedirect('/admin');
        $this->assertSwitch('ON', 'Turn off', '0');
        $sender->send('On again')->assertExactJson(['saved' => true]);
    }

    public function test_an_empty_page_offers_the_link_to_share(): void
    {
        $page = $this->onin->get('/admin')
            ->assertSeeText([
                'Confessions: 0',
                "Senders make up their names. A real person's name here doesn't prove they wrote it.",
                'No confessions yet. Share your link to get the first one.',
            ])
            ->assertDontSee('<table', false);

        // The address that Onin is using right now, so it's right on a phone over Wi-Fi
        // and on the live site too.
        $this->assertSame([url('/')], array_map(
            fn (DOMElement $button): string => $button->getAttribute('data-copy'),
            $this->find($page, '//button[normalize-space() = "Copy link"]'),
        ));

        $this->assertSame([['Anonymous Name', 'Confession', 'Date Confessed']], $this->read($this->onin->get('/admin/csv')->streamedContent()));
    }

    /**
     * Check 16. The result was also opened in Excel, which PROGRESS.md describes.
     */
    public function test_the_csv_keeps_the_text_and_nothing_in_it_can_run_as_a_formula(): void
    {
        $this->travelTo('2026-12-28 16:30:00 UTC');
        $this->onin->logIn();

        $expected = [];
        foreach ([
            // The name and the confession, and both as they should be in the file.
            ['=1+1', '=1+1', "'=1+1", "'=1+1"],
            ['+1+1', '+1+1', "'+1+1", "'+1+1"],
            ['-1+1', '-1+1', "'-1+1", "'-1+1"],
            ['@SUM(1,1)', '@SUM(1,1)', "'@SUM(1,1)", "'@SUM(1,1)"],
            ['Seatmate', "\t=1+1", 'Seatmate', "'\t=1+1"],
            ['Señor; "Ana"', "Salamat; \"Onin\", 😀\n\n=1+1", 'Señor; "Ana"', "Salamat; \"Onin\", 😀\n\n=1+1"],
            ["'Di ko alam", "'Di ko alam", "'Di ko alam", "'Di ko alam"],
            ['0', '0', '0', '0'],
        ] as $i => [$name, $confession, $nameInFile, $confessionInFile]) {
            DB::table('confessions')->insert([
                'anonymous_name' => $name,
                'confession' => $confession,
                'confessed_at' => "2026-12-28 13:0{$i}:00+00",
                'code_hash' => str_repeat('0', 64),
                'submit_key' => (string) Str::uuid(),
            ]);
            // Newest first, in Manila time.
            array_unshift($expected, [$nameInFile, $confessionInFile, "2026-12-28, 21:0{$i}"]);
        }

        $file = $this->onin->get('/admin/csv')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            // Already the 29th in Manila.
            ->assertHeader('Content-Disposition', 'attachment; filename=confessions-2026-12-29.csv');
        $content = $file->streamedContent();

        $this->assertSame([['Anonymous Name', 'Confession', 'Date Confessed'], ...$expected], $this->read($content));
        $this->assertSame((string) strlen($content), $file->headers->get('Content-Length'));

        // Excel needs the first three bytes to show ñ and emoji. Every cell is in quotes,
        // so a ";" can't split one and start a formula.
        $this->assertStringStartsWith("\xEF\xBB\xBF\"Anonymous Name\",\"Confession\",\"Date Confessed\"\r\n\"0\",\"0\",", $content);
        $this->assertSame(1, substr_count($content, "\xEF\xBB\xBF"));
    }

    public function test_if_the_database_fails_halfway_there_is_no_file_instead_of_half_of_one(): void
    {
        $this->app->bind(Confessions::class, fn () => new class extends Confessions
        {
            public function all(): LazyCollection
            {
                return LazyCollection::make(function () {
                    yield (object) ['anonymous_name' => 'Secret Admirer', 'confession' => 'Salamat, Onin.', 'confessed_at' => now()];

                    throw new RuntimeException('The database went away.');
                });
            }
        });

        $answer = $this->onin->get('/admin/csv')->assertServerError()->assertHeaderMissing('Content-Disposition');
        $this->assertStringNotContainsString('Salamat', $answer->getContent());
    }

    private function saveAThousand(): void
    {
        // Saved in a mixed order, one an hour. Sender 1 is the newest.
        DB::insert(<<<'SQL'
            insert into confessions (anonymous_name, confession, confessed_at, code_hash, submit_key)
            select 'Sender ' || n, 'Confession ' || n, timestamptz '2026-12-28 21:14+08' - (n - 1) * interval '1 hour',
                   repeat('0', 64), gen_random_uuid()
            from generate_series(1, 1000) n order by random()
            SQL);
    }

    private function assertSwitch(string $state, string $button, string $value): void
    {
        $page = $this->onin->get('/admin')->assertSeeText("Accept new confessions: {$state}");
        $buttons = $this->find($page, '//form[@action = "/admin/switch"]//button');

        $this->assertCount(1, $buttons);
        $this->assertSame([$button, 'is_open', $value], [
            trim($buttons[0]->textContent), $buttons[0]->getAttribute('name'), $buttons[0]->getAttribute('value'),
        ]);
    }

    /**
     * @return list<array{string, string}>
     */
    private function pageLinks(TestResponse $page): array
    {
        return array_map(
            fn (DOMElement $link): array => [trim($link->textContent), str_replace(url('/'), '', $link->getAttribute('href'))],
            $this->find($page, '//nav//a'),
        );
    }

    /**
     * The text of every cell, row by row.
     *
     * @return list<list<string>>
     */
    private function rows(TestResponse $page): array
    {
        return array_map(
            fn (DOMElement $row): array => array_map(
                // "Read all" is hidden until the page's script shows it.
                fn (DOMElement $cell): string => preg_replace(['/\s+/', '/ Read all$/'], [' ', ''], trim($cell->textContent)),
                iterator_to_array($row->getElementsByTagName('td')),
            ),
            $this->find($page, '//tbody/tr'),
        );
    }

    /**
     * @return list<string>
     */
    private function texts(TestResponse $page, string $path): array
    {
        return array_map(fn (DOMElement $element): string => trim($element->textContent), $this->find($page, $path));
    }

    /**
     * @return list<DOMElement>
     */
    private function find(TestResponse $page, string $path): array
    {
        $document = new DOMDocument;
        // It doesn't know the newer HTML tags and complains about them.
        @$document->loadHTML('<?xml encoding="UTF-8">'.$page->getContent());

        return iterator_to_array((new DOMXPath($document))->query($path), false);
    }

    /**
     * Reads a CSV file the way a spreadsheet does.
     *
     * @return list<list<string>>
     */
    private function read(string $csv): array
    {
        $file = fopen('php://temp', 'w+');
        fwrite($file, substr($csv, 3));
        rewind($file);

        $lines = [];
        while (($line = fgetcsv($file, escape: '')) !== false) {
            $lines[] = $line;
        }

        return $lines;
    }
}
