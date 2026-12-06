<?php

namespace App\Policies;

use App\Models\CommunityEvent;
use App\Models\User;

class CommunityEventPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, CommunityEvent $communityEvent): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, CommunityEvent $communityEvent): bool
    {
        return $communityEvent->user_id === $user->id;
    }

    public function delete(User $user, CommunityEvent $communityEvent): bool
    {
        return $communityEvent->user_id === $user->id || $user->isAdmin();
    }
}
