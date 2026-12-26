<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\OldPicture;
use Tests\TestCase;
use Tests\Visitor;

/**
 * SPEC.md, check 27: senders can't add pictures, and the ones from before still show.
 * PicturesTableTest covers the table itself.
 */
class PicturesTest extends TestCase
{
    use RefreshDatabase;

    private Visitor $visitor;

    protected function setUp(): void
    {
        parent::setUp();

        // The short error page of the live site, instead of the slow one for developers.
        config(['app.debug' => false]);

        $this->visitor = (new Visitor($this))->writeAs('Secret Admirer');
    }

    public function test_senders_cannot_add_a_picture(): void
    {
        $this->visitor->get('/write')->assertOk()->assertDontSee(['type="file"', 'picture', 'Picture'], false);

        // Someone who sends one anyway. The words are what counts.
        $form = $this->visitor->writeForm('Look');
        $files = ['pictures' => [UploadedFile::fake()->image('picture.jpg')]];
        $this->visitor->request('POST', '/write', $form, ['Accept' => 'application/json'], $files)
            ->assertExactJson(['saved' => true]);

        $this->visitor->get('/mine')->assertSeeText('Look')->assertDontSee('/pictures/', false);
        $this->assertSame([1, 0], [DB::table('confessions')->count(), DB::table('pictures')->count()]);
    }

    public function test_pictures_from_before_show_in_order_under_their_confession(): void
    {
        $sizes = [[40, 30], [30, 50], [20, 60]];
        $this->visitor->send('Look');
        $addresses = array_map(fn (array $size): string => OldPicture::add($this->confession(), ...$size), $sizes);

        $page = $this->visitor->get('/mine')->assertSeeText('Look')->getContent();
        preg_match_all('~<img\s+src="(/pictures/[^"]+)"\s+width="(\d+)"\s+height="(\d+)"~', $page, $shown);

        $this->assertSame($addresses, $shown[1]);
        $this->assertSame($sizes, array_map(null, array_map(intval(...), $shown[2]), array_map(intval(...), $shown[3])));

        foreach ($addresses as $i => $address) {
            $picture = $this->visitor->get($address)->assertOk()->assertHeader('Content-Type', 'image/jpeg');

            $this->assertSame($sizes[$i], array_slice(getimagesizefromstring($picture->getContent()), 0, 2));
            // Otherwise the phone would still have it after "Hide from this device".
            $this->assertStringContainsString('no-store', $picture->headers->get('Cache-Control'));
        }
    }

    public function test_only_a_browser_with_the_code_can_open_a_picture(): void
    {
        $this->visitor->send('Look');
        $picture = OldPicture::add($this->confession());

        // Someone who uses the same name and has sent something too.
        $other = (new Visitor($this))->writeAs('Secret Admirer');
        $other->send('Hello');

        $doesNotExist = $other->get('/pictures/'.Str::uuid())->assertNotFound()->getContent();
        $this->assertSame($doesNotExist, $other->get($picture)->assertNotFound()->getContent());
        (new Visitor($this))->get($picture)->assertNotFound();

        $other->post('/mine', ['code' => $this->visitor->code()]);
        $other->get($picture)->assertOk();

        $other->post('/mine/hide');
        $other->get($picture)->assertNotFound();
    }

    /**
     * The id of the only confession so far.
     */
    private function confession(): int
    {
        return DB::table('confessions')->sole('id')->id;
    }
}
