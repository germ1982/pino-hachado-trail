<?php

namespace app\models;

use yii\db\ActiveRecord;

/** Datos personales: solo se ven desde el panel, con sesión iniciada. */
class Persona extends ActiveRecord
{
    public function rules()
    {
        return [
            [['apellido', 'nombre', 'dni', 'telefono', 'email'], 'trim'],
            [['dni', 'telefono', 'email'], 'default', 'value' => null],
            [['dni'], 'filter', 'filter' => static fn ($v) => $v === null ? null : str_replace(['.', ' '], '', $v)],
            [['apellido', 'nombre'], 'required'],
            [['apellido', 'nombre'], 'string', 'max' => 60],
            [['dni'], 'string', 'max' => 20],
            [['dni'], 'unique', 'message' => 'Ya hay una persona con ese DNI.'],
            [['telefono'], 'string', 'max' => 30],
            [['email'], 'email'],
            [['email'], 'string', 'max' => 120],
        ];
    }

    public function attributeLabels()
    {
        return ['dni' => 'DNI', 'telefono' => 'Teléfono'];
    }
}
