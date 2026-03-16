<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MarketplaceProduct extends Model
{
    use SoftDeletes;

    protected $table = 'marketplace_products';

    protected $fillable = [
        'user_id',
        'titulo',
        'descripcion',
        'precio',
        'moneda',
        'category_id',
        'tipo',
        'estado',
        'condicion',
        'ubicacion',
        'vistas',
    ];

    protected $casts = [
        'precio' => 'decimal:2',
        'vistas' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Usuario vendedor
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Categoría del producto
     */
    public function category()
    {
        return $this->belongsTo(MarketplaceCategory::class, 'category_id');
    }

    /**
     * Imágenes del producto
     */
    public function images()
    {
        return $this->hasMany(MarketplaceProductImage::class, 'product_id');
    }

    /**
     * Usuarios que guardaron como favorito
     */
    public function favorites()
    {
        return $this->belongsToMany(User::class, 'marketplace_favorites', 'product_id', 'user_id')
            ->withTimestamps();
    }

    /**
     * Preguntas del producto
     */
    public function questions()
    {
        return $this->hasMany(MarketplaceQuestion::class, 'product_id');
    }

    /**
     * Vistas del producto
     */
    public function views()
    {
        return $this->hasMany(MarketplaceProductView::class, 'product_id');
    }

    /**
     * Reseñas relacionadas
     */
    public function reviews()
    {
        return $this->hasMany(MarketplaceReview::class, 'product_id');
    }

    /**
     * Scope: Solo productos disponibles
     */
    public function scopeAvailable($query)
    {
        return $query->where('estado', 'disponible');
    }

    /**
     * Scope: Filtrar por categoría
     */
    public function scopeByCategory($query, $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }

    /**
     * Scope: Productos de un usuario
     */
    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope: Ordenar por más recientes
     */
    public function scopeRecent($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    /**
     * Scope: Ordenar por más populares (vistas)
     */
    public function scopePopular($query)
    {
        return $query->orderBy('vistas', 'desc');
    }

    /**
     * Scope: Ordenar por precio
     */
    public function scopeByPrice($query, $direction = 'asc')
    {
        return $query->orderBy('precio', $direction);
    }

    /**
     * Verificar si un usuario guardó como favorito
     */
    public function isFavoritedBy($userId)
    {
        return $this->favorites()->where('user_id', $userId)->exists();
    }

    /**
     * Verificar si está disponible
     */
    public function isAvailable()
    {
        return $this->estado === 'disponible';
    }

    /**
     * Incrementar contador de vistas
     */
    public function incrementViews()
    {
        $this->increment('vistas');
    }

    /**
     * Obtener calificación promedio del vendedor
     */
    public function getSellerRating()
    {
        return MarketplaceReview::where('seller_id', $this->user_id)
            ->avg('calificacion');
    }

    /**
     * Obtener total de reseñas del vendedor
     */
    public function getSellerReviewsCount()
    {
        return MarketplaceReview::where('seller_id', $this->user_id)
            ->count();
    }
}