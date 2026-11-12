<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\VerifyEmailNotification;
use Laravel\Sanctum\HasApiTokens;
use App\Models\UserProfile;
use App\Models\UserSetting;
use App\Models\Hobby;
use App\Models\UserDevice;
use App\Models\UserTwoFactor;
use App\Models\Carrera;
use App\Models\Rol;
use App\Models\BlockedUser;
use Illuminate\Support\Facades\DB;

/**
 * @property-read \App\Models\UserProfile $profile
 * @property-read \App\Models\UserSetting $settings
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\Hobby[] $hobbies
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\UserActivity[] $activities
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\UserSecurityLog[] $securityLogs
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\UserReport[] $reports
 */
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nombre',
        'apellidos',
        'username',
        'email',
        'email_verified_at',
        'password',
        'matricula',

        // Relaciones académicas
        'universidad_id',
        'direccion_academica_id',
        'carrera_id',
        'rol_id',
        'tipo_admin',

        // Foto y estado
        'foto',
        'estado',

        // Auth adicional
        'admin_verification_code',
        'google_id',
        'google_token',

        // Datos académicos calculados al registrarse
        'anio_ingreso',
        'fecha_ingreso',
        'fecha_graduacion_esperada',
        'duracion_plan_meses',
        'nivel_actual',

        // Online status
        'is_online',
        'last_seen_at',
    ];
                
    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'admin_verification_code',
        'google_token'
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'fecha_ingreso' => 'date',
            'fecha_graduacion_esperada' => 'date',
            'activo' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = ['is_online'];

    /**
     * Dynamically calculate if user is online based on last_seen_at
     */
    public function getIsOnlineAttribute()
    {
        if ($this->relationLoaded('settings') && $this->settings) {
            if (!$this->settings->show_online_status) {
                return false;
            }
        } elseif ($this->settings()->exists()) {
            if (!$this->settings()->first()->show_online_status) {
                return false;
            }
        }
        
        return $this->last_seen_at && $this->last_seen_at->diffInMinutes(now()) <= 3;
    }

    public function sendEmailVerificationNotification()
    {
        $this->notify(new VerifyEmailNotification);
    }

    public function carrera() 
    { 
        return $this->belongsTo(Carrera::class); 
    }

    public function carreraPrefijoMatricula() 
    { 
        return $this->belongsTo(CarreraPrefijoMatricula::class); 
    }

    /**
     * Universidad del usuario
     */
    public function universidad()
    {
        return $this->belongsTo(Universidad::class, 'universidad_id');
    }

    /**
     * ID de la universidad del usuario. Las cuentas sin universidad
     * (admins y coordinadores antiguos) pertenecen a la UTC (id 1).
     */
    public function universidadActualId(): int
    {
        return (int) ($this->universidad_id ?: 1);
    }

    /**
     * Usuarios de una universidad (los que no tienen universidad cuentan como UTC).
     * Uso: User::deUniversidad($id)  o  whereHas('user', fn($q) => $q->deUniversidad($id))
     */
    public function scopeDeUniversidad($query, int $universidadId)
    {
        return $universidadId === 1
            ? $query->where(fn($q) => $q->where('universidad_id', 1)->orWhereNull('universidad_id'))
            : $query->where('universidad_id', $universidadId);
    }

    /**
     * Dirección académica del usuario
     */
    public function direccionAcademica()
    {
        return $this->belongsTo(DireccionAcademica::class, 'direccion_academica_id');
    }

    public function rol() 
    { 
        return $this->belongsTo(Rol::class); 
    }

     // Relación 1:1 -> perfil extendido
    public function profile()
    {
        return $this->hasOne(UserProfile::class);
    }

    // Relación 1:1 -> settings
    public function settings()
    {
        return $this->hasOne(UserSetting::class);
    }

    // Relación N:M -> hobbies (pivot user_hobbies)
    public function hobbies()
    {
        return $this->belongsToMany(Hobby::class, 'user_hobbies');
    }

    // Relación con UserDevice
    public function devices()
    {
        return $this->hasMany(UserDevice::class);
    
    }

    // Relación con UserTwoFactor
    public function twoFactor()
    {
        return $this->hasOne(UserTwoFactor::class);
    }
    
    /**
 * Posts del usuario
 */
public function posts()
{
    return $this->hasMany(Post::class);
}

/**
 * Comentarios del usuario
 */
public function comments()
{
    return $this->hasMany(Comment::class);
}

/**
 * Likes del usuario
 */
public function likes()
{
    return $this->hasMany(Like::class);
}

/**
 * Reacciones del usuario
 */
public function reactions()
{
    return $this->hasMany(Reaction::class);
}

/**
 * Reportes enviados por el usuario
 */
public function reportsSent()
{
    return $this->hasMany(Report::class, 'reporter_id');
}

/**
 * Reportes recibidos por el usuario
 */
public function reportsReceived()
{
    return $this->hasMany(Report::class, 'reported_user_id');
}


// ============================================
// RELACIONES DE SEGUIR/SEGUIDORES
// ============================================

// En app/Models/User.php

/**
 * Usuarios que este usuario sigue
 */
public function following()
{
    return $this->belongsToMany(User::class, 'followers', 'follower_id', 'followed_id')
                ->withTimestamps();
}

/**
 * Usuarios que siguen a este usuario (seguidores)
 */
public function followers()
{
    return $this->belongsToMany(User::class, 'followers', 'followed_id', 'follower_id')
                ->withTimestamps();
}

// ============================================
// MÉTODOS DE AYUDA PARA SEGUIR
// ============================================

/**
 * Verificar si sigue a un usuario
 */
public function isFollowing($userId)
{
    return $this->following()->where('followed_id', $userId)->exists();
}

/**
 * Verificar si un usuario lo sigue
 */
public function isFollowedBy($userId)
{
    return $this->followers()->where('follower_id', $userId)->exists();
}

/**
 * Seguir a un usuario
 */
public function follow($userId)
{
    if (!$this->isFollowing($userId) && $this->id !== $userId) {
        return $this->following()->attach($userId);
    }
    return false;
}

/**
 * Dejar de seguir a un usuario
 */
public function unfollow($userId)
{
    return $this->following()->detach($userId);
}

/**
 * Contar seguidos
 */
public function followingCount()
{
    return $this->following()->count();
}

/**
 * Contar seguidores
 */
public function followersCount()
{
    return $this->followers()->count();
}

    /**
     * Verificar si dos usuarios se siguen mutuamente (son amigos)
     */
    public function isFriendWith($userId): bool
    {
        // Verificar que yo lo sigo Y él me sigue
        $iFollow = $this->isFollowing($userId);
        $followsMe = $this->isFollowedBy($userId);
        
        return $iFollow && $followsMe;
    }

    /**
     * Obtener todos los amigos (seguimiento mutuo)
     */
    public function friends()
    {
        // Usuarios que YO sigo
        $following = $this->following()->pluck('users.id');
        
        // Usuarios que ME siguen
        $followers = $this->followers()->pluck('users.id');
        
        // Intersección = amigos (seguimiento mutuo)
        $friendIds = $following->intersect($followers);
        
        return User::whereIn('id', $friendIds)
            ->where('estado', 'activo')
            ->where('rol_id', 3);
    }

    /**
     * Contar amigos
     */
    public function friendsCount(): int
    {
        $following = $this->following()->pluck('users.id');
        $followers = $this->followers()->pluck('users.id');
        
        return $following->intersect($followers)->count();
    }

    /**
     * Verificar si puede enviar mensaje a un usuario
     */
    public function canSendMessageTo($userId): bool
    {
        // Si son amigos, siempre puede
        if ($this->isFriendWith($userId)) {
            return true;
        }
        
        // Si está bloqueado, no puede
        if ($this->isBlockedBy($userId)) {
            return false;
        }
        
        // Verificar configuración de privacidad del receptor
        $receiver = User::with('profile')->find($userId);
        
        // Si el receptor permite mensajes de todos
        if ($receiver->profile && $receiver->profile->allow_messages_from_all) {
            // Verificar límite de 2 mensajes si no son amigos
            $messageCount = DB::table('messages')
                ->where('sender_id', $this->id)
                ->where('receiver_id', $userId)
                ->count();
            
            // Si el receptor ha respondido, resetear límite
            $hasReplied = DB::table('messages')
                ->where('sender_id', $userId)
                ->where('receiver_id', $this->id)
                ->exists();
            
            if ($hasReplied) {
                return true; // Si respondió, puede seguir enviando
            }
            
            return $messageCount < 2; // Máximo 2 mensajes sin respuesta
        }
        
        // Solo amigos pueden enviar mensajes
        return false;
    }

    /**
 * Bloquear a un usuario
 */
public function block($userId)
{
    // Eliminar seguimientos mutuos
    $this->following()->detach($userId);
    $this->followers()->detach($userId);
    
    // Crear bloqueo
    BlockedUser::firstOrCreate([
        'user_id' => $this->id,
        'blocked_user_id' => $userId,
    ]);
    }

    /**
     * Desbloquear a un usuario
     */
    public function unblock($userId)
    {
        BlockedUser::where('user_id', $this->id)
            ->where('blocked_user_id', $userId)
            ->delete();
    }

    /**
     * Verificar si bloqueé a un usuario
     */
    public function hasBlocked($userId): bool
    {
        return BlockedUser::where('user_id', $this->id)
            ->where('blocked_user_id', $userId)
            ->exists();
    }

    /**
     * Verificar si fui bloqueado por un usuario
     */
    public function isBlockedBy($userId): bool
    {
        return BlockedUser::where('user_id', $userId)
            ->where('blocked_user_id', $this->id)
            ->exists();
    }

    /**
     * Obtener lista de usuarios bloqueados
     */
    public function blockedUsers()
    {
        return $this->belongsToMany(User::class, 'blocked_users', 'user_id', 'blocked_user_id')
            ->withTimestamps();
    }

    /**
     * Obtener todos los IDs de usuarios con los que hay bloqueo mutuo
     * (los que bloqueé + los que me bloquearon).
     */
    public function getBlockedUserIds(): array
    {
        $blockedByMe = DB::table('blocked_users')
            ->where('user_id', $this->id)
            ->pluck('blocked_user_id')
            ->toArray();

        $blockedMe = DB::table('blocked_users')
            ->where('blocked_user_id', $this->id)
            ->pluck('user_id')
            ->toArray();

        return array_unique(array_merge($blockedByMe, $blockedMe));
    }

    /**
     * Comprueba si el usuario ya es considerado "graduado" (pasó 1 mes desde su fecha esperada)
     */
    public function isGraduated(): bool
    {
        if (empty($this->fecha_graduacion_esperada)) {
            return false;
        }
        
        try {
            $expectedDate = \Carbon\Carbon::parse($this->fecha_graduacion_esperada);
            return now()->subMonth()->greaterThan($expectedDate);
        } catch (\Throwable $e) {
            return false;
        }
    }
}
