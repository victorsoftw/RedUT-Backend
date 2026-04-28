<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class SuperAdminCoordinatorController extends Controller
{
    public function index(Request $request)
    {
        $query = User::where('rol_id', 3); // 3 = Coordinador
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }
        return response()->json(['success' => true, 'data' => $query->paginate(15)]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'apellidos' => 'nullable|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|string|min:8',
        ]);
        
        $validated['password'] = Hash::make($validated['password']);
        $validated['rol_id'] = 3; // Coordinador
        $validated['estado'] = 'activo';
        
        $user = User::create($validated);
        
        return response()->json(['success' => true, 'data' => $user]);
    }

    public function update(Request $request, $id)
    {
        $user = User::where('rol_id', 3)->findOrFail($id);
        $validated = $request->validate([
            'nombre' => 'sometimes|string|max:255',
            'apellidos' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,'.$id,
        ]);
        $user->update($validated);
        return response()->json(['success' => true, 'data' => $user]);
    }

    public function changePassword(Request $request, $id)
    {
        $user = User::where('rol_id', 3)->findOrFail($id);
        $request->validate(['password' => 'required|string|min:8']);
        $user->update(['password' => Hash::make($request->password)]);
        return response()->json(['success' => true, 'message' => 'Contraseña actualizada']);
    }

    public function toggleStatus(Request $request, $id)
    {
        $user = User::where('rol_id', 3)->findOrFail($id);
        $user->update(['estado' => $user->estado === 'activo' ? 'inactivo' : 'activo']);
        return response()->json(['success' => true, 'message' => 'Estado actualizado']);
    }
}
