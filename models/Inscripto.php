<?php

namespace app\models;

use yii\db\ActiveRecord;

/** Datos personales: solo se ven desde el panel, con sesión iniciada. */
class Inscripto extends ActiveRecord
{
    public const MEDIOS = ['Efectivo', 'Transferencia', 'Mercado Pago', 'Tarjeta', 'Otro'];

    public function rules()
    {
        return [
            [['apellido', 'nombre', 'dni', 'telefono', 'email', 'nota'], 'trim'],
            [['dni', 'telefono', 'email', 'nota', 'distancia_id', 'fecha_pago', 'medio_pago'], 'default', 'value' => null],
            [['fecha_inscripcion'], 'default', 'value' => date('Y-m-d')],
            [['monto'], 'default', 'value' => 0],
            [['apellido', 'nombre'], 'required'],
            [['apellido', 'nombre'], 'string', 'max' => 60],
            [['dni'], 'string', 'max' => 20],
            [['dni'], 'unique', 'message' => 'Ya hay un inscripto con ese DNI.'],
            [['telefono'], 'string', 'max' => 30],
            [['email'], 'email'],
            [['email'], 'string', 'max' => 120],
            [['nota'], 'string', 'max' => 255],
            [['distancia_id'], 'exist', 'targetClass' => Distancia::class, 'targetAttribute' => 'id'],
            [['fecha_inscripcion', 'fecha_pago'], 'date', 'format' => 'php:Y-m-d'],
            [['monto'], 'number', 'min' => 0, 'max' => 9999999999],
            [['medio_pago'], 'in', 'range' => self::MEDIOS],
        ];
    }

    public function attributeLabels()
    {
        return [
            'distancia_id' => 'Distancia',
            'dni' => 'DNI',
            'telefono' => 'Teléfono',
            'fecha_inscripcion' => 'Fecha de inscripción',
            'monto' => 'Cuánto pagó ($)',
            'fecha_pago' => 'Fecha de pago',
            'medio_pago' => 'Medio de pago',
        ];
    }

    public function getDistancia()
    {
        return $this->hasOne(Distancia::class, ['id' => 'distancia_id']);
    }
}
