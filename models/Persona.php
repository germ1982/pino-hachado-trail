<?php

namespace app\models;

use yii\db\ActiveRecord;

/** Datos personales: solo se ven desde el panel, con sesión iniciada. */
class Persona extends ActiveRecord
{
    public const OPCIONALES = [
        'fecha_nacimiento' => ['Fecha de nacimiento', 'fecha'],
        'sexo' => ['Sexo (para la categoría)', 'lista', ['Femenino', 'Masculino', 'No binario']],
        'localidad' => ['Localidad', 'corto', 80],
        'grupo_sanguineo' => ['Grupo sanguíneo', 'lista', ['0+', '0-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-']],
        'obra_social' => ['Obra social o seguro', 'corto', 80],
        'emergencia_nombre' => ['Contacto de emergencia', 'corto', 80],
        'emergencia_telefono' => ['Teléfono de emergencia', 'corto', 30],
    ];

    public function rules()
    {
        return [
            ...\app\helpers\Campos::reglas(self::OPCIONALES),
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
        return \app\helpers\Campos::etiquetas(self::OPCIONALES) + ['dni' => 'DNI', 'telefono' => 'Teléfono'];
    }
}
