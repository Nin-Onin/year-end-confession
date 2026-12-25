<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;
use Tests\Visitor;

/**
 * SPEC.md, checks 27 to 30: pictures that come with a confession. PicturesTableTest
 * covers the table itself.
 */
class PicturesTest extends TestCase
{
    use RefreshDatabase;

    private const NO_PICTURES = "Pictures can't be sent right now. Remove them and send just your words.";

    private Visitor $visitor;

    protected function setUp(): void
    {
        parent::setUp();

        // The short error page of the live site, instead of the slow one for developers.
        config(['app.debug' => false]);

        $this->visitor = (new Visitor($this))->writeAs('Secret Admirer');
    }

    public function test_pictures_are_saved_in_order_and_shown_to_the_sender(): void
    {
        $this->visitor->send('Look', pictures: [self::picture(40, 30), self::picture(30, 50)])
            ->assertExactJson(['saved' => true]);

        $page = $this->visitor->get('/mine')->assertSeeText('Look')->getContent();
        preg_match_all('~<img\s+src="(/pictures/[^"]+)"\s+width="(\d+)"\s+height="(\d+)"~', $page, $shown, PREG_SET_ORDER);

        $this->assertSame([['40', '30'], ['30', '50']], array_map(fn (array $image): array => array_slice($image, 2), $shown));

        foreach ($shown as [, $address, $width, $height]) {
            $picture = $this->visitor->get($address)->assertOk()->assertHeader('Content-Type', 'image/jpeg');

            $this->assertSame([(int) $width, (int) $height], array_slice(getimagesizefromstring($picture->getContent()), 0, 2));
            // Otherwise the phone would still have it after "Hide from this device".
            $this->assertStringContainsString('no-store', $picture->headers->get('Cache-Control'));
        }
    }

    /**
     * Check 28. The page's script already leaves this out. But the privacy page makes
     * a promise, so it has to hold for a file that is sent directly too.
     */
    public function test_what_a_photo_hides_is_not_saved(): void
    {
        $photo = file_get_contents(base_path('tests/photo.jpg'));

        $this->visitor->send('Look', pictures: [UploadedFile::fake()->createWithContent('photo.jpg', $photo)])
            ->assertExactJson(['saved' => true]);

        $saved = stream_get_contents(DB::table('pictures')->value('jpeg'));

        // "Exif" is the part with the place, the time and the phone.
        foreach (['Exif', '2026:12:25', 'iPhone 15'] as $hidden) {
            $this->assertStringContainsString($hidden, $photo);
            $this->assertStringNotContainsString($hidden, $saved);
        }
    }

    /**
     * Check 27.
     */
    public function test_only_a_browser_with_the_code_can_open_a_picture(): void
    {
        $this->visitor->send('Look', pictures: [self::picture()]);
        $picture = '/pictures/'.DB::table('pictures')->value('id');

        // Someone who uses the same name and has sent something too.
        $other = (new Visitor($this))->writeAs('Secret Admirer');
        $other->send('Hello', pictures: [self::picture()]);

        $doesNotExist = $other->get('/pictures/'.Str::uuid())->assertNotFound()->getContent();
        $this->assertSame($doesNotExist, $other->get($picture)->assertNotFound()->getContent());
        (new Visitor($this))->get($picture)->assertNotFound();

        $other->post('/mine', ['code' => $this->visitor->code()]);
        $other->get($picture)->assertOk();

        $other->post('/mine/hide');
        $other->get($picture)->assertNotFound();
    }

    public function test_a_retry_is_saved_once_and_other_pictures_are_always_saved(): void
    {
        $key = ['submit_key' => (string) Str::uuid()];
        [$cat, $dog] = [self::picture(40, 30), self::picture(30, 40)];

        // The first answer got lost, so the same words and pictures are sent again.
        $this->visitor->send('Look', $key, [$cat, $dog])->assertExactJson(['saved' => true]);
        $this->visitor->send('Look', $key, [$cat, $dog])->assertExactJson(['saved' => true]);
        $this->assertSaved(confessions: 1, pictures: 2);

        // An old page sends its key again with other pictures, or without any.
        $this->visitor->send('Look', $key, [$dog, $cat])->assertExactJson(['saved' => true]);
        $this->visitor->send('Look', $key, [$cat])->assertExactJson(['saved' => true]);
        $this->visitor->send('Look', $key)->assertExactJson(['saved' => true]);
        $this->assertSaved(confessions: 4, pictures: 5);
    }

    public function test_words_and_pictures_are_saved_together_or_not_at_all(): void
    {
        $key = ['submit_key' => (string) Str::uuid()];
        $pictures = [self::picture(), self::picture()];

        // Let the first picture in and make the second one fail.
        DB::statement('alter table pictures add constraint no_second_picture check (position < 2)');
        $this->visitor->send('Look', $key, $pictures)->assertServerError()->assertJsonMissing(['saved' => true]);
        $this->assertSaved(confessions: 0, pictures: 0);

        DB::statement('alter table pictures drop constraint no_second_picture');
        $this->visitor->send('Look', $key, $pictures)->assertExactJson(['saved' => true]);
        $this->assertSaved(confessions: 1, pictures: 2);
    }

    /**
     * @param  list<UploadedFile>  $pictures
     */
    #[DataProvider('unusablePictures')]
    public function test_pictures_that_cannot_be_used_are_refused(array $pictures, string $reason): void
    {
        $this->visitor->send('Look', pictures: $pictures)
            ->assertUnprocessable()
            ->assertExactJson(['refused' => $reason, 'isOpen' => true]);

        $this->assertSaved(confessions: 0, pictures: 0);
    }

    /**
     * @return iterable<string, array{list<UploadedFile>, string}>
     */
    public static function unusablePictures(): iterable
    {
        yield 'five pictures' => [array_fill(0, 5, self::picture()), 'You can add up to 4 pictures.'];

        $jpeg = self::picture()->getContent();

        foreach ([
            'text that is called a JPG' => 'Not a picture',
            'an empty file' => '',
            // The page always sends a JPEG.
            'a PNG' => UploadedFile::fake()->image('picture.png')->getContent(),
            'more pixels than the page ever sends' => self::picture(1500, 1001)->getContent(),
            // It says it's 60,000 pixels wide and high. Opening it would crash the server.
            'a tiny file that unpacks into a huge picture' => preg_replace('/(\xFF\xC0...)..../s', "$1\xEA\x60\xEA\x60", $jpeg),
            'a JPEG with nothing after its size' => substr($jpeg, 0, strpos($jpeg, "\xFF\xC0") + 19),
        ] as $case => $content) {
            yield $case => [
                [self::picture(), UploadedFile::fake()->createWithContent('picture.jpg', $content)],
                "That picture can't be opened. Try a JPG or PNG.",
            ];
        }

        yield 'a file that PHP finds too big' => [
            [new UploadedFile(__FILE__, 'picture.jpg', 'image/jpeg', UPLOAD_ERR_INI_SIZE, true)],
            "That picture can't be opened. Try a JPG or PNG.",
        ];
    }

    /**
     * Check 30.
     */
    public function test_with_no_room_left_for_pictures_words_can_still_be_sent(): void
    {
        $key = ['submit_key' => (string) Str::uuid()];
        $this->visitor->send('Before', $key, [self::picture()])->assertExactJson(['saved' => true]);

        config(['confession.pictures_room_mb' => 0]);

        $this->visitor->send('After', pictures: [self::picture()])
            ->assertUnprocessable()
            ->assertExactJson(['refused' => self::NO_PICTURES, 'isOpen' => true]);
        $this->visitor->send('After')->assertExactJson(['saved' => true]);

        // This one did get through before, so don't say it didn't.
        $this->visitor->send('Before', $key, [self::picture()])->assertExactJson(['saved' => true]);
        $this->assertSaved(confessions: 2, pictures: 1);
    }

    /**
     * Check 30.
     */
    public function test_with_pictures_turned_off_words_can_still_be_sent(): void
    {
        $this->visitor->get('/write')->assertSeeText('Add pictures');

        config(['confession.pictures_max' => 0]);

        $this->visitor->get('/write')->assertDontSeeText('Add pictures');
        // Someone who opened the page before that.
        $this->visitor->send('Look', pictures: [self::picture()])
            ->assertUnprocessable()
            ->assertExactJson(['refused' => self::NO_PICTURES, 'isOpen' => true]);
        $this->visitor->send('Look')->assertExactJson(['saved' => true]);
        $this->assertSaved(confessions: 1, pictures: 0);
    }

    public function test_while_switched_off_pictures_are_refused_with_the_rest(): void
    {
        DB::table('site_settings')->update(['is_open' => false]);

        $this->visitor->get('/write')->assertDontSeeText('Add pictures');
        $this->visitor->send('Look', pictures: [self::picture()])->assertForbidden()->assertJson(['isOpen' => false]);
        $this->assertSaved(confessions: 0, pictures: 0);
    }

    /**
     * A mistake in .env must not stop people from sending words.
     */
    #[TestWith(['', 4])]
    #[TestWith(['four', 4])]
    #[TestWith(['0', 0])]
    #[TestWith(['-1', 0])]
    #[TestWith(['99', 10])]
    public function test_the_setting_for_how_many_pictures(string $inEnv, int $max): void
    {
        $_SERVER['PICTURES_MAX'] = $inEnv;

        try {
            $this->assertSame($max, (require config_path('confession.php'))['pictures_max']);
        } finally {
            unset($_SERVER['PICTURES_MAX']);
        }
    }

    private static function picture(int $width = 40, int $height = 30): UploadedFile
    {
        return UploadedFile::fake()->image('picture.jpg', $width, $height);
    }

    private function assertSaved(int $confessions, int $pictures): void
    {
        $this->assertSame(
            ['confessions' => $confessions, 'pictures' => $pictures],
            ['confessions' => DB::table('confessions')->count(), 'pictures' => DB::table('pictures')->count()],
        );
    }
}
