<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\UserTwoFactor;

class UserTwoFactorController extends Controller
{
    public function show(Request $request)
    {
        return response()->json($request->user()->twoFactor);
    }

    public function enable(Request $request)
    {
        $twoFA = $request->user()->twoFactor;
        if (! $twoFA) {
            $twoFA = UserTwoFactor::create([
                'user_id' => $request->user()->id,
                'secret' => Str::random(32), // ⚠️ Mejor reemplazar por TOTP real
                'enabled' => true,
            ]);
        } else {
            $twoFA->update(['enabled' => true]);
        }

        return response()->json([
            'message' => '2FA activado',
            'twoFactor' => $twoFA,
        ]);
    }

    public function disable(Request $request)
    {
        $twoFA = $request->user()->twoFactor;
        if ($twoFA) {
            $twoFA->update(['enabled' => false]);
        }

        return response()->json([
            'message' => '2FA desactivado',
            'twoFactor' => $twoFA,
        ]);
    }

    public function verify(Request $request)
    {
        $request->validate([
            'code' => 'required|string', // ⚠️ Mejor validar código TOTP real
        ]);

        $twoFA = $request->user()->twoFactor;
        if (! $twoFA || ! $twoFA->enabled) {
            return response()->json(['message' => '2FA no está activado'], 400);
        }

        // Aquí se debería verificar el código TOTP real
        if ($request->code === '123456') { // Ejemplo fijo, reemplazar por verificación real
            return response()->json(['message' => 'Código 2FA verificado']);
        } else {
            return response()->json(['message' => 'Código 2FA inválido'], 400);
        }
    }
}




