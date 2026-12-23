<?php

namespace App\Models;

use App\Nit;
use Illuminate\Database\Eloquent\Model;

class Venta extends Model
{
    protected $table = 'ventas';

    protected $guarded = ['id'];

    protected $casts = ['receptor' => 'array'];

    public function getEstadoFelAttribute(): string
    {
        return str_replace(' en pruebas', '', $this->estado);
    }

    public function getAvisoReceptorAttribute(): ?string
    {
        if (! $this->uuid || ! $this->xml || stripos($this->xml, '<!DOCTYPE') !== false) {
            return null;
        }
        $doc = simplexml_load_string($this->xml, options: LIBXML_NONET);
        $receptor = $doc === false ? null : ($doc->xpath('//*[local-name()="Receptor"]')[0] ?? null);
        if ($receptor !== null && (string) $receptor->attributes()['IDReceptor'] === 'CF'
            && ! in_array(Nit::normalizar($this->receptor['nit'] ?? ''), ['CF', 'C/F'], true)) {
            return 'Esta factura se certificó como consumidor final (CF). Los PDF conservan el receptor del XML original aunque la venta tenga un NIT.';
        }

        return null;
    }

    public const REVISION = 'Anulación en revisión';

    public const CONFIRMADA = 'Anulación confirmada';

    public const ANULADA = 'Anulada';

    public function admiteCobros(): bool
    {
        return $this->saldo > 0 && ! in_array($this->estado, [self::REVISION, self::CONFIRMADA, self::ANULADA], true);
    }

    public function anulacion()
    {
        return $this->hasOne(Anulacion::class)->latestOfMany();
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function detalles()
    {
        return $this->hasMany(Detalle::class);
    }

    public function pagos()
    {
        return $this->hasMany(Pago::class);
    }
}
