<?php

namespace app\models;

use yii\db\ActiveRecord;

class Distancia extends ActiveRecord
{
    /** Imágenes que se pueden subir: campo => ancho máximo. */
    public const ARCHIVOS = ['foto' => 1280, 'mapa' => 1600];

    public const DIFICULTADES = ['Inicial', 'Intermedia', 'Exigente', 'Muy exigente'];

    public const OPCIONALES = [
        'km' => ['Distancia real (km)', 'decimal'],
        'desnivel_negativo' => ['Desnivel negativo (metros)', 'entero'],
        'altura_maxima' => ['Altura máxima (metros sobre el nivel del mar)', 'entero'],
        'dificultad' => ['Dificultad', 'lista', self::DIFICULTADES],
        'lugar_largada' => ['Lugar de largada y llegada', 'corto', 120],
        'tiempo_limite' => ['Tiempo límite y cortes', 'corto', 60],
        'edad_minima' => ['Edad mínima', 'entero'],
        'cupo' => ['Cupo máximo (solo se ve en el panel)', 'entero'],
        'puestos' => ['Puestos de hidratación y asistencia', 'largo'],
        'material' => ['Material obligatorio', 'largo'],
        'premios' => ['Premios de esta distancia', 'largo'],
        'link_recorrido' => ['Link del recorrido (Wikiloc, Strava…)', 'link'],
    ];

    public function getFotos()
    {
        return $this->hasMany(Foto::class, ['distancia_id' => 'id'])->orderBy(['orden' => SORT_ASC, 'id' => SORT_ASC]);
    }

    public function rules()
    {
        return [
            ...\app\helpers\Campos::reglas(self::OPCIONALES),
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
        return \app\helpers\Campos::etiquetas(self::OPCIONALES) + [
            'gpx' => 'Archivo GPX del recorrido',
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
