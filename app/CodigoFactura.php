<?php

namespace App;

use App\Models\Venta;
use Mpdf\QrCode\Output\Png;
use Mpdf\QrCode\QrCode;

class CodigoFactura
{
    public static function imagen(?string $valor): ?string
    {
        if (! $valor || strlen($valor) > 2000000) {
            return null;
        }
        $valor = preg_replace('~^data:image/(png|jpeg|gif);base64,~i', '', trim($valor));
        $bin = base64_decode($valor, true);
        if (! $bin) {
            return null;
        }
        $info = @getimagesizefromstring($bin);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF], true) || min($info[0], $info[1]) < 21 || max($info[0], $info[1]) > 2000) {
            return null;
        }

        return base64_encode($bin);
    }

    public static function png(Venta $venta): string
    {
        if ($venta->fel_qr && ($foto = self::imagen($venta->fel_qr))) {
            return base64_decode($foto, true);
        }

        return (new Png)->output(new QrCode((string) $venta->uuid), 420, [255, 255, 255], [0, 0, 0]);
    }
}
