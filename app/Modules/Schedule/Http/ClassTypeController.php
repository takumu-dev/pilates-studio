<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Http;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Schedule\Actions\SaveClassType;
use App\Modules\Schedule\Queries\ListClassTypes;
use App\Support\Refusal;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Lang;
use Inertia\Inertia;
use Inertia\Response;

final class ClassTypeController extends Controller
{
    public function index(ListClassTypes $listClassTypes): Response
    {
        return Inertia::render('schedule/ClassTypes', [
            'classTypes' => $listClassTypes->get(),
            'minMinutes' => GroupClassRequest::MIN_MINUTES,
            'maxMinutes' => GroupClassRequest::MAX_MINUTES,
        ]);
    }

    /**
     * @throws Refusal
     */
    public function store(ClassTypeRequest $request, #[CurrentUser] User $user, SaveClassType $saveClassType): RedirectResponse
    {
        $saveClassType->handle($user->id, null, $request->details());

        return $this->toClassTypes();
    }

    /**
     * @throws Refusal
     */
    public function update(int $type, ClassTypeRequest $request, #[CurrentUser] User $user, SaveClassType $saveClassType): RedirectResponse
    {
        $saveClassType->handle($user->id, $type, $request->details());

        return $this->toClassTypes();
    }

    private function toClassTypes(): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => Lang::string('schedule.class_types.saved')]);

        return to_route('class-types.index');
    }
}
