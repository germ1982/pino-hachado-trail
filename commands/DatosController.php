<?php

namespace app\commands;

use Yii;
use app\models\Carrera;
use app\models\Distancia;
use app\models\Seccion;
use yii\console\Controller;
use yii\console\ExitCode;

class DatosController extends Controller
{
    /** php yii datos/cargar datos/generico.json. Reemplaza carrera, distancias y secciones. */
    public function actionCargar(string $archivo)
    {
        $datos = json_decode((string) @file_get_contents($archivo), true);

        if (!isset($datos['carrera'], $datos['distancias'], $datos['secciones'])) {
            $this->stderr("No se pudo leer $archivo.\n");

            return ExitCode::DATAERR;
        }

        Yii::$app->db->transaction(function () use ($datos) {
            $carrera = Carrera::actual();
            $carrera->setAttributes($datos['carrera'], false);
            $this->guardar($carrera);

            foreach (['distancias' => Distancia::class, 'secciones' => Seccion::class] as $clave => $clase) {
                $clase::deleteAll();

                foreach ($datos[$clave] as $orden => $fila) {
                    $model = new $clase(['orden' => $orden + 1]);
                    $model->setAttributes($fila, false);
                    $this->guardar($model);
                }
            }
        });

        $this->stdout("Datos cargados.\n");

        return ExitCode::OK;
    }

    /** php yii datos/fotos datos/fotos. Carga las fotos listadas en fotos.json. */
    public function actionFotos(string $carpeta)
    {
        $this->stdout(\app\helpers\CargaFotos::cargar($carpeta, dirname(__DIR__) . '/web/uploads') . "\n");

        return ExitCode::OK;
    }

    private function guardar($model): void
    {
        if (!$model->save()) {
            throw new \RuntimeException(json_encode($model->errors, JSON_UNESCAPED_UNICODE));
        }
    }
}
