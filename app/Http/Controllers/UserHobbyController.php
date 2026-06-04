<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserHobbyController extends Controller
{
    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        return response()->json($user->hobbies()->get(), 200);
    }

    public function store(Request $request)
    {
        $request->validate([
            'hobby_id' => 'required|exists:hobbies,id'
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();

        // agrega sin eliminar los anteriores
        $user->hobbies()->syncWithoutDetaching([$request->hobby_id]);

        return response()->json(['message' => 'Hobby agregado'], 201);
    }

    public function destroy($id)
    {   
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $user->hobbies()->detach($id);

        return response()->json(['message' => 'Hobby eliminado'], 200);
    }
    public function getAllHobbies()
    {
        $hobbies = \App\Models\Hobby::all();
        return response()->json($hobbies, 200);
    }
    
}




