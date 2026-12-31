<?php

namespace app\models;

use yii\db\ActiveRecord;

class Foto extends ActiveRecord
{
    public const TIPOS = ['galeria' => 'Galería', 'portada' => 'Banner de portada', 'sponsor' => 'Sponsor', 'agrupacion' => 'Agrupación participante'];

    public function rules()
    {
        return [
            [['tipo', 'archivo'], 'required'],
            [['tipo'], 'in', 'range' => array_keys(self::TIPOS)],
            [['titulo'], 'trim'],
            [['titulo'], 'string', 'max' => 100],
            [['orden'], 'integer'],
        ];
    }
}
