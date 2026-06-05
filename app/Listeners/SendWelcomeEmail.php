<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Verified;
use App\Mail\WelcomeMail;
use Illuminate\Support\Facades\Mail;

class SendWelcomeEmail
{
    public function handle(Verified $event)
    {
        $user = $event->user;
        // Desactivado temporalmente por límite de cuota
        // Mail::to($user->email)->send(new WelcomeMail($user));
    }
}
