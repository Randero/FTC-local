<?php

namespace App\Http\Controllers;

use App\Models\Visit;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

abstract class Controller
{
    use AuthorizesRequests;

    /** Abort with 403 unless the user holds at least one of the permissions. */
    protected function requireAny(string ...$permissions): void
    {
        abort_unless(auth()->user()->hasAnyPermission(...$permissions), 403, 'Your role does not allow this.');
    }

    /** Restricted visits (counselling, reproductive health) open only for staff named for that category. */
    protected function guardRestricted(Visit $visit): void
    {
        abort_if($visit->hiddenFrom(auth()->user()), 403, 'This record is restricted to named staff.');
    }

    protected function can(string $permission): bool
    {
        return Gate::allows($permission);
    }

    /** Paginate a collection already filtered in PHP (used where a filter depends on computed stock balances). */
    protected function paginateCollection(Collection $items, int $perPage = 30): LengthAwarePaginator
    {
        $page = Paginator::resolveCurrentPage();

        return new LengthAwarePaginator($items->forPage($page, $perPage)->values(), $items->count(), $perPage, $page, [
            'path' => Paginator::resolveCurrentPath(),
            'query' => request()->query(),
        ]);
    }
}
