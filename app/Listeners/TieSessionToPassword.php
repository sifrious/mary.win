<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Auth;

class TieSessionToPassword
{
    public function handle(Login $event): void
    {
        session()->put(
            'password_hash_'.$event->guard,
            Auth::guard($event->guard)->hashPasswordForCookie($event->user->getAuthPassword() ?? ''),
        );
    }
}
