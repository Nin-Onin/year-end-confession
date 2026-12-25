<?php

namespace App\Http\Controllers;

use App\Confessions\Confessions;
use App\Confessions\MyNames;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * One picture, for the browser that sent it or opened its code.
 */
class PictureController extends Controller
{
    public function __invoke(Request $request, Confessions $confessions, string $picture): Response
    {
        $jpeg = $confessions->picture($picture, MyNames::from($request)->codes());

        // Someone else's picture gets the same answer as one that doesn't exist.
        abort_if($jpeg === null, 404);

        return response($jpeg)->header('Content-Type', 'image/jpeg');
    }
}
