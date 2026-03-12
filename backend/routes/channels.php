<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Presence channels require the user to be authenticated AND a participant
| of the conversation.
|
*/

Broadcast::channel('conversation.{conversationId}', function ($user, int $conversationId) {
    $isParticipant = $user->conversations()
        ->where('conversations.id', $conversationId)
        ->exists();

    if ($isParticipant) {
        return [
            'id'     => $user->id,
            'name'   => $user->name,
            'avatar' => $user->avatar,
        ];
    }

    return false;
});

Broadcast::channel('App.Models.User.{id}', function ($user, int $id) {
    return (int) $user->id === $id;
});
