<?php

namespace app\models;

use yii\db\ActiveRecord;

class Distancia extends ActiveRecord
{
    /** Imágenes que se pueden subir: campo => ancho máximo. */
    public const ARCHIVOS = ['foto' => 1280, 'mapa' => 1600];

    public function rules()
    {
        return [
            [['nombre'], 'required'],
            [['nombre', 'titulo', 'descripcion'], 'trim'],
            [['titulo', 'descripcion', 'hora_largada', 'desnivel'], 'default', 'value' => null],
            [['nombre'], 'string', 'max' => 30],
            [['titulo'], 'string', 'max' => 80],
            [['descripcion'], 'string'],
            [['desnivel'], 'integer', 'min' => 0],
            [['hora_largada'], 'match', 'pattern' => '/^([01]\d|2[0-3]):[0-5]\d$/'],
            [['precio'], 'default', 'value' => null],
            [['precio'], 'number', 'min' => 0, 'max' => 9999999999],
            [['orden'], 'default', 'value' => 0],
            [['orden'], 'integer'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'nombre' => 'Distancia (ej: 15K)',
            'titulo' => 'Nombre del recorrido',
            'descripcion' => 'Descripción',
            'desnivel' => 'Desnivel positivo (metros)',
            'hora_largada' => 'Hora de largada',
            'precio' => 'Precio de la inscripción ($, solo se ve en el panel)',
            'orden' => 'Orden',
            'foto' => 'Foto del recorrido',
            'mapa' => 'Mapa o altimetría',
        ];
    }
}
