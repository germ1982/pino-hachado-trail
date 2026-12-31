<?php

namespace app\helpers;

use Yii;

/** Ícono de la pestaña: el logo de la carrera recortado en círculo. */
class IconoHelper
{
    private const TAMANIO = 192;

    public static function url(?string $logo): string
    {
        // Si la carrera trae un ícono hecho a medida (por ejemplo, solo el isotipo del logo), manda ese.
        if (is_file(Yii::getAlias('@webroot/img/icono-carrera.png'))) {
            return Yii::getAlias('@web/img/icono-carrera.png');
        }

        $porDefecto = Yii::getAlias('@web/img/icono.svg');

        if (!$logo) {
            return $porDefecto;
        }

        // Se genera una sola vez por logo y queda guardado.
        $nombre = 'icono-' . pathinfo($logo, PATHINFO_FILENAME) . '.png';
        $ruta = Yii::getAlias('@webroot/uploads/') . $nombre;

        if (!is_file($ruta) && !self::crear(Yii::getAlias('@webroot/uploads/') . basename($logo), $ruta)) {
            return $porDefecto;
        }

        return Yii::getAlias('@web/uploads/') . rawurlencode($nombre);
    }

    public static function crear(string $origen, string $destino): bool
    {
        $imagen = @imagecreatefromstring((string) @file_get_contents($origen));

        if ($imagen === false) {
            return false;
        }

        // Se arma al cuádruple y se achica, para que el borde del círculo quede suave.
        $lado = self::TAMANIO * 4;
        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);
        $corte = min($ancho, $alto);
        $grande = imagecreatetruecolor($lado, $lado);
        imagefill($grande, 0, 0, imagecolorallocate($grande, 255, 255, 255));
        imagecopyresampled($grande, $imagen, 0, 0, (int) (($ancho - $corte) / 2), (int) (($alto - $corte) / 2), $lado, $lado, $corte, $corte);

        imagealphablending($grande, false);
        $transparente = imagecolorallocatealpha($grande, 255, 255, 255, 127);
        $radio = $lado / 2;

        for ($y = 0; $y < $lado; $y++) {
            $mitad = (int) sqrt(max(0, $radio ** 2 - ($y - $radio + .5) ** 2));
            imagefilledrectangle($grande, 0, $y, (int) $radio - $mitad - 1, $y, $transparente);
            imagefilledrectangle($grande, (int) $radio + $mitad, $y, $lado - 1, $y, $transparente);
        }

        $icono = imagecreatetruecolor(self::TAMANIO, self::TAMANIO);
        imagealphablending($icono, false);
        imagesavealpha($icono, true);
        imagecopyresampled($icono, $grande, 0, 0, 0, 0, self::TAMANIO, self::TAMANIO, $lado, $lado);

        return imagepng($icono, $destino);
    }
}
