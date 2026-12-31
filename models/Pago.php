<?php

namespace app\models;

use yii\db\ActiveRecord;

class Pago extends ActiveRecord
{
    public const MEDIOS = ['Efectivo', 'Transferencia', 'Mercado Pago', 'Tarjeta', 'Otro'];

    public function rules()
    {
        return [
            [['medio', 'nota'], 'default', 'value' => null],
            [['fecha'], 'default', 'value' => date('Y-m-d')],
            [['monto'], 'required'],
            [['monto'], 'number', 'min' => 0.01, 'max' => 9999999999],
            [['fecha'], 'date', 'format' => 'php:Y-m-d'],
            [['medio'], 'in', 'range' => self::MEDIOS],
            [['nota'], 'trim'],
            [['nota'], 'string', 'max' => 255],
        ];
    }

    public function attributeLabels()
    {
        return ['monto' => 'Monto ($)', 'medio' => 'Medio de pago'];
    }
}
