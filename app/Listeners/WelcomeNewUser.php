<?php

namespace App\Listeners;

use App\Events\AccountRegistered;
use App\Mail\WelcomeMail;
use Illuminate\Support\Facades\Mail;

final class WelcomeNewUser
{
    public function handle(AccountRegistered $event): void
    {
        Mail::to($event->user->email)->send(new WelcomeMail($event->user));
    }
}
