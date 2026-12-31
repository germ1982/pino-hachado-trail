<?php

use yii\db\Migration;

class m261231_000003_personas_pagos_promos extends Migration
{
    public function safeUp()
    {
        if ($this->db->getTableSchema('inscripcion', true) !== null) {
            return;
        }

        $o = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';

        if ($this->db->getTableSchema('distancia', true)->getColumn('precio') === null) {
            $this->addColumn('distancia', 'precio', $this->decimal(12, 2));
        }

        $this->createTable('persona', [
            'id' => $this->primaryKey(),
            'apellido' => $this->string(60)->notNull(),
            'nombre' => $this->string(60)->notNull(),
            'dni' => $this->string(20)->unique(),
            'telefono' => $this->string(30),
            'email' => $this->string(120),
        ], $o);

        $this->createTable('agrupacion', [
            'id' => $this->primaryKey(),
            'nombre' => $this->string(80)->notNull()->unique(),
        ], $o);

        $this->createTable('inscripcion', [
            'id' => $this->primaryKey(),
            'persona_id' => $this->integer()->notNull()->unique(), // una inscripción por persona en la carrera
            'distancia_id' => $this->integer(),
            'agrupacion_id' => $this->integer(),
            'fecha' => $this->date()->notNull(),
            'precio' => $this->decimal(12, 2), // el que se le cobra; no cambia si después sube la distancia
            'nota' => $this->string(255),
        ], $o);
        $this->addForeignKey('fk_inscripcion_persona', 'inscripcion', 'persona_id', 'persona', 'id', 'CASCADE', 'CASCADE');
        $this->addForeignKey('fk_inscripcion_distancia', 'inscripcion', 'distancia_id', 'distancia', 'id', 'SET NULL', 'CASCADE');
        $this->addForeignKey('fk_inscripcion_agrupacion', 'inscripcion', 'agrupacion_id', 'agrupacion', 'id', 'SET NULL', 'CASCADE');

        $this->createTable('pago', [
            'id' => $this->primaryKey(),
            'inscripcion_id' => $this->integer()->notNull(),
            'fecha' => $this->date()->notNull(),
            'monto' => $this->decimal(12, 2)->notNull(),
            'medio' => $this->string(20),
            'nota' => $this->string(255),
        ], $o);
        $this->addForeignKey('fk_pago_inscripcion', 'pago', 'inscripcion_id', 'inscripcion', 'id', 'CASCADE', 'CASCADE');

        $this->createTable('promocion', [
            'id' => $this->primaryKey(),
            'nombre' => $this->string(80)->notNull(),
            'aplica_a' => $this->string(15)->notNull()->defaultValue('grupo'),
            'minimo' => $this->integer()->notNull()->defaultValue(10),
            'porcentaje' => $this->decimal(5, 2)->notNull(),
            'hasta' => $this->date(),
            'activa' => $this->boolean()->notNull()->defaultValue(true),
        ], $o);

        $this->copiarInscriptos();
    }

    /** Pasa lo cargado en la tabla anterior (una sola) y la deja guardada con otro nombre. */
    private function copiarInscriptos(): void
    {
        if ($this->db->getTableSchema('inscripto', true) === null) {
            return;
        }

        foreach ((new \yii\db\Query())->from('inscripto')->all($this->db) as $f) {
            $this->db->createCommand()->insert('persona', array_intersect_key($f, array_flip(['apellido', 'nombre', 'dni', 'telefono', 'email'])))->execute();
            $this->db->createCommand()->insert('inscripcion', [
                'persona_id' => $this->db->getLastInsertID(), 'distancia_id' => $f['distancia_id'],
                'fecha' => $f['fecha_inscripcion'], 'nota' => $f['nota'],
            ])->execute();

            if ($f['monto'] > 0) {
                $this->db->createCommand()->insert('pago', [
                    'inscripcion_id' => $this->db->getLastInsertID(), 'fecha' => $f['fecha_pago'] ?: $f['fecha_inscripcion'],
                    'monto' => $f['monto'], 'medio' => $f['medio_pago'],
                ])->execute();
            }
        }

        $this->renameTable('inscripto', 'inscripto_anterior');
    }

    public function safeDown()
    {
        foreach (['pago', 'inscripcion', 'persona', 'agrupacion', 'promocion'] as $tabla) {
            $this->dropTable($tabla);
        }

        $this->dropColumn('distancia', 'precio');
    }
}
