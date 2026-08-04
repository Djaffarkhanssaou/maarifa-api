<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    /** Liste des conversations de l'utilisateur, triées par dernier message */
    public function conversations(Request $request)
    {
        $me = $request->user();
        $conversations = Conversation::where('user_one_id', $me->id)
            ->orWhere('user_two_id', $me->id)
            ->orderByDesc('last_message_at')
            ->get();

        $result = $conversations->map(function ($c) use ($me) {
            $other = $c->otherUser($me->id);
            $lastMessage = $c->messages()->latest()->first();
            $unread = $c->messages()->where('sender_id', '!=', $me->id)->where('is_read', false)->count();
            return [
                'conversation_id' => $c->id,
                'user' => $other ? [
                    'id' => $other->id, 'username' => $other->username,
                    'avatar_index' => $other->avatar_url ?? '0', 'level' => $other->level,
                ] : null,
                'last_message' => $lastMessage?->body,
                'last_message_at' => $c->last_message_at,
                'unread_count' => $unread,
            ];
        });

        return response()->json(['conversations' => $result]);
    }

    /** Démarre ou récupère une conversation avec un utilisateur donné */
    public function startWith(Request $request, $userId)
    {
        $me = $request->user();
        $other = User::findOrFail($userId);
        $conversation = Conversation::between($me->id, $other->id);
        return response()->json(['conversation_id' => $conversation->id, 'user' => [
            'id' => $other->id, 'username' => $other->username, 'avatar_index' => $other->avatar_url ?? '0',
        ]]);
    }

    /** Historique des messages d'une conversation */
    public function show(Request $request, $conversationId)
    {
        $me = $request->user();
        $conversation = Conversation::findOrFail($conversationId);
        abort_unless(in_array($me->id, [$conversation->user_one_id, $conversation->user_two_id]), 403);

        $conversation->messages()->where('sender_id', '!=', $me->id)->update(['is_read' => true]);

        $messages = $conversation->messages()->with('sender:id,username')->get();
        return response()->json(['messages' => $messages->map(fn ($m) => [
            'id' => $m->id, 'body' => $m->body, 'type' => $m->type, 'meta' => $m->meta,
            'sender_id' => $m->sender_id, 'is_me' => $m->sender_id === $me->id,
            'created_at' => $m->created_at,
        ])]);
    }

    /** Envoie un message texte ou une invitation de duel dans une conversation */
    public function send(Request $request, $conversationId)
    {
        $data = $request->validate([
            'body' => 'required|string|max:1000',
            'type' => 'nullable|in:text,duel_invite',
            'meta' => 'nullable|array',
        ]);

        $me = $request->user();
        $conversation = Conversation::findOrFail($conversationId);
        abort_unless(in_array($me->id, [$conversation->user_one_id, $conversation->user_two_id]), 403);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $me->id,
            'body' => $data['body'],
            'type' => $data['type'] ?? 'text',
            'meta' => $data['meta'] ?? null,
        ]);

        $conversation->update(['last_message_at' => now()]);

        // Diffuse le message en temps réel (silencieux si Reverb non démarré)
        try { broadcast(new \App\Events\MessageSent($message)); } catch (\Throwable $_) {}

        return response()->json(['message' => [
            'id' => $message->id, 'body' => $message->body, 'type' => $message->type,
            'meta' => $message->meta, 'sender_id' => $message->sender_id, 'is_me' => true,
            'created_at' => $message->created_at,
        ]], 201);
    }

    /** Envoie une invitation de duel directement depuis le chat */
    public function sendDuelInvite(Request $request, $conversationId)
    {
        $me = $request->user();
        $conversation = Conversation::findOrFail($conversationId);
        abort_unless(in_array($me->id, [$conversation->user_one_id, $conversation->user_two_id]), 403);

        $code = strtoupper(\Illuminate\Support\Str::random(6));
        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $me->id,
            'body' => $me->username . ' t\'invite à un duel !',
            'type' => 'duel_invite',
            'meta' => ['code' => $code],
        ]);
        $conversation->update(['last_message_at' => now()]);

        return response()->json(['message' => [
            'id' => $message->id, 'body' => $message->body, 'type' => $message->type,
            'meta' => $message->meta, 'sender_id' => $message->sender_id, 'is_me' => true,
            'created_at' => $message->created_at,
        ], 'duel_code' => $code], 201);
    }
}
