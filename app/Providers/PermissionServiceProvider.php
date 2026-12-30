<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use App\Modules\People\Data\Permission;
use App\Modules\People\Queries\FindAccess;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Laravel asks here when a route has ->can(Permission::SeeHistory).
 */
final class PermissionServiceProvider extends ServiceProvider
{
    public function boot(FindAccess $findAccess): void
    {
        foreach (Permission::cases() as $permission) {
            // The page for a refusal gets the permission from the code.
            Gate::define($permission->value, fn (User $user): Response => $findAccess->get($user->id)->may($permission)
                ? Response::allow()
                : Response::deny(code: $permission->value));
        }
    }
}
