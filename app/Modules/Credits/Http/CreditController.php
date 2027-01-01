<?php

declare(strict_types=1);

namespace App\Modules\Credits\Http;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Credits\Queries\ListMemberCredits;
use App\Modules\Places\Queries\ListLocations;
use Illuminate\Container\Attributes\CurrentUser;
use Inertia\Inertia;
use Inertia\Response;

final class CreditController extends Controller
{
    public function index(#[CurrentUser] User $member, ListMemberCredits $listMemberCredits, ListLocations $listLocations): Response
    {
        return Inertia::render('credits/MyCredits', [
            'credits' => $listMemberCredits->get([$member->id])[$member->id],
            'locations' => $listLocations->get(),
        ]);
    }
}
