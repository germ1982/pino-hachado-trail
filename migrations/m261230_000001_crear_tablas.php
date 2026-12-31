<?php

use yii\db\Migration;

class m261230_000001_crear_tablas extends Migration
{
    public function safeUp()
    {
        $opciones = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';

        $this->createTable('usuario', [
            'id' => $this->primaryKey(),
            'username' => $this->string(60)->notNull()->unique(),
            'password_hash' => $this->string()->notNull(),
            'auth_key' => $this->string(32)->notNull(),
        ], $opciones);

        // Una sola fila: cada instalación es de una carrera.
        $this->createTable('carrera', [
            'id' => $this->primaryKey(),
            'nombre' => $this->string(100)->notNull(),
            'lema' => $this->string(160),
            'descripcion' => $this->text(),
            'fecha' => $this->date(),
            'hora' => $this->string(5),
            'lugar' => $this->string(120),
            'link_inscripcion' => $this->string(500),
            'instagram' => $this->string(255),
            'facebook' => $this->string(255),
            'whatsapp' => $this->string(30),
            'email' => $this->string(120),
            'territorio_titulo' => $this->string(120),
            'territorio_texto' => $this->text(),
            'estilo' => $this->string(20)->notNull()->defaultValue('sendero'),
            'rayos' => $this->boolean()->notNull()->defaultValue(false),
            'color_principal' => $this->string(7)->notNull()->defaultValue('#1f2a1d'),
            'color_acento' => $this->string(7)->notNull()->defaultValue('#d9622b'),
            'color_fondo' => $this->string(7)->notNull()->defaultValue('#f4efe3'),
            'logo' => $this->string(120),
            'portada' => $this->string(120),
            'imagen_territorio' => $this->string(120),
            'reglamento' => $this->string(120),
            'deslinde' => $this->string(120),
            'certificado' => $this->string(120),
        ], $opciones);

        $this->createTable('distancia', [
            'id' => $this->primaryKey(),
            'nombre' => $this->string(30)->notNull(),
            'titulo' => $this->string(80),
            'descripcion' => $this->text(),
            'desnivel' => $this->integer(),
            'hora_largada' => $this->string(5),
            'foto' => $this->string(120),
            'mapa' => $this->string(120),
            'orden' => $this->integer()->notNull()->defaultValue(0),
        ], $opciones);

        $this->createTable('seccion', [
            'id' => $this->primaryKey(),
            'titulo' => $this->string(100)->notNull(),
            'texto' => $this->text(),
            'visible' => $this->boolean()->notNull()->defaultValue(true),
            'orden' => $this->integer()->notNull()->defaultValue(0),
        ], $opciones);

        $this->createTable('foto', [
            'id' => $this->primaryKey(),
            'tipo' => $this->string(10)->notNull()->defaultValue('galeria'),
            'archivo' => $this->string(120)->notNull(),
            'titulo' => $this->string(100),
            'orden' => $this->integer()->notNull()->defaultValue(0),
        ], $opciones);
    }

    public function safeDown()
    {
        foreach (['foto', 'seccion', 'distancia', 'carrera', 'usuario'] as $tabla) {
            $this->dropTable($tabla);
        }
    }
}
