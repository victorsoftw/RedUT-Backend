<?php

namespace App\Http\Controllers;

use App\Models\UserReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserReportController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'category' => 'required|string',
            'message' => 'required|string',
        ]);

        $report = UserReport::create([
            'user_id' => Auth::id(),
            'category' => $request->category,
            'message' => $request->message,
        ]);

        return response()->json($report, 201);
    }

    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        return response()->json($user->reports()->latest()->get());
    }
}
