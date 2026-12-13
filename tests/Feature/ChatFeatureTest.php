<?php

namespace Tests\Feature;

use App\Models\ChatConversation;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ChatFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_direct_conversation_is_created_once_and_shared_by_both_members(): void
    {
        $sender = User::factory()->create();
        $recipient = User::factory()->create();

        $this->actingAs($sender)
            ->post(route('chat.direct'), ['recipient_id' => $recipient->id])
            ->assertRedirect();

        $conversation = ChatConversation::query()->firstOrFail();

        $this->actingAs($recipient)
            ->post(route('chat.direct'), ['recipient_id' => $sender->id])
            ->assertRedirect(route('chat.show', $conversation));

        $this->assertDatabaseCount('chat_conversations', 1);
        $this->assertDatabaseCount('chat_conversation_user', 2);

        $this->actingAs($recipient)
            ->get(route('chat.show', $conversation))
            ->assertOk()
            ->assertSee($sender->name);
    }

    public function test_chat_index_counts_unread_messages_without_n_plus_one_queries(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        for ($conversationNumber = 1; $conversationNumber <= 5; $conversationNumber++) {
            $conversation = ChatConversation::query()->create([
                'created_by_id' => $user->id,
                'type' => 'group',
                'name' => 'Group '.$conversationNumber,
            ]);
            $conversation->participants()->attach([
                $user->id => ['last_read_at' => null],
                $otherUser->id => ['last_read_at' => now()],
            ]);
            $conversation->messages()->create([
                'sender_id' => $otherUser->id,
                'body' => 'Unread message',
            ]);

            if ($conversationNumber === 5) {
                $conversation->participants()->updateExistingPivot($user->id, [
                    'last_read_at' => now()->addMinute(),
                ]);
            }
        }

        $unreadMessageCountQueries = 0;
        DB::listen(function (QueryExecuted $query) use (&$unreadMessageCountQueries): void {
            if (str_contains($query->sql, 'chat_messages') && preg_match('/\bCOUNT\s*\(/i', $query->sql) === 1) {
                $unreadMessageCountQueries++;
            }
        });

        $response = $this->actingAs($user)->get(route('chat.index'))->assertOk();

        $this->assertSame(1, $unreadMessageCountQueries);
        $this->assertSame(4, substr_count($response->getContent(), 'class="chat-unread-count"'));
    }

    public function test_group_conversation_adds_its_creator_and_selected_active_members(): void
    {
        $creator = User::factory()->create();
        $firstMember = User::factory()->create();
        $secondMember = User::factory()->create();

        $this->actingAs($creator)
            ->post(route('chat.groups.store'), [
                'name' => 'Launch planning',
                'participant_ids' => [$firstMember->id, $secondMember->id],
            ])
            ->assertRedirect();

        $conversation = ChatConversation::query()->firstOrFail();

        $this->assertSame('group', $conversation->type);
        $this->assertSame('Launch planning', $conversation->name);
        $this->assertDatabaseCount('chat_conversation_user', 3);

        $this->actingAs($secondMember)
            ->get(route('chat.show', $conversation))
            ->assertOk()
            ->assertSee('Launch planning');
    }

    public function test_members_can_send_and_poll_messages_but_message_markup_is_escaped(): void
    {
        [$conversation, $sender, $recipient] = $this->conversationWithMembers();

        $this->actingAs($sender)
            ->post(route('chat.messages.store', $conversation), [
                'body' => '<script>alert(1)</script>',
            ])
            ->assertRedirect(route('chat.show', $conversation));

        $message = $conversation->messages()->firstOrFail();
        $this->assertSame(1, $recipient->fresh()->unreadNotifications()->count());

        $this->actingAs($recipient)
            ->get(route('chat.index'))
            ->assertOk()
            ->assertSee('chat-unread-count');

        $this->get(route('chat.messages', $conversation).'?after_id=0')
            ->assertOk()
            ->assertJsonPath('messages.0.id', $message->id)
            ->assertJsonPath('messages.0.body', '<script>alert(1)</script>')
            ->assertJsonPath('messages.0.sender_name', $sender->name)
            ->assertJsonPath('messages.0.is_mine', false);

        $this->get(route('chat.show', $conversation))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_non_members_cannot_view_poll_or_send_to_a_conversation(): void
    {
        [$conversation] = $this->conversationWithMembers();
        $outsider = User::factory()->create();

        $this->actingAs($outsider)
            ->get(route('chat.show', $conversation))
            ->assertNotFound();

        $this->get(route('chat.messages', $conversation))
            ->assertNotFound();

        $this->post(route('chat.messages.store', $conversation), ['body' => 'Not allowed'])
            ->assertNotFound();

        $this->assertDatabaseCount('chat_messages', 0);
    }

    public function test_direct_messages_reject_self_and_inactive_recipients(): void
    {
        $sender = User::factory()->create();
        $inactiveUser = User::factory()->create(['is_active' => false]);

        $this->actingAs($sender)
            ->from(route('chat.index'))
            ->post(route('chat.direct'), ['recipient_id' => $sender->id])
            ->assertRedirect(route('chat.index'))
            ->assertSessionHasErrors('recipient_id');

        $this->post(route('chat.direct'), ['recipient_id' => $inactiveUser->id])
            ->assertSessionHasErrors('recipient_id');

        $this->assertDatabaseCount('chat_conversations', 0);
    }

    /**
     * @return array{ChatConversation, User, User}
     */
    private function conversationWithMembers(): array
    {
        $sender = User::factory()->create();
        $recipient = User::factory()->create();
        $conversation = ChatConversation::query()->create([
            'created_by_id' => $sender->id,
            'type' => 'direct',
            'direct_key' => min($sender->id, $recipient->id).':'.max($sender->id, $recipient->id),
        ]);
        $conversation->participants()->attach([
            $sender->id => ['last_read_at' => now()],
            $recipient->id => ['last_read_at' => null],
        ]);

        return [$conversation, $sender, $recipient];
    }
}
