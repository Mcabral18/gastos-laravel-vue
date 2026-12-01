<?php

namespace App\Policies;

use App\Models\Expense;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Users may only see and change their own expenses.
 *
 * Someone else's expense answers "404 Not Found" instead of "403 Forbidden",
 * so nobody can even find out that a given expense id exists.
 */
class ExpensePolicy
{
    public function view(User $user, Expense $expense): Response
    {
        return $this->ownedBy($user, $expense);
    }

    public function update(User $user, Expense $expense): Response
    {
        return $this->ownedBy($user, $expense);
    }

    public function delete(User $user, Expense $expense): Response
    {
        return $this->ownedBy($user, $expense);
    }

    private function ownedBy(User $user, Expense $expense): Response
    {
        return $expense->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
