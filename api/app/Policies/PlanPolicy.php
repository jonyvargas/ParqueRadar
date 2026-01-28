<?php

namespace App\Policies;

use App\Models\Plan;
use App\Models\User;

class PlanPolicy
{
    /**
     * Determine if user can view any plans.
     */
    public function viewAny(User $user): bool
    {
        return $user->is_admin;
    }

    /**
     * Determine if user can view the plan.
     */
    public function view(User $user, Plan $plan): bool
    {
        return $user->is_admin;
    }

    /**
     * Determine if user can create plans.
     */
    public function create(User $user): bool
    {
        return $user->is_admin;
    }

    /**
     * Determine if user can update the plan.
     */
    public function update(User $user, Plan $plan): bool
    {
        return $user->is_admin;
    }

    /**
     * Determine if user can delete the plan.
     */
    public function delete(User $user, Plan $plan): bool
    {
        return $user->is_admin;
    }
}
