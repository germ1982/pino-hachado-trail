<?php

namespace app\models;

use yii\db\ActiveRecord;

class Carrera extends ActiveRecord
{
    /** Archivos que se pueden subir: campo => ancho máximo (null = PDF). */
    public const ARCHIVOS = [
        'logo' => 600,
        'portada' => 1920,
        'imagen_territorio' => 1280,
        'reglamento' => null,
        'deslinde' => null,
        'certificado' => null,
    ];

    /** clave => [nombre, color principal, color de acento, color de fondo] */
    public const ESTILOS = [
        'sendero' => ['Sendero (arena y óxido, con brillos)', '#2f2c24', '#b35f2a', '#ece3d0'],
        'neon' => ['Neón (oscuro, vidrio y brillos)', '#0f1216', '#29c4ff', '#1a1f26'],
        'clasico' => ['Clásico (Bootstrap)', '#212529', '#0d6efd', '#f8f9fa'],
        'atardecer' => ['Atardecer (cálido y redondeado)', '#3a1f4d', '#e8603c', '#fff4ec'],
    ];

    public static function actual(): self
    {
        return static::find()->orderBy('id')->one() ?? new self([
            'nombre' => 'Carrera Trail',
            'estilo' => 'sendero',
            'color_principal' => '#1f2a1d',
            'color_acento' => '#d9622b',
            'color_fondo' => '#f4efe3',
        ]);
    }

    public function rules()
    {
        return [
            [['nombre', 'color_principal', 'color_acento', 'color_fondo'], 'required'],
            [['nombre', 'lema', 'descripcion', 'lugar', 'link_inscripcion', 'instagram', 'facebook', 'whatsapp', 'email', 'territorio_titulo', 'territorio_texto'], 'trim'],
            [['fecha', 'hora', 'lema', 'descripcion', 'lugar', 'link_inscripcion', 'instagram', 'facebook', 'whatsapp', 'email', 'territorio_titulo', 'territorio_texto'], 'default', 'value' => null],
            [['nombre'], 'string', 'max' => 100],
            [['lema'], 'string', 'max' => 160],
            [['lugar', 'territorio_titulo', 'email'], 'string', 'max' => 120],
            [['descripcion', 'territorio_texto'], 'string'],
            [['fecha'], 'date', 'format' => 'php:Y-m-d'],
            [['hora'], 'match', 'pattern' => '/^([01]\d|2[0-3]):[0-5]\d$/'],
            [['link_inscripcion', 'instagram', 'facebook'], 'url', 'defaultScheme' => 'https'],
            [['link_inscripcion'], 'string', 'max' => 500],
            [['instagram', 'facebook'], 'string', 'max' => 255],
            [['whatsapp'], 'match', 'pattern' => '/^\+?[\d ()-]{6,25}$/'],
            [['email'], 'email'],
            [['estilo'], 'in', 'range' => array_keys(self::ESTILOS)],
            [['rayos'], 'boolean'],
            [['color_principal', 'color_acento', 'color_fondo'], 'match', 'pattern' => '/^#[0-9a-fA-F]{6}$/'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'nombre' => 'Nombre de la carrera',
            'estilo' => 'Estilo de la página',
            'rayos' => 'Efecto de rayos en la portada',
            'lema' => 'Frase de portada',
            'descripcion' => 'Presentación',
            'fecha' => 'Fecha',
            'hora' => 'Hora de la primera largada',
            'lugar' => 'Lugar',
            'link_inscripcion' => 'Link de inscripción',
            'email' => 'Correo de contacto',
            'whatsapp' => 'WhatsApp (con código de país)',
            'territorio_titulo' => 'Título de la sección del lugar',
            'territorio_texto' => 'Texto sobre el lugar y el terreno',
            'color_principal' => 'Color principal (oscuro)',
            'color_acento' => 'Color de botones y destacados',
            'color_fondo' => 'Color de fondo (claro)',
            'logo' => 'Logo',
            'portada' => 'Foto de portada',
            'imagen_territorio' => 'Foto del lugar',
            'reglamento' => 'Reglamento (PDF)',
            'deslinde' => 'Deslinde de responsabilidad (PDF)',
            'certificado' => 'Modelo de certificado médico (PDF)',
        ];
    }
}
