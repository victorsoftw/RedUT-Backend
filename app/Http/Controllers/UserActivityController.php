<?php

namespace App\Http\Controllers;

use App\Models\UserActivity;
use Illuminate\Support\Facades\Auth;

class UserActivityController extends Controller
{
    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        return response()->json($user->activities()->latest()->get());
    }
}




