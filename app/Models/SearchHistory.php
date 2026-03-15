<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SearchHistory extends Model
{
    protected $table = 'search_history';
    
    protected $fillable = [
        'user_id',
        'query',
        'tipo',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    /**
     * Usuario que hizo la búsqueda
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    
    /**
     * Obtener historial reciente de un usuario (últimas 20)
     */
    public static function getRecent($userId, $limit = 20)
    {
        return self::where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }
    
    /**
     * Eliminar historial de un usuario
     */
    public static function clearHistory($userId)
    {
        return self::where('user_id', $userId)->delete();
    }
}