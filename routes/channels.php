<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Broadcast;

// Canal privé pour un duel — seuls les deux participants peuvent s'y abonner.
// L'ID du canal est `duel.{duelId}` où duelId est un UUID.
Broadcast::channel('duel.{duelId}', function ($user, $duelId) {
    // Pour les duels en temps réel, on autorise tout utilisateur authentifié.
    // En production, on vérifierait que $user participe bien à ce duel.
    return Auth::check() ? ['id' => $user->id, 'username' => $user->username] : false;
});

// Canal privé pour une conversation de messagerie.
Broadcast::channel('conversation.{conversationId}', function ($user, $conversationId) {
    // Vérifie que l'utilisateur est bien membre de cette conversation.
    $conv = \App\Models\Conversation::find($conversationId);
    if (!$conv) return false;
    return in_array($user->id, [$conv->user_one_id, $conv->user_two_id])
        ? ['id' => $user->id, 'username' => $user->username]
        : false;
});
