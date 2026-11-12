<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class UserProfileController extends Controller
{
    /**
     * Obtener perfil del usuario autenticado
     */
    public function show()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user->profile) {
            $user->profile()->create([]);
            $user->refresh();
        }

        $user->load([
            'profile.actividadExtracurricular',
            'settings',
            'hobbies',
            'carrera',
            'universidad',
            'direccionAcademica'
        ]);

        // Contar posts del usuario
        $postsCount = $user->posts()->where('estado', 'activo')->count();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'nombre' => $user->nombre,
                'apellidos' => $user->apellidos,
                'username' => $user->username,
                'email' => $user->email,
                'matricula' => $user->matricula,
                'foto' => $user->foto ? config('app.url') . '/media/file?path=' . $user->foto : null,
                'carrera' => $user->carrera?->nombre ?? 'Sin carrera',
                'carrera_id' => $user->carrera_id,
                'universidad' => $user->universidad?->nombre ?? 'Sin universidad',
                'direccion' => $user->direccionAcademica?->nombre ?? 'Sin dirección académica',
                'followers_count' => $user->followersCount(),
                'following_count' => $user->followingCount(),
            ],
            'profile' => [
                'telefono' => $user->profile->telefono,
                'birthday' => $user->profile->birthday,
                'genero' => $user->profile->genero,
                'ubicacion' => $user->profile->ubicacion,
                'website' => $user->profile->website,
                'description' => $user->profile->description,
                'foto_portada' => self::urlPortada($user->profile),
                'foto_portada_pos' => $user->profile->foto_portada_pos ?? 50,
                'show_email' => $user->profile->show_email ?? true,
                'show_phone' => $user->profile->show_phone ?? false,
                'show_birthday' => $user->profile->show_birthday ?? true,
                'show_bio' => $user->profile->show_bio ?? true,
                'show_genero' => $user->profile->show_genero ?? true,
                'show_ubicacion' => $user->profile->show_ubicacion ?? true,
                'show_website' => $user->profile->show_website ?? true,
                'show_sentimental' => $user->profile->show_sentimental ?? true,
                'show_actividad' => $user->profile->show_actividad ?? true,
                'show_hobbies' => $user->profile->show_hobbies ?? true,
                'show_name' => $user->profile->show_name ?? true,
                'show_username' => $user->profile->show_username ?? true,
                'show_matricula' => $user->profile->show_matricula ?? true, // NUEVO
                'sentimental_status_id' => $user->profile->sentimental_status_id,
                'actividad_extracurricular_id' => $user->profile->actividad_extracurricular_id,
            ],
            'hobbies' => $user->hobbies->map(fn($h) => [
                'id' => $h->id,
                'nombre' => $h->nombre,
            ]),
            'sentimental_status' => $user->profile->estado_sentimental ? [
                'status' => $user->profile->estado_sentimental,
            ] : null,
            'actividad_extracurricular' => $user->profile->actividadExtracurricular ? [
                'id' => $user->profile->actividadExtracurricular->id,
                'nombre' => $user->profile->actividadExtracurricular->nombre,
            ] : null,
            'stats' => [
                'posts_count' => $postsCount,
                'followers_count' => $user->followersCount(),
                'following_count' => $user->followingCount(),
            ],
        ], 200);
    }

    /**
     * Actualizar perfil
     */
    public function update(Request $request)
    {
        $request->validate([
            'nombre' => 'sometimes|required|string|max:50',
            'apellidos' => 'nullable|string|max:100',
            'username' => 'sometimes|string|min:3|max:30|regex:/^[a-zA-Z0-9_-]+$/|unique:users,username,' . Auth::id(),
            'telefono' => 'nullable|string|max:15',
            'birthday' => 'nullable|date|before:today',
            'genero' => 'nullable|in:masculino,femenino,otro,prefiero_no_decir',
            'ubicacion' => 'nullable|string|max:100',
            'website' => 'nullable|url|max:255',
            'description' => 'nullable|string|max:500',
            'sentimental_status_id' => 'nullable|exists:sentimental_statuses,id',
            'estado_sentimental' => 'nullable|in:solter@,en_relacion,casad@,divorciad@,viud@,es_complicado,prefiero_no_decir',
            'actividad_extracurricular_id' => 'nullable|exists:actividades_extracurriculares,id',
            // privacidad
            'show_name' => 'sometimes|boolean',
            'show_username' => 'sometimes|boolean',
            'show_matricula' => 'sometimes|boolean', // NUEVO
            'show_email' => 'sometimes|boolean',
            'show_phone' => 'sometimes|boolean',
            'show_birthday' => 'sometimes|boolean',
            'show_bio' => 'sometimes|boolean',
            'show_genero' => 'sometimes|boolean',
            'show_ubicacion' => 'sometimes|boolean',
            'show_website' => 'sometimes|boolean',
            'show_sentimental' => 'sometimes|boolean',
            'show_actividad' => 'sometimes|boolean',
            'show_hobbies' => 'sometimes|boolean',
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Actualizar datos del usuario (nombre, apellidos, username)
        $userUpdates = [];
        
        if ($request->has('nombre')) {
            $userUpdates['nombre'] = $request->nombre;
        }
        
        if ($request->has('apellidos')) {
            $userUpdates['apellidos'] = $request->apellidos;
        }
        
        if ($request->has('username')) {
            $userUpdates['username'] = $request->username;
        }
        
        if (!empty($userUpdates)) {
            $user->update($userUpdates);
        }

        // Actualizar perfil
        $profile = $user->profile ?? $user->profile()->create([]);
        
        $profileData = $request->only([
            'telefono',
            'birthday',
            'genero',
            'ubicacion',
            'website',
            'description',
            'sentimental_status_id',
            'estado_sentimental',
            'actividad_extracurricular_id',
        ]);

        // IMPORTANTE: Convertir explícitamente booleanos de privacidad
        $privacyFields = [
            'show_name', // CORRECCIÓN
            'show_username',
            'show_matricula', // NUEVO
            'show_email',
            'show_phone',
            'show_birthday',
            'show_bio',
            'show_genero',
            'show_ubicacion',
            'show_website',
            'show_sentimental',
            'show_actividad',
            'show_hobbies',
        ];

        foreach ($privacyFields as $field) {
            if ($request->has($field)) {
                $profileData[$field] = filter_var($request->input($field), FILTER_VALIDATE_BOOLEAN);
            }
        }

        Log::info('📥 Datos de perfil a actualizar:', $profileData);

        $profile->update($profileData);

        Log::info(' Perfil actualizado:', $profile->fresh()->toArray());
        Log::info(' Usuario actualizado:', $user->fresh()->only(['nombre', 'apellidos', 'username']));

        return response()->json([
            'message' => 'Perfil actualizado exitosamente',
            'profile' => $profile->fresh(),
            'user' => $user->fresh(),
        ], 200);
    }

    /**
     * Actualizar foto de perfil
     */
    public function updateFoto(Request $request)
    {
        $request->validate([
            'foto' => 'required|image|mimes:jpg,jpeg,png,gif,webp|max:10240', // 10MB
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();

        $disk = config('filesystems.media_disk', 'public');

        // Primero se guarda la nueva foto; la anterior solo se borra si la nueva subió bien
        // (antes se borraba primero y, si la subida fallaba, el estudiante se quedaba sin foto).
        try {
            $path = $request->file('foto')->store('fotos_perfil', $disk);
        } catch (\Throwable $e) {
            report($e);
            $path = false;
        }
        if (!$path) {
            return response()->json(['message' => 'No se pudo guardar la foto. Intenta de nuevo en unos minutos.'], 500);
        }

        $anterior = $user->foto;
        $user->update(['foto' => $path]);

        if ($anterior && !str_contains($anterior, 'googleusercontent.com')) {
            Storage::disk($disk)->delete($anterior);
        }

        return response()->json([
            'message' => 'Foto actualizada correctamente',
            'path' => $path,
            'url' => config('app.url') . '/media/file?path=' . $path,
        ], 200);
    }

    /**
     * Eliminar foto de perfil
     */
    public function deleteFoto()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Solo eliminar si hay foto Y NO es de Google
        if ($user->foto && !str_contains($user->foto, 'googleusercontent.com')) {
            Storage::disk(config('filesystems.media_disk', 'public'))->delete($user->foto);
            $user->update(['foto' => null]);

            return response()->json([
                'message' => 'Foto eliminada correctamente',
            ], 200);
        }

        if (!$user->foto) {
            return response()->json([
                'message' => 'No hay foto para eliminar',
            ], 400);
        }

        // Si es foto de Google, no se puede eliminar desde aquí
        return response()->json([
            'message' => 'No se puede eliminar foto de Google OAuth',
        ], 400);
    }

    /**
     * URL pública de la foto de portada (null = fondo verde por defecto).
     */
    public static function urlPortada($profile): ?string
    {
        $path = $profile?->foto_portada;
        return $path ? config('app.url') . '/media/file?path=' . $path : null;
    }

    /** La columna existe solo después de correr la migración 2026_11_12_100000. */
    private function portadaDisponible(): bool
    {
        static $ok = null;
        return $ok ??= \Illuminate\Support\Facades\Schema::hasColumn('user_profiles', 'foto_portada');
    }

    /**
     * Subir / cambiar foto de portada (banner del perfil)
     * POST /perfil/foto-portada  (foto_portada: imagen, posicion: 0-100 opcional)
     */
    public function updateCoverPhoto(Request $request)
    {
        if (!$this->portadaDisponible()) {
            return response()->json(['message' => 'La foto de portada aún no está disponible.'], 503);
        }

        $request->validate([
            'foto_portada' => 'required|image|mimes:jpg,jpeg,png,webp|max:10240', // 10MB
            'posicion' => 'nullable|integer|min:0|max:100',
        ], [
            'foto_portada.required' => 'Selecciona una imagen.',
            'foto_portada.image' => 'El archivo debe ser una imagen.',
            'foto_portada.mimes' => 'Solo se permiten imágenes JPG, PNG o WEBP.',
            'foto_portada.max' => 'La imagen no debe superar los 10 MB.',
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $profile = $user->profile ?? $user->profile()->create([]);
        $disk = config('filesystems.media_disk', 'public');

        // Primero se guarda la nueva; la anterior solo se borra si la nueva subió bien.
        try {
            $path = $request->file('foto_portada')->store('fotos_portada', $disk);
        } catch (\Throwable $e) {
            report($e);
            $path = false;
        }
        if (!$path) {
            return response()->json(['message' => 'No se pudo guardar la foto. Intenta de nuevo en unos minutos.'], 500);
        }

        $anterior = $profile->foto_portada;
        $profile->update([
            'foto_portada' => $path,
            'foto_portada_pos' => (int) $request->input('posicion', 50),
        ]);

        if ($anterior && $anterior !== $path) {
            Storage::disk($disk)->delete($anterior);
        }

        return response()->json([
            'message' => 'Foto de portada actualizada',
            'foto_portada' => self::urlPortada($profile),
            'foto_portada_pos' => $profile->foto_portada_pos,
        ], 200);
    }

    /**
     * Ajustar la posición vertical de la portada sin volver a subirla
     * PUT /perfil/foto-portada/posicion  (posicion: 0-100)
     */
    public function updateCoverPosition(Request $request)
    {
        if (!$this->portadaDisponible()) {
            return response()->json(['message' => 'La foto de portada aún no está disponible.'], 503);
        }

        $request->validate(['posicion' => 'required|integer|min:0|max:100']);

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $profile = $user->profile;

        if (!$profile || !$profile->foto_portada) {
            return response()->json(['message' => 'No tienes foto de portada.'], 400);
        }

        $profile->update(['foto_portada_pos' => (int) $request->input('posicion')]);

        return response()->json([
            'message' => 'Posición actualizada',
            'foto_portada_pos' => $profile->foto_portada_pos,
        ], 200);
    }

    /**
     * Eliminar foto de portada: vuelve el fondo verde por defecto
     * DELETE /perfil/foto-portada
     */
    public function deleteCoverPhoto()
    {
        if (!$this->portadaDisponible()) {
            return response()->json(['message' => 'La foto de portada aún no está disponible.'], 503);
        }

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $profile = $user->profile;

        if (!$profile || !$profile->foto_portada) {
            return response()->json(['message' => 'No hay foto de portada para eliminar.'], 400);
        }

        Storage::disk(config('filesystems.media_disk', 'public'))->delete($profile->foto_portada);
        $profile->update(['foto_portada' => null, 'foto_portada_pos' => 50]);

        return response()->json(['message' => 'Foto de portada eliminada'], 200);
    }

    /**
     * Obtener perfil de otro usuario por username
     */
    public function showByUsername($username)
    {
        /** @var \App\Models\User $currentUser */
        $currentUser = Auth::user();
        
        $user = User::where('username', $username)
            ->where('estado', 'activo')
            ->whereIn('rol_id', [3, 4]) // Estudiantes y Coordinadores
            ->with([
                'profile.actividadExtracurricular',
                'carrera',
                'universidad',
                'direccionAcademica',
                'hobbies',
            ])
            ->firstOrFail();

        // Verificar si hay bloqueo mutuo
        $isBlocked = $currentUser->hasBlocked($user->id) || $currentUser->isBlockedBy($user->id);

        if ($isBlocked) {
            return response()->json([
                'user' => [
                    'id' => $user->id,
                    'nombre' => $user->nombre,
                    'apellidos' => $user->apellidos,
                    'username' => $user->username,
                    'foto' => $user->foto ? config('app.url') . '/media/file?path=' . $user->foto : null,
                ],
                'is_blocked' => true,
            ], 200);
        }

        // Contar posts del usuario
        $postsCount = $user->posts()->where('estado', 'activo')->count();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'nombre' => $user->nombre,
                'apellidos' => $user->apellidos,
                'username' => $user->profile && $user->profile->show_username ? $user->username : null, // PRIVACIDAD USERNAME
                'matricula' => $user->profile && $user->profile->show_matricula ? $user->matricula : null, // PRIVACIDAD MATRÍCULA
                'email' => $user->profile && $user->profile->show_email ? $user->email : null,
                'foto' => $user->foto ? config('app.url') . '/media/file?path=' . $user->foto : null,
                'carrera' => $user->carrera?->nombre ?? 'Sin carrera',
                'universidad' => $user->universidad?->nombre ?? 'Sin universidad',
                'direccion' => $user->direccionAcademica?->nombre ?? 'Sin dirección académica',
            ],
            'profile' => [
                'birthday' => $user->profile && $user->profile->show_birthday ? $user->profile->birthday : null,
                'description' => $user->profile && $user->profile->show_bio ? $user->profile->description : null,
                'telefono' => $user->profile && $user->profile->show_phone ? $user->profile->telefono : null,
                'genero' => $user->profile && $user->profile->show_genero ? $user->profile->genero : null,
                'ubicacion' => $user->profile && $user->profile->show_ubicacion ? $user->profile->ubicacion : null,
                'website' => $user->profile && $user->profile->show_website ? $user->profile->website : null,
                'foto_portada' => self::urlPortada($user->profile),
                'foto_portada_pos' => $user->profile?->foto_portada_pos ?? 50,
                'sentimental_status' => $user->profile && $user->profile->show_sentimental && $user->profile->estado_sentimental ? ['status' => $user->profile->estado_sentimental] : null,
                'actividad_extracurricular' => $user->profile && $user->profile->show_actividad && $user->profile->actividadExtracurricular 
                    ? [
                        'id' => $user->profile->actividadExtracurricular->id,
                        'nombre' => $user->profile->actividadExtracurricular->nombre,
                    ]
                    : null,
                
                // Campos de privacidad (para que el frontend sepa qué mostrar)
                'show_name' => $user->profile ? (bool)$user->profile->show_name : true,
                'show_username' => $user->profile ? (bool)$user->profile->show_username : true,
                'show_matricula' => $user->profile ? (bool)$user->profile->show_matricula : true, // NUEVO
                'show_email' => $user->profile ? (bool)$user->profile->show_email : true,
                'show_phone' => $user->profile ? (bool)$user->profile->show_phone : false,
                'show_birthday' => $user->profile ? (bool)$user->profile->show_birthday : true,
                'show_bio' => $user->profile ? (bool)$user->profile->show_bio : true,
                'show_genero' => $user->profile ? (bool)$user->profile->show_genero : true,
                'show_ubicacion' => $user->profile ? (bool)$user->profile->show_ubicacion : true,
                'show_website' => $user->profile ? (bool)$user->profile->show_website : true,
                'show_sentimental' => $user->profile ? (bool)$user->profile->show_sentimental : true,
                'show_actividad' => $user->profile ? (bool)$user->profile->show_actividad : true,
                'show_hobbies' => $user->profile ? (bool)$user->profile->show_hobbies : true,
            ],
            'hobbies' => $user->profile && $user->profile->show_hobbies 
                ? $user->hobbies->map(fn($h) => [
                    'id' => $h->id,
                    'nombre' => $h->nombre,
                ])
                : [],
            'stats' => [
                'posts_count' => $postsCount,
                'followers_count' => $user->followersCount(),
                'following_count' => $user->followingCount(),
            ],
            'relationship' => [
                'is_following' => $currentUser->isFollowing($user->id),
                'follows_me' => $currentUser->isFollowedBy($user->id),
                'is_me' => $currentUser->id === $user->id,
            ],
        ], 200);
    }
}




