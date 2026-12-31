<?php

namespace app\controllers;

use Yii;
use app\models\Distancia;
use app\models\Inscripto;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

class InscriptoController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => ['class' => AccessControl::class, 'rules' => [['allow' => true, 'roles' => ['@']]]],
            'verbs' => ['class' => VerbFilter::class, 'actions' => ['borrar' => ['post']]],
        ];
    }

    public function actionIndex(string $q = '', string $distancia = '', string $pago = '')
    {
        return $this->render('index', [
            'items' => $this->buscarTodos($q, $distancia, $pago),
            'todos' => Inscripto::find()->all(),
            'distancias' => Distancia::find()->orderBy(['orden' => SORT_ASC, 'id' => SORT_ASC])->all(),
            'q' => $q,
            'distancia' => $distancia,
            'pago' => $pago,
        ]);
    }

    public function actionEditar(?int $id = null)
    {
        $model = $id === null ? new Inscripto(['fecha_inscripcion' => date('Y-m-d')]) : $this->buscar($id);

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', "Guardado: {$model->apellido}, {$model->nombre}.");

            return $this->redirect(['index']);
        }

        return $this->render('editar', [
            'model' => $model,
            'distancias' => Distancia::find()->orderBy(['orden' => SORT_ASC, 'id' => SORT_ASC])->all(),
        ]);
    }

    public function actionBorrar(int $id)
    {
        $this->buscar($id)->delete();

        return $this->redirect(['index']);
    }

    /** Planilla para Excel con lo que se ve en pantalla. */
    public function actionExportar(string $q = '', string $distancia = '', string $pago = '')
    {
        $salida = fopen('php://temp', 'r+');
        fwrite($salida, "\xEF\xBB\xBF");
        $fila = static function (array $celdas) use ($salida) {
            // Una celda que empieza con = + - @ se tomaría como fórmula en Excel.
            $celdas = array_map(static fn ($c) => preg_match('/^[=+\-@\t\r]/', (string) $c) ? "'$c" : (string) $c, $celdas);
            fputcsv($salida, $celdas, ';', '"', '');
        };
        $fila(['Apellido', 'Nombre', 'DNI', 'Teléfono', 'Email', 'Distancia', 'Inscripción', 'Pagó', 'Fecha de pago', 'Medio', 'Nota']);

        foreach ($this->buscarTodos($q, $distancia, $pago) as $i) {
            $fila([$i->apellido, $i->nombre, $i->dni, $i->telefono, $i->email, $i->distancia->nombre ?? '', $i->fecha_inscripcion,
                number_format((float) $i->monto, 2, ',', ''), $i->fecha_pago, $i->medio_pago, $i->nota]);
        }

        rewind($salida);

        return Yii::$app->response->sendContentAsFile(stream_get_contents($salida), 'inscriptos.csv', ['mimeType' => 'text/csv']);
    }

    private function buscarTodos(string $q, string $distancia, string $pago): array
    {
        $consulta = Inscripto::find()->with('distancia')->orderBy(['apellido' => SORT_ASC, 'nombre' => SORT_ASC]);

        if (trim($q) !== '') {
            $consulta->andWhere(['or', ['like', 'apellido', trim($q)], ['like', 'nombre', trim($q)], ['like', 'dni', trim($q)]]);
        }

        if ($distancia !== '') {
            $consulta->andWhere(['distancia_id' => (int) $distancia]);
        }

        if ($pago === 'si') {
            $consulta->andWhere(['>', 'monto', 0]);
        } elseif ($pago === 'no') {
            $consulta->andWhere(['monto' => 0]);
        }

        return $consulta->all();
    }

    private function buscar(int $id): Inscripto
    {
        return Inscripto::findOne($id) ?? throw new NotFoundHttpException('No existe.');
    }
}
