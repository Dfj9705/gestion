<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pago extends Model
{
    protected $table = 'pagos';

    protected $guarded = ['id'];

    public function venta()
    {
        return $this->belongsTo(Venta::class);
    }

    public function cuenta()
    {
        return $this->belongsTo(Cuenta::class);
    }
}
