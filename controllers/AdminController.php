<?php

namespace app\controllers;

use Yii;
use app\helpers\ArchivoHelper;
use app\models\Carrera;
use app\models\Distancia;
use app\models\Foto;
use app\models\Seccion;
use app\models\Usuario;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\UploadedFile;

class AdminController extends Controller
{
    private const LISTAS = ['distancia' => Distancia::class, 'seccion' => Seccion::class];

    public function behaviors()
    {
        return [
            'access' => ['class' => AccessControl::class, 'rules' => [['allow' => true, 'roles' => ['@']]]],
            'verbs' => ['class' => VerbFilter::class, 'actions' => ['borrar' => ['post'], 'borrar-foto' => ['post'], 'quitar-archivo' => ['post'], 'borrar-usuario' => ['post']]],
        ];
    }

    public function actionIndex()
    {
        return $this->render('index', [
            'carrera' => Carrera::actual(),
            'distancias' => Distancia::find()->count(),
            'secciones' => Seccion::find()->count(),
            'fotos' => Foto::find()->count(),
            'usuarios' => Usuario::find()->count(),
        ]);
    }

    public function actionAspecto()
    {
        $model = Carrera::actual();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Listo, la página ya usa el aspecto nuevo.');

            return $this->refresh();
        }

        return $this->render('aspecto', ['model' => $model]);
    }

    public function actionCarrera()
    {
        $model = Carrera::actual();

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            $rechazados = [];
            $viejos = [];

            foreach (Carrera::ARCHIVOS as $campo => $ancho) {
                $archivo = UploadedFile::getInstanceByName($campo);

                if ($archivo === null) {
                    continue;
                }

                $nombre = ArchivoHelper::guardar($archivo, $ancho);

                if ($nombre === null) {
                    $rechazados[] = $model->getAttributeLabel($campo);
                    continue;
                }

                $viejos[] = $model->$campo;
                $model->$campo = $nombre;
            }

            $model->save(false);
            array_map([ArchivoHelper::class, 'borrar'], $viejos);
            Yii::$app->session->setFlash('success', 'Datos guardados.');

            if ($rechazados) {
                Yii::$app->session->setFlash('warning', 'No se pudo subir: ' . implode(', ', $rechazados) . '. Usá JPG, PNG o WEBP (PDF para el reglamento) de hasta 12 MB.');
            }

            return $this->refresh();
        }

        return $this->render('carrera', ['model' => $model]);
    }

    public function actionQuitarArchivo(string $campo)
    {
        $model = Carrera::actual();

        if (array_key_exists($campo, Carrera::ARCHIVOS) && !$model->isNewRecord) {
            ArchivoHelper::borrar($model->$campo);
            $model->updateAttributes([$campo => null]);
        }

        return $this->redirect(['carrera']);
    }

    public function actionLista(string $tipo)
    {
        $clase = $this->clase($tipo);

        return $this->render('lista', [
            'tipo' => $tipo,
            'items' => $clase::find()->orderBy(['orden' => SORT_ASC, 'id' => SORT_ASC])->all(),
        ]);
    }

    public function actionEditar(string $tipo, ?int $id = null)
    {
        $clase = $this->clase($tipo);
        $model = $id === null ? new $clase() : $this->buscar($clase, $id);

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            $viejos = [];

            foreach ($model instanceof Distancia ? Distancia::ARCHIVOS : [] as $campo => $ancho) {
                $archivo = UploadedFile::getInstanceByName($campo);

                if ($archivo === null) {
                    continue;
                }

                $nombre = ArchivoHelper::guardar($archivo, $ancho);

                if ($nombre === null) {
                    Yii::$app->session->setFlash('warning', 'No se pudo subir una imagen. Usá JPG, PNG o WEBP de hasta 12 MB.');
                    continue;
                }

                $viejos[] = $model->$campo;
                $model->$campo = $nombre;
            }

            $gpx = $model instanceof Distancia ? UploadedFile::getInstanceByName('gpx') : null;

            if ($gpx !== null) {
                $nombre = ArchivoHelper::guardarGpx($gpx);

                if ($nombre === null) {
                    Yii::$app->session->setFlash('warning', 'No se pudo subir el GPX: tiene que ser un archivo .gpx.');
                } else {
                    $viejos[] = $model->gpx;
                    $model->gpx = $nombre;
                }
            }

            $model->save(false);
            array_map([ArchivoHelper::class, 'borrar'], $viejos);

            foreach ($model instanceof Distancia ? UploadedFile::getInstancesByName('recorrido') : [] as $archivo) {
                $nombre = ArchivoHelper::guardar($archivo, 1280);

                if ($nombre === null) {
                    Yii::$app->session->setFlash('warning', 'Alguna foto del circuito no se pudo subir. Usá JPG, PNG o WEBP de hasta 12 MB.');
                    continue;
                }

                (new Foto(['tipo' => 'recorrido', 'archivo' => $nombre, 'distancia_id' => $model->id]))->save(false);
            }

            Yii::$app->session->setFlash('success', 'Guardado.');

            return $this->redirect(['lista', 'tipo' => $tipo]);
        }

        return $this->render('editar', ['tipo' => $tipo, 'model' => $model]);
    }

    public function actionBorrar(string $tipo, int $id)
    {
        $model = $this->buscar($this->clase($tipo), $id);

        if ($model instanceof Distancia) {
            ArchivoHelper::borrar($model->gpx);

            foreach ($model->fotos as $foto) {
                ArchivoHelper::borrar($foto->archivo);
            }
        }

        $model->delete();

        foreach ($model instanceof Distancia ? array_keys(Distancia::ARCHIVOS) : [] as $campo) {
            ArchivoHelper::borrar($model->$campo);
        }

        return $this->redirect(['lista', 'tipo' => $tipo]);
    }

    public function actionFotos()
    {
        if (Yii::$app->request->isPost) {
            $tipo = (string) Yii::$app->request->post('tipo');
            $subidas = 0;
            $total = 0;

            foreach (UploadedFile::getInstancesByName('fotos') as $archivo) {
                $total++;
                $nombre = isset(Foto::TIPOS[$tipo]) ? ArchivoHelper::guardar($archivo, ['sponsor' => 600, 'agrupacion' => 600, 'portada' => 1920][$tipo] ?? 1280) : null;

                if ($nombre !== null) {
                    $foto = new Foto(['tipo' => $tipo, 'archivo' => $nombre, 'titulo' => trim((string) Yii::$app->request->post('titulo')) ?: null]);
                    $subidas += $foto->save() ? 1 : 0;
                }
            }

            Yii::$app->session->setFlash($subidas === $total && $total > 0 ? 'success' : 'warning', "Se subieron $subidas de $total archivos.");

            return $this->refresh();
        }

        return $this->render('fotos', ['fotos' => Foto::find()->where(['distancia_id' => null])->orderBy(['tipo' => SORT_ASC, 'orden' => SORT_ASC, 'id' => SORT_ASC])->all()]);
    }

    public function actionBorrarFoto(int $id)
    {
        $foto = $this->buscar(Foto::class, $id);
        ArchivoHelper::borrar($foto->archivo);
        $foto->delete();

        return $this->redirect($foto->distancia_id ? ['editar', 'tipo' => 'distancia', 'id' => $foto->distancia_id] : ['fotos']);
    }

    public function actionUsuarios()
    {
        $request = Yii::$app->request;
        $session = Yii::$app->session;

        if ($request->isPost) {
            $yo = Yii::$app->user->identity;
            $clave = (string) $request->post('clave');

            if (strlen($clave) < Usuario::MINIMO_CLAVE || $clave !== (string) $request->post('repetir')) {
                $session->setFlash('danger', 'La clave nueva debe tener al menos ' . Usuario::MINIMO_CLAVE . ' caracteres y coincidir en los dos casilleros.');
            } elseif ($request->post('accion') === 'clave') {
                if (!Yii::$app->security->validatePassword((string) $request->post('actual'), $yo->password_hash)) {
                    $session->setFlash('danger', 'La clave actual no es correcta.');
                } else {
                    $yo->ponerClave($clave);
                    $yo->save(false);
                    Yii::$app->user->switchIdentity($yo); // la clave nueva no cierra la sesión actual
                    $session->setFlash('success', 'Tu clave se cambió.');
                }
            } else {
                $nombre = trim((string) $request->post('username'));

                if (!preg_match('/^[\w.@-]{3,60}$/', $nombre) || Usuario::findOne(['username' => $nombre])) {
                    $session->setFlash('danger', 'Elegí un usuario que no exista, de 3 letras o más y sin espacios.');
                } else {
                    $nuevo = new Usuario(['username' => $nombre]);
                    $nuevo->ponerClave($clave);
                    $nuevo->save(false);
                    $session->setFlash('success', "Usuario «{$nombre}» creado.");
                }
            }

            return $this->refresh();
        }

        return $this->render('usuarios', ['usuarios' => Usuario::find()->orderBy('username')->all()]);
    }

    public function actionBorrarUsuario(int $id)
    {
        // El propio usuario no se puede borrar: así siempre queda alguien que pueda entrar.
        if ($id !== (int) Yii::$app->user->id) {
            $this->buscar(Usuario::class, $id)->delete();
        }

        return $this->redirect(['usuarios']);
    }

    private function clase(string $tipo): string
    {
        return self::LISTAS[$tipo] ?? throw new NotFoundHttpException('No existe.');
    }

    private function buscar(string $clase, int $id)
    {
        return $clase::findOne($id) ?? throw new NotFoundHttpException('No existe.');
    }
}
