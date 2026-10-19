<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketplacePermissionRequest extends Model
{
    protected $table = 'marketplace_permission_requests';

    protected $fillable = [
        'user_id',
        'category_id',
        'razon',
        'status',
        'reviewed_by',
        'reviewed_at',
        'admin_comment',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    // ─── Relaciones ─────────────────────────────────────────────

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(MarketplaceCategory::class, 'category_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    // ─── Helpers ────────────────────────────────────────────────

    /**
     * ¿Tiene el usuario permiso individual aprobado para la categoría?
     */
    public static function hasApprovedPermission(int $userId, int $categoryId): bool
    {
        return static::where('user_id', $userId)
            ->where('category_id', $categoryId)
            ->where('status', 'aprobada')
            ->exists();
    }
}
