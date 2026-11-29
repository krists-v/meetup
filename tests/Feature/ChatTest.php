<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\CommentReaction;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_messages_stay_in_one_list_when_a_parent_is_posted(): void
    {
        $this->travelTo(now()->setTime(16, 20));

        $host = User::factory()->create(['avatar_path' => 'host-face.jpg']);
        $player = User::factory()->create();
        $event = Event::factory()->create([
            'user_id' => $host->id,
            'visibility' => 'public',
        ]);
        $event->participants()->attach($player->id, ['status' => 'going']);
        $root = $event->comments()->create([
            'user_id' => $host->id,
            'body' => 'Bring a ball if you have one.',
        ]);
        $event->comments()->create([
            'user_id' => $host->id,
            'parent_id' => $root->id,
            'body' => 'Already saved.',
        ]);

        $this->actingAs($player)
            ->post(route('events.comments.store', $event), [
                'body' => 'I can bring one.',
                'parent_id' => $root->id,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $reply = Comment::query()->where('body', 'I can bring one.')->first();
        $this->assertNotNull($reply);
        $this->assertNull($reply->parent_id);

        $this->actingAs($player)
            ->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('I can bring one.')
            ->assertSee('Bring a ball if you have one.')
            ->assertSee('Already saved.')
            ->assertSee('16:20', false)
            ->assertSee('Today')
            ->assertSee('>Host<', false)
            ->assertSee('placeholder="Message"', false)
            ->assertSee('aria-label="Send"', false)
            ->assertSee('On my way')
            ->assertSee('chat-mine', false)
            ->assertDontSee('name="parent_id"', false)
            ->assertDontSee('chat-quote', false)
            ->assertDontSee('chat-react', false)
            ->assertDontSee('>Reply<', false);

        $thread = $this->actingAs($player)->get(route('events.comments.index', $event));
        $html = $thread->getContent();
        $this->assertSame(1, substr_count($html, 'class="chat-name'));
        $this->assertSame(3, substr_count($html, 'chat-avatar'));
        $this->assertSame(2, substr_count($html, 'tone-host'));
        $this->assertSame(2, substr_count($html, route('avatars.show', $host)));
        $this->assertMatchesRegularExpression('/chat-mine[^"]*"[^>]*>\s*<div class="chat-avatar/', $html);

        $this->actingAs($host)
            ->post(route('events.comments.store', $event), [
                'body' => 'Too deep.',
                'parent_id' => $reply->id,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $deep = Comment::query()->where('body', 'Too deep.')->first();
        $this->assertNotNull($deep);
        $this->assertNull($deep->parent_id);
    }

    public function test_reactions_toggle_for_a_fixed_set(): void
    {
        $host = User::factory()->create();
        $player = User::factory()->create();
        $event = Event::factory()->create([
            'user_id' => $host->id,
            'visibility' => 'public',
        ]);
        $event->participants()->attach($player->id, ['status' => 'going']);
        $comment = $event->comments()->create([
            'user_id' => $host->id,
            'body' => 'See you there.',
        ]);

        $this->actingAs($player)
            ->post(route('events.comments.react', [$event, $comment]), ['emoji' => 'fire'])
            ->assertRedirect();

        $this->assertDatabaseHas('comment_reactions', [
            'comment_id' => $comment->id,
            'user_id' => $player->id,
            'emoji' => 'fire',
        ]);

        $this->actingAs($player)
            ->post(route('events.comments.react', [$event, $comment]), ['emoji' => 'fire'])
            ->assertRedirect();

        $this->assertDatabaseMissing('comment_reactions', [
            'comment_id' => $comment->id,
            'user_id' => $player->id,
            'emoji' => 'fire',
        ]);

        $this->actingAs($player)
            ->post(route('events.comments.react', [$event, $comment]), ['emoji' => 'heart'])
            ->assertSessionHasErrors('emoji');
    }

    public function test_only_the_host_going_and_waitlist_can_write(): void
    {
        $host = User::factory()->create();
        $going = User::factory()->create();
        $waiting = User::factory()->create();
        $maybe = User::factory()->create();
        $viewer = User::factory()->create();
        $event = Event::factory()->create([
            'user_id' => $host->id,
            'visibility' => 'public',
        ]);
        $event->participants()->attach($going->id, ['status' => 'going']);
        $event->participants()->attach($waiting->id, ['status' => 'waitlist']);
        $event->participants()->attach($maybe->id, ['status' => 'maybe']);

        $this->assertTrue($host->can('create', [Comment::class, $event]));
        $this->assertTrue($going->can('create', [Comment::class, $event]));
        $this->assertTrue($waiting->can('create', [Comment::class, $event]));
        $this->assertFalse($maybe->can('create', [Comment::class, $event]));
        $this->assertFalse($viewer->can('create', [Comment::class, $event]));

        $this->actingAs($maybe)
            ->post(route('events.comments.store', $event), ['body' => 'Maybe later'])
            ->assertForbidden();

        $this->actingAs($viewer)
            ->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('Join the game to say something.');

        $this->actingAs($waiting)
            ->post(route('events.comments.store', $event), ['body' => 'Still hoping'])
            ->assertRedirect();

        $this->actingAs($host)
            ->post(route('events.comments.store', $event), ['body' => 'You are next'])
            ->assertRedirect();
    }

    public function test_you_can_delete_your_own_message_and_the_host_can_delete_any(): void
    {
        $host = User::factory()->create();
        $player = User::factory()->create();
        $other = User::factory()->create();
        $event = Event::factory()->create([
            'user_id' => $host->id,
            'visibility' => 'public',
        ]);
        $event->participants()->attach($player->id, ['status' => 'going']);
        $event->participants()->attach($other->id, ['status' => 'going']);
        $mine = $event->comments()->create([
            'user_id' => $player->id,
            'body' => 'My message',
        ]);
        $theirs = $event->comments()->create([
            'user_id' => $other->id,
            'body' => 'Their message',
        ]);

        $this->assertTrue($player->can('delete', $mine));
        $this->assertFalse($player->can('delete', $theirs));
        $this->assertTrue($host->can('delete', $theirs));

        $this->actingAs($player)
            ->delete(route('events.comments.destroy', [$event, $theirs]))
            ->assertForbidden();

        $this->actingAs($player)
            ->delete(route('events.comments.destroy', [$event, $mine]))
            ->assertRedirect();
        $this->assertModelMissing($mine);

        $this->actingAs($host)
            ->delete(route('events.comments.destroy', [$event, $theirs]))
            ->assertRedirect();
        $this->assertModelMissing($theirs);
    }

    public function test_a_stranger_cannot_react(): void
    {
        $host = User::factory()->create();
        $viewer = User::factory()->create();
        $event = Event::factory()->create([
            'user_id' => $host->id,
            'visibility' => 'public',
        ]);
        $comment = $event->comments()->create([
            'user_id' => $host->id,
            'body' => 'Hello',
        ]);

        $this->assertFalse($viewer->can('react', $comment));

        $this->actingAs($viewer)
            ->post(route('events.comments.react', [$event, $comment]), ['emoji' => 'thumbs'])
            ->assertForbidden();

        $this->assertSame(0, CommentReaction::query()->count());
    }
}
