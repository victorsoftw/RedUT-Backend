<?php

namespace App\Http\Controllers;

use App\Models\UserSecurityLog;
use Illuminate\Support\Facades\Auth;

class UserSecurityLogController extends Controller
{
    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        return response()->json($user->securityLogs()->latest()->get());
    }
}






