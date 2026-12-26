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
 * SPEC.md, check 27: senders can't add pictures, and nobody but Onin can open the ones from
 * before. AdminPageTest covers what Onin sees, and PicturesTableTest the table itself.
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

    public function test_for_everyone_but_onin_a_picture_does_not_exist(): void
    {
        $this->visitor->send('Look');
        $picture = OldPicture::add(DB::table('confessions')->sole('id')->id);

        // The one who sent the confession, and someone who isn't logged in at all.
        foreach ([$this->visitor, new Visitor($this)] as $visitor) {
            $doesNotExist = $visitor->get('/pictures/'.Str::uuid())->assertNotFound()->getContent();
            $this->assertSame($doesNotExist, $visitor->get($picture)->assertNotFound()->getContent());
        }

        (new Visitor($this))->logIn()->get($picture)->assertOk();
    }
}
