<?php

namespace app\helpers;

use app\models\Carrera;
use app\models\Distancia;
use app\models\Foto;

/**
 * Carga en lote las fotos de una carpeta según su fotos.json. No pisa lo que ya
 * está puesto desde el panel y se puede correr más de una vez.
 */
class CargaFotos
{
    public static function cargar(string $carpeta, string $uploads): string
    {
        $lista = json_decode((string) @file_get_contents("$carpeta/fotos.json"), true);

        if (!$lista) {
            return 'No hay fotos para cargar.';
        }

        $copiar = static function (string $nombre) use ($carpeta, $uploads): ?string {
            $origen = "$carpeta/" . basename($nombre);
            $tipo = is_file($origen) ? (getimagesize($origen)[2] ?? null) : null;
            $extension = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$tipo] ?? null;

            if ($extension === null) {
                return null;
            }

            $destino = 'carga-' . substr(md5_file($origen), 0, 16) . ".$extension";

            return copy($origen, "$uploads/$destino") ? $destino : null;
        };

        $puestas = 0;
        $carrera = Carrera::actual();

        foreach (['logo', 'portada', 'imagen_territorio'] as $campo) {
            if (!$carrera->$campo && isset($lista[$campo]) && ($archivo = $copiar($lista[$campo]))) {
                $carrera->updateAttributes([$campo => $archivo]);
                $puestas++;
            }
        }

        foreach ($lista['distancias'] ?? [] as $nombre => $foto) {
            $distancia = Distancia::findOne(['nombre' => $nombre]);

            if ($distancia && !$distancia->foto && ($archivo = $copiar($foto))) {
                $distancia->updateAttributes(['foto' => $archivo]);
                $puestas++;
            }
        }

        foreach (['banner' => 'portada', 'galeria' => 'galeria'] as $clave => $tipo) {
            foreach ($lista[$clave] ?? [] as $orden => $foto) {
                $archivo = $copiar($foto);

                if ($archivo && !Foto::find()->where(['tipo' => $tipo, 'archivo' => $archivo])->exists()) {
                    $puestas += (new Foto(['tipo' => $tipo, 'archivo' => $archivo, 'orden' => $orden + 1]))->save() ? 1 : 0;
                }
            }
        }

        return "Fotos cargadas: $puestas.";
    }
}
