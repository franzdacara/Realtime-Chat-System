<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MessageController extends Controller
{
    public function index(Request $request, User $user): JsonResponse
    {
        $authUser = $request->user();

        abort_if($authUser->id === $user->id, 422, 'You cannot chat with yourself.');

        $conversation = Conversation::findBetween($authUser->id, $user->id);

        if (! $conversation) {
            return response()->json([
                'conversation_id' => null,
                'peer' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ],
                'messages' => [],
            ]);
        }

        Message::query()
            ->where('conversation_id', $conversation->id)
            ->where('sender_id', $user->id)
            ->whereNull('seen_at')
            ->update(['seen_at' => now()]);

        $afterId = (int) $request->query('after_id', 0);

        $messagesQuery = Message::query()
            ->where('conversation_id', $conversation->id)
            ->orderBy('id');

        if ($afterId > 0) {
            $messagesQuery->where('id', '>', $afterId);
        } else {
            $messagesQuery->limit(100);
        }

        $messages = $messagesQuery->get()->map(function (Message $message) use ($authUser): array {
            return [
                'id' => $message->id,
                'sender_id' => $message->sender_id,
                'body' => $message->body,
                'seen_at' => $message->seen_at?->toIso8601String(),
                'created_at' => $message->created_at->toIso8601String(),
                'is_own' => $message->sender_id === $authUser->id,
            ];
        })->values();

        return response()->json([
            'conversation_id' => $conversation->id,
            'peer' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'messages' => $messages,
        ]);
    }

    public function store(Request $request, User $user): JsonResponse
    {
        $authUser = $request->user();

        abort_if($authUser->id === $user->id, 422, 'You cannot chat with yourself.');

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ]);

        $message = DB::transaction(function () use ($authUser, $user, $validated): Message {
            $conversation = Conversation::firstOrCreateBetween($authUser->id, $user->id);

            $message = Message::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $authUser->id,
                'body' => trim($validated['body']),
            ]);

            $conversation->forceFill([
                'last_message_at' => $message->created_at,
            ])->save();

            return $message;
        });

        return response()->json([
            'message' => [
                'id' => $message->id,
                'sender_id' => $message->sender_id,
                'body' => $message->body,
                'seen_at' => $message->seen_at?->toIso8601String(),
                'created_at' => $message->created_at->toIso8601String(),
                'is_own' => true,
            ],
        ], 201);
    }
}
