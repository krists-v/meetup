<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\Event;
use App\Models\User;

class CommentPolicy
{
    public function create(User $user, Event $event): bool
    {
        if (! $user->can('view', $event)) {
            return false;
        }

        if ($event->isCreator($user)) {
            return true;
        }

        return in_array($event->getUserStatus($user), ['going', 'waitlist'], true);
    }

    public function react(User $user, Comment $comment): bool
    {
        return $user->can('create', [Comment::class, $comment->event]);
    }

    public function delete(User $user, Comment $comment): bool
    {
        return $user->id === $comment->user_id
            || $user->id === $comment->event->user_id;
    }
}
