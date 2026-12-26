<?php

namespace App\Http\Controllers;

use App\Confessions\Confessions;
use App\Confessions\Csv;
use App\Confessions\Manila;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Onin's own page (SPEC.md, section 6). Onin can delete a confession but not change it.
 */
class AdminController extends Controller
{
    public function __construct(private readonly Confessions $confessions) {}

    public function show(): View|RedirectResponse
    {
        $page = $this->confessions->page();

        // Past the last page, for example when the address was typed by hand.
        if ($page->isEmpty() && $page->total() > 0) {
            return redirect($page->url($page->lastPage()));
        }

        return view('admin', ['page' => $page, 'isOpen' => $this->confessions->isOpen()]);
    }

    /**
     * The "Accept new confessions" switch. The button says which way to turn it, so
     * a double tap or an old page can't turn it the wrong way.
     */
    public function accept(Request $request): RedirectResponse
    {
        $request->validate(['is_open' => ['required', 'boolean']]);

        $this->confessions->setOpen($request->boolean('is_open'));

        return redirect('/admin');
    }

    /**
     * The "Yes, delete it" button of one confession. A double tap or an old page asks
     * for one that's already gone, and that's fine.
     */
    public function delete(Request $request): RedirectResponse
    {
        $request->validate(['confession' => ['required', 'integer']]);

        $this->confessions->delete($request->integer('confession'));

        // Back to the same page of the table.
        return redirect('/admin?page='.$request->integer('page', 1));
    }

    public function csv(): StreamedResponse
    {
        // Write the whole file before sending any of it. If something fails halfway,
        // Onin gets an error page and not a copy with confessions missing.
        $file = fopen('php://temp', 'w+');

        foreach (Csv::lines($this->confessions->all()) as $line) {
            fwrite($file, $line);
        }

        return response()->streamDownload(
            function () use ($file): void {
                rewind($file);
                fpassthru($file);
            },
            'confessions-'.Manila::time(now())->toDateString().'.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Length' => (string) ftell($file)],
        );
    }
}
