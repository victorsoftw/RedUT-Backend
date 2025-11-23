<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserHobby extends Model
{
    protected $table = 'user_hobbies';

    protected $fillable = [
        'user_id',
        'hobby_id',
    ];

    /**
     * Relación: Un registro de user_hobbies pertenece a un usuario
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relación: Un registro de user_hobbies pertenece a un hobby
     */
    public function hobby()
    {
        return $this->belongsTo(Hobby::class);
    }
    
}
