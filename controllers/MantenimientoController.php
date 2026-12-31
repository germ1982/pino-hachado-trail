<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

class MantenimientoController extends Controller
{
    /**
     * Carga la base inicial que dejó deploy/publicar.php. Pide la clave del .env
     * y solo actúa si la base está vacía: nunca pisa datos del sitio.
     */
    public function actionInstalar(string $clave = '')
    {
        $this->exigirClave($clave);
        $archivo = Yii::getAlias('@app/runtime/instalar.sql');

        if (Yii::$app->db->getTableSchema('carrera', true) !== null) {
            @unlink($archivo);

            return 'La base ya estaba instalada: no se cambió nada.';
        }

        if (!is_file($archivo)) {
            return 'Falta el archivo de la base. Volvé a publicar.';
        }

        Yii::$app->db->open();
        $resultado = Yii::$app->db->pdo->query(file_get_contents($archivo));

        while ($resultado->nextRowset()) {
            // cada vuelta ejecuta la sentencia siguiente y avisa si falla
        }

        unlink($archivo);

        return 'Base instalada.';
    }

    /** Agrega las tablas nuevas a un sitio ya instalado, sin tocar lo cargado. */
    public function actionActualizar(string $clave = '')
    {
        $this->exigirClave($clave);
        $ok = true;
        ob_start(); // las migraciones informan por pantalla lo que van haciendo

        // Cada una se fija si ya está aplicada, así que se pueden correr todas.
        foreach (array_slice(glob(Yii::getAlias('@app/migrations/m*.php')), 1) as $archivo) {
            require_once $archivo;
            $clase = basename($archivo, '.php');
            $ok = $ok && (new $clase())->up() !== false;
        }

        ob_end_clean();

        return $ok ? 'Base actualizada.' : 'No se pudo actualizar la base.';
    }

    /** Carga las fotos que dejó "publicar.php --fotos". */
    public function actionFotos(string $clave = '')
    {
        $this->exigirClave($clave);

        return \app\helpers\CargaFotos::cargar(Yii::getAlias('@app/runtime/fotos'), Yii::getAlias('@webroot/uploads'));
    }

    private function exigirClave(string $clave): void
    {
        $env = parse_ini_file(Yii::getAlias('@app/.env'));

        if (empty($env['MANTENIMIENTO_CLAVE']) || !hash_equals($env['MANTENIMIENTO_CLAVE'], $clave)) {
            throw new NotFoundHttpException('No existe.');
        }

        Yii::$app->response->format = \yii\web\Response::FORMAT_RAW;
        Yii::$app->response->headers->set('Content-Type', 'text/plain; charset=utf-8');
    }}
