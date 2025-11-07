<?php

namespace App\Http\Controllers;

use Laravel\Socialite\Facades\Socialite;
use App\Services\UserRegistrationService;

class GoogleAuthController extends Controller
{
    public function redirectToGoogle()
    {
        // stateless para evitar dependencia de sesiones en rutas API
        return Socialite::driver('google')->stateless()->redirect();
    }

    public function handleGoogleCallback(UserRegistrationService $userRegistration)
{
    try {
        $googleUser = Socialite::driver('google')->stateless()->user();

        $user = $userRegistration->registerOrValidateUser([
            'nombre' => $googleUser->getName(),
            'email' => $googleUser->getEmail(),
            'google_id' => $googleUser->getId(),
            'google_token' => $googleUser->token,
            'foto' => $googleUser->getAvatar(),
        ], true);

        $token = $user->createToken('google-auth')->plainTextToken;
        $frontendUrl = config('app.frontend_url', 'http://localhost:5173');

        return redirect()->away($frontendUrl . '/auth/google/callback?access_token=' . $token);
    } catch (\Exception $e) {
        $frontendUrl = config('app.frontend_url', 'http://localhost:5173');
        return redirect()->away($frontendUrl . '/login?error=' . urlencode($e->getMessage()));
    }
}
}