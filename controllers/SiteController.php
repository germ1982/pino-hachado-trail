<?php

namespace app\controllers;

use Yii;
use app\models\Carrera;
use app\models\Distancia;
use app\models\Foto;
use app\models\LoginForm;
use app\models\Seccion;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ErrorAction;

class SiteController extends Controller
{
    public function behaviors()
    {
        return ['verbs' => ['class' => VerbFilter::class, 'actions' => ['logout' => ['post']]]];
    }

    public function actions()
    {
        return ['error' => ['class' => ErrorAction::class]];
    }

    public function actionIndex()
    {
        $this->layout = false;

        return $this->render('index', [
            'carrera' => Carrera::actual(),
            'distancias' => Distancia::find()->orderBy(['orden' => SORT_ASC, 'id' => SORT_ASC])->all(),
            'secciones' => Seccion::find()->where(['visible' => 1])->orderBy(['orden' => SORT_ASC, 'id' => SORT_ASC])->all(),
            'fotos' => Foto::find()->where(['tipo' => 'galeria'])->orderBy(['orden' => SORT_ASC, 'id' => SORT_ASC])->all(),
            'banner' => Foto::find()->where(['tipo' => 'portada'])->orderBy(['orden' => SORT_ASC, 'id' => SORT_ASC])->all(),
            'agrupaciones' => Foto::find()->where(['tipo' => 'agrupacion'])->orderBy(['orden' => SORT_ASC, 'id' => SORT_ASC])->all(),
            'sponsors' => Foto::find()->where(['tipo' => 'sponsor'])->orderBy(['orden' => SORT_ASC, 'id' => SORT_ASC])->all(),
        ]);
    }

    public function actionLogin()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->redirect(['admin/carrera']);
        }

        $model = new LoginForm();

        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            return $this->redirect(['admin/carrera']);
        }

        $model->password = '';

        return $this->render('login', ['model' => $model]);
    }

    public function actionLogout()
    {
        Yii::$app->user->logout();

        return $this->goHome();
    }
}
