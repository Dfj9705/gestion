<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Anulacion extends Model
{
    protected $table = 'anulaciones_fel';

    protected $guarded = ['id'];

    protected $casts = ['confirmada_at' => 'datetime', 'aplicada_at' => 'datetime'];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
