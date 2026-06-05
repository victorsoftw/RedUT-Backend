<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class UpdateUserOnlineStatus
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $user = Auth::user();
            // Update last_seen_at and is_online only if it's been more than 1 minute since last update
            // to avoid hammering the database on every single API request.
            if (!$user->last_seen_at || Carbon::parse($user->last_seen_at)->diffInMinutes(now()) >= 1) {
                // Use a direct DB update to avoid triggering model events unnecessarily
                DB::table('users')->where('id', $user->id)->update([
                    'last_seen_at' => now(),
                    'is_online' => true,
                ]);
            }
        }

        return $next($request);
    }
}
