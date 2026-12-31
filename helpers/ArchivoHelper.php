<?php

namespace app\helpers;

use Yii;
use yii\web\UploadedFile;

class ArchivoHelper
{
    private const MAX_BYTES = 12 * 1024 * 1024;

    /**
     * Guarda una foto (o un PDF si $ancho es null) en web/uploads.
     * Devuelve el nombre del archivo, o null si no es válido.
     */
    public static function guardar(UploadedFile $archivo, ?int $ancho): ?string
    {
        $tipos = $ancho === null
            ? ['application/pdf' => 'pdf']
            : ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

        if ($archivo->error !== UPLOAD_ERR_OK || $archivo->size > self::MAX_BYTES) {
            return null;
        }

        // Se mira el contenido, no la extensión que trae el archivo.
        $extension = $tipos[mime_content_type($archivo->tempName)] ?? null;

        if ($extension === null) {
            return null;
        }

        $nombre = Yii::$app->security->generateRandomString(20) . '.' . $extension;
        $ruta = Yii::getAlias('@webroot/uploads/') . $nombre;

        if (!$archivo->saveAs($ruta)) {
            return null;
        }

        if ($ancho !== null) {
            ImagenHelper::optimizar($ruta, $ancho);
        }

        return $nombre;
    }

    /** Guarda un recorrido GPX. Devuelve el nombre, o null si no lo es. */
    public static function guardarGpx(UploadedFile $archivo): ?string
    {
        if ($archivo->error !== UPLOAD_ERR_OK || $archivo->size > self::MAX_BYTES || strtolower($archivo->extension) !== 'gpx'
            || stripos((string) file_get_contents($archivo->tempName, false, null, 0, 2000), '<gpx') === false) {
            return null;
        }

        $nombre = Yii::$app->security->generateRandomString(20) . '.gpx';

        return $archivo->saveAs(Yii::getAlias('@webroot/uploads/') . $nombre) ? $nombre : null;
    }

    public static function borrar(?string $nombre): void
    {
        if ($nombre) {
            @unlink(Yii::getAlias('@webroot/uploads/') . basename($nombre));
        }
    }

    public static function url(?string $nombre, ?string $porDefecto = null): ?string
    {
        if ($nombre) {
            return Yii::getAlias('@web/uploads/') . rawurlencode($nombre);
        }

        return $porDefecto === null ? null : Yii::getAlias('@web/') . $porDefecto;
    }
}
