<?php

namespace app\controllers;

use Yii;
use app\helpers\Importador;
use app\models\Agrupacion;
use app\models\Distancia;
use app\models\Inscripcion;
use app\models\Pago;
use app\models\Persona;
use app\models\Promocion;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\UploadedFile;

class InscriptoController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => ['class' => AccessControl::class, 'rules' => [['allow' => true, 'roles' => ['@']]]],
            'verbs' => ['class' => VerbFilter::class, 'actions' => ['borrar' => ['post'], 'pagar' => ['post'], 'borrar-pago' => ['post'], 'borrar-promo' => ['post']]],
        ];
    }

    public function actionIndex(string $q = '', string $distancia = '', string $grupo = '', string $estado = '')
    {
        $todas = Inscripcion::liquidar();

        return $this->render('index', [
            'cuentas' => $this->filtrar($todas, $q, $distancia, $grupo, $estado),
            'todas' => $todas,
            'distancias' => $this->distancias(),
            'grupos' => Agrupacion::find()->orderBy('nombre')->all(),
            'filtro' => compact('q', 'distancia', 'grupo', 'estado'),
        ]);
    }

    /** Alta y edición; la ficha de un inscripto muestra además sus pagos. */
    public function actionEditar(?int $id = null)
    {
        $inscripcion = $id === null ? new Inscripcion(['fecha' => date('Y-m-d')]) : $this->buscar(Inscripcion::class, $id);
        $persona = $id === null ? new Persona() : $inscripcion->persona;
        $post = Yii::$app->request->post();
        $grupo = (string) ($post['grupo'] ?? ($inscripcion->agrupacion->nombre ?? ''));

        if ($persona->load($post) && $inscripcion->load($post)) {
            // Alguien que ya estaba cargado (mismo DNI) y no tiene inscripción se reutiliza.
            $dni = str_replace(['.', ' '], '', trim((string) $persona->dni));

            if ($id === null && $dni !== '' && ($otra = Persona::findOne(['dni' => $dni])) && !Inscripcion::findOne(['persona_id' => $otra->id])) {
                $otra->load($post);
                $persona = $otra;
            }

            if ($persona->validate() & $inscripcion->validate()) {
                $persona->save(false);
                $inscripcion->persona_id = $persona->id;
                $inscripcion->agrupacion_id = Agrupacion::idPorNombre($grupo);
                $inscripcion->precio ??= Distancia::findOne($inscripcion->distancia_id)->precio;
                $inscripcion->save(false);
                Yii::$app->session->setFlash('success', "Guardado: {$persona->apellido}, {$persona->nombre}.");

                return $this->redirect(['editar', 'id' => $inscripcion->id]);
            }
        }

        return $this->render('editar', [
            'inscripcion' => $inscripcion,
            'persona' => $persona,
            'grupo' => $grupo,
            'grupos' => Agrupacion::find()->orderBy('nombre')->all(),
            'distancias' => $this->distancias(),
            'cuenta' => $id === null ? null : Inscripcion::liquidar()[$id],
        ]);
    }

    public function actionPagar(int $id)
    {
        $this->buscar(Inscripcion::class, $id);
        $pago = new Pago();

        if ($pago->load(Yii::$app->request->post()) && $pago->validate()) {
            $pago->inscripcion_id = $id;
            $pago->save(false);
            Yii::$app->session->setFlash('success', 'Pago registrado.');
        } else {
            Yii::$app->session->setFlash('danger', implode(' ', $pago->getFirstErrors()) ?: 'No se pudo registrar el pago.');
        }

        return $this->redirect(['editar', 'id' => $id]);
    }

    public function actionBorrarPago(int $id)
    {
        $pago = $this->buscar(Pago::class, $id);
        $pago->delete();

        return $this->redirect(['editar', 'id' => $pago->inscripcion_id]);
    }

    /** Borra la inscripción y sus pagos; los datos de la persona quedan para otra vez. */
    public function actionBorrar(int $id)
    {
        $this->buscar(Inscripcion::class, $id)->delete();

        return $this->redirect(['index']);
    }

    public function actionPromos(?int $id = null)
    {
        $model = $id === null ? new Promocion(['aplica_a' => 'grupo', 'minimo' => 10, 'porcentaje' => 10, 'activa' => 1]) : $this->buscar(Promocion::class, $id);

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Promoción guardada. Las cuentas ya la tienen en cuenta.');

            return $this->redirect(['promos']);
        }

        return $this->render('promos', ['model' => $model, 'promos' => Promocion::find()->orderBy('minimo')->all()]);
    }

    public function actionBorrarPromo(int $id)
    {
        $this->buscar(Promocion::class, $id)->delete();

        return $this->redirect(['promos']);
    }

    /** Dos pasos: se sube el archivo y se muestra qué entraría; al confirmar se carga. */
    public function actionImportar()
    {
        $session = Yii::$app->session;
        $resultado = null;

        if (Yii::$app->request->post('confirmar') && $session->has('importar')) {
            $hecho = Importador::cargar($session->remove('importar'), true);
            $session->setFlash('success', 'Se importaron ' . count($hecho['nuevos']) . ' inscriptos.');

            return $this->redirect(['index']);
        }

        if (Yii::$app->request->isPost) {
            $archivo = UploadedFile::getInstanceByName('listado');

            try {
                if ($archivo === null || $archivo->error !== UPLOAD_ERR_OK || $archivo->size > 5 * 1048576) {
                    throw new \RuntimeException('No se pudo subir el archivo (hasta 5 MB).');
                }

                $filas = Importador::leer($archivo->tempName, $archivo->extension);
                $resultado = Importador::cargar($filas, false);
                $session->set('importar', $filas);
            } catch (\RuntimeException $e) {
                $session->setFlash('danger', $e->getMessage());

                return $this->refresh();
            }
        }

        return $this->render('importar', ['resultado' => $resultado]);
    }

    public function actionPlantilla()
    {
        $texto = "\xEF\xBB\xBFApellido;Nombre;DNI;Teléfono;Email;Distancia;Agrupación;Pagado\nPérez;Ana;30111222;2995550000;ana@ejemplo.com;15K;Escuela de ejemplo;25000\n";

        return Yii::$app->response->sendContentAsFile($texto, 'inscriptos-ejemplo.csv', ['mimeType' => 'text/csv']);
    }

    /** Planilla para Excel con lo que se ve en pantalla. */
    public function actionExportar(string $q = '', string $distancia = '', string $grupo = '', string $estado = '')
    {
        $salida = fopen('php://temp', 'r+');
        fwrite($salida, "\xEF\xBB\xBF");
        $fila = static function (array $celdas) use ($salida) {
            // Una celda que empieza con = + - @ se tomaría como fórmula en Excel (los números no).
            $celdas = array_map(static fn ($c) => preg_match('/^(?!-?\d+(,\d+)?$)[=+\-@\t\r]/', (string) $c) ? "'$c" : (string) $c, $celdas);
            fputcsv($salida, $celdas, ';', '"', '');
        };
        $numero = static fn ($n) => $n === null ? '' : number_format((float) $n, 2, ',', '');
        $fila(['Apellido', 'Nombre', 'DNI', 'Teléfono', 'Email', 'Distancia', 'Agrupación', 'Inscripción', 'Precio', 'Descuento %', 'A pagar', 'Pagado', 'Saldo', 'Nota',
            ...array_column(Persona::OPCIONALES, 0), ...array_column(Inscripcion::OPCIONALES, 0)]);

        foreach ($this->filtrar(Inscripcion::liquidar(), $q, $distancia, $grupo, $estado) as $c) {
            $i = $c['inscripcion'];
            $p = $i->persona;
            $fila([$p->apellido, $p->nombre, $p->dni, $p->telefono, $p->email, $i->distancia->nombre ?? '', $i->agrupacion->nombre ?? 'Independiente', $i->fecha,
                $numero($c['precio']), $numero($c['descuento']), $numero($c['a_pagar']), $numero($c['pagado']), $numero($c['saldo']), $i->nota,
                ...array_map(static fn ($campo) => $p->$campo, array_keys(Persona::OPCIONALES)),
                ...array_map(static fn ($campo, $def) => $def[1] === 'si' ? ($i->$campo ? 'Sí' : 'No') : $i->$campo, array_keys(Inscripcion::OPCIONALES), Inscripcion::OPCIONALES)]);
        }

        rewind($salida);

        return Yii::$app->response->sendContentAsFile(stream_get_contents($salida), 'inscriptos.csv', ['mimeType' => 'text/csv']);
    }

    private function filtrar(array $cuentas, string $q, string $distancia, string $grupo, string $estado): array
    {
        $q = mb_strtolower(trim($q));

        return array_filter($cuentas, static function ($c) use ($q, $distancia, $grupo, $estado) {
            $i = $c['inscripcion'];
            $p = $i->persona;

            return ($q === '' || str_contains(mb_strtolower("$p->apellido $p->nombre $p->apellido $p->dni"), $q))
                && ($distancia === '' || (int) $i->distancia_id === (int) $distancia)
                && ($grupo === '' || (int) $i->agrupacion_id === (int) $grupo)
                && ($estado === '' || $c['estado'] === $estado);
        });
    }

    private function distancias(): array
    {
        return Distancia::find()->orderBy(['orden' => SORT_ASC, 'id' => SORT_ASC])->all();
    }

    private function buscar(string $clase, int $id)
    {
        return $clase::findOne($id) ?? throw new NotFoundHttpException('No existe.');
    }
}
