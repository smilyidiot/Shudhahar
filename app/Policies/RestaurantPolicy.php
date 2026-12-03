<?php

namespace App\Policies;

use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class RestaurantPolicy
{
    /**
     * Determine whether the user can view any models (the full,
     * all-statuses restaurant directory).
     *
     * Any authenticated role, 'public' included — this route sits behind
     * 'auth' middleware already. The truly public, no-login route
     * (restaurants.index) is a separate component and stays
     * verified-only there, so an anonymous visitor never sees an
     * unverified listing. Full profile detail for a non-verified,
     * non-owned restaurant is still gated separately inside the
     * directory's preview drawer.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model (same audience as
     * viewAny — see above).
     */
    public function view(User $user, Restaurant $restaurant): bool
    {
        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasRole('owner');
    }

    /**
     * Determine whether the user can approve all documents and mark the
     * restaurant verified. Simplified for the demo: any officer, no
     * jurisdiction scoping yet (tracked in PROJECT_SPEC.md's backlog).
     */
    public function review(User $user, Restaurant $restaurant): bool
    {
        return $user->hasRole('officer');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Restaurant $restaurant): bool
    {
        return $user->id === $restaurant->owner_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Restaurant $restaurant): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Restaurant $restaurant): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Restaurant $restaurant): bool
    {
        return false;
    }
}
