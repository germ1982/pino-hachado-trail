<?php

use yii\db\Migration;

/** Datos opcionales de la carrera, las distancias y los inscriptos, y fotos de cada recorrido. */
class m261231_000005_campos_opcionales extends Migration
{
    public function safeUp()
    {
        $texto = $this->text();
        $link = $this->string(500);
        $si = $this->boolean()->notNull()->defaultValue(false);

        $tablas = [
            'carrera' => [
                'cierre_inscripcion' => $this->date(), 'organizador' => $this->string(120), 'cronograma' => $texto,
                'retiro_kits' => $texto, 'como_llegar' => $texto, 'link_mapa' => $link, 'alojamiento' => $texto,
                'servicios' => $texto, 'premios' => $texto, 'devoluciones' => $texto, 'link_resultados' => $link,
            ],
            'distancia' => [
                'km' => $this->decimal(6, 2), 'desnivel_negativo' => $this->integer(), 'altura_maxima' => $this->integer(),
                'dificultad' => $this->string(20), 'lugar_largada' => $this->string(120), 'tiempo_limite' => $this->string(60),
                'edad_minima' => $this->integer(), 'cupo' => $this->integer(), 'puestos' => $texto, 'material' => $texto,
                'premios' => $texto, 'link_recorrido' => $link, 'gpx' => $this->string(120),
            ],
            'persona' => [
                'fecha_nacimiento' => $this->date(), 'sexo' => $this->string(12), 'localidad' => $this->string(80),
                'grupo_sanguineo' => $this->string(5), 'obra_social' => $this->string(80),
                'emergencia_nombre' => $this->string(80), 'emergencia_telefono' => $this->string(30),
            ],
            'inscripcion' => [
                'dorsal' => $this->string(10), 'talle' => $this->string(5),
                'deslinde_firmado' => $si, 'apto_medico' => $si, 'kit_entregado' => $si,
            ],
            'foto' => ['distancia_id' => $this->integer()],
        ];

        foreach ($tablas as $tabla => $columnas) {
            foreach ($columnas as $columna => $tipo) {
                if ($this->db->getTableSchema($tabla, true)->getColumn($columna) === null) {
                    $this->addColumn($tabla, $columna, $tipo);

                    if ($columna === 'distancia_id') {
                        $this->addForeignKey('fk_foto_distancia', 'foto', 'distancia_id', 'distancia', 'id', 'CASCADE', 'CASCADE');
                    }
                }
            }
        }
    }

    public function safeDown()
    {
        echo "No se deshace: borraría datos cargados.\n";

        return false;
    }
}