<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cuenta extends Model
{
    protected $table = 'cuentas';

    protected $guarded = ['id'];

    public function pagos()
    {
        return $this->hasMany(Pago::class);
    }

    public function apuntes()
    {
        return $this->hasMany(Apunte::class);
    }

    public function conciliaciones()
    {
        return $this->hasMany(Conciliacion::class);
    }
}
