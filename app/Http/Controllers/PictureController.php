<?php

namespace App\Http\Controllers;

use App\Confessions\Confessions;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * One picture from the days when senders could still add them, for Onin.
 */
class PictureController extends Controller
{
    public function __invoke(Request $request, Confessions $confessions, string $picture): Response
    {
        // Only Onin has an account on the site itself.
        $jpeg = $request->user() === null ? null : $confessions->picture($picture);

        // Everyone else gets the same answer as for a picture that doesn't exist.
        abort_if($jpeg === null, 404);

        return response($jpeg)->header('Content-Type', 'image/jpeg');
    }
}
