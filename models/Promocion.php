<?php

namespace app\models;

use yii\db\ActiveRecord;

class Promocion extends ActiveRecord
{
    public const APLICA = ['grupo' => 'Agrupaciones que junten cierta cantidad', 'independiente' => 'Corredores independientes', 'todos' => 'Todos los inscriptos'];

    public function rules()
    {
        return [
            [['nombre'], 'trim'],
            [['hasta'], 'default', 'value' => null],
            [['nombre', 'aplica_a', 'porcentaje'], 'required'],
            [['aplica_a'], 'in', 'range' => array_keys(self::APLICA)],
            [['minimo'], 'default', 'value' => 1],
            [['nombre'], 'string', 'max' => 80],
            [['minimo'], 'integer', 'min' => 1],
            [['porcentaje'], 'number', 'min' => 1, 'max' => 100],
            [['hasta'], 'date', 'format' => 'php:Y-m-d'],
            [['activa'], 'boolean'],
        ];
    }

    /** $delGrupo es cuántos inscriptos tiene su agrupación; 0 si es independiente. */
    public function corresponde(int $delGrupo, string $fecha): bool
    {
        if ($this->hasta !== null && $fecha > $this->hasta) {
            return false;
        }

        return match ($this->aplica_a) {
            'grupo' => $delGrupo > 0 && $delGrupo >= $this->minimo,
            'independiente' => $delGrupo === 0,
            default => true,
        };
    }

    public function attributeLabels()
    {
        return [
            'nombre' => 'Nombre (ej: Descuento por grupo)',
            'aplica_a' => '¿A quién se aplica?',
            'minimo' => 'Desde cuántos inscriptos de la misma agrupación',
            'porcentaje' => 'Descuento (%)',
            'hasta' => 'Solo inscripciones hasta el (opcional, para preventa)',
            'activa' => 'Activa',
        ];
    }
}
