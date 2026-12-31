<?php

namespace app\models;

use yii\db\ActiveRecord;

class Inscripcion extends ActiveRecord
{
    public const OPCIONALES = [
        'dorsal' => ['Número de dorsal', 'corto', 10],
        'talle' => ['Talle de remera', 'lista', ['XS', 'S', 'M', 'L', 'XL', 'XXL']],
        'deslinde_firmado' => ['Firmó el deslinde', 'si'],
        'apto_medico' => ['Presentó el certificado médico', 'si'],
        'kit_entregado' => ['Kit entregado', 'si'],
    ];

    public function rules()
    {
        return [
            ...\app\helpers\Campos::reglas(self::OPCIONALES),
            [['distancia_id', 'precio', 'nota'], 'default', 'value' => null],
            [['fecha'], 'default', 'value' => date('Y-m-d')],
            [['distancia_id'], 'required', 'message' => 'Elegí la distancia.'],
            [['distancia_id'], 'exist', 'targetClass' => Distancia::class, 'targetAttribute' => 'id'],
            [['fecha'], 'date', 'format' => 'php:Y-m-d'],
            [['precio'], 'number', 'min' => 0, 'max' => 9999999999],
            [['nota'], 'trim'],
            [['nota'], 'string', 'max' => 255],
        ];
    }

    public function attributeLabels()
    {
        return \app\helpers\Campos::etiquetas(self::OPCIONALES) + ['distancia_id' => 'Distancia', 'fecha' => 'Fecha de inscripción', 'precio' => 'Precio ($, sin descuento)'];
    }

    public function getPersona()
    {
        return $this->hasOne(Persona::class, ['id' => 'persona_id']);
    }

    public function getDistancia()
    {
        return $this->hasOne(Distancia::class, ['id' => 'distancia_id']);
    }

    public function getAgrupacion()
    {
        return $this->hasOne(Agrupacion::class, ['id' => 'agrupacion_id']);
    }

    public function getPagos()
    {
        return $this->hasMany(Pago::class, ['inscripcion_id' => 'id'])->orderBy(['fecha' => SORT_ASC, 'id' => SORT_ASC]);
    }

    /**
     * Cuentas de todas las inscripciones, indexadas por id:
     * precio, descuento (%), a_pagar, pagado, saldo, estado (sin_precio|debe|pagado|favor) e inscripcion.
     * De las promociones que correspondan se aplica la mayor; no se suman.
     */
    public static function liquidar(): array
    {
        $todas = static::find()->with(['persona', 'distancia', 'agrupacion', 'pagos'])->all();
        $promos = Promocion::findAll(['activa' => 1]);
        $grupos = array_count_values(array_filter(array_map(static fn ($i) => (int) $i->agrupacion_id, $todas)));
        $cuentas = [];

        foreach ($todas as $i) {
            $delGrupo = $grupos[(int) $i->agrupacion_id] ?? 0;
            $descuento = 0.0;

            foreach ($promos as $p) {
                if ($p->corresponde($delGrupo, $i->fecha)) {
                    $descuento = max($descuento, (float) $p->porcentaje);
                }
            }

            $precio = $i->precio ?? $i->distancia->precio ?? null;
            $pagado = array_sum(array_map(static fn ($p) => (float) $p->monto, $i->pagos));
            $aPagar = $precio === null ? null : round($precio * (1 - $descuento / 100), 2);
            $saldo = $aPagar === null ? null : round($aPagar - $pagado, 2);

            $cuentas[$i->id] = [
                'inscripcion' => $i,
                'precio' => $precio,
                'descuento' => $descuento,
                'a_pagar' => $aPagar,
                'pagado' => $pagado,
                'saldo' => $saldo,
                'estado' => $saldo === null ? 'sin_precio' : ($saldo > 0 ? 'debe' : ($saldo < 0 ? 'favor' : 'pagado')),
            ];
        }

        uasort($cuentas, static fn ($a, $b) => strcasecmp(
            $a['inscripcion']->persona->apellido . ' ' . $a['inscripcion']->persona->nombre,
            $b['inscripcion']->persona->apellido . ' ' . $b['inscripcion']->persona->nombre
        ));

        return $cuentas;
    }
}
