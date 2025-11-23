<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\VerifyEmailNotification;
use Laravel\Sanctum\HasApiTokens;
use App\Models\UserActivity;
use App\Models\UserSecurityLog;
use App\Models\UserReport;
use App\Models\UserProfile;
use App\Models\UserSetting;
use App\Models\Hobby;
use App\Models\UserDevice;
use App\Models\UserTwoFactor;
use App\Models\Universidad;
use App\Models\Carrera;
use App\Models\DireccionAcademica;
use App\Models\Rol;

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
        'password',
        'matricula',
        'universidad_id',
        'direccion_academica_id',
        'carrera_id',
        'rol_id',
        'foto',
        'estado',
        'admin_verification_code',
        'google_id',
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
        ];
    }

    public function sendEmailVerificationNotification()
    {
        $this->notify(new VerifyEmailNotification);
    }

    public function universidad() 
    { 
        return $this->belongsTo(Universidad::class); 
    }

    public function direccionAcademica() 
    { 
        return $this->belongsTo(DireccionAcademica::class); 
    }

    public function carrera() 
    { 
        return $this->belongsTo(Carrera::class); 
    }

    public function carreraPrefijoMatricula() 
    { 
        return $this->belongsTo(CarreraPrefijoMatricula::class); 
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

    // Relaciones con los nuevos modelos
        public function activities()
    {
        return $this->hasMany(UserActivity::class);
    }

    // Relación con UserSecurityLog
    public function securityLogs()
    {
        return $this->hasMany(UserSecurityLog::class);
    }

    // Relación con UserReport
    public function reports()
    {
        return $this->hasMany(UserReport::class);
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

// ============================================
// RELACIONES DE SEGUIR/SEGUIDORES
// ============================================

/**
 * Usuarios que este usuario sigue
 */
public function following()
{
    return $this->belongsToMany(
        User::class,
        'followers',
        'follower_id',
        'followed_id'
    )->withTimestamps();
}

/**
 * Usuarios que siguen a este usuario
 */
public function followers()
{
    return $this->belongsToMany(
        User::class,
        'followers',
        'followed_id',
        'follower_id'
    )->withTimestamps();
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
}
