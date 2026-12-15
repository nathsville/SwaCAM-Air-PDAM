<?php

namespace App\Policies;

use App\Models\Reading;
use App\Models\User;

class ReadingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->active;
    }

    public function view(User $user, Reading $reading): bool
    {
        return $user->active && ($user->isOperator() || $reading->connection->user_id === $user->id);
    }

    public function update(User $user, Reading $reading): bool
    {
        return $user->isOperator();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user, Reading $reading): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
