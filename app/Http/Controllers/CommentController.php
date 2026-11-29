<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\CommentReaction;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CommentController extends Controller
{
    public function index(Request $request, Event $event): View
    {
        $this->authorize('view', $event);

        $event->load([
            'creator',
            'comments.user',
            'comments.parent.user',
            'comments.reactions',
        ]);

        return view('events.partials.chat-thread', [
            'event' => $event,
        ]);
    }

    public function store(Request $request, Event $event): RedirectResponse
    {
        $this->authorize('create', [Comment::class, $event]);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
            'parent_id' => ['nullable', 'integer'],
        ]);

        $body = trim($validated['body']);

        if ($body === '') {
            return back()
                ->withErrors(['body' => 'Write a message first.'])
                ->withInput();
        }

        $parentId = $validated['parent_id'] ?? null;

        if ($parentId !== null) {
            $parent = Comment::query()->find($parentId);

            if ($parent === null || $parent->event_id !== $event->id) {
                return back()
                    ->withErrors(['parent_id' => 'That message is not in this chat.'])
                    ->withInput();
            }

            if ($parent->parent_id !== null) {
                return back()
                    ->withErrors(['parent_id' => 'Reply to the first message.'])
                    ->withInput();
            }
        }

        $event->comments()->create([
            'user_id' => $request->user()->id,
            'parent_id' => $parentId,
            'body' => $body,
        ]);

        return back()->with('status', 'Message sent.');
    }

    public function react(Request $request, Event $event, Comment $comment): RedirectResponse
    {
        abort_unless($comment->event_id === $event->id, 404);

        $this->authorize('react', $comment);

        $validated = $request->validate([
            'emoji' => ['required', 'string', Rule::in(array_keys(CommentReaction::EMOJIS))],
        ]);

        $existing = $comment->reactions()
            ->where('user_id', $request->user()->id)
            ->where('emoji', $validated['emoji'])
            ->first();

        if ($existing) {
            $existing->delete();
        } else {
            $comment->reactions()->create([
                'user_id' => $request->user()->id,
                'emoji' => $validated['emoji'],
            ]);
        }

        return back();
    }

    public function destroy(Event $event, Comment $comment): RedirectResponse
    {
        abort_unless($comment->event_id === $event->id, 404);

        $this->authorize('delete', $comment);

        $comment->delete();

        return back()->with('status', 'Message removed.');
    }
}
