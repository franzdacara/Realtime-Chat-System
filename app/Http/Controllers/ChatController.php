<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function index(Request $request): View
    {
        return view('chat.index', [
            'currentUser' => $request->user(),
        ]);
    }

    public function users(Request $request): JsonResponse
    {
        $authUser = $request->user();

        $conversations = Conversation::query()
            ->forUser($authUser->id)
            ->with('lastMessage')
            ->get();

        $conversationByOtherUser = [];
        $conversationIds = [];

        /** @var Conversation $conversation */
        foreach ($conversations as $conversation) {
            $conversationByOtherUser[$conversation->otherParticipantId($authUser->id)] = $conversation;
            $conversationIds[] = $conversation->id;
        }

        $unreadCounts = empty($conversationIds)
            ? collect()
            : Message::query()
                ->selectRaw('conversation_id, COUNT(*) as unread_count')
                ->whereIn('conversation_id', $conversationIds)
                ->where('sender_id', '!=', $authUser->id)
                ->whereNull('seen_at')
                ->groupBy('conversation_id')
                ->pluck('unread_count', 'conversation_id');

        $users = User::query()
            ->whereKeyNot($authUser->id)
            ->orderBy('name')
            ->get()
            ->map(function (User $user) use ($conversationByOtherUser, $unreadCounts): array {
                $conversation = $conversationByOtherUser[$user->id] ?? null;
                $lastMessage = $conversation?->lastMessage;

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'conversation_id' => $conversation?->id,
                    'last_message' => $lastMessage?->body,
                    'last_message_at' => $lastMessage?->created_at?->toIso8601String(),
                    'unread_count' => $conversation ? (int) ($unreadCounts[$conversation->id] ?? 0) : 0,
                ];
            })
            ->values();

        return response()->json([
            'users' => $users,
        ]);
    }
}
