<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Conciliacion extends Model
{
    protected $table = 'conciliaciones';

    protected $guarded = ['id'];

    public function cuenta()
    {
        return $this->belongsTo(Cuenta::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function apuntes()
    {
        return $this->hasMany(Apunte::class);
    }
}
