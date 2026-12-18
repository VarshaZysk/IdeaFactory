<?php

namespace App\Policies;

use App\Models\Idea;
use App\Models\User;

/**
 * An idea is private: only its owner can see or change it.
 * "update" also covers working on its steps (adding, ticking, AI suggestions).
 */
class IdeaPolicy
{
    public function view(User $user, Idea $idea): bool
    {
        return $this->owns($user, $idea);
    }

    public function update(User $user, Idea $idea): bool
    {
        return $this->owns($user, $idea);
    }

    public function delete(User $user, Idea $idea): bool
    {
        return $this->owns($user, $idea);
    }

    private function owns(User $user, Idea $idea): bool
    {
        return $user->id === $idea->user_id;
    }
}
