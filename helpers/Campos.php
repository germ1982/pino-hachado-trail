<?php

namespace app\helpers;

/**
 * Datos opcionales definidos en cada modelo como campo => [etiqueta, tipo, extra].
 * Tipos: corto (extra: largo), largo, entero, decimal, hora, fecha, link, si, lista (extra: opciones).
 */
class Campos
{
    public static function reglas(array $campos): array
    {
        $reglas = [];

        foreach ($campos as $campo => $def) {
            [, $tipo] = $def;
            $extra = $def[2] ?? null;

            if ($tipo === 'si') {
                $reglas[] = [[$campo], 'boolean'];
                continue;
            }

            $reglas[] = [[$campo], 'trim'];
            $reglas[] = [[$campo], 'default', 'value' => null];
            $reglas[] = match ($tipo) {
                'corto' => [[$campo], 'string', 'max' => $extra],
                'largo' => [[$campo], 'string', 'max' => 5000],
                'entero' => [[$campo], 'integer', 'min' => 0, 'max' => 1000000],
                'decimal' => [[$campo], 'number', 'min' => 0, 'max' => 9999],
                'hora' => [[$campo], 'match', 'pattern' => '/^([01]\d|2[0-3]):[0-5]\d$/'],
                'fecha' => [[$campo], 'date', 'format' => 'php:Y-m-d'],
                'link' => [[$campo], 'url', 'defaultScheme' => 'https'],
                'lista' => [[$campo], 'in', 'range' => $extra],
            };

            if ($tipo === 'link') {
                $reglas[] = [[$campo], 'string', 'max' => 500];
            }
        }

        return $reglas;
    }

    public static function etiquetas(array $campos): array
    {
        return array_map(static fn ($def) => $def[0], $campos);
    }

    /** Los controles del formulario, en dos columnas. */
    public static function formulario($form, $model, array $campos): string
    {
        $html = '<div class="row">';

        foreach ($campos as $campo => $def) {
            [, $tipo] = $def;
            $f = $form->field($model, $campo);
            $f = match ($tipo) {
                'largo' => $f->textarea(['rows' => 3]),
                'entero' => $f->input('number', ['min' => 0]),
                'decimal' => $f->input('number', ['min' => 0, 'step' => '0.01']),
                'hora' => $f->input('time'),
                'fecha' => $f->input('date'),
                'si' => $f->checkbox(),
                'lista' => $f->dropDownList(array_combine($def[2], $def[2]), ['prompt' => '—']),
                default => $f->textInput(),
            };
            $html .= '<div class="' . ($tipo === 'largo' ? 'col-12' : 'col-md-6') . '">' . $f . '</div>';
        }

        return $html . '</div>';
    }
}