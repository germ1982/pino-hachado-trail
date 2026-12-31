<?php

namespace app\models;

use yii\db\ActiveRecord;

class Agrupacion extends ActiveRecord
{
    public function rules()
    {
        return [[['nombre'], 'trim'], [['nombre'], 'required'], [['nombre'], 'string', 'max' => 80]];
    }

    /** Devuelve el id del grupo con ese nombre, creándolo si no existe; null si viene vacío. */
    public static function idPorNombre(string $nombre): ?int
    {
        $nombre = mb_substr(trim($nombre), 0, 80);

        if ($nombre === '' || preg_match('/^independientes?$/iu', $nombre)) {
            return null;
        }

        $grupo = static::findOne(['nombre' => $nombre]); // la base no distingue mayúsculas

        if ($grupo === null) {
            $grupo = new static(['nombre' => $nombre]);
            $grupo->save(false);
        }

        return (int) $grupo->id;
    }
}
