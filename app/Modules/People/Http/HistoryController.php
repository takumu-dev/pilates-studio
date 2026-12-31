<?php

declare(strict_types=1);

namespace App\Modules\People\Http;

use App\Http\Controllers\Controller;
use App\Modules\People\Queries\ListChanges;
use App\Modules\Places\Queries\ListLocations;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class HistoryController extends Controller
{
    public function __invoke(Request $request, ListChanges $listChanges, ListLocations $listLocations): Response
    {
        $request->validate(['before' => ['nullable', 'integer', 'min:1', 'max_digits:18']]);

        $changes = $listChanges->get($request->filled('before') ? $request->integer('before') : null);
        $page = array_slice($changes, 0, ListChanges::PAGE_SIZE);

        return Inertia::render('people/History', [
            'changes' => $page,
            'older' => count($changes) > count($page) ? array_last($page)?->id : null,
            'locations' => $listLocations->get(),
        ]);
    }
}
