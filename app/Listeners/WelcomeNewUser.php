<?php

namespace App\Listeners;

use App\Events\AccountRegistered;
use App\Jobs\SendWelcomeEmail;

final class WelcomeNewUser
{
    public function handle(AccountRegistered $event): void
    {
        SendWelcomeEmail::dispatch($event->user->id)->afterCommit();
    }
}
