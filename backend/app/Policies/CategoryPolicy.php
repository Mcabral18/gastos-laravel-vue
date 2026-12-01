<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Users may only change their own categories. Someone else's answers 404.
 */
class CategoryPolicy
{
    public function update(User $user, Category $category): Response
    {
        return $this->ownedBy($user, $category);
    }

    public function delete(User $user, Category $category): Response
    {
        return $this->ownedBy($user, $category);
    }

    private function ownedBy(User $user, Category $category): Response
    {
        return $category->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
