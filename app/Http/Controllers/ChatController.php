<?php

namespace App\Http\Controllers;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\User;
use App\Notifications\InternalUpdate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $conversations = $this->conversationsFor($user);
        $people = User::query()
            ->with('department')
            ->where('is_active', true)
            ->where('id', '!=', $user->id)
            ->orderBy('name')
            ->get();

        return view('chat.index', compact('conversations', 'people'));
    }

    public function show(Request $request, ChatConversation $conversation): View
    {
        $user = $request->user();
        $this->authorizeMembership($conversation, $user);

        $conversation->load(['participants.department', 'participants.roles']);
        $messages = $conversation->messages()
            ->with(['sender.roles'])
            ->latest('id')
            ->limit(100)
            ->get()
            ->reverse()
            ->values();
        $conversation->participants()->updateExistingPivot($user->id, ['last_read_at' => now()]);

        $conversations = $this->conversationsFor($user);
        $displayName = $this->displayName($conversation, $user);

        return view('chat.show', compact('conversation', 'conversations', 'displayName', 'messages'));
    }

    public function startDirect(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'recipient_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('is_active', true),
            ],
        ]);

        $user = $request->user();
        $recipient = User::query()->findOrFail($validated['recipient_id']);

        if ($recipient->is($user)) {
            return back()->withErrors(['recipient_id' => 'Choose someone else to start a conversation.'])->withInput();
        }

        $userIds = collect([$user->id, $recipient->id])->sort()->values();
        $directKey = $userIds->implode(':');

        $conversation = DB::transaction(function () use ($directKey, $user, $recipient): ChatConversation {
            $conversation = ChatConversation::query()->firstOrCreate(
                ['direct_key' => $directKey],
                ['created_by_id' => $user->id, 'type' => 'direct'],
            );

            if ($conversation->wasRecentlyCreated) {
                $conversation->participants()->attach([
                    $user->id => ['last_read_at' => now()],
                    $recipient->id => ['last_read_at' => null],
                ]);
            }

            return $conversation;
        });

        return redirect()->route('chat.show', $conversation);
    }

    public function storeGroup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'participant_ids' => ['required', 'array', 'min:1'],
            'participant_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('users', 'id')->where('is_active', true),
            ],
        ]);

        $user = $request->user();
        $participantIds = collect($validated['participant_ids'])
            ->map(fn (int|string $id): int => (int) $id)
            ->reject(fn (int $id): bool => $id === $user->id)
            ->push($user->id)
            ->unique()
            ->values();

        if ($participantIds->count() < 2) {
            return back()->withErrors(['participant_ids' => 'Choose at least one colleague for the group.'])->withInput();
        }

        $conversation = DB::transaction(function () use ($participantIds, $user, $validated): ChatConversation {
            $conversation = ChatConversation::query()->create([
                'created_by_id' => $user->id,
                'type' => 'group',
                'name' => $validated['name'],
            ]);

            $members = $participantIds->mapWithKeys(fn (int $id): array => [
                $id => ['last_read_at' => $id === $user->id ? now() : null],
            ])->all();

            $conversation->participants()->attach($members);

            return $conversation;
        });

        return redirect()->route('chat.show', $conversation);
    }

    public function storeMessage(Request $request, ChatConversation $conversation): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeMembership($conversation, $user);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $conversation->messages()->create([
            'sender_id' => $user->id,
            'body' => trim($validated['body']),
        ]);
        $conversation->touch();

        $conversation->participants()
            ->where('users.is_active', true)
            ->where('users.id', '!=', $user->id)
            ->get()
            ->each(fn (User $participant) => $participant->notify(new InternalUpdate(
                'New message from '.$user->name,
                'Open your conversation to read the new message.',
                route('chat.show', $conversation, false),
                ['conversation_id' => $conversation->id],
            )));

        return redirect()->route('chat.show', $conversation);
    }

    public function messages(Request $request, ChatConversation $conversation): JsonResponse
    {
        $user = $request->user();
        $this->authorizeMembership($conversation, $user);

        $validated = $request->validate([
            'after_id' => ['nullable', 'integer', 'min:0'],
        ]);

        $messages = $conversation->messages()
            ->with(['sender.roles'])
            ->where('id', '>', $validated['after_id'] ?? 0)
            ->orderBy('id')
            ->limit(50)
            ->get()
            ->map(fn (ChatMessage $message): array => [
                'id' => $message->id,
                'body' => $message->body,
                'sent_at' => $message->created_at->format('H:i'),
                'sender_name' => $message->sender->name,
                'sender_initials' => $message->sender->initials(),
                'sender_photo_url' => $this->photoUrlFor($message->sender, $user),
                'is_mine' => $message->sender_id === $user->id,
            ]);

        $conversation->participants()->updateExistingPivot($user->id, ['last_read_at' => now()]);

        return response()->json(['messages' => $messages]);
    }

    /**
     * @return Collection<int, ChatConversation>
     */
    private function conversationsFor(User $user): Collection
    {
        $conversations = $user->chatConversations()
            ->with(['participants.department', 'latestMessage.sender'])
            ->orderByDesc('chat_conversations.updated_at')
            ->get();

        $unreadMessageCounts = $conversations->isEmpty()
            ? collect()
            : ChatMessage::query()
                ->join('chat_conversation_user', 'chat_conversation_user.chat_conversation_id', '=', 'chat_messages.conversation_id')
                ->where('chat_conversation_user.user_id', $user->id)
                ->whereIn('chat_messages.conversation_id', $conversations->modelKeys())
                ->where('chat_messages.sender_id', '!=', $user->id)
                ->where(function (Builder $query): void {
                    $query->whereNull('chat_conversation_user.last_read_at')
                        ->orWhereColumn('chat_messages.created_at', '>', 'chat_conversation_user.last_read_at');
                })
                ->select('chat_messages.conversation_id')
                ->selectRaw('COUNT(*) as unread_messages_count')
                ->groupBy('chat_messages.conversation_id')
                ->get()
                ->keyBy('conversation_id');

        foreach ($conversations as $conversation) {
            $conversation->setAttribute('display_name', $this->displayName($conversation, $user));
            $conversation->setAttribute(
                'unread_messages_count',
                (int) ($unreadMessageCounts->get($conversation->id)?->unread_messages_count ?? 0),
            );
        }

        return $conversations;
    }

    private function displayName(ChatConversation $conversation, User $user): string
    {
        if ($conversation->type === 'group') {
            return $conversation->name ?: 'Group conversation';
        }

        return $conversation->participants->firstWhere('id', '!=', $user->id)?->name ?? 'Direct conversation';
    }

    private function authorizeMembership(ChatConversation $conversation, User $user): void
    {
        abort_unless($conversation->participants()->whereKey($user->id)->exists(), 404);
    }

    private function photoUrlFor(User $sender, User $viewer): ?string
    {
        $canViewPhoto = $sender->is($viewer)
            || ($sender->isEmployee() && ($sender->is_active || $viewer->can('manage-employees')));

        return $sender->photo_path && $canViewPhoto
            ? route('employees.photo', $sender)
            : null;
    }
}
