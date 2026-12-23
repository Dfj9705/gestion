<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Producto extends Model
{
    protected $table = 'productos';

    protected $guarded = ['id'];

    protected $casts = ['visible_web' => 'boolean', 'destacado' => 'boolean'];

    public function foto(): ?string
    {
        if (! $this->imagen) {
            return null;
        }
        $disk = Storage::disk('fotos');

        return $disk->exists($this->imagen) ? $disk->temporaryUrl($this->imagen, now()->addHours(2)) : null;
    }

    public function detalles()
    {
        return $this->hasMany(Detalle::class);
    }

    public function movimientos()
    {
        return $this->hasMany(Movimiento::class);
    }

    public function tipo()
    {
        return $this->belongsTo(Tipo::class);
    }

    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

    public function marca()
    {
        return $this->belongsTo(Marca::class);
    }
}
