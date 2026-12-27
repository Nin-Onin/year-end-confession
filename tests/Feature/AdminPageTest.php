<?php

namespace Tests\Feature;

use App\Confessions\Confessions;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\OldPicture;
use Tests\TestCase;
use Tests\Visitor;

/**
 * SPEC.md, section 6: what Onin sees. LoginTest covers who gets in.
 */
class AdminPageTest extends TestCase
{
    use RefreshDatabase;

    private const COLUMNS_OF_THE_FILE = ['Preferred Name', 'Google Name', 'Google Email', 'Confession', 'Date Confessed'];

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
        $this->save(1000);

        $page = $this->onin->get('/admin')->assertSeeText(['Confessions: 1,000', 'Page 1 of 40']);
        $this->assertSame(['Preferred Name', 'Confession', 'Date Confessed'], $this->texts($page, '//table//th'));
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
        $this->onin->get('/admin?page='.PHP_INT_MAX)->assertRedirect('/admin?page=40');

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

        $this->assertSame(1, preg_match('~<bdi[^>]*>(.*?)</bdi>~s', $page->getContent(), $shown));
        $this->assertSame(e($name), $shown[1]);
        $this->assertStringContainsString('data-fold>'.e($confession).'</p>', $page->getContent());
        $this->assertStringNotContainsString('<script>alert', $page->getContent());
    }

    /**
     * Check 30. The eye is the browser's own <details>, so it works without a script.
     */
    public function test_the_eye_shows_the_google_account_under_the_name(): void
    {
        (new Visitor($this))->logInWithGoogle('maria.santos@gmail.com')->writeAs('Secret Admirer')->send('Salamat, Onin.');

        [$details] = $this->find($this->onin->get('/admin'), '//tbody/tr/td[1]/details');

        $this->assertFalse($details->hasAttribute('open'));
        [$button] = iterator_to_array($details->getElementsByTagName('summary'));
        $this->assertSame('Secret Admirer Google account', $this->textOf($button));
        $this->assertSame('Secret Admirer Google account Maria Santos maria.santos@gmail.com', $this->textOf($details));
        $this->assertSame(['mailto:maria.santos@gmail.com'], $this->linksIn($details));
    }

    public function test_the_eye_works_for_any_google_account(): void
    {
        $this->save(2);
        foreach ([
            1 => ['google_name' => '<script>alert(1)</script>', 'google_email' => 'a?bcc=b&c#d%e+"f"@example.com'],
            2 => ['google_name' => null, 'google_email' => 'ana@gmail.com'],
        ] as $day => $account) {
            DB::table('confessions')->insert($account + [
                'preferred_name' => 'Seatmate',
                'confession' => 'Hello',
                'confessed_at' => "2027-01-0{$day} 00:00:00+00",
                'google_id' => '7',
                'submit_key' => (string) Str::uuid(),
            ]);
        }

        $page = $this->onin->get('/admin')->assertDontSee('<script>alert', false);
        [$noName, $hostile] = $this->find($page, '//tbody/tr/td[1]/details');

        $this->assertSame('Seatmate Google account ana@gmail.com', $this->textOf($noName));
        $this->assertSame('Seatmate Google account <script>alert(1)</script> a?bcc=b&c#d%e+"f"@example.com', $this->textOf($hostile));
        // In a link, these would add another reader, or a text that Onin didn't write.
        $this->assertSame(['mailto:a%3Fbcc%3Db%26c%23d%25e%2B%22f%22@example.com'], $this->linksIn($hostile));
    }

    public function test_a_confession_from_before_the_google_login_has_no_eye(): void
    {
        // The table refuses a new one like this.
        DB::statement('alter table confessions drop constraint confessions_have_a_sender');
        DB::table('confessions')->insert([
            'preferred_name' => 'Secret Admirer',
            'confession' => 'From before',
            'confessed_at' => '2026-12-25 13:14:00+00',
            'code_hash' => str_repeat('0', 64),
            'submit_key' => (string) Str::uuid(),
        ]);
        $this->save(1);

        $page = $this->onin->get('/admin');

        $this->assertSame(['Secret Admirer', 'From before', '25 Dec 2026, 9:14 PM'], $this->rows($page)[1]);
        $this->assertCount(1, $this->find($page, '//tbody/tr[1]/td[1]/details'));
        $this->assertSame([], $this->find($page, '//tbody/tr[2]/td[1]/details'));
        $this->assertSame(
            ['Secret Admirer', '', '', 'From before', '2026-12-25, 21:14'],
            $this->read($this->onin->get('/admin/csv')->streamedContent())[2],
        );

        // It can still be deleted.
        $this->onin->post('/admin/delete', ['confession' => $this->idsToDelete($page)[1]])->assertRedirect('/admin?page=1');
        $this->onin->get('/admin')->assertSeeText('Confessions: 1')->assertDontSeeText('From before');
    }

    /**
     * Check 27, for Onin. PicturesTest covers everyone else.
     */
    public function test_pictures_from_before_are_under_the_text_and_only_onin_can_open_all_of_them(): void
    {
        (new Visitor($this))->writeAs('Secret Admirer')->send('Look');
        $confession = DB::table('confessions')->sole('id')->id;
        OldPicture::add($confession, 40, 30);
        OldPicture::add($confession, 30, 50);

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

    /**
     * Check 28.
     */
    public function test_onin_can_delete_one_confession_and_the_others_stay(): void
    {
        $sender = (new Visitor($this))->writeAs('Secret Admirer');
        $ids = $pictures = [];

        foreach (['First', 'Second', 'Third'] as $confession) {
            $sender->send($confession);
            $ids[$confession] = DB::table('confessions')->max('id');
            $pictures[$confession] = OldPicture::add($ids[$confession]);
        }

        $page = $this->onin->get('/admin')->assertSeeText('Confessions: 3');
        $this->assertSame(['Third', 'Second', 'First'], array_column($this->rows($page), 1));
        $this->assertEquals([$ids['Third'], $ids['Second'], $ids['First']], $this->idsToDelete($page));

        $this->onin->post('/admin/delete', ['confession' => $ids['Second'], 'page' => '1'])->assertRedirect('/admin?page=1');

        $page = $this->onin->get('/admin')->assertSeeText('Confessions: 2');
        $this->assertSame(['Third', 'First'], array_column($this->rows($page), 1));
        $this->assertStringNotContainsString('Second', $this->onin->get('/admin/csv')->streamedContent());
        $sender->get('/mine')->assertSeeText(['First', 'Third'])->assertDontSeeText('Second');

        // Its picture went with it.
        $this->assertSame(2, DB::table('pictures')->count());
        $this->onin->get($pictures['Second'])->assertNotFound();
        $this->onin->get($pictures['Third'])->assertOk();
    }

    public function test_after_deleting_onin_is_back_in_the_same_place(): void
    {
        $this->save(26);

        // The browser keeps the "#", so it scrolls to the row above the one that's gone.
        $first = $this->onin->get('/admin');
        $rows = $this->find($first, '//tbody/tr');
        $forms = $this->find($first, '//tbody//form');
        $this->assertSame('/admin/delete', $forms[0]->getAttribute('action'));
        $this->assertSame('/admin/delete#'.$rows[23]->getAttribute('id'), $forms[24]->getAttribute('action'));

        // The only one on the last page, so that page is gone too.
        $second = $this->onin->get('/admin?page=2');
        [$id] = $this->idsToDelete($second);
        [$page] = $this->find($second, '//tbody//input[@name = "page"]');
        $this->onin->post('/admin/delete', ['confession' => $id, 'page' => $page->getAttribute('value')])->assertRedirect('/admin?page=2');
        $this->onin->get('/admin?page=2')->assertRedirect('/admin?page=1');
        $this->onin->get('/admin?page=1')->assertSeeText('Confessions: 25');
    }

    public function test_only_the_button_of_one_confession_deletes_anything(): void
    {
        $this->save(2);
        [$id] = $this->idsToDelete($this->onin->get('/admin'));

        foreach ([null, '', 'all', "{$id} or true", '1.5', str_repeat('9', 30), '0', '-1', [$id]] as $wrong) {
            $this->onin->post('/admin/delete', ['confession' => $wrong])->assertRedirect();
        }
        $this->assertSame(2, DB::table('confessions')->count());

        // A double tap asks for the same one twice.
        $this->onin->post('/admin/delete', ['confession' => $id])->assertRedirect('/admin?page=1');
        $this->onin->post('/admin/delete', ['confession' => $id])->assertRedirect('/admin?page=1');
        $this->assertSame(1, DB::table('confessions')->count());

        // Another site can't use Onin's login. Laravel skips the page's token while testing,
        // unless the site runs as "local".
        $this->app->detectEnvironment(fn (): string => 'local');
        $this->onin->post('/admin/delete', ['confession' => DB::table('confessions')->sole('id')->id])->assertRedirect();
        $this->assertSame(1, DB::table('confessions')->count());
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
                'Senders pick their own names. Tap the eye to see the Google account.',
                'No confessions yet. Share your link to get the first one.',
            ])
            ->assertDontSee('<table', false);

        // The address that Onin is using right now, so it's right on a phone over Wi-Fi
        // and on the live site too.
        $this->assertSame([url('/')], array_map(
            fn (DOMElement $button): string => $button->getAttribute('data-copy'),
            $this->find($page, '//button[normalize-space() = "Copy link"]'),
        ));

        $this->assertSame([self::COLUMNS_OF_THE_FILE], $this->read($this->onin->get('/admin/csv')->streamedContent()));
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
            // The name and the confession, and both as they should be in the file. The names
            // stand for the name and the email of the Google account too.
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
                'preferred_name' => $name,
                'confession' => $confession,
                'confessed_at' => "2026-12-28 13:0{$i}:00+00",
                'google_id' => '7',
                'google_name' => $name,
                'google_email' => $name,
                'submit_key' => (string) Str::uuid(),
            ]);
            // Newest first, in Manila time.
            array_unshift($expected, [$nameInFile, $nameInFile, $nameInFile, $confessionInFile, "2026-12-28, 21:0{$i}"]);
        }

        $file = $this->onin->get('/admin/csv')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            // Already the 29th in Manila.
            ->assertHeader('Content-Disposition', 'attachment; filename=confessions-2026-12-29.csv');
        $content = $file->streamedContent();

        $this->assertSame([self::COLUMNS_OF_THE_FILE, ...$expected], $this->read($content));
        $this->assertSame((string) strlen($content), $file->headers->get('Content-Length'));

        // Excel needs the first three bytes to show ñ and emoji. Every cell is in quotes,
        // so a ";" can't split one and start a formula.
        $this->assertStringStartsWith("\xEF\xBB\xBF\"Preferred Name\",\"Google Name\",\"Google Email\",\"Confession\",\"Date Confessed\"\r\n\"0\",\"0\",", $content);
        $this->assertSame(1, substr_count($content, "\xEF\xBB\xBF"));
    }

    public function test_if_the_database_fails_halfway_there_is_no_file_instead_of_half_of_one(): void
    {
        $this->app->bind(Confessions::class, fn () => new class extends Confessions
        {
            public function all(): LazyCollection
            {
                return LazyCollection::make(function () {
                    yield (object) [
                        'preferred_name' => 'Secret Admirer',
                        'google_name' => 'Maria Santos',
                        'google_email' => 'maria@gmail.com',
                        'confession' => 'Salamat, Onin.',
                        'confessed_at' => now(),
                    ];

                    throw new RuntimeException('The database went away.');
                });
            }
        });

        $answer = $this->onin->get('/admin/csv')->assertServerError()->assertHeaderMissing('Content-Disposition');
        $this->assertStringNotContainsString('Salamat', $answer->getContent());
    }

    private function save(int $howMany): void
    {
        // Saved in a mixed order, one an hour. Sender 1 is the newest.
        DB::insert(<<<'SQL'
            insert into confessions (preferred_name, confession, confessed_at, google_id, google_name, google_email, submit_key)
            select 'Sender ' || n, 'Confession ' || n, timestamptz '2026-12-28 21:14+08' - (n - 1) * interval '1 hour',
                   n, 'Person ' || n, 'person' || n || '@gmail.com', gen_random_uuid()
            from generate_series(1, ?::int) n order by random()
            SQL, [$howMany]);
    }

    /**
     * What each "Yes, delete it" button would delete, row by row.
     *
     * @return list<string>
     */
    private function idsToDelete(TestResponse $page): array
    {
        return array_map(
            fn (DOMElement $button): string => $button->getAttribute('value'),
            $this->find($page, '//tbody/tr/td[3]//form[@method = "post"]//button[@name = "confession"]'),
        );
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
                // What the eye shows and "Read all" are hidden at first, and "Delete" has the
                // question in it that comes next.
                fn (DOMElement $cell): string => preg_replace(
                    "/ (Google account .*|Read all|Delete Cancel Delete this\? You can't get it back\. Yes, delete it)$/",
                    '',
                    $this->textOf($cell),
                ),
                iterator_to_array($row->getElementsByTagName('td')),
            ),
            $this->find($page, '//tbody/tr'),
        );
    }

    /**
     * On one line.
     */
    private function textOf(DOMElement $element): string
    {
        return trim(preg_replace('/\s+/', ' ', $element->textContent));
    }

    /**
     * @return list<string>
     */
    private function linksIn(DOMElement $element): array
    {
        return array_map(
            fn (DOMElement $link): string => $link->getAttribute('href'),
            iterator_to_array($element->getElementsByTagName('a')),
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
