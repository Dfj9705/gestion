<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Movimiento extends Model
{
    protected $table = 'movimientos';

    protected $guarded = ['id'];

    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }
}
