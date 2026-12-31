<?php

use yii\db\Migration;

class m261231_000002_crear_inscripto extends Migration
{
    public function safeUp()
    {
        if ($this->db->getTableSchema('inscripto', true) !== null || $this->db->getTableSchema('inscripcion', true) !== null) {
            return;
        }

        $this->createTable('inscripto', [
            'id' => $this->primaryKey(),
            'distancia_id' => $this->integer(),
            'apellido' => $this->string(60)->notNull(),
            'nombre' => $this->string(60)->notNull(),
            'dni' => $this->string(20),
            'telefono' => $this->string(30),
            'email' => $this->string(120),
            'fecha_inscripcion' => $this->date()->notNull(),
            'monto' => $this->decimal(12, 2)->notNull()->defaultValue(0),
            'fecha_pago' => $this->date(),
            'medio_pago' => $this->string(20),
            'nota' => $this->string(255),
        ], 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB');

        // Si se borra una distancia, sus inscriptos quedan "sin distancia"; no se pierden.
        $this->addForeignKey('fk_inscripto_distancia', 'inscripto', 'distancia_id', 'distancia', 'id', 'SET NULL', 'CASCADE');
    }

    public function safeDown()
    {
        $this->dropTable('inscripto');
    }
}
