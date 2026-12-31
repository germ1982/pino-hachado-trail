<?php

namespace app\helpers;

use app\models\Carrera;
use app\models\Distancia;
use app\models\Foto;

/**
 * Carga en lote las fotos de una carpeta según su fotos.json. No pisa lo que ya
 * está puesto desde el panel (sí reemplaza lo que puso una carga anterior) y se puede correr más de una vez.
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
        $poner = static function ($model, string $campo, string $foto) use ($copiar, $uploads, &$puestas): void {
            $anterior = (string) $model->$campo;

            if (($anterior === '' || str_starts_with($anterior, 'carga-')) && ($archivo = $copiar($foto)) && $archivo !== $anterior) {
                $model->updateAttributes([$campo => $archivo]);
                $puestas++;

                if ($anterior !== '') {
                    @unlink("$uploads/$anterior");
                }
            }
        };
        $carrera = Carrera::actual();

        foreach (['logo', 'portada', 'imagen_territorio'] as $campo) {
            if (isset($lista[$campo])) {
                $poner($carrera, $campo, $lista[$campo]);
            }
        }

        foreach ($lista['ajustes'] ?? [] as $campo => [$antes, $despues]) {
            if ((string) $carrera->$campo === (string) $antes) {
                $carrera->updateAttributes([$campo => $despues]);
                $puestas++;
            }
        }

        foreach ($lista['distancias'] ?? [] as $nombre => $foto) {
            if ($distancia = Distancia::findOne(['nombre' => $nombre])) {
                $poner($distancia, 'foto', $foto);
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

        foreach ($lista['agrupaciones'] ?? [] as $orden => $grupo) {
            $archivo = $copiar($grupo['archivo']);

            if ($archivo && !Foto::find()->where(['tipo' => 'agrupacion', 'archivo' => $archivo])->exists()) {
                $foto = new Foto(['tipo' => 'agrupacion', 'archivo' => $archivo, 'titulo' => $grupo['nombre'], 'orden' => $orden + 1]);
                $puestas += $foto->save() ? 1 : 0;
            }
        }

        return "Fotos cargadas: $puestas.";
    }
}
