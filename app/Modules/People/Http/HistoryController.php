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

        return Inertia::render('people/History', [
            'changes' => $changes,
            'older' => count($changes) === ListChanges::PAGE_SIZE ? array_last($changes)->id : null,
            'locations' => $listLocations->get(),
        ]);
    }
}
