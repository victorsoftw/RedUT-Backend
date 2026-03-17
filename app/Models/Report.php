<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    protected $table = 'reports';
    
    protected $fillable = [
    'reporter_id',
    'reported_user_id',
    'post_id',
    'comment_id',
    'message_id',
    'product_id',
    'global_message_id', 
    'tipo_reporte',
    'razon',
    'descripcion',
    'motivo',
    'estado',
    ];


    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Usuario que reporta
     */
    public function reporter()
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    /**
     * Usuario reportado
     */
    public function reportedUser()
    {
        return $this->belongsTo(User::class, 'reported_user_id');
    }

    /**
     * Post reportado
     */
    public function post()
    {
        return $this->belongsTo(Post::class);
    }

    /**
     * Comentario reportado
     */
    public function comment()
    {
        return $this->belongsTo(Comment::class);
    }
   
    /**
     * Mensaje reportado
     */
    public function message()
    {
        return $this->belongsTo(Message::class);
    }

    /**
     * Producto reportado
     */
    public function product()
    {
        return $this->belongsTo(MarketplaceProduct::class, 'product_id');
    }

     /**
     * Mensaje del chat global reportado
     */
    public function globalMessage()
    {
        return $this->belongsTo(GlobalMessage::class, 'global_message_id');
    }
}