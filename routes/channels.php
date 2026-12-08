<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\User;

Broadcast::channel('workspaces.{workspace}.users.{member}', function (User $user, $workspace, $member) {
    return (int) $member === (int) $user->id && $user->workspaces()->whereKey($workspace)->exists();
});

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/
