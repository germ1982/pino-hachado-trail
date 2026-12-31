<?php

namespace app\models;

use yii\db\ActiveRecord;

class Seccion extends ActiveRecord
{
    public function rules()
    {
        return [
            [['titulo'], 'required'],
            [['titulo', 'texto'], 'trim'],
            [['titulo'], 'string', 'max' => 100],
            [['texto'], 'string'],
            [['visible'], 'boolean'],
            [['orden'], 'default', 'value' => 0],
            [['orden'], 'integer'],
        ];
    }

    public function attributeLabels()
    {
        return ['titulo' => 'Título', 'texto' => 'Texto (vacío = "Próximamente")', 'visible' => 'Mostrar en la página', 'orden' => 'Orden'];
    }
}
