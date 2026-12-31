<?php

use yii\db\Migration;

/** La promoción vigente de Pino Hachado: 10% a las agrupaciones que junten 10 inscriptos. */
class m261231_000004_promo_pino extends Migration
{
    public function safeUp()
    {
        if (!(new \yii\db\Query())->from('promocion')->exists($this->db)) {
            $this->insert('promocion', ['nombre' => 'Descuento por agrupación', 'aplica_a' => 'grupo', 'minimo' => 10, 'porcentaje' => 10]);
        }
    }

    public function safeDown()
    {
        $this->delete('promocion', ['nombre' => 'Descuento por agrupación']);
    }
}
